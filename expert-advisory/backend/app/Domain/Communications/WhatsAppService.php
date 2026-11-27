<?php

namespace App\Domain\Communications;

use App\Domain\Compliance\ConsentRecorder;
use App\Domain\Crm\PhoneNormalizer;
use App\Models\AiConversation;
use App\Models\AiConversationMessage;
use App\Models\Client;
use App\Models\ConsentRecord;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\SuppressionRecord;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class WhatsAppService
{
    public function sendText(string $to, string $text, ?Lead $lead = null, ?AiConversation $conversation = null): array
    {
        $phone = PhoneNormalizer::toE164($to);
        if (! $lead || ! $phone || $phone !== PhoneNormalizer::toE164($lead->mobile) || ! $this->isInsideCustomerServiceWindow($lead)) {
            return $this->refused('window_expired', 'A verified inbound customer-service window is required.');
        }
        if ($this->blocked($lead, $phone) || mb_strlen($text) > 4096 || trim($text) === '') {
            return $this->refused('suppressed', 'Recipient is suppressed or message is invalid.');
        }
        $result = $this->dispatch(['messaging_product' => 'whatsapp', 'to' => ltrim($phone, '+'), 'type' => 'text', 'text' => ['preview_url' => false, 'body' => $text]]);
        if ($conversation) {
            AiConversationMessage::create([
                'conversation_id' => $conversation->id, 'lead_id' => $lead->id, 'direction' => 'outbound', 'sender_type' => 'ai_assistant',
                'message_text' => $text, 'provider_message_id' => $result['provider_message_id'] ?? null,
                'delivery_status' => $result['status'], 'error_message' => $result['error'] ?? null,
                'sent_at' => $result['success'] ? now() : null,
            ]);
            $conversation->increment('total_messages');
            $conversation->update(['last_activity_at' => now()]);
        }

        return $result;
    }

    /**
     * Send interactive quick-reply buttons (up to 3 buttons) inside the 24h customer-service window.
     * Falls back to plain text if Meta rejects the interactive payload.
     *
     * @param  array<int, array{id: string, title: string}>  $buttons
     */
    public function sendInteractiveButtons(
        string $to,
        string $bodyText,
        array $buttons,
        ?Lead $lead = null,
        ?AiConversation $conversation = null,
        ?string $footerText = null
    ): array {
        $phone = PhoneNormalizer::toE164($to);
        if (! $lead || ! $phone || $phone !== PhoneNormalizer::toE164($lead->mobile) || ! $this->isInsideCustomerServiceWindow($lead)) {
            return $this->refused('window_expired', 'A verified inbound customer-service window is required.');
        }
        if ($this->blocked($lead, $phone) || trim($bodyText) === '' || empty($buttons)) {
            return $this->refused('suppressed', 'Recipient is suppressed or interactive payload is invalid.');
        }

        $formattedButtons = array_map(fn (array $btn) => [
            'type' => 'reply',
            'reply' => [
                'id' => mb_substr((string) $btn['id'], 0, 256),
                'title' => mb_substr((string) $btn['title'], 0, 20),
            ],
        ], array_slice($buttons, 0, 3));

        $interactive = [
            'type' => 'button',
            'body' => ['text' => mb_substr($bodyText, 0, 1024)],
            'action' => ['buttons' => $formattedButtons],
        ];
        if ($footerText) {
            $interactive['footer'] = ['text' => mb_substr($footerText, 0, 60)];
        }

        $result = $this->dispatch([
            'messaging_product' => 'whatsapp',
            'to' => ltrim($phone, '+'),
            'type' => 'interactive',
            'interactive' => $interactive,
        ]);

        if (! $result['success']) {
            return $this->sendText($to, $bodyText, $lead, $conversation);
        }

        if ($conversation) {
            AiConversationMessage::create([
                'conversation_id' => $conversation->id, 'lead_id' => $lead->id, 'direction' => 'outbound', 'sender_type' => 'ai_assistant',
                'message_text' => $bodyText, 'provider_message_id' => $result['provider_message_id'] ?? null,
                'delivery_status' => $result['status'], 'error_message' => $result['error'] ?? null,
                'sent_at' => now(),
            ]);
            $conversation->increment('total_messages');
            $conversation->update(['last_activity_at' => now()]);
        }

        return $result;
    }

    /**
     * Send interactive list menu (up to 10 rows) inside the 24h customer-service window.
     * Falls back to plain text if Meta rejects the interactive payload.
     *
     * @param  array<int, array{id: string, title: string, description?: string}>  $rows
     */
    public function sendInteractiveList(
        string $to,
        string $bodyText,
        string $buttonLabel,
        array $rows,
        ?Lead $lead = null,
        ?AiConversation $conversation = null,
        ?string $headerText = null,
        ?string $footerText = null,
        ?string $fallbackText = null
    ): array {
        $phone = PhoneNormalizer::toE164($to);
        if (! $lead || ! $phone || $phone !== PhoneNormalizer::toE164($lead->mobile) || ! $this->isInsideCustomerServiceWindow($lead)) {
            return $this->refused('window_expired', 'A verified inbound customer-service window is required.');
        }
        if ($this->blocked($lead, $phone) || trim($bodyText) === '' || empty($rows)) {
            return $this->refused('suppressed', 'Recipient is suppressed or interactive payload is invalid.');
        }

        $formattedRows = array_map(fn (array $row) => array_filter([
            'id' => mb_substr((string) $row['id'], 0, 200),
            'title' => mb_substr((string) $row['title'], 0, 24),
            'description' => isset($row['description']) ? mb_substr((string) $row['description'], 0, 72) : null,
        ], fn ($v) => $v !== null), array_slice($rows, 0, 10));

        $interactive = [
            'type' => 'list',
            'body' => ['text' => mb_substr($bodyText, 0, 1024)],
            'action' => [
                'button' => mb_substr($buttonLabel, 0, 20),
                'sections' => [[
                    'title' => 'Customer Services',
                    'rows' => $formattedRows,
                ]],
            ],
        ];
        if ($headerText) {
            $interactive['header'] = ['type' => 'text', 'text' => mb_substr($headerText, 0, 60)];
        }
        if ($footerText) {
            $interactive['footer'] = ['text' => mb_substr($footerText, 0, 60)];
        }

        $result = $this->dispatch([
            'messaging_product' => 'whatsapp',
            'to' => ltrim($phone, '+'),
            'type' => 'interactive',
            'interactive' => $interactive,
        ]);

        if (! $result['success']) {
            return $this->sendText($to, $fallbackText ?: $bodyText, $lead, $conversation);
        }

        if ($conversation) {
            AiConversationMessage::create([
                'conversation_id' => $conversation->id, 'lead_id' => $lead->id, 'direction' => 'outbound', 'sender_type' => 'ai_assistant',
                'message_text' => $fallbackText ?: $bodyText, 'provider_message_id' => $result['provider_message_id'] ?? null,
                'delivery_status' => $result['status'], 'error_message' => $result['error'] ?? null,
                'sent_at' => now(),
            ]);
            $conversation->increment('total_messages');
            $conversation->update(['last_activity_at' => now()]);
        }

        return $result;
    }

    public function sendTemplate(string $to, string $templateName, array $parameters = [], ?Lead $lead = null, string $languageCode = 'en'): array
    {
        if (! $lead || PhoneNormalizer::toE164($to) !== PhoneNormalizer::toE164($lead->mobile)) {
            return $this->refused('recipient_required', 'A matching CRM recipient is required.');
        }

        $aliasMap = [
            'esc_trial_activation_v1' => 'free_trial_activation',
            'esc_trial_day1_review_v1' => 'trial_day1_review',
            'expert_stocks_intro_v1' => 'adv_lead_welcome',
            'esc_appointment_reminder_v1' => 'appointment_confirmation',
        ];
        $preferredLang = $lead->preferred_language ?: $languageCode;

        $findTemplate = function (string $name) use ($preferredLang): ?MessageTemplate {
            $matches = MessageTemplate::query()
                ->where('channel', 'whatsapp')
                ->where(fn ($q) => $q->where('key', $name)->orWhere('provider_template_name', $name))
                ->get();

            return $matches->firstWhere('language_code', $preferredLang)
                ?? $matches->firstWhere('language_code', 'en')
                ?? $matches->first();
        };

        $template = $findTemplate($templateName);
        if (! $template && isset($aliasMap[$templateName])) {
            $template = $findTemplate($aliasMap[$templateName]);
        }

        if ($template && $template->key === 'free_trial_activation') {
            $name = $parameters[0] ?? $lead->full_name;
            $expiry = $parameters[1] ?? (count($parameters) > 3 ? $parameters[3] : now()->addDays(7)->toDateString());
            $portal = $parameters[2] ?? (count($parameters) > 4 ? $parameters[4] : rtrim(config('platform.frontend_url'), '/').'/portal');
            $parameters = [$name, $expiry, $portal];
        } elseif ($template && $template->key === 'trial_day1_review') {
            $name = $parameters[0] ?? $lead->full_name;
            $support = $parameters[1] ?? rtrim(config('platform.frontend_url'), '/').'/portal';
            $parameters = [$name, $support];
        }

        $result = $template ? $this->sendForRecipient($template, 'lead', $lead->id, $parameters) : $this->refused('template_unapproved', 'Approved template mapping not found.');
        MessageLog::create([
            'channel' => 'whatsapp', 'recipient_type' => 'lead', 'recipient_id' => $lead->id, 'recipient_phone' => $lead->mobile,
            'template_id' => $template?->id, 'rendered_subject' => 'Template: '.$templateName, 'rendered_body' => json_encode($parameters),
            'consent_verified' => app(ConsentRecorder::class)->hasConsent('lead', $lead->id, 'whatsapp'),
            'status' => $result['status'], 'provider_message_id' => $result['provider_message_id'] ?? null,
            'sent_at' => $result['success'] ? now() : null, 'error_message' => $result['error'] ?? null,
        ]);

        return $result;
    }

    public function sendForRecipient(MessageTemplate $template, string $recipientType, int $recipientId, array $parameters): array
    {
        $recipient = match ($recipientType) {
            'lead' => Lead::find($recipientId), 'client' => Client::find($recipientId), default => null
        };
        $phone = $recipient ? PhoneNormalizer::toE164($recipient->mobile) : null;
        if (! $recipient || ! $phone || $this->blocked($recipient, $phone)) {
            return $this->refused('suppressed', 'Recipient is missing, invalid or suppressed.');
        }
        $consents = app(ConsentRecorder::class);
        $purpose = in_array($template->purpose, ['educational_content', 'marketing', 'research_communication'], true)
            ? $template->purpose
            : 'whatsapp';
        $latestConsent = ConsentRecord::query()
            ->where('subject_type', $recipientType)
            ->where('subject_id', $recipientId)
            ->whereIn('purpose', [$purpose, 'whatsapp'])
            ->latest('id')
            ->first();
        if (! $latestConsent || ! $latestConsent->granted) {
            return $this->refused('consent_refused', 'Explicit WhatsApp consent is required before sending.');
        }
        if (! $template->isApproved() || ! $template->provider_template_name) {
            return $this->refused('template_unapproved', 'Approved template mapping not found or unapproved.');
        }
        if (count($parameters) !== count($template->variables ?? []) || collect($parameters)->contains(fn ($p) => ! is_scalar($p) || mb_strlen((string) $p) > 1024)) {
            return $this->refused('invalid_parameters', 'Template variables do not match the approved mapping.');
        }
        if ($this->isQuietHoursNow()) {
            return $this->refused('quiet_hours_deferred', 'Outside configured outreach hours.');
        }
        $components = $parameters ? [['type' => 'body', 'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], array_values($parameters))]] : [];
        if (in_array($template->provider_header_format, ['DOCUMENT', 'IMAGE'], true)) {
            if (! $template->provider_media_id) {
                return $this->refused('media_required', 'Approved media is required for this template.');
            }
            $type = strtolower($template->provider_header_format);
            array_unshift($components, ['type' => 'header', 'parameters' => [['type' => $type, $type => ['id' => $template->provider_media_id]]]]);
        }

        return $this->dispatch(['messaging_product' => 'whatsapp', 'to' => ltrim($phone, '+'), 'type' => 'template', 'template' => [
            'name' => $template->provider_template_name, 'language' => ['code' => $template->language_code], 'components' => $components,
        ]]);
    }

    private function blocked(Lead|Client $recipient, string $phone): bool
    {
        return SuppressionRecord::isSuppressed($phone, $recipient->email, 'whatsapp')
            || ($recipient instanceof Lead && in_array($recipient->communication_state, ['OPTED_OUT', 'DO_NOT_CONTACT', 'CHANNEL_RESTRICTED'], true));
    }

    private function dispatch(array $payload): array
    {
        $token = config('services.whatsapp.access_token');
        $phoneId = config('services.whatsapp.phone_number_id');
        $version = config('services.whatsapp.graph_version');
        if (! $token || ! $phoneId || ! preg_match('/^v[0-9]+\.0$/', (string) $version) || ! ctype_digit((string) $phoneId)) {
            return $this->refused('provider_not_configured', 'WhatsApp provider is not configured.');
        }
        try {
            $response = Http::withToken($token)->connectTimeout(5)->timeout(20)->post("https://graph.facebook.com/{$version}/{$phoneId}/messages", $payload);
        } catch (ConnectionException) {
            return $this->refused('review_required', 'Provider outcome is unknown. Reconcile before retrying.');
        }
        $id = $response->json('messages.0.id');
        if ($response->successful() && is_string($id) && $id !== '') {
            return ['success' => true, 'status' => 'accepted', 'provider_message_id' => $id, 'error' => null];
        }
        if ($response->status() === 429) {
            return [...$this->refused('rate_limited', 'Provider rate limit reached.'), 'retry_after' => max(1, min(3600, (int) $response->header('Retry-After', 60)))];
        }

        return $this->refused($response->serverError() || $response->successful() ? 'review_required' : 'failed', 'Provider did not acknowledge this message.');
    }

    private function refused(string $status, string $error): array
    {
        return ['success' => false, 'status' => $status, 'provider_message_id' => null, 'error' => $error];
    }

    public function isInsideCustomerServiceWindow(Lead $lead): bool
    {
        $received = $lead->last_whatsapp_received_at;

        return $received && $received->lte(now()) && $received->gt(now()->subHours(24));
    }

    public function isQuietHoursNow(): bool
    {
        $hour = (int) Carbon::now('Asia/Kolkata')->format('G');

        return $hour < (int) config('services.whatsapp.outreach_start_hour', 9) || $hour >= (int) config('services.whatsapp.outreach_end_hour', 20);
    }

    public function normalizePhone(string $raw): string
    {
        return PhoneNormalizer::toE164($raw) ?? '';
    }
}
