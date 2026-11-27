<?php

namespace App\Domain\Crm;

use App\Domain\Communications\WhatsAppService;
use App\Models\Appointment;
use App\Models\AutomationWorkflow;
use App\Models\Client;
use App\Models\FreeTrial;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\ResearchVersion;
use App\Models\ScheduledAction;
use App\Models\SuppressionRecord;
use App\Models\WorkflowRun;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use InvalidArgumentException;

class AutomationWorkflowEngine
{
    public function __construct(
        protected WhatsAppService $whatsAppService,
        protected LeadScoringEngine $scoringEngine
    ) {}

    /**
     * Start a workflow for a specific lead.
     */
    public function triggerWorkflow(Lead $lead, string $workflowCode): ?WorkflowRun
    {
        if (! in_array($workflowCode, ['WORKFLOW_A_NEW_IMPORT', 'WORKFLOW_B_ELIGIBLE_INTRO', 'WORKFLOW_C_DEMO_NURTURING', 'WORKFLOW_D_APPOINTMENT', 'WORKFLOW_G_OPTOUT'], true)) {
            throw new InvalidArgumentException('Unsupported workflow code.');
        }
        if ($workflowCode === 'WORKFLOW_G_OPTOUT') {
            $this->handleWorkflowOptOut($lead);

            return null;
        }
        if ($lead->is_ai_paused) {
            return null;
        }
        // 1. Check suppression & DND
        if (
            $lead->communication_state === 'OPTED_OUT' ||
            $lead->communication_state === 'DO_NOT_CONTACT' ||
            $lead->status === 'DND' ||
            SuppressionRecord::isSuppressed($lead->mobile, $lead->email, 'whatsapp')
        ) {
            Log::info("WorkflowEngine: Lead {$lead->id} is suppressed or opted out. Workflow '{$workflowCode}' aborted.");

            return null;
        }

        $workflow = AutomationWorkflow::firstOrCreate(
            ['code' => $workflowCode],
            [
                'name' => ucwords(str_replace(['WORKFLOW_', '_'], ['', ' '], $workflowCode)),
                'trigger_event' => 'SYSTEM',
                'is_active' => true,
            ]
        );

        if (! $workflow->is_active) {
            return null;
        }

        $run = WorkflowRun::create([
            'workflow_id' => $workflow->id,
            'lead_id' => $lead->id,
            'status' => 'running',
            'started_at' => now(),
            'step_history_json' => [
                'workflow_code' => $workflowCode,
                'lead_mobile' => $lead->mobile,
                'communication_state' => $lead->communication_state,
            ],
        ]);

        match ($workflowCode) {
            'WORKFLOW_A_NEW_IMPORT' => $this->handleWorkflowNewImport($lead, $run),
            'WORKFLOW_B_ELIGIBLE_INTRO' => $this->handleWorkflowEligibleIntro($lead, $run),
            'WORKFLOW_C_DEMO_NURTURING' => $this->handleWorkflowDemoNurturing($lead, $run),
            'WORKFLOW_D_APPOINTMENT' => $this->handleWorkflowAppointment($lead, $run),
            'WORKFLOW_G_OPTOUT' => $this->handleWorkflowOptOut($lead, $run),
            default => $this->handleDefaultWorkflow($lead, $run, $workflowCode),
        };

        return $run;
    }

    /**
     * Workflow A: Newly Imported Lead.
     * Deduplicate, score, assign consent queue or eligible outreach.
     */
    protected function handleWorkflowNewImport(Lead $lead, WorkflowRun $run): void
    {
        // Recalculate score
        $scoreResult = $this->scoringEngine->scoreLead($lead);

        // If statutory consent verified -> Eligible for WhatsApp intro
        if (in_array($lead->communication_state, ['CONSENT_VERIFIED', 'ELIGIBLE_WHATSAPP'])) {
            $this->scheduleAction(
                lead: $lead,
                run: $run,
                actionType: 'send_intro_whatsapp',
                payload: ['template_name' => 'expert_stocks_intro_v1'],
                delayMinutes: 5
            );
        } else {
            // Place into phone outreach or opt-in queue
            $lead->update(['communication_state' => 'CONSENT_PENDING']);
        }

        $run->update([
            'status' => 'completed',
            'completed_at' => now(),
            'step_history_json' => array_merge($run->step_history_json ?? [], ['score' => $scoreResult['score']]),
        ]);
    }

