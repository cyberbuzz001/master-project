<?php

namespace Tests\Feature;

use App\Domain\Compliance\ConsentRecorder;
use App\Domain\Crm\AutomationWorkflowEngine;
use App\Domain\Research\ResearchDistributionService;
use App\Models\Client;
use App\Models\FreeTrial;
use App\Models\Lead;
use App\Models\MessageTemplate;
use App\Models\Plan;
use App\Models\PlanVersion;
use App\Models\ResearchRecommendation;
use App\Models\ResearchReport;
use App\Models\ResearchVersion;
use App\Models\RiskProfile;
use App\Models\RiskQuestionnaire;
use App\Models\RiskQuestionnaireVersion;
use App\Models\ScheduledAction;
use App\Models\Service;
use App\Models\Subscription;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ResearchNotificationTest extends TestCase
{
    private function publication(): array
    {
        $this->travelTo(Carbon::parse('2026-11-16T05:00:00Z'));
        config(['services.whatsapp.automation_enabled' => true, 'services.whatsapp.access_token' => 'test', 'services.whatsapp.phone_number_id' => '123', 'services.whatsapp.graph_version' => 'v24.0']);
        Http::preventStrayRequests();
        $staff = $this->makeStaff('super_admin');
        $user = $this->makeClient();
        $lead = Lead::forceCreate(['full_name' => 'Education recipient', 'mobile' => '+919876543210', 'communication_state' => 'CONSENT_VERIFIED']);
        $client = Client::create(['user_id' => $user->id, 'lead_id' => $lead->id, 'client_code' => 'PDF-1', 'full_name' => 'Education recipient', 'mobile' => $lead->mobile]);
        $trial = FreeTrial::create(['lead_id' => $lead->id, 'client_id' => $client->id, 'trial_code' => 'DEMO-PDF', 'trial_type' => 'equity', 'status' => 'active', 'start_date' => today(), 'end_date' => today()->addDay(), 'approved_by' => $staff->id, 'approved_at' => now()]);
        foreach (['whatsapp', 'educational_content'] as $purpose) {
            app(ConsentRecorder::class)->record('client', $client->id, $purpose, true, 'test', 'Explicit client opt-in for education');
        }
        MessageTemplate::create(['key' => 'education_pdf_v1', 'name' => 'Education PDF', 'channel' => 'whatsapp', 'body' => 'Hello {{name}}, {{report_title}}: {{portal_link}}', 'variables' => ['name', 'report_title', 'portal_link'], 'status' => 'approved', 'author_id' => $staff->id, 'provider_template_name' => 'education_pdf_v1', 'provider_status' => 'APPROVED', 'provider_checked_at' => now(), 'language_code' => 'en', 'purpose' => 'educational_content', 'provider_header_format' => 'DOCUMENT', 'provider_media_id' => 'reviewed-pdf-id']);
        $report = ResearchReport::create(['report_code' => 'PDF-1', 'title' => 'Managing risk', 'category' => ResearchReport::CATEGORY_EDUCATIONAL, 'archive_status' => 'active']);
        $version = ResearchVersion::create(['research_report_id' => $report->id, 'version' => 1, 'author_employee_id' => $staff->employee->id, 'title' => $report->title, 'status' => ResearchVersion::STATUS_PUBLISHED, 'published_at' => now(), 'eligible_trial_types' => ['equity'], 'whatsapp_template_key' => 'education_pdf_v1']);
        app(ResearchDistributionService::class)->distribute($version);
        app(ResearchDistributionService::class)->distribute($version);

        return [$client, $trial];
    }

    public function test_education_publication_queues_once_and_sends_approved_document_header(): void
    {
        $this->publication();
        $this->assertSame(1, ScheduledAction::count());
        Http::fake(['https://graph.facebook.com/v24.0/123/messages' => Http::response(['messages' => [['id' => 'wamid.pdf']]])]);
        $this->assertSame(1, app(AutomationWorkflowEngine::class)->processPendingActions());
        Http::assertSent(fn ($request) => $request['template']['components'][0]['parameters'][0]['document']['id'] === 'reviewed-pdf-id');
        $this->assertDatabaseHas('message_logs', ['status' => 'accepted', 'provider_message_id' => 'wamid.pdf', 'recipient_type' => 'client']);
    }

    public function test_trial_cancellation_or_new_consent_revocation_blocks_queued_content(): void
    {
        [$client,$trial] = $this->publication();
        app(ConsentRecorder::class)->record('client', $client->id, 'educational_content', false, 'test', 'Client withdrew education consent');
        $this->assertSame(0, app(AutomationWorkflowEngine::class)->processPendingActions());
        $this->assertDatabaseHas('message_logs', ['status' => 'consent_refused']);
        Http::assertNothingSent();
        $trial->update(['status' => 'cancelled']);
        ScheduledAction::query()->update(['status' => 'pending']);
        $this->assertSame(0, app(AutomationWorkflowEngine::class)->processPendingActions());
        Http::assertNothingSent();
    }

    public function test_research_call_directly_delivered_on_whatsapp_to_active_subscription_and_free_trial(): void
    {
        $this->travelTo(Carbon::parse('2026-11-16T05:00:00Z'));
        config(['services.whatsapp.automation_enabled' => true, 'services.whatsapp.access_token' => 'test', 'services.whatsapp.phone_number_id' => '123', 'services.whatsapp.graph_version' => 'v24.0']);
        Http::preventStrayRequests();

        $staff = $this->makeStaff('super_admin');

        // 1. Client with active paid subscription
        $user1 = $this->makeClient(['email' => 'subscriber@example.test']);
        $lead1 = Lead::forceCreate(['full_name' => 'Paid Subscriber', 'mobile' => '+919876500001', 'communication_state' => 'CONSENT_VERIFIED']);
        $client1 = Client::create(['user_id' => $user1->id, 'lead_id' => $lead1->id, 'client_code' => 'CL-PAID', 'full_name' => 'Paid Subscriber', 'mobile' => $lead1->mobile]);
        $client1->forceFill(['onboarding_status' => 'ACTIVE', 'kyc_status' => 'verified'])->save();

        $q = RiskQuestionnaire::firstOrCreate(['code' => 'suitability'], ['title' => 'Suitability']);
        $qv = RiskQuestionnaireVersion::firstOrCreate(['risk_questionnaire_id' => $q->id, 'version' => 1], [
            'methodology_version' => 'test-1.0',
            'bands' => [['key' => 'high', 'label' => 'High', 'min_score' => 0, 'max_score' => 100]],
        ]);
        $rp = new RiskProfile;
        $rp->forceFill([
            'client_id' => $client1->id,
            'risk_questionnaire_version_id' => $qv->id,
            'risk_category' => 'HIGH',
            'raw_score' => 80,
            'max_score' => 100,
            'methodology_version' => 'test-1.0',
            'status' => RiskProfile::FINALIZED,
            'answers_sha256' => str_repeat('a', 64),
            'finalized_at' => now(),
            'acknowledged_at' => now(),
        ])->save();

        $service = Service::firstOrCreate(['code' => 'fno-pro'], ['name' => 'F&O Pro Advisory', 'category' => 'research']);
        $plan = Plan::firstOrCreate(['code' => 'fno-pro-m'], ['service_id' => $service->id, 'name' => 'Monthly', 'billing_cycle' => 'monthly', 'duration_days' => 30]);
        $pv = new PlanVersion(['plan_id' => $plan->id, 'version' => 1, 'base_price_paise' => 1500000, 'tax_code' => 'gst_18']);
        $pv->forceFill(['status' => 'published', 'published_at' => now()])->save();

        $sub = new Subscription(['client_id' => $client1->id]);
        $sub->forceFill([
            'plan_version_id' => $pv->id,
            'starts_on' => now()->subDays(2)->toDateString(),
            'ends_on' => now()->addDays(28)->toDateString(),
            'status' => Subscription::ACTIVE,
        ])->save();

        // 2. Lead with active Free Trial (no client record yet)
        $trialLead = Lead::forceCreate(['full_name' => 'Trial Prospect', 'mobile' => '+919876500002', 'communication_state' => 'CONSENT_VERIFIED']);
        FreeTrial::create([
            'lead_id' => $trialLead->id,
            'client_id' => null,
            'trial_code' => 'DEMO-OPT',
            'trial_type' => 'options',
            'status' => 'active',
            'start_date' => today(),
            'end_date' => today()->addDays(2),
            'approved_by' => $staff->id,
            'approved_at' => now(),
        ]);

        // Default WhatsApp template for research
        MessageTemplate::create([
            'key' => 'research_report_ready',
            'name' => 'Research Report Ready',
            'channel' => 'whatsapp',
            'body' => 'Hello {{name}}, the research report {{report_title}} is available in your portal: {{portal_link}}.',
            'variables' => ['name', 'report_title', 'portal_link'],
            'status' => 'approved',
            'author_id' => $staff->id,
            'provider_template_name' => 'research_report_ready',
            'provider_status' => 'APPROVED',
            'provider_checked_at' => now(),
            'language_code' => 'en',
            'purpose' => 'research_communication',
        ]);

        // 3. Publish a research report with recommendation (Research Call)
        $report = ResearchReport::create(['report_code' => 'CALL-101', 'title' => 'NIFTY 24000 CE Breakout Call', 'category' => ResearchReport::CATEGORY_RECOMMENDATION, 'archive_status' => 'active']);
        $version = ResearchVersion::create([
            'research_report_id' => $report->id,
            'version' => 1,
            'author_employee_id' => $staff->employee->id,
            'title' => $report->title,
            'status' => ResearchVersion::STATUS_PUBLISHED,
            'published_at' => now(),
            'eligible_service_ids' => [$service->id],
            'eligible_trial_types' => ['options'],
        ]);

        ResearchRecommendation::create([
            'research_version_id' => $version->id,
            'instrument' => 'NIFTY 24000 CE',
            'exchange' => 'NSE',
            'segment' => 'EQUITY_OPTIONS',
            'direction' => 'BUY',
            'entry_low' => 120.0,
            'entry_high' => 125.0,
            'stop_loss' => 95.0,
            'targets' => [155.0, 180.0],
            'time_horizon' => 'Intraday',
            'risk_classification' => 'HIGH',
            'status' => 'ACTIVE',
        ]);

        // Distribute report
        $result = app(ResearchDistributionService::class)->distribute($version);
        $this->assertGreaterThanOrEqual(2, $result['distributed']);

        // Check that scheduled WhatsApp actions exist for both paid subscriber and trial prospect
        $this->assertDatabaseHas('scheduled_actions', [
            'lead_id' => $lead1->id,
            'action_type' => 'send_research_notification',
        ]);
        $this->assertDatabaseHas('scheduled_actions', [
            'lead_id' => $trialLead->id,
            'action_type' => 'send_research_notification',
        ]);

        // Process scheduled actions via WhatsApp dispatch
        Http::fake(['https://graph.facebook.com/v24.0/123/messages' => Http::response(['messages' => [['id' => 'wamid.call-alert']]])]);
        $processed = app(AutomationWorkflowEngine::class)->processPendingActions();

        $this->assertGreaterThanOrEqual(2, $processed);
        $this->assertDatabaseHas('message_logs', [
            'recipient_phone' => $lead1->mobile,
            'status' => 'accepted',
        ]);
        $this->assertDatabaseHas('message_logs', [
            'recipient_phone' => $trialLead->mobile,
            'status' => 'accepted',
        ]);
    }
}
