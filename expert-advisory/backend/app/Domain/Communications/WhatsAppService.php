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
            $candidates = array_values(array_unique([
                $name,
                "{$name}_{$preferredLang}",
                "{$name}_en",
            ]));

            $matches = MessageTemplate::query()
                ->where('channel', 'whatsapp')
                ->where(fn ($q) => $q->whereIn('key', $candidates)->orWhereIn('provider_template_name', $candidates))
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

        $result = $this->dispatch(['messaging_product' => 'whatsapp', 'to' => ltrim($phone, '+'), 'type' => 'template', 'template' => [
            'name' => $template->provider_template_name, 'language' => ['code' => $template->language_code], 'components' => $components,
        ]]);

        if (($result['status'] ?? null) === 'invalid_number' && $recipient instanceof Lead) {
            $recipient->update(['communication_state' => 'INVALID_NUMBER']);
            \App\Models\LeadActivity::create([
                'lead_id' => $recipient->id,
                'type' => 'note',
                'actor_user_id' => null,
                'summary' => 'Auto-tagged INVALID_NUMBER: '.($result['error'] ?? 'WhatsApp rejected number'),
                'occurred_at' => now(),
            ]);
        }

        return $result;
    }

    private function blocked(Lead|Client $recipient, string $phone): bool
    {
        return SuppressionRecord::isSuppressed($phone, $recipient->email, 'whatsapp')
            || ($recipient instanceof Lead && in_array($recipient->communication_state, ['OPTED_OUT', 'DO_NOT_CONTACT', 'CHANNEL_RESTRICTED', 'INVALID_NUMBER'], true));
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
        $errCode = (int) ($response->json('error.code') ?? 0);
        $errMsg = (string) ($response->json('error.message') ?? '');
        if ($response->status() === 400 && (in_array($errCode, [131026, 131030, 100], true) || stripos($errMsg, 'not a whatsapp') !== false || stripos($errMsg, 'invalid') !== false)) {
            return $this->refused('invalid_number', $errMsg !== '' ? $errMsg : 'Invalid or unregistered WhatsApp number.');
        }

        return $this->refused($response->serverError() || $response->successful() ? 'review_required' : 'failed', 'Provider did not acknowledge this message.');
    }

    public function evolutionEnabled(): bool
    {
        return (bool) config('services.whatsapp.evolution.enabled', false)
            && ! empty(config('services.whatsapp.evolution.base_url'))
            && ! empty(config('services.whatsapp.evolution.api_key'))
            && ! empty(config('services.whatsapp.evolution.instance'));
    }

    /**
     * Send free-text reply via connected Evolution API instance (e.g. shreesvarn or desk_2).
     * Still strictly enforces CRM Suppression/DND & opt-out safeguards.
     */
    public function sendViaEvolution(string $to, string $text, ?Lead $lead = null, ?AiConversation $conversation = null, ?string $instanceName = null): array
    {
        $phone = PhoneNormalizer::toE164($to);
        if (! $lead || ! $phone || $phone !== PhoneNormalizer::toE164($lead->mobile)) {
            return $this->refused('recipient_required', 'A matching CRM recipient is required.');
        }
        if ($this->blocked($lead, $phone) || mb_strlen($text) > 4096 || trim($text) === '') {
            return $this->refused('suppressed', 'Recipient is suppressed or message is invalid.');
        }
        return $this->dispatchEvolutionText($phone, $text, $instanceName);
    }

    private function dispatchEvolutionText(string $phone, string $text, ?string $instanceName = null): array
    {
        if (! $this->evolutionEnabled()) {
            return $this->refused('provider_not_configured', 'Evolution API transport is not configured.');
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');
        $instance = trim((string) ($instanceName ?: config('services.whatsapp.evolution.instance')));
        $number = ltrim($phone, '+');

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->connectTimeout(5)->timeout(15)->post("{$baseUrl}/message/sendText/{$instance}", [
                'number' => $number,
                'text' => $text,
            ]);
        } catch (ConnectionException) {
            return $this->refused('review_required', 'Evolution API connection timed out. Verify before retrying.');
        }

        $id = $response->json('key.id') ?? $response->json('message.key.id');
        if ($response->successful()) {
            return [
                'success' => true,
                'status' => 'sent',
                'provider_message_id' => is_string($id) && $id !== '' ? $id : 'evo_'.now()->timestamp,
                'error' => null,
            ];
        }

        return $this->refused('failed', 'Evolution API rejected send: '.$response->status());
    }

    /**
     * Send document or image via connected Evolution API instance (supports base64 bytes or https URL).
     */
    public function sendMediaViaEvolution(
        string $to,
        string $mediaType,
        string $mediaBase64OrUrl,
        string $fileName,
        string $mimeType,
        ?string $caption,
        Lead $lead,
        ?string $instanceName = null
    ): array {
        $phone = PhoneNormalizer::toE164($to);
        if (! $phone || $phone !== PhoneNormalizer::toE164($lead->mobile)) {
            return $this->refused('recipient_required', 'A matching CRM recipient is required.');
        }
        if ($this->blocked($lead, $phone)) {
            return $this->refused('suppressed', 'Recipient is suppressed.');
        }
        if (! $this->evolutionEnabled()) {
            return $this->refused('provider_not_configured', 'Evolution API transport is not configured.');
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');
        $instance = trim((string) ($instanceName ?: config('services.whatsapp.evolution.instance')));

        try {
            $response = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->connectTimeout(5)->timeout(25)->post("{$baseUrl}/message/sendMedia/{$instance}", [
                'number' => ltrim($phone, '+'),
                'mediatype' => $mediaType, // 'document' | 'image' | 'video' | 'audio'
                'mimetype' => $mimeType,
                'caption' => mb_substr((string) ($caption ?? ''), 0, 1024),
                'media' => $mediaBase64OrUrl,
                'fileName' => $fileName,
            ]);
        } catch (ConnectionException) {
            return $this->refused('review_required', 'Evolution media upload timed out.');
        }

        $id = $response->json('key.id') ?? $response->json('message.key.id');
        if ($response->successful()) {
            return [
                'success' => true,
                'status' => 'sent',
                'provider_message_id' => is_string($id) && $id !== '' ? $id : 'evo_media_'.now()->timestamp,
                'error' => null,
            ];
        }

        return $this->refused('failed', 'Evolution API rejected media send: '.$response->status());
    }

    /**
     * Send document or image via Meta Cloud API inside the 24h customer-service window.
     */
    public function sendMediaViaMeta(
        string $to,
        string $mediaType,
        string $bytes,
        string $fileName,
        string $mimeType,
        ?string $caption,
        Lead $lead
    ): array {
        $phone = PhoneNormalizer::toE164($to);
        if (! $phone || $phone !== PhoneNormalizer::toE164($lead->mobile) || ! $this->isInsideCustomerServiceWindow($lead)) {
            return $this->refused('window_expired', 'A verified 24h inbound window is required for Meta free-form media.');
        }
        if ($this->blocked($lead, $phone)) {
            return $this->refused('suppressed', 'Recipient is suppressed.');
        }

        $token = config('services.whatsapp.access_token');
        $phoneId = config('services.whatsapp.phone_number_id');
        $version = config('services.whatsapp.graph_version', 'v21.0');
        if (! $token || ! $phoneId) {
            return $this->refused('provider_not_configured', 'WhatsApp provider is not configured.');
        }

        try {
            $upload = Http::withToken($token)
                ->attach('file', $bytes, $fileName, ['Content-Type' => $mimeType])
                ->timeout(25)
                ->post("https://graph.facebook.com/{$version}/{$phoneId}/media", [
                    'messaging_product' => 'whatsapp',
                ]);
        } catch (ConnectionException) {
            return $this->refused('review_required', 'Meta media upload timed out.');
        }

        $mediaId = $upload->json('id');
        if (! $upload->successful() || ! is_string($mediaId) || $mediaId === '') {
            return $this->refused('failed', 'Meta media upload failed: '.$upload->status());
        }

        $mediaPayload = array_filter([
            'id' => $mediaId,
            'caption' => $caption ? mb_substr($caption, 0, 1024) : null,
            'filename' => $mediaType === 'document' ? $fileName : null,
        ], fn ($v) => $v !== null);

        return $this->dispatch([
            'messaging_product' => 'whatsapp',
            'to' => ltrim($phone, '+'),
            'type' => $mediaType,
            $mediaType => $mediaPayload,
        ]);
    }

    /**
     * Fetch recent 1-on-1 message history for a normalized E.164 phone from Evolution API.
     *
     * @return array<int, array{id: string, from_me: bool, body: string, timestamp: int}>
     */
    public function fetchEvolutionMessagesForPhone(string $phoneE164, int $limit = 40, ?string $instanceName = null): array
    {
        if (! $this->evolutionEnabled()) {
            return [];
        }

        $digits = preg_replace('/\D/', '', $phoneE164);
        if (strlen($digits) < 8) {
            return [];
        }
        $last10 = substr($digits, -10);

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');
        $instance = trim((string) ($instanceName ?: config('services.whatsapp.evolution.instance')));

        try {
            $res = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(8)->post("{$baseUrl}/chat/findMessages/{$instance}", [
                'where' => [
                    'key' => ['remoteJid' => $digits.'@s.whatsapp.net'],
                ],
                'limit' => $limit,
            ]);

            $records = $res->json('messages.records') ?? [];
            if (empty($records)) {
                $fallback = Http::withHeaders([
                    'apikey' => $apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout(8)->post("{$baseUrl}/chat/findMessages/{$instance}", [
                    'limit' => 200,
                ]);
                $records = array_values(array_filter(
                    $fallback->json('messages.records') ?? [],
                    function (array $rec) use ($last10): bool {
                        $jid = (string) ($rec['key']['remoteJid'] ?? '');
                        $alt = (string) ($rec['key']['remoteJidAlt'] ?? '');

                        return ! str_ends_with($jid, '@g.us') && (str_contains($jid, $last10) || str_contains($alt, $last10));
                    }
                ));
            }

            $normalized = [];
            foreach ($records as $rec) {
                $id = (string) ($rec['key']['id'] ?? '');
                $msg = $rec['message'] ?? [];
                $body = (string) (
                    $msg['conversation']
                    ?? $msg['extendedTextMessage']['text']
                    ?? $msg['imageMessage']['caption']
                    ?? $msg['documentMessage']['caption']
                    ?? ''
                );
                if ($id === '' || trim($body) === '') {
                    continue;
                }
                $normalized[] = [
                    'id' => $id,
                    'from_me' => (bool) ($rec['key']['fromMe'] ?? false),
                    'body' => trim($body),
                    'timestamp' => (int) ($rec['messageTimestamp'] ?? time()),
                ];
            }

            usort($normalized, fn (array $a, array $b) => $a['timestamp'] <=> $b['timestamp']);

            return array_slice($normalized, -$limit);
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Discover latest 1-on-1 chats from the connected Evolution API instance (+91 95896 15649).
     *
     * @return array<int, array{phone_e164: string, name: string, last_message: string, updated_at: string|null}>
     */
    public function discoverEvolutionChats(int $limit = 35, ?string $instanceName = null): array
    {
        if (! $this->evolutionEnabled()) {
            return [];
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');
        $instance = trim((string) ($instanceName ?: config('services.whatsapp.evolution.instance')));

        try {
            $res = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(10)->post("{$baseUrl}/chat/findChats/{$instance}", (object) []);

            if (! $res->successful()) {
                return [];
            }

            $raw = $res->json();
            if (! is_array($raw)) {
                return [];
            }

            $chats = [];
            $seen = [];
            foreach ($raw as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $jid = (string) ($item['remoteJid'] ?? '');
                if ($jid === '' || str_ends_with($jid, '@g.us') || str_contains($jid, 'broadcast') || str_contains($jid, 'newsletter')) {
                    continue;
                }

                // Resolve @lid addresses using lastMessage.key.remoteJidAlt when available
                $candidateJid = str_ends_with($jid, '@lid')
                    ? (string) ($item['lastMessage']['key']['remoteJidAlt'] ?? '')
                    : $jid;
                $digits = preg_replace('/\D/', '', explode('@', $candidateJid)[0] ?? '');
                $e164 = PhoneNormalizer::toE164($digits);
                if (! $e164 || isset($seen[$e164])) {
                    continue;
                }
                $seen[$e164] = true;

                $msgObj = $item['lastMessage']['message'] ?? [];
                $lastBody = (string) (
                    $msgObj['conversation']
                    ?? $msgObj['extendedTextMessage']['text']
                    ?? $msgObj['imageMessage']['caption']
                    ?? $msgObj['documentMessage']['caption']
                    ?? '[Media/Message]'
                );

                $pushName = trim((string) ($item['pushName'] ?? ($item['lastMessage']['pushName'] ?? '')));
                if ($pushName === '' || strcasecmp($pushName, 'Você') === 0) {
                    $pushName = 'WhatsApp '.substr($e164, -4);
                }

                $chats[] = [
                    'phone_e164' => $e164,
                    'name' => mb_substr($pushName, 0, 80),
                    'last_message' => mb_substr(trim($lastBody), 0, 120),
                    'updated_at' => $item['updatedAt'] ?? null,
                ];

                if (count($chats) >= $limit) {
                    break;
                }
            }

            return $chats;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Fetch all configured instances & connection statuses from Evolution API (`GET /instance/fetchInstances`).
     *
     * @return array<int, array{name: string, status: string, phone_e164: string|null, profile_name: string|null}>
     */
    public function fetchEvolutionInstances(): array
    {
        if (! $this->evolutionEnabled()) {
            return [];
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');

        try {
            $res = Http::withHeaders(['apikey' => $apiKey])
                ->timeout(8)
                ->get("{$baseUrl}/instance/fetchInstances");
            if (! $res->successful() || ! is_array($res->json())) {
                return [];
            }

            $list = [];
            foreach ($res->json() as $row) {
                $name = (string) ($row['name'] ?? $row['instance']['instanceName'] ?? '');
                if ($name === '') {
                    continue;
                }
                $ownerJid = (string) ($row['ownerJid'] ?? $row['instance']['owner'] ?? '');
                $digits = preg_replace('/\D/', '', explode('@', $ownerJid)[0] ?? '');
                $e164 = $digits !== '' ? PhoneNormalizer::toE164($digits) : null;

                $list[] = [
                    'name' => $name,
                    'status' => strtolower((string) ($row['connectionStatus'] ?? $row['instance']['status'] ?? 'disconnected')),
                    'phone_e164' => $e164,
                    'profile_name' => $row['profileName'] ?? null,
                ];
            }

            return $list;
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Create a new WhatsApp-Baileys instance on Evolution API with CRM webhook + QR code output.
     *
     * @return array{success: bool, qrcode?: string|null, pairingCode?: string|null, status?: string, error?: string}
     */
    public function createEvolutionInstance(string $instanceName, string $webhookUrl): array
    {
        if (! $this->evolutionEnabled()) {
            return ['success' => false, 'error' => 'Evolution API is not configured.'];
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');

        try {
            $res = Http::withHeaders([
                'apikey' => $apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(15)->post("{$baseUrl}/instance/create", [
                'instanceName' => $instanceName,
                'integration' => 'WHATSAPP-BAILEYS',
                'qrcode' => true,
                'syncFullHistory' => false,
                'rejectCall' => false,
                'groupsIgnore' => true,
                'webhook' => [
                    'url' => $webhookUrl,
                    'byEvents' => false,
                    'base64' => false,
                    'headers' => [
                        'apikey' => $apiKey,
                    ],
                    'events' => [
                        'MESSAGES_UPSERT',
                        'MESSAGES_UPDATE',
                        'CONNECTION_UPDATE',
                    ],
                ],
            ]);

            if (! $res->successful()) {
                return ['success' => false, 'error' => 'Evolution create failed (HTTP '.$res->status().'): '.$res->body()];
            }

            return [
                'success' => true,
                'qrcode' => $res->json('qrcode.base64') ?? $res->json('base64'),
                'pairingCode' => $res->json('qrcode.pairingCode') ?? $res->json('pairingCode'),
                'status' => strtolower((string) ($res->json('instance.status') ?? 'connecting')),
            ];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Fetch live connection state and fresh QR code / pairing code for an Evolution instance.
     *
     * @return array{connected: bool, state: string, qrcode: string|null, pairingCode: string|null, phone_e164: string|null}
     */
    public function getEvolutionQrCode(string $instanceName): array
    {
        if (! $this->evolutionEnabled()) {
            return ['connected' => false, 'state' => 'unconfigured', 'qrcode' => null, 'pairingCode' => null, 'phone_e164' => null];
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');

        try {
            $stateRes = Http::withHeaders(['apikey' => $apiKey])
                ->timeout(6)
                ->get("{$baseUrl}/instance/connectionState/{$instanceName}");
            $state = strtolower((string) ($stateRes->json('instance.state') ?? $stateRes->json('state') ?? 'close'));

            if ($state === 'open') {
                $instances = collect($this->fetchEvolutionInstances())->keyBy('name');
                $info = $instances->get($instanceName);

                return [
                    'connected' => true,
                    'state' => 'open',
                    'qrcode' => null,
                    'pairingCode' => null,
                    'phone_e164' => $info['phone_e164'] ?? null,
                ];
            }

            $qrRes = Http::withHeaders(['apikey' => $apiKey])
                ->timeout(12)
                ->get("{$baseUrl}/instance/connect/{$instanceName}");

            return [
                'connected' => false,
                'state' => $state ?: 'connecting',
                'qrcode' => $qrRes->json('base64') ?? $qrRes->json('qrcode.base64'),
                'pairingCode' => $qrRes->json('pairingCode') ?? $qrRes->json('qrcode.pairingCode'),
                'phone_e164' => null,
            ];
        } catch (\Throwable) {
            return ['connected' => false, 'state' => 'error', 'qrcode' => null, 'pairingCode' => null, 'phone_e164' => null];
        }
    }

    public function disconnectEvolutionInstance(string $instanceName, bool $delete = false): bool
    {
        if (! $this->evolutionEnabled() || $instanceName === '') {
            return false;
        }

        $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
        $apiKey = (string) config('services.whatsapp.evolution.api_key');

        try {
            Http::withHeaders(['apikey' => $apiKey])->timeout(8)->delete("{$baseUrl}/instance/logout/{$instanceName}");
            if ($delete) {
                Http::withHeaders(['apikey' => $apiKey])->timeout(8)->delete("{$baseUrl}/instance/delete/{$instanceName}");
            }

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Live health summary for Meta Cloud API and Evolution API.
     *
     * @return array<string, mixed>
     */
    public function healthStatus(): array
    {
        $meta = ['configured' => false, 'connected' => false, 'phone' => null, 'verified_name' => null, 'quality' => null];
        $token = config('services.whatsapp.access_token');
        $phoneId = config('services.whatsapp.phone_number_id');
        $version = config('services.whatsapp.graph_version', 'v21.0');
        if ($token && $phoneId && ! app()->runningUnitTests()) {
            $meta['configured'] = true;
            try {
                $res = Http::withToken($token)->timeout(5)->get("https://graph.facebook.com/{$version}/{$phoneId}", [
                    'fields' => 'display_phone_number,verified_name,quality_rating',
                ]);
                if ($res->successful()) {
                    $meta['connected'] = true;
                    $meta['phone'] = $res->json('display_phone_number');
                    $meta['verified_name'] = $res->json('verified_name');
                    $meta['quality'] = $res->json('quality_rating');
                }
            } catch (\Throwable) {
            }
        }

        $evo = ['configured' => $this->evolutionEnabled(), 'connected' => false, 'instance' => config('services.whatsapp.evolution.instance'), 'owner' => null];
        if ($evo['configured'] && ! app()->runningUnitTests()) {
            try {
                $baseUrl = rtrim((string) config('services.whatsapp.evolution.base_url'), '/');
                $apiKey = (string) config('services.whatsapp.evolution.api_key');
                $instance = (string) config('services.whatsapp.evolution.instance');
                $res = Http::withHeaders(['apikey' => $apiKey])->timeout(4)->get("{$baseUrl}/instance/connectionState/{$instance}");
                if ($res->successful()) {
                    $state = strtolower((string) ($res->json('instance.state') ?? $res->json('state') ?? ''));
                    $evo['connected'] = $state === 'open';
                    $evo['state'] = $state ?: 'unknown';
                }
            } catch (\Throwable) {
            }
        }

        return ['meta' => $meta, 'evolution' => $evo];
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