    /**
     * Workflow B: Eligible Lead with Verified Permission.
     */
    protected function handleWorkflowEligibleIntro(Lead $lead, WorkflowRun $run): void
    {
        if (! in_array($lead->communication_state, ['CONSENT_VERIFIED', 'ELIGIBLE_WHATSAPP'])) {
            $run->update([
                'status' => 'cancelled',
                'stop_reason' => 'Consent not verified for WhatsApp communication',
            ]);

            return;
        }

        $this->scheduleAction(
            lead: $lead,
            run: $run,
            actionType: 'send_intro_whatsapp',
            payload: ['template_name' => 'expert_stocks_intro_v1'],
            delayMinutes: 1
        );
    }

    /**
     * Workflow C: Demo Conversion Nurturing.
     */
    protected function handleWorkflowDemoNurturing(Lead $lead, WorkflowRun $run): void
    {
        // TrialLifecycleService schedules activation and the first-session review once.
        app(TrialLifecycleService::class)->activateApprovedTrials();
        $run->update(['status' => 'completed', 'completed_at' => now()]);
    }

    /**
     * Workflow D: Appointment Follow-up.
     */
    protected function handleWorkflowAppointment(Lead $lead, WorkflowRun $run): void
    {
        $appointment = Appointment::where('lead_id', $lead->id)->where('status', 'confirmed')->where('scheduled_start', '>', now())->orderBy('scheduled_start')->first();
        if (! $appointment) {
            $run->update(['status' => 'cancelled', 'stop_reason' => 'No confirmed future appointment.']);

            return;
        }
        $delay = max(0, (int) now()->diffInMinutes($appointment->scheduled_start->copy()->subHours(2), false));
        $this->scheduleAction($lead, $run, 'send_appointment_reminder', [
            'appointment_id' => $appointment->id, 'parameters' => [$lead->full_name, $appointment->scheduled_start->timezone('Asia/Kolkata')->format('d M Y H:i')],
        ], $delay);
    }

    /**
     * Workflow G: Immediate Opt-Out & Suppression Cancellation.
     */
    public function handleWorkflowOptOut(Lead $lead, ?WorkflowRun $run = null): void
    {
        // Cancel all pending actions for this lead
        ScheduledAction::where('lead_id', $lead->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'cancelled',
                'execution_error' => 'Cancelled due to customer opt-out request.',
            ]);

        // Cancel all active workflow runs
        WorkflowRun::where('lead_id', $lead->id)
            ->where('status', 'running')
            ->update([
                'status' => 'stopped_opt_out',
                'stop_reason' => 'Customer opted out.',
                'completed_at' => now(),
            ]);

