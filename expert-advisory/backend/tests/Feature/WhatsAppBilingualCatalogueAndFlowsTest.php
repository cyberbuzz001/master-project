<?php

namespace Tests\Feature;

use App\Domain\Ai\AiWhatsAppSalesAssistant;
use App\Domain\Communications\WhatsAppService;
use App\Domain\Compliance\ConsentRecorder;
use App\Models\Client;
use App\Models\Lead;
use App\Models\MessageLog;
use App\Models\MessageTemplate;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\WhatsAppTemplateCatalogueSeeder;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppBilingualCatalogueAndFlowsTest extends TestCase
{
    public function test_bilingual_catalogue_seeds_english_and_hindi_drafts_without_false_approval(): void
    {
        $this->seed(WhatsAppTemplateCatalogueSeeder::class);

        $this->assertDatabaseHas('message_templates', [
            'key' => 'adv_lead_welcome_en',
            'language_code' => 'en',
            'status' => 'draft',
            'provider_status' => null,
        ]);
        $this->assertDatabaseHas('message_templates', [
            'key' => 'adv_lead_welcome_hi',
            'language_code' => 'hi',
            'status' => 'draft',
            'provider_status' => null,
        ]);

        $en = MessageTemplate::where('key', 'adv_lead_welcome_en')->firstOrFail();
        $this->assertStringContainsString('Market investments involve risk. No assured returns.', $en->body);
        $this->assertSame(22, MessageTemplate::where('channel', 'whatsapp')->count());
    }

    public function test_missing_consent_blocks_template_dispatch_even_for_approved_template(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27T06:00:00Z'));
        config([
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.phone_number_id' => '123',
            'services.whatsapp.graph_version' => 'v24.0',
        ]);
        Http::preventStrayRequests();

        $lead = Lead::create([
            'full_name' => 'Imported Contact',
            'mobile' => '+919876500001',
            'status' => 'NEW',
            'communication_state' => 'CONSENT_PENDING',
        ]);

        MessageTemplate::create([
            'author_id' => User::factory()->create()->id,
            'key' => 'adv_lead_welcome',
            'name' => 'Intro',
            'channel' => 'whatsapp',
            'body' => 'Hello {{staff_name}}',
            'variables' => ['staff_name'],
            'status' => 'approved',
            'provider_template_name' => 'expert_stocks_intro_en',
            'provider_status' => 'APPROVED',
            'provider_checked_at' => now(),
            'language_code' => 'en',
        ]);

        $result = app(WhatsAppService::class)->sendTemplate($lead->mobile, 'adv_lead_welcome', ['Aarav'], $lead);

        $this->assertFalse($result['success']);
        $this->assertSame('consent_refused', $result['status']);
        Http::assertNothingSent();
    }

    public function test_consented_hindi_lead_receives_hindi_template_variant(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27T06:00:00Z'));
        config([
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.phone_number_id' => '123',
            'services.whatsapp.graph_version' => 'v24.0',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://graph.facebook.com/v24.0/123/messages' => Http::response(['messages' => [['id' => 'wamid.hi-intro']]])]);

        $lead = Lead::create([
            'full_name' => 'Rohan Verma',
            'mobile' => '+919876500002',
            'status' => 'NEW',
            'communication_state' => 'CONSENT_VERIFIED',
            'preferred_language' => 'hi',
        ]);
        app(ConsentRecorder::class)->record('lead', $lead->id, 'whatsapp', true, 'web_form', 'Opted in via Hindi form');

        $authorId = User::factory()->create()->id;
        foreach (['en' => 'intro_en', 'hi' => 'intro_hi'] as $lang => $providerName) {
            MessageTemplate::create([
                'author_id' => $authorId,
                'key' => 'adv_lead_welcome_'.$lang,
                'name' => 'Intro '.$lang,
                'channel' => 'whatsapp',
                'body' => 'Hello {{staff_name}}',
                'variables' => ['staff_name'],
                'status' => 'approved',
                'provider_template_name' => 'adv_lead_welcome_shared',
                'provider_status' => 'APPROVED',
                'provider_checked_at' => now(),
                'language_code' => $lang,
            ]);
        }

        $result = app(WhatsAppService::class)->sendTemplate($lead->mobile, 'adv_lead_welcome_shared', ['Aarav'], $lead);

        $this->assertTrue($result['success']);
        $this->assertSame('accepted', $result['status']);
        Http::assertSent(fn ($req) => ($req->data()['template']['language']['code'] ?? null) === 'hi');
    }

    public function test_bot_handles_educational_pdf_and_support_ticket_creation(): void
    {
        $this->travelTo(Carbon::parse('2026-11-27T06:00:00Z'));
        config([
            'services.whatsapp.automation_enabled' => true,
            'services.whatsapp.access_token' => 'test-token',
            'services.whatsapp.phone_number_id' => '123',
            'services.whatsapp.graph_version' => 'v24.0',
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://graph.facebook.com/v24.0/123/messages' => Http::response(['messages' => [['id' => 'wamid.bot-ok']]])]);

        $lead = Lead::create([
            'full_name' => 'Meera Joshi',
            'mobile' => '+919876500003',
            'status' => 'CONVERTED',
            'communication_state' => 'CONSENT_VERIFIED',
        ]);
        Client::create([
            'lead_id' => $lead->id,
            'full_name' => 'Meera Joshi',
            'mobile' => '+919876500003',
            'email' => 'meera@example.com',
            'client_code' => 'ESC-TEST-100',
        ]);

        $bot = app(AiWhatsAppSalesAssistant::class);

        $pdfRes = $bot->handleIncomingMessage($lead->fresh(), 'Can you share educational PDF?');
        $this->assertSame('replied', $pdfRes['status']);
        $this->assertStringContainsString('https://expertstocks.in/resources', $pdfRes['reply_text']);

        $tktPrompt = $bot->handleIncomingMessage($lead->fresh(), '5');
        $this->assertSame('AWAITING_TICKET_DETAILS', $tktPrompt['next_state']);

        $tktDone = $bot->handleIncomingMessage($lead->fresh(), 'My GST invoice is missing');
        $this->assertSame('TICKET_CREATED', $tktDone['next_state']);
        $this->assertDatabaseHas('support_tickets', ['subject' => 'My GST invoice is missing', 'category' => 'billing']);
    }

    public function test_webhook_status_failure_records_actionable_meta_error(): void
    {
        config([
            'services.whatsapp.app_secret' => 'secret123',
            'services.whatsapp.business_account_id' => '2586',
            'services.whatsapp.phone_number_id' => '1321',
            'queue.default' => 'sync',
        ]);

        $lead = Lead::create(['full_name' => 'Status Lead', 'mobile' => '+919876500004', 'status' => 'NEW']);
        MessageLog::create([
            'channel' => 'whatsapp',
            'recipient_type' => 'lead',
            'recipient_id' => $lead->id,
            'recipient_phone' => $lead->mobile,
            'rendered_subject' => 'Test',
            'rendered_body' => '[]',
            'consent_verified' => true,
            'status' => 'accepted',
            'provider_message_id' => 'wamid.err-1',
        ]);

        $payload = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '2586',
                'changes' => [[
                    'value' => [
                        'metadata' => ['phone_number_id' => '1321'],
                        'statuses' => [[
                            'id' => 'wamid.err-1',
                            'status' => 'failed',
                            'timestamp' => (string) now()->timestamp,
                            'errors' => [['code' => 131047, 'title' => 'Re-engagement message', 'message' => '24h window expired']],
                        ]],
                    ],
                ]],
            ]],
        ]);
        $sig = 'sha256='.hash_hmac('sha256', $payload, 'secret123');

        $this->postJson('/api/v1/webhooks/whatsapp', json_decode($payload, true), ['X-Hub-Signature-256' => $sig])->assertOk();

        $log = MessageLog::where('provider_message_id', 'wamid.err-1')->firstOrFail();
        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('131047', (string) $log->error_message);
    }
}