        if ($run) {
            $run->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }
    }

    /**
     * Generic/Default Workflow.
     */
    protected function handleDefaultWorkflow(Lead $lead, WorkflowRun $run, string $code): void
    {
        $run->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    /**
     * Schedule a future action respecting Quiet Hours (9 AM - 8 PM IST).
     */
    public function scheduleAction(Lead $lead, ?WorkflowRun $run, string $actionType, array $payload, int $delayMinutes = 0): ScheduledAction
    {
        $targetTime = Carbon::now('Asia/Kolkata')->addMinutes($delayMinutes);

        // Apply configured business outreach hours.
        $hour = (int) $targetTime->format('H');
        if ($hour < (int) config('services.whatsapp.outreach_start_hour', 9)) {
            // Before 9 AM -> push to 9:15 AM today
            $targetTime = $targetTime->copy()->setTime((int) config('services.whatsapp.outreach_start_hour', 9), 15, 0);
        } elseif ($hour >= (int) config('services.whatsapp.outreach_end_hour', 20)) {
            // After 8 PM -> push to 9:15 AM tomorrow
            $targetTime = $targetTime->copy()->addDay()->setTime((int) config('services.whatsapp.outreach_start_hour', 9), 15, 0);
        }

        ksort($payload);
        $key = hash('sha256', json_encode([$lead->id, $run?->workflow_id, $actionType, $payload], JSON_THROW_ON_ERROR));

        return ScheduledAction::firstOrCreate(['idempotency_key' => $key], [
            'workflow_run_id' => $run?->id,
            'lead_id' => $lead->id,
            'action_type' => $actionType,
            'action_payload_json' => $payload,
            'scheduled_for' => $targetTime->setTimezone('UTC'),
            'status' => 'pending',
        ]);
    }

    /**
     * Process all due scheduled actions (called via cron / artisan console).
     */
    public function processPendingActions(int $limit = 50): int
    {
        ScheduledAction::where('status', 'processing')->where('claimed_at', '<', now()->subMinutes(15))
            ->update(['status' => 'review_required', 'execution_error' => 'Worker stopped. Reconcile provider delivery before retry.']);
        if (! config('services.whatsapp.automation_enabled', false) || $this->whatsAppService->isQuietHoursNow()) {
            return 0;
        }
        $ids = ScheduledAction::where('status', 'pending')->where('scheduled_for', '<=', now())->orderBy('id')->limit(max(1, min($limit, 200)))->pluck('id');
        $processed = 0;
        $started = microtime(true);
        foreach ($ids as $id) {
            if (microtime(true) - $started > 45) {
                break;
            }
            $claimed = ScheduledAction::whereKey($id)->where('status', 'pending')->update(['status' => 'processing', 'claimed_at' => now(), 'attempts' => DB::raw('attempts + 1')]);
            if (! $claimed) {
                continue;
            }
            $action = ScheduledAction::with(['lead', 'workflowRun.workflow'])->findOrFail($id);
            $lead = $action->lead;
            $payload = $action->action_payload_json ?? [];
            $trial = isset($payload['trial_id']) ? FreeTrial::find($payload['trial_id']) : null;
            $appointment = isset($payload['appointment_id']) ? Appointment::find($payload['appointment_id']) : null;
            if (! $lead || $lead->is_ai_paused || in_array($lead->communication_state, ['OPTED_OUT', 'DO_NOT_CONTACT', 'CHANNEL_RESTRICTED'], true)
                || SuppressionRecord::isSuppressed($lead->mobile, $lead->email, 'whatsapp')
                || ($action->workflowRun && ! $action->workflowRun->workflow?->is_active)
                || (isset($payload['trial_id']) && (! $trial || $trial->lead_id !== $lead->id || $trial->status !== 'active' || $trial->start_date->toDateString() > Carbon::now('Asia/Kolkata')->toDateString() || $trial->end_date->toDateString() < Carbon::now('Asia/Kolkata')->toDateString() || in_array($lead->status, ['PAID', 'CONVERTED'], true)))
                || (isset($payload['appointment_id']) && (! $appointment || $appointment->lead_id !== $lead->id || $appointment->status !== 'confirmed' || $appointment->scheduled_start->isPast()))) {
                $action->update(['status' => 'cancelled', 'execution_error' => 'Current consent, workflow, ownership or entitlement does not permit delivery.']);

                continue;
            }
            try {
                $result = $this->executeAction($action);
                if ($result['success']) {
                    $action->update(['status' => 'executed', 'executed_at' => now(), 'provider_message_id' => $result['provider_message_id'], 'execution_error' => null]);
                    $processed++;
                } elseif ($result['status'] === 'rate_limited' && $action->attempts < 5) {
                    $action->update(['status' => 'pending', 'scheduled_for' => now()->addSeconds(max($result['retry_after'] ?? 60, 2 ** $action->attempts * 30) + random_int(0, 30)), 'execution_error' => $result['error']]);
                } elseif ($result['status'] === 'quiet_hours_deferred') {
                    $action->update(['status' => 'pending', 'scheduled_for' => now()->addHour(), 'execution_error' => $result['error']]);
                } else {
                    $action->update(['status' => $result['status'] === 'review_required' ? 'review_required' : 'failed', 'execution_error' => $result['error']]);
                }
            } catch (InvalidArgumentException $exception) {
                $action->update(['status' => 'failed', 'execution_error' => $exception->getMessage()]);
            } catch (\Throwable $exception) {
                $action->update(['status' => 'review_required', 'execution_error' => 'Processing failed. Reconcile any provider side effects before retry.']);
                report($exception);
            }
        }

        return $processed;
    }

    protected function executeAction(ScheduledAction $action): array
    {
        $payload = $action->action_payload_json ?? [];
        if ($action->action_type === 'send_research_notification') {
            $version = ResearchVersion::with('recommendations')->find($payload['research_version_id'] ?? null);
            $client = ! empty($payload['client_id']) ? Client::find($payload['client_id']) : null;
            $lead = $action->lead ?? ($client?->lead_id ? Lead::find($client->lead_id) : null);

            if (! $version || (! $client && ! $lead)) {
                return ['success' => false, 'status' => 'failed', 'error' => 'Current research entitlement or recipient does not permit delivery.'];
            }

            $templateKey = $version->whatsapp_template_key ?: 'research_report_ready';
            $template = MessageTemplate::where('key', $templateKey)
                ->orWhere('provider_template_name', $templateKey)
                ->first()
                ?? MessageTemplate::where('key', 'research_report_ready')->first();

            if (! $template) {
                return ['success' => false, 'status' => 'failed', 'error' => 'No approved WhatsApp template found for research delivery.'];
            }

            $recipientName = $client?->full_name ?? $lead?->full_name ?? 'Valued Client';
            $firstRec = $version->recommendations->first();

            $callTitle = $version->title;
            if ($firstRec) {
                $callTitle = "{$firstRec->direction} {$firstRec->instrument}: {$version->title}";
            }

            $portalLink = rtrim(config('platform.frontend_url'), '/').'/portal/research';

            $data = [
                'name' => $recipientName,
                'report_title' => $callTitle,
                'portal_link' => $portalLink,
                'instrument' => $firstRec?->instrument ?? $version->title,
                'support' => $firstRec ? (string) $firstRec->entry_low : 'Market Ref',
                'resistance' => $firstRec && ! empty($firstRec->targets) ? (string) $firstRec->targets[0] : 'Open Target',
                'invalidation' => $firstRec ? ('SL: '.$firstRec->stop_loss) : 'Risk Horizon',
            ];

            $parameters = array_map(fn ($variable) => (string) ($data[$variable] ?? ''), $template->variables ?? []);

            if ($client) {
                $result = $this->whatsAppService->sendForRecipient($template, 'client', $client->id, $parameters);
                MessageLog::create([
                    'channel' => 'whatsapp', 'recipient_type' => 'client', 'recipient_id' => $client->id, 'recipient_phone' => $client->mobile,
                    'template_id' => $template->id, 'rendered_subject' => $callTitle, 'rendered_body' => $portalLink,
                    'consent_verified' => ! in_array($result['status'], ['consent_refused', 'suppressed'], true),
                    'status' => $result['status'], 'provider_message_id' => $result['provider_message_id'] ?? null,
                    'sent_at' => $result['success'] ? now() : null, 'error_message' => $result['error'] ?? null,
                ]);
            } else {
                $result = $this->whatsAppService->sendForRecipient($template, 'lead', $lead->id, $parameters);
                MessageLog::create([
                    'channel' => 'whatsapp', 'recipient_type' => 'lead', 'recipient_id' => $lead->id, 'recipient_phone' => $lead->mobile,
                    'template_id' => $template->id, 'rendered_subject' => $callTitle, 'rendered_body' => $portalLink,
                    'consent_verified' => ! in_array($result['status'], ['consent_refused', 'suppressed'], true),
                    'status' => $result['status'], 'provider_message_id' => $result['provider_message_id'] ?? null,
                    'sent_at' => $result['success'] ? now() : null, 'error_message' => $result['error'] ?? null,
                ]);
            }

            // Multi-channel dispatch: Send email notification via Hostinger Mail API if recipient has an email address
            $recipientEmail = $client?->email ?? $lead?->email;
            if ($recipientEmail && filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
                try {
                    Mail::raw(
                        "Dear {$recipientName},\n\n"
                        ."Your fresh advisory research update is ready: {$callTitle}\n\n"
                        ."Key Technical Levels & Advisory Parameters:\n"
                        .'• Instrument: '.($firstRec?->instrument ?? $version->title)."\n"
                        .'• Support: '.($firstRec ? (string) $firstRec->entry_low : 'Market Ref')."\n"
                        .'• Resistance: '.($firstRec && ! empty($firstRec->targets) ? (string) $firstRec->targets[0] : 'Open Target')."\n"
                        .'• Stop Loss: '.($firstRec ? (string) $firstRec->stop_loss : 'Risk Horizon')."\n\n"
                        ."Access your complete research report and regulatory disclosures at:\n{$portalLink}\n\n"
                        ."Warm regards,\n"
                        ."Expert Stocks Research Desk\n"
                        .'SEBI Reg. No: INH000008921 | https://expertstocks.in',
                        function ($message) use ($recipientEmail, $recipientName, $callTitle) {
                            $message->to($recipientEmail, $recipientName)
                                ->from('noreply@expertstocks.in', 'Expert Stocks Consultancy')
                                ->subject("Expert Stocks Advisory: {$callTitle}");
                        }
                    );

                    MessageLog::create([
                        'channel' => 'email',
                        'recipient_type' => $client ? 'client' : 'lead',
                        'recipient_id' => $client?->id ?? $lead->id,
                        'recipient_phone' => null,
                        'template_id' => $template->id,
                        'rendered_subject' => "Expert Stocks Advisory: {$callTitle}",
                        'rendered_body' => $portalLink,
                        'consent_verified' => true,
                        'status' => 'accepted',
                        'sent_at' => now(),
                    ]);
                } catch (\Throwable $mailEx) {
                    Log::warning("Email notification error for {$recipientEmail}: ".$mailEx->getMessage());
                }
            }

            return $result;
        }
        $template = match ($action->action_type) {
            'send_intro_whatsapp' => 'adv_lead_welcome',
            'send_educational_pdf' => 'educational_material',
            'send_demo_reminder' => 'trial_day1_review',
            'send_trial_activation' => 'free_trial_activation',
            'send_trial_review' => 'trial_day1_review',
            'send_trial_completion' => 'trial_completion_followup',
            'send_appointment_reminder' => 'appointment_confirmation',
            'send_subscription_renewal' => 'subscription_expiry',
            'escalate_support_ticket' => 'support_ticket_acknowledged',
            default => throw new InvalidArgumentException('Unsupported scheduled action type.'),
        };

        $templateName = $payload['template_name'] ?? $template;
        $templateKeyMap = [
            'esc_trial_activation_v1' => 'free_trial_activation',
            'esc_trial_day1_review_v1' => 'trial_day1_review',
            'expert_stocks_intro_v1' => 'adv_lead_welcome',
            'esc_appointment_reminder_v1' => 'appointment_confirmation',
        ];
        if (! MessageTemplate::where('channel', 'whatsapp')->where(fn ($q) => $q->where('key', $templateName)->orWhere('provider_template_name', $templateName))->exists()) {
            $templateName = $templateKeyMap[$templateName] ?? $templateName;
        }

        $parameters = $payload['parameters'] ?? [$action->lead->full_name];
        if ($templateName === 'free_trial_activation') {
            $name = $parameters[0] ?? $action->lead->full_name;
            $expiry = $parameters[1] ?? (isset($payload['trial_id']) && $trial ? $trial->end_date->toDateString() : now()->addDays(7)->toDateString());
            $portal = $parameters[2] ?? rtrim(config('platform.frontend_url'), '/').'/portal';
            $parameters = [$name, $expiry, $portal];
        } elseif ($templateName === 'trial_day1_review') {
            $name = $parameters[0] ?? $action->lead->full_name;
            $portal = $parameters[1] ?? rtrim(config('platform.frontend_url'), '/').'/portal';
            if (! str_starts_with((string) $portal, 'http')) {
                $portal = rtrim(config('platform.frontend_url'), '/').'/portal';
            }
            $parameters = [$name, $portal];
        }

        return $this->whatsAppService->sendTemplate($action->lead->mobile, $templateName, $parameters, $action->lead);
    }
}
