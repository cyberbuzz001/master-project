<?php

namespace App\Domain\Ai;

use App\Domain\Ai\DTOs\AICompletionRequest;
use App\Domain\Communications\WhatsAppService;
use App\Domain\Crm\AutomationWorkflowEngine;
use App\Domain\Crm\TrialLifecycleService;
use App\Models\AiConversation;
use App\Models\AiConversationMessage;
use App\Models\Appointment;
use App\Models\Client;
use App\Models\Employee;
use App\Models\FreeTrial;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\Plan;
use App\Models\SupportTicket;
use App\Models\SuppressionRecord;
use App\Models\Task;
use App\Models\User;
use App\Models\WhatsAppAccount;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiWhatsAppSalesAssistant
{
    public function __construct(
        protected WhatsAppService $whatsAppService
    ) {}

    /**
     * Process an incoming prospect/client WhatsApp message through the full customer service & sales bot.
     *
     * @return array<string, mixed>
     */
    public function handleIncomingMessage(Lead $lead, string $incomingText, ?string $providerMessageId = null, ?CarbonInterface $receivedAt = null, string $transport = 'meta', ?WhatsAppAccount $account = null): array
    {
        $cleanText = trim($incomingText);
        if (empty($cleanText)) {
            return ['status' => 'empty_input'];
        }

        // 1. Update Lead's last received timestamp (opens the 24h customer service window)
        $lead->update([
            'last_whatsapp_received_at' => $lead->last_whatsapp_received_at && $lead->last_whatsapp_received_at->gt($receivedAt ?? now())
                ? $lead->last_whatsapp_received_at
                : ($receivedAt ?? now()),
        ]);

        // 2. Fetch or initialize active AI Conversation session (scoped by WhatsApp number account when multiple exist)
        $matchAttrs = [
            'lead_id' => $lead->id,
            'channel' => 'whatsapp',
            'closed_at' => null,
        ];
        if ($account !== null) {
            $matchAttrs['whatsapp_account_id'] = $account->id;
        }

        $conversation = AiConversation::firstOrCreate(
            $matchAttrs,
            [
                'current_state' => $lead->ai_conversation_state ?: 'INTRO_PENDING',
                'assigned_employee_id' => $lead->assigned_employee_id ?: $account?->owner_employee_id,
                'is_paused_for_human' => (bool) $lead->is_ai_paused,
                'inbox_status' => 'open',
                'transport' => $transport,
                'whatsapp_account_id' => $account?->id,
            ]
        );

        // Record incoming message
        $inboundMsg = AiConversationMessage::create([
            'conversation_id' => $conversation->id,
            'whatsapp_account_id' => $account?->id ?? $conversation->whatsapp_account_id,
            'lead_id' => $lead->id,
            'direction' => 'inbound',
            'sender_type' => 'lead',
            'transport' => $transport,
            'message_text' => $cleanText,
            'provider_message_id' => $providerMessageId,
            'delivery_status' => 'read',
            'sent_at' => now(),
            'read_at' => now(),
        ]);

        $conversation->increment('total_messages');
        $conversation->increment('unread_count');
        $conversation->update([
            'last_activity_at' => now(),
            'last_inbound_at' => now(),
            'last_message_preview' => Str::limit($cleanText, 180),
            'inbox_status' => 'open',
            'transport' => $transport,
            'whatsapp_account_id' => $account?->id ?? $conversation->whatsapp_account_id,
        ]);

        // 3. OPT-OUT & STOP DETECTION (Immediate Regulatory Compliance)
        if ($this->isOptOutIntent($cleanText)) {
            return $this->handleOptOut($lead, $conversation, $cleanText);
        }

        // 3b. INBOUND KEYWORD AUTO-CONSENT (START / YES / INTERESTED / OPTIN)
        if (
            $lead->status !== 'DND'
            && $lead->communication_state !== 'CONSENT_VERIFIED'
            && preg_match('/^(yes|start|interested|optin|opt-in|subscribe|haan|ha)$/i', trim($cleanText)) === 1
        ) {
            app(\App\Domain\Compliance\ConsentRecorder::class)->record(
                'lead',
                $lead->id,
                'whatsapp',
                true,
                'whatsapp_inbound',
                'Inbound WhatsApp opt-in keyword: '.$cleanText
            );
            $lead->update(['communication_state' => 'CONSENT_VERIFIED']);
            LeadActivity::create([
                'lead_id' => $lead->id,
                'type' => 'note',
                'actor_user_id' => null,
                'summary' => 'Explicit WhatsApp consent auto-verified via inbound keyword.',
                'details' => ['keyword' => $cleanText, 'from' => $lead->mobile],
                'occurred_at' => now(),
            ]);
        }

        // 4. ALLOW USER TO RESUME BOT AFTER HUMAN HANDOFF (explicit command, menu tap, or 10-min human inactivity on greeting)
        $isMenuOrExplicitOption = $this->isMenuIntent($cleanText)
            || preg_match('/^(menu_|[1-6]\b|[1-6]\.)/i', $cleanText);
        if (($lead->is_ai_paused || $conversation->is_paused_for_human) && ($this->isResumeBotIntent($cleanText) || $isMenuOrExplicitOption)) {
            $recentHumanReply = AiConversationMessage::where('conversation_id', $conversation->id)
                ->where('sender_type', 'human_agent')
                ->where('created_at', '>=', now()->subMinutes(10))
                ->exists();

            // Always allow explicit RESUME AI / menu_support / menu_agent / 5 / 6, or any menu tap if human hasn't replied in 10m
            if ($this->isResumeBotIntent($cleanText) || ! $recentHumanReply || preg_match('/^(menu_support|menu_agent|[56]\b|[56]\.)/i', $cleanText)) {
                $lead->update(['is_ai_paused' => false]);
                $conversation->update(['is_paused_for_human' => false, 'paused_by_user_id' => null, 'current_state' => 'MAIN_MENU']);
            }
        }

        // 5. HUMAN AGENT HANDOFF CHECK (Mutual Exclusion)
        if ($lead->is_ai_paused || $conversation->is_paused_for_human) {
            Log::info("[AI Sales Assistant] Message logged for Lead #{$lead->id}, but AI response skipped (Human agent takeover active).");

            LeadActivity::create([
                'lead_id' => $lead->id,
                'type' => 'note',
                'actor_user_id' => null,
                'summary' => 'Inbound WhatsApp message received while agent takeover active: "'.Str::limit($cleanText, 80).'"',
                'details' => ['full_message' => $cleanText, 'from' => $lead->mobile],
                'occurred_at' => now(),
            ]);

            return [
                'status' => 'human_agent_active',
                'message' => 'Message routed to assigned human agent.',
            ];
        }

        if (! config('services.whatsapp.automation_enabled', false)) {
            return ['status' => 'automation_disabled'];
        }

        // 6. LANGUAGE SWITCHING & DETECTION
        $lower = mb_strtolower($cleanText);
        if (in_array($lower, ['hindi', 'हिंदी', 'हिन्दी'], true)) {
            $lead->update(['preferred_language' => 'hi']);
            $language = 'hi';
        } elseif ($lower === 'english') {
            $lead->update(['preferred_language' => 'en']);
            $language = 'en';
        } else {
            $language = $this->detectLanguage($cleanText, $lead->preferred_language ?? 'en');
        }

        // 7. CHECK STATEFUL MULTI-TURN FLOWS FIRST (unless user explicitly asks for Menu/Cancel/Stop)
        $currentState = $conversation->current_state ?: 'INTRO_PENDING';
        $isExplicitMenu = $this->isMenuIntent($cleanText);

        $responsePayload = null;
        if (! $isExplicitMenu) {
            if (in_array($currentState, ['AWAITING_DEMO_SEGMENT', 'DEMO_REQUESTED'], true)) {
                $responsePayload = $this->handleDemoSegmentSelection($lead, $conversation, $cleanText, $language);
            } elseif (in_array($currentState, ['AWAITING_APPOINTMENT_TIME', 'APPOINTMENT_REQUESTED'], true)) {
                $responsePayload = $this->handleAppointmentReschedule($lead, $conversation, $cleanText, $language);
            } elseif ($currentState === 'AWAITING_TICKET_DETAILS') {
                $responsePayload = $this->handleCreateSupportTicket($lead, $conversation, $cleanText, $language);
            }
        }

        // 8. INTENT CLASSIFICATION (if not handled by a multi-turn state)
        $intent = $this->classifyIntent($cleanText, $isExplicitMenu);
        $inboundMsg->update([
            'detected_intent' => $intent['intent'],
            'sentiment' => $intent['sentiment'],
        ]);
        $conversation->update([
            'lead_intent' => $intent['intent'],
            'sentiment' => $intent['sentiment'],
            'urgency' => $intent['urgency'] ?? 'normal',
        ]);

        if ($responsePayload === null) {
            $responsePayload = match ($intent['intent']) {
                'MAIN_MENU' => $this->buildMainMenuResponse($lead, $language),
                'WANTS_FREE_DEMO' => $this->handleFreeDemoOption($lead, $conversation, $language, $cleanText),
                'WANTS_APPOINTMENT' => $this->handleAppointmentOption($lead, $conversation, $language, $cleanText),
                'WANTS_PRICING_PACKAGES' => $this->handlePricingOption($lead, $conversation, $language),
                'WANTS_ACCOUNT_STATUS' => $this->handleAccountStatusOption($lead, $language),
                'WANTS_SUPPORT_TICKET' => $this->handleSupportPromptOption($language),
                'REQUESTS_HUMAN_AGENT' => $this->handleHumanHandoffOption($lead, $conversation, $language, 'Client requested human representative'),
                'NOT_INTERESTED' => $this->handleNotInterestedOption($lead, $conversation, $language),
                default => $this->handleApprovedFaqOrAiOption($lead, $conversation, $cleanText, $language),
            };
        }

        $replyText = $this->screenThroughComplianceGuardian($responsePayload['reply_text']);
        $nextState = $responsePayload['next_state'];
        $interactive = $responsePayload['interactive'] ?? null;

        // 9. DISPATCH VIA WHATSAPP SERVICE (Interactive List / Buttons or Plain Text)
        if ($interactive && ($interactive['type'] ?? '') === 'list') {
            $dispatchResult = $this->whatsAppService->sendInteractiveList(
                to: $lead->mobile,
                bodyText: $interactive['body'],
                buttonLabel: $interactive['button'],
                rows: $interactive['rows'],
                lead: $lead,
                conversation: $conversation,
                headerText: $interactive['header'] ?? null,
                footerText: $interactive['footer'] ?? null,
                fallbackText: $replyText,
            );
        } elseif ($interactive && ($interactive['type'] ?? '') === 'buttons') {
            $dispatchResult = $this->whatsAppService->sendInteractiveButtons(
                to: $lead->mobile,
                bodyText: $replyText,
                buttons: $interactive['buttons'],
                lead: $lead,
                conversation: $conversation,
                footerText: $interactive['footer'] ?? null,
            );
        } else {
            $dispatchResult = $this->whatsAppService->sendText($lead->mobile, $replyText, $lead, $conversation);
        }

        // 10. UPDATE CONVERSATION STATE
        $conversation->update(['current_state' => $nextState]);
        $lead->update(['ai_conversation_state' => $nextState]);

        return [
            'status' => $dispatchResult['success'] ? 'replied' : 'reply_failed',
            'intent' => $intent['intent'],
            'next_state' => $nextState,
            'reply_text' => $replyText,
            'dispatch' => $dispatchResult,
        ];
    }

    public function isOptOutIntent(string $text): bool
    {
        $normalized = mb_strtolower(trim($text));
        $optOutPatterns = [
            'stop', 'unsubscribe', 'quit', 'cancel', 'end',
            'बंद करो', 'मैसेज मत करो', 'आगे मैसेज मत भेजना', 'बंद कर दो',
            'dont message', 'stop messaging', 'remove my number', 'dnd', 'no more messages',
        ];

        foreach ($optOutPatterns as $p) {
            if ($normalized === $p || str_starts_with($normalized, $p.' ') || str_ends_with($normalized, ' '.$p)) {
                return true;
            }
        }

        return false;
    }

    protected function isResumeBotIntent(string $text): bool
    {
        $norm = mb_strtolower(trim($text));

        return in_array($norm, ['resume ai', 'resume bot', 'start bot', 'bot', 'menu'], true);
    }

    protected function isMenuIntent(string $text): bool
    {
        $norm = mb_strtolower(trim($text));

        return in_array($norm, ['menu', 'main menu', 'start', 'hi', 'hello', 'hey', 'hii', 'hlo', 'namaste', 'नमस्ते', 'मेनू', '0'], true);
    }

    protected function buildMainMenuResponse(Lead $lead, string $lang): array
    {
        $name = $lead->full_name && $lead->full_name !== 'Unnamed Lead' ? $lead->full_name : ($lang === 'hi' ? 'ट्रेडर' : 'Trader');

        if ($lang === 'hi') {
            $text = "नमस्ते *{$name}*! एक्सपर्ट स्टॉक्स कंसल्टेंसी के ऑटोमेटेड सपोर्ट डेस्क में आपका स्वागत है।\n\n"
                ."कृपया नीचे दिए गए विकल्पों में से एक नंबर चुनें:\n\n"
                ."1️⃣ *2-दिवसीय फ्री डेमो* (Equity / Options / Commodity)\n"
                ."2️⃣ *सलाहकार से कॉल शेड्यूल करें*\n"
                ."3️⃣ *प्लान और फीस देखें*\n"
                ."4️⃣ *मेरा अकाउंट, KYC और ट्रायल स्टेटस*\n"
                ."5️⃣ *सपोर्ट टिकट / बिलिंग सहायता*\n"
                ."6️⃣ *मानव प्रतिनिधि (Agent) से बात करें*\n\n"
                .'किसी भी समय मेनू के लिए *Menu*, भाषा के लिए *English*, या बंद करने के लिए *STOP* लिखें।';

            return ['reply_text' => $text, 'next_state' => 'MAIN_MENU'];
        }

        $text = "Hello *{$name}*! Welcome to *Expert Stocks Consultancy* Support & Advisory Desk.\n\n"
            ."Please choose an option (reply with a number *1–6* or tap the menu below):\n\n"
            ."1️⃣ *2-Day Free Demo* (Equity / Options / Commodity)\n"
            ."2️⃣ *Schedule Specialist Call*\n"
            ."3️⃣ *View Plans & Pricing*\n"
            ."4️⃣ *My Account, Trial & KYC Status*\n"
            ."5️⃣ *Raise Support Ticket / Billing Help*\n"
            ."6️⃣ *Speak With Human Agent*\n\n"
            .'Reply *Hindi* for हिंदी, *Menu* anytime, or *STOP* to opt out.';

        return [
            'reply_text' => $text,
            'next_state' => 'MAIN_MENU',
            'interactive' => [
                'type' => 'list',
                'header' => 'Expert Stocks Support',
                'body' => "Hello {$name}! How can we help you today? Tap *Select Option* below or reply with 1–6.",
                'footer' => "Reply 'STOP' anytime to opt out.",
                'button' => 'Select Option',
                'rows' => [
                    ['id' => 'MENU_DEMO', 'title' => '1. 2-Day Free Demo', 'description' => 'Activate complimentary research trial'],
                    ['id' => 'MENU_CALL', 'title' => '2. Schedule Specialist Call', 'description' => 'Book a callback with our research desk'],
                    ['id' => 'MENU_PLANS', 'title' => '3. Plans & Pricing', 'description' => 'View approved advisory packages'],
                    ['id' => 'MENU_STATUS', 'title' => '4. My Account & KYC Status', 'description' => 'Check trial, KYC & subscription status'],
                    ['id' => 'MENU_SUPPORT', 'title' => '5. Raise Support Ticket', 'description' => 'Get help with billing, portal or KYC'],
                    ['id' => 'MENU_AGENT', 'title' => '6. Human Agent', 'description' => 'Connect directly with a support executive'],
                ],
            ],
        ];
    }

    protected function handleOptOut(Lead $lead, AiConversation $conversation, string $rawEvidence): array
    {
        app(AutomationWorkflowEngine::class)->handleWorkflowOptOut($lead);

        SuppressionRecord::create([
            'phone_e164' => $lead->mobile,
            'email' => $lead->email,
            'reason' => 'USER_OPT_OUT',
            'channel' => 'all',
            'evidence_text' => 'Inbound WhatsApp request: "'.$rawEvidence.'"',
            'source' => 'WHATSAPP_INBOUND',
            'suppressed_at' => now(),
        ]);

        $lead->update([
            'communication_state' => 'OPTED_OUT',
            'status' => 'DND',
            'whatsapp_opted_out_at' => now(),
            'is_ai_paused' => true,
            'ai_conversation_state' => 'OPTED_OUT',
            'dnd_at' => now(),
        ]);

        $conversation->update([
            'current_state' => 'OPTED_OUT',
            'closed_at' => now(),
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'status_changed',
            'summary' => 'Lead opted out via WhatsApp. Centralized suppression applied.',
            'details' => ['evidence' => $rawEvidence],
            'occurred_at' => now(),
        ]);

        $ackText = 'You have been successfully unsubscribed. We have updated your preferences and you will receive no further messages or calls from Expert Stocks Consultancy. Thank you.';
        $this->whatsAppService->sendText($lead->mobile, $ackText, $lead, $conversation);

        return [
            'status' => 'opted_out_suppressed',
            'message' => 'Lead successfully opted out and suppressed.',
        ];
    }

    /**
     * Option 1: Free Demo Booking with segment selection.
     */
    protected function handleFreeDemoOption(Lead $lead, AiConversation $conversation, string $lang, string $text = ''): array
    {
        $trial = app(TrialLifecycleService::class)->requestFromInbound($lead);
        $active = $trial->status === 'active';

        // If user already mentioned a segment inline, apply it right away
        $segment = $this->extractDemoSegment($text);
        if ($segment && ! $active) {
            $trial->update(['trial_type' => $segment]);
            $label = strtoupper(str_replace('_', ' ', $segment));
            $reply = $lang === 'hi'
                ? "आपका *{$label}* फ्री डेमो अनुरोध दर्ज हो गया है (Ref: *{$trial->trial_code}*)। हमारी टीम पात्रता जांच कर शीघ्र ही इसे सक्रिय करेगी।\n\nमुख्य मेनू के लिए *Menu* लिखें।"
                : "Your *{$label}* Complimentary Demo request is registered (Ref: *{$trial->trial_code}*). Our desk will verify eligibility and activate it shortly.\n\nReply *Menu* for more options.";

            return ['reply_text' => $reply, 'next_state' => 'DEMO_REQUESTED'];
        }

        if ($active) {
            $expiry = $trial->end_date?->format('d M Y') ?? 'Active';
            $reply = $lang === 'hi'
                ? "आपका 2-दिवसीय फ्री डेमो पहले से सक्रिय है!\n\n📋 रेफरेंस: *{$trial->trial_code}*\n📊 सेगमेंट: *".strtoupper($trial->trial_type)."*\n📅 वैधता: *{$expiry}*\n🔗 पोर्टल: https://expertstocks.in/portal\n\nमुख्य मेनू के लिए *Menu* लिखें।"
                : "Your 2-Day Complimentary Research Demo is already *ACTIVE*!\n\n📋 Ref: *{$trial->trial_code}*\n📊 Segment: *".strtoupper($trial->trial_type)."*\n📅 Valid Till: *{$expiry}*\n🔗 Portal: https://expertstocks.in/portal\n\nReply *Menu* anytime for other options.";

            return ['reply_text' => $reply, 'next_state' => 'DEMO_BOOKED'];
        }

        $reply = $lang === 'hi'
            ? "आपका फ्री रिसर्च डेमो अनुरोध मिला है (Ref: *{$trial->trial_code}*)। हमारी टीम पात्रता जांच कर सक्रियण की पुष्टि करेगी।\n\nकृपया अपना पसंदीदा सेगमेंट चुनें:\n• *Index Options* (Nifty / BankNifty)\n• *Equity Cash* (Intraday / Positional)\n• *Commodity* (MCX Gold / Crude)\n\nया मुख्य मेनू के लिए *Menu* लिखें।"
            : "Your Complimentary Research Demo request has been received (Ref: *{$trial->trial_code}*). Our team will confirm eligibility and activation.\n\nWhich market segment would you like to try? Tap below or reply with:\n• *Index Options* (Nifty / BankNifty)\n• *Equity Cash* (Stocks)\n• *Commodity* (MCX)";

        return [
            'reply_text' => $reply,
            'next_state' => 'DEMO_REQUESTED',
            'interactive' => [
                'type' => 'buttons',
                'buttons' => [
                    ['id' => 'DEMO_INDEX_OPTIONS', 'title' => 'Index Options'],
                    ['id' => 'DEMO_EQUITY', 'title' => 'Equity Cash'],
                    ['id' => 'DEMO_COMMODITY', 'title' => 'Commodity'],
                ],
                'footer' => "Ref: {$trial->trial_code} | Reply 'Menu' to go back",
            ],
        ];
    }

    protected function handleDemoSegmentSelection(Lead $lead, AiConversation $conversation, string $text, string $lang): array
    {
        $segment = $this->extractDemoSegment($text);
        if (! $segment) {
            return ['reply_text' => '', 'next_state' => $conversation->current_state] + $this->classifyAndFallback($lead, $conversation, $text, $lang);
        }

        $trial = FreeTrial::where('lead_id', $lead->id)->whereIn('status', ['requested', 'approved', 'active'])->latest('id')->first()
            ?? app(TrialLifecycleService::class)->requestFromInbound($lead);

        $trial->update(['trial_type' => $segment]);
        $label = strtoupper(str_replace('_', ' ', $segment));

        $reply = $lang === 'hi'
            ? "✅ धन्यवाद! आपका *{$label}* डेमो अनुरोध अपडेट हो गया है (Ref: *{$trial->trial_code}*)।\nहमारी टीम शीघ्र ही सक्रियण की पुष्टि करेगी।\n\n🔗 पोर्टल: https://expertstocks.in/portal\nमुख्य मेनू के लिए *Menu* लिखें।"
            : "✅ Confirmed! Your *{$label}* demo preference is saved (Ref: *{$trial->trial_code}*).\nOur advisory desk will confirm activation shortly.\n\n🔗 Portal: https://expertstocks.in/portal\nReply *Menu* anytime for other services.";

        return ['reply_text' => $reply, 'next_state' => 'DEMO_REQUESTED'];
    }

    protected function extractDemoSegment(string $text): ?string
    {
        $lower = mb_strtolower(trim($text));
        if (str_contains($lower, 'option') || str_contains($lower, 'nifty') || $lower === 'demo_index_options') {
            return 'index_options';
        }
        if (str_contains($lower, 'equity') || str_contains($lower, 'cash') || str_contains($lower, 'stock') || $lower === 'demo_equity') {
            return 'equity';
        }
        if (str_contains($lower, 'commodity') || str_contains($lower, 'mcx') || str_contains($lower, 'gold') || $lower === 'demo_commodity') {
            return 'commodity';
        }
        if (str_contains($lower, 'combo')) {
            return 'combo';
        }

        return null;
    }

    /**
     * Option 2: Book an Appointment.
     */
    protected function handleAppointmentOption(Lead $lead, AiConversation $conversation, string $lang, string $text): array
    {
        $slot = Carbon::now('Asia/Kolkata')->addHours(2);
        if ($slot->format('G') < 10) {
            $slot->setTime(10, 30);
        } elseif ($slot->format('G') >= 18) {
            $slot->addDay()->setTime(11, 0);
        }

        $appointment = Appointment::create([
            'lead_id' => $lead->id,
            'employee_id' => $lead->assigned_employee_id,
            'appointment_type' => 'advisory_intro',
            'scheduled_start' => $slot->toDateTimeString(),
            'scheduled_end' => $slot->copy()->addMinutes(30)->toDateTimeString(),
            'status' => 'requested',
            'notes' => 'Requested via WhatsApp assistant: "'.Str::limit($text, 60).'"',
        ]);

        $lead->update([
            'status' => 'CALL_BACK',
            'appointment_requested_at' => now(),
            'ai_score' => max($lead->ai_score ?? 0, 70),
            'ai_grade' => 'HOT',
            'next_followup_at' => $slot,
        ]);

        $formattedSlot = $slot->format('d M Y, h:i A').' IST';

        $reply = $lang === 'hi'
            ? "धन्यवाद! आपका कॉल अपॉइंटमेंट अनुरोध मिला है:\n\n📅 प्रस्तावित समय: *{$formattedSlot}*\n📋 रेफरेंस: *{$appointment->appointment_code}*\n\nयदि आप समय बदलना चाहते हैं, तो कृपया अपना पसंदीदा समय लिखें (जैसे *Today 4 PM* या *Tomorrow 11 AM*)।"
            : "Thank you! Your consultation appointment request has been received:\n\n📅 Proposed Slot: *{$formattedSlot}*\n📋 Ref: *{$appointment->appointment_code}*\n\nOur specialist will connect with you shortly. Want a different time? Just reply with your preferred time (e.g., *Today 4 PM* or *Tomorrow 11:30 AM*), or reply *Menu*.";

        return [
            'reply_text' => $reply,
            'next_state' => 'APPOINTMENT_REQUESTED',
        ];
    }

    protected function handleAppointmentReschedule(Lead $lead, AiConversation $conversation, string $text, string $lang): array
    {
        // Only treat as reschedule if message looks like a date/time; otherwise fall through to normal intent/FAQ
        if (! preg_match('/\b(\d{1,2}(:\d{2})?\s*(am|pm)|today|tomorrow|kal|aaj|morning|afternoon|evening|baje)\b/i', $text)) {
            return $this->classifyAndFallback($lead, $conversation, $text, $lang);
        }

        $parsed = $this->parseNaturalTimeIst($text);
        $appointment = Appointment::where('lead_id', $lead->id)->latest('id')->first();

        if ($appointment && $parsed) {
            $appointment->update([
                'scheduled_start' => $parsed->toDateTimeString(),
                'scheduled_end' => $parsed->copy()->addMinutes(30)->toDateTimeString(),
                'notes' => trim(($appointment->notes ?? '')."\nRescheduled via WhatsApp: ".$text),
            ]);
            $lead->update(['next_followup_at' => $parsed]);
            $formatted = $parsed->format('d M Y, h:i A').' IST';

            $reply = $lang === 'hi'
                ? "✅ आपका कॉल स्लॉट अपडेट कर दिया गया है:\n📅 नया समय: *{$formatted}*\n📋 रेफरेंस: *{$appointment->appointment_code}*\n\nमुख्य मेनू के लिए *Menu* लिखें।"
                : "✅ Your consultation slot has been updated!\n📅 New Slot: *{$formatted}*\n📋 Ref: *{$appointment->appointment_code}*\n\nReply *Menu* anytime if you need anything else.";

            return ['reply_text' => $reply, 'next_state' => 'APPOINTMENT_REQUESTED'];
        }

        $reply = $lang === 'hi'
            ? "धन्यवाद! हमने आपका पसंदीदा समय (\"{$text}\") नोट कर लिया है। हमारे प्रतिनिधि इसी समय पर आपसे संपर्क करेंगे।\n\nमुख्य मेनू के लिए *Menu* लिखें।"
            : "Got it! We have noted your preferred time (\"{$text}\") for your specialist callback.\n\nReply *Menu* anytime for other services.";

        return ['reply_text' => $reply, 'next_state' => 'APPOINTMENT_REQUESTED'];
    }

    protected function parseNaturalTimeIst(string $text): ?Carbon
    {
        try {
            $lower = mb_strtolower($text);
            $base = Carbon::now('Asia/Kolkata');
            if (str_contains($lower, 'tomorrow') || str_contains($lower, 'kal')) {
                $base->addDay();
            }
            if (preg_match('/\b(\d{1,2})(?::(\d{2}))?\s*(am|pm)?\b/i', $lower, $m)) {
                $hour = (int) $m[1];
                $min = isset($m[2]) && $m[2] !== '' ? (int) $m[2] : 0;
                $ampm = isset($m[3]) ? strtolower($m[3]) : '';
                if ($ampm === 'pm' && $hour < 12) {
                    $hour += 12;
                } elseif ($ampm === 'am' && $hour === 12) {
                    $hour = 0;
                } elseif ($ampm === '' && $hour >= 1 && $hour <= 7) {
                    $hour += 12; // Business hours heuristic (1-7 -> 1 PM - 7 PM)
                }
                if ($hour >= 0 && $hour <= 23 && $min >= 0 && $min <= 59) {
                    return $base->setTime($hour, $min, 0);
                }
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * Option 3: Real Package Pricing.
     */
    protected function handlePricingOption(Lead $lead, AiConversation $conversation, string $lang): array
    {
        $plans = Plan::where('is_active', true)->take(4)->get();
        $planLines = [];
        foreach ($plans as $p) {
            $pub = $p->publishedVersion();
            $feeRs = $pub ? number_format($pub->base_price_paise / 100, 2) : 'Contact Desk';
            $planLines[] = "• *{$p->name}* ({$p->cycleLabel()}): ₹{$feeRs} + GST";
        }

        $planListing = ! empty($planLines)
            ? implode("\n", $planLines)
            : "• *Equity Momentum Advisory*: ₹9,999 / Monthly\n• *Derivative Masterclass & Advisory*: ₹19,999 / Quarterly";

        $paymentRef = 'PAY-ESC-'.strtoupper(Str::random(6));
        $securePayLink = "https://expertstocks.in/portal/pay/{$lead->uuid}?ref={$paymentRef}";

        $lead->update([
            'status' => 'EXPECTED_PAYMENT',
            'payment_link_generated_at' => now(),
            'ai_score' => max($lead->ai_score ?? 0, 85),
            'ai_grade' => 'HOT',
        ]);

        $reply = $lang === 'hi'
            ? "एक्सपर्ट स्टॉक्स कंसल्टेंसी के अनुमोदित रिसर्च पैकेज:\n\n{$planListing}\n\n🔒 सुरक्षित भुगतान पोर्टल:\n{$securePayLink}\n\nनोट: सक्रियण से पूर्व SEBI मानकों के तहत KYC एवं Risk Profiling अनिवार्य है। नीचे दिए बटन से डेमो या कॉल चुनें:"
            : "Here are the approved advisory plans from *Expert Stocks Consultancy*:\n\n{$planListing}\n\n🔒 Official Portal & Payment Link:\n{$securePayLink}\n\n_Statutory Disclosure: Client Suitability & KYC under SEBI (Research Analysts) Regulations, 2014 is required prior to activation. Market investments are subject to risk._";

        return [
            'reply_text' => $reply,
            'next_state' => 'PAYMENT_LINK_SENT',
            'interactive' => [
                'type' => 'buttons',
                'buttons' => [
                    ['id' => 'MENU_DEMO', 'title' => 'Request 2-Day Demo'],
                    ['id' => 'MENU_CALL', 'title' => 'Schedule Call'],
                    ['id' => 'MENU_AGENT', 'title' => 'Talk to Agent'],
                ],
                'footer' => "Reply 'Menu' for all options",
            ],
        ];
    }

    /**
     * Option 4: Live Account, Trial, KYC & Subscription Status Lookup.
     */
    protected function handleAccountStatusOption(Lead $lead, string $lang): array
    {
        $client = Client::where('lead_id', $lead->id)->latest('id')->first();
        $trial = FreeTrial::where('lead_id', $lead->id)->latest('id')->first();
        $openTicket = $client ? SupportTicket::where('client_id', $client->id)->where('status', '!=', 'closed')->latest('id')->first() : null;

        $lines = [];
        if ($client) {
            $kyc = strtoupper($client->kyc_status ?? 'PENDING');
            $onboard = strtoupper($client->onboarding_status ?? 'IN_PROGRESS');
            $activeSub = $client->subscriptions()->where('status', 'active')->with('service')->latest('id')->first();
            $subText = $activeSub
                ? ($activeSub->service?->name ?? 'Active Plan').' (Expires: '.($activeSub->ends_at?->format('d M Y') ?? '—').')'
                : 'No active paid subscription';

            $lines[] = "👤 *Client ID:* {$client->client_code}";
            $lines[] = "🪪 *KYC Status:* {$kyc}";
            $lines[] = "📋 *Onboarding:* {$onboard}";
            $lines[] = "💎 *Subscription:* {$subText}";
        } else {
            $lines[] = '👤 *Lead Status:* '.strtoupper($lead->status ?? 'NEW');
            $lines[] = '🪪 *KYC / Onboarding:* Not started yet (available after plan/trial activation)';
        }

        if ($trial) {
            $lines[] = "🎯 *Free Trial:* {$trial->trial_code} — *".strtoupper($trial->status).'* (Till '.($trial->end_date?->format('d M Y') ?? '—').')';
        }
        if ($openTicket) {
            $lines[] = "🎫 *Open Ticket:* {$openTicket->ticket_number} ({$openTicket->status})";
        }

        $statusBlock = implode("\n", $lines);
        $reply = $lang === 'hi'
            ? "📊 *आपका लाइव अकाउंट स्टेटस:*\n\n{$statusBlock}\n\n🔗 क्लाइंट पोर्टल: https://expertstocks.in/portal\nसहायता के लिए *5* (Support Ticket) या *Menu* लिखें।"
            : "📊 *Your Live Account Status:*\n\n{$statusBlock}\n\n🔗 Client Portal: https://expertstocks.in/portal\nNeed help with KYC, billing, or onboarding? Reply *5* to raise a ticket or *Menu*.";

        return [
            'reply_text' => $reply,
            'next_state' => 'STATUS_CHECKED',
            'interactive' => [
                'type' => 'buttons',
                'buttons' => [
                    ['id' => 'MENU_SUPPORT', 'title' => 'Raise Support Ticket'],
                    ['id' => 'MENU_AGENT', 'title' => 'Talk to Agent'],
                    ['id' => 'MENU_MAIN', 'title' => 'Main Menu'],
                ],
            ],
        ];
    }

    /**
     * Option 5: Prompt for Support Ticket details.
     */
    protected function handleSupportPromptOption(string $lang): array
    {
        $reply = $lang === 'hi'
            ? "🎫 *सपोर्ट टिकट सहायता*\nकृपया अपनी समस्या विस्तार से लिखें (जैसे बिलिंग, KYC दस्तावेज़, पोर्टल लॉगिन, या रिस्क प्रोफाइलिंग)। हम तुरंत आपके लिए टिकट दर्ज करेंगे।\n\nवापस जाने के लिए *Menu* लिखें।"
            : "🎫 *Support Desk*\nPlease describe your issue in one message (e.g. billing/invoice, KYC upload, portal login, or signal delivery). I will log a priority ticket for our support team right away.\n\nReply *Menu* to cancel.";

        return [
            'reply_text' => $reply,
            'next_state' => 'AWAITING_TICKET_DETAILS',
        ];
    }

    protected function handleCreateSupportTicket(Lead $lead, AiConversation $conversation, string $text, string $lang): array
    {
        $client = Client::where('lead_id', $lead->id)->latest('id')->first();
        $lower = mb_strtolower($text);

        $category = 'general';
        if (str_contains($lower, 'bill') || str_contains($lower, 'pay') || str_contains($lower, 'invoice') || str_contains($lower, 'upi')) {
            $category = 'billing';
        } elseif (str_contains($lower, 'kyc') || str_contains($lower, 'pan') || str_contains($lower, 'aadhaar')) {
            $category = 'kyc';
        } elseif (str_contains($lower, 'onboard') || str_contains($lower, 'risk') || str_contains($lower, 'agreement')) {
            $category = 'onboarding';
        } elseif (str_contains($lower, 'login') || str_contains($lower, 'portal') || str_contains($lower, 'app')) {
            $category = 'technical';
        }

        if ($client) {
            $ticket = SupportTicket::create([
                'client_id' => $client->id,
                'subject' => Str::limit($text, 120),
                'category' => $category,
                'priority' => 'high',
                'status' => 'open',
                'assigned_to_id' => $lead->assigned_employee_id,
                'last_reply_at' => now(),
            ]);
            $ref = $ticket->ticket_number;
        } else {
            $task = Task::create([
                'title' => 'WhatsApp Support Request: '.Str::limit($text, 80),
                'description' => "From {$lead->full_name} ({$lead->mobile}): {$text}",
                'assignee_employee_id' => $lead->assigned_employee_id,
                'priority' => 'high',
                'status' => 'open',
                'due_at' => now()->addHours(2),
            ]);
            $ref = 'SUP-'.str_pad((string) $task->id, 5, '0', STR_PAD_LEFT);
        }

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'note',
            'summary' => "Support ticket logged via WhatsApp ({$ref}): ".Str::limit($text, 80),
            'details' => ['ref' => $ref, 'category' => $category, 'message' => $text],
            'occurred_at' => now(),
        ]);

        $this->notifyOfficeStaff("New WhatsApp Support Ticket ({$ref})", "{$lead->full_name} ({$lead->mobile}): ".Str::limit($text, 100));

        $reply = $lang === 'hi'
            ? "✅ आपका सपोर्ट टिकट दर्ज कर लिया गया है!\n\n🎫 *टिकट नंबर:* {$ref}\n📂 *श्रेणी:* ".strtoupper($category)."\n\nहमारी टीम शीघ्र ही आपसे संपर्क करेगी। मुख्य मेनू के लिए *Menu* लिखें।"
            : "✅ Your support ticket has been logged!\n\n🎫 *Ticket Ref:* {$ref}\n📂 *Category:* ".strtoupper($category)."\n\nOur support desk will review this and get back to you shortly. Reply *Menu* for more options.";

        return ['reply_text' => $reply, 'next_state' => 'TICKET_CREATED'];
    }

    /**
     * Option 6: Human Agent Handoff.
     */
    protected function handleHumanHandoffOption(Lead $lead, AiConversation $conversation, string $lang, string $reason): array
    {
        $lead->update([
            'is_ai_paused' => true,
            'human_handoff_requested_at' => now(),
            'human_handoff_reason' => $reason,
        ]);

        $conversation->update(['is_paused_for_human' => true]);

        $agentName = 'Senior Advisory Executive';
        if ($lead->assigned_employee_id) {
            $emp = Employee::find($lead->assigned_employee_id);
            if ($emp) {
                $agentName = $emp->displayName();
            }
        }

        Task::create([
            'title' => "Immediate WhatsApp Takeover: {$lead->full_name} ({$lead->mobile})",
            'description' => "Client requested human assistance. Reason: {$reason}. Conversation #{$conversation->id}.",
            'assignee_employee_id' => $lead->assigned_employee_id,
            'priority' => 'high',
            'status' => 'open',
            'due_at' => now()->addMinutes(15),
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'assigned',
            'summary' => "AI Assistant paused. Handed over to human agent: {$agentName}",
            'details' => ['reason' => $reason, 'conversation_id' => $conversation->id],
            'occurred_at' => now(),
        ]);

        $this->notifyOfficeStaff('WhatsApp Human Agent Requested', "{$lead->full_name} ({$lead->mobile}) requested a human executive in WhatsApp Inbox.");

        $reply = $lang === 'hi'
            ? "मैं आपकी बातचीत सीधे हमारे वरिष्ठ सलाहकार *{$agentName}* से जोड़ रहा हूँ। हमारी AI सेवा को विराम दे दिया गया है ताकि वे शीघ्र ही इसी चैट पर आपसे संपर्क कर सकें।\n\n(यदि आप दोबारा ऑटोमेटेड असिस्टेंट से बात करना चाहें, तो *RESUME AI* लिखें।)"
            : "I am connecting you directly with our senior executive *{$agentName}*. Automated AI responses have been paused so they can assist you personally here shortly.\n\n_(Type *RESUME AI* anytime if you want the automated assistant back.)_";

        return [
            'reply_text' => $reply,
            'next_state' => 'HUMAN_AGENT_REQUESTED',
        ];
    }

    /**
     * Customer Service Knowledge Base + Optional Live LLM Conversational Fallback.
     */
    protected function handleApprovedFaqOrAiOption(Lead $lead, AiConversation $conversation, string $query, string $lang): array
    {
        $normalized = mb_strtolower($query);

        if (str_contains($normalized, 'sebi') || str_contains($normalized, 'register') || str_contains($normalized, 'license')) {
            $reply = $lang === 'hi'
                ? 'एक्सपर्ट स्टॉक्स कंसल्टेंसी की सभी शोध रिपोर्टें SEBI (Research Analysts) Regulations, 2014 के मानकों के अनुसार तैयार की जाती हैं। आधिकारिक प्रकटीकरण: https://expertstocks.in/compliance'
                : 'Expert Stocks Consultancy operates its research desk in adherence to SEBI (Research Analysts) Regulations, 2014. Our regulatory disclosures and grievance redressal details are published at https://expertstocks.in/compliance.';

            return ['reply_text' => $reply."\n\n".($lang === 'hi' ? 'मुख्य मेनू के लिए *Menu* लिखें।' : 'Reply *Menu* for all services.'), 'next_state' => 'ASKING_QUESTIONS'];
        }

        if (str_contains($normalized, 'guarantee') || str_contains($normalized, 'sure') || str_contains($normalized, '100%') || str_contains($normalized, 'accuracy') || str_contains($normalized, 'profit')) {
            $reply = $lang === 'hi'
                ? 'SEBI विनियमों के अनुसार, शेयर बाजार में किसी भी प्रकार के निश्चित रिटर्न या 100% गारंटी का वादा कानूनी रूप से प्रतिबंधित है। हम अनुशासित टेक्निकल रिसर्च, एंट्री-ज़ोन, सख्त स्टॉप-लॉस और रिस्क-रिवॉर्ड पर काम करते हैं।'
                : 'Under statutory SEBI regulations, promising guaranteed returns, 100% accuracy, or risk-free profits is strictly prohibited. Our research desk provides disciplined technical & quantitative setups with clear entry zones, strict stop-loss, and risk-reward ratios.';

            return ['reply_text' => $reply."\n\n".($lang === 'hi' ? '2-दिवसीय डेमो के लिए *1* या *Menu* लिखें।' : 'Reply *1* for a 2-Day Demo or *Menu* for options.'), 'next_state' => 'ASKING_QUESTIONS'];
        }

        if (str_contains($normalized, 'kyc') || str_contains($normalized, 'onboarding') || str_contains($normalized, 'pan') || str_contains($normalized, 'aadhaar') || str_contains($normalized, 'agreement')) {
            $reply = $lang === 'hi'
                ? "📋 *KYC एवं ऑनबोर्डिंग प्रक्रिया:*\n1. क्लाइंट पोर्टल पर लॉगिन करें: https://expertstocks.in/portal\n2. Risk Profiling प्रश्नावली पूरी करें\n3. PAN/पहचान दस्तावेज़ और सेवा समझौता (Agreement) स्वीकार करें\n\nअपना लाइव स्टेटस देखने के लिए *4* लिखें या सहायता के लिए *5* लिखें।"
                : "📋 *KYC & Onboarding Steps:*\n1. Log in to your Client Portal: https://expertstocks.in/portal\n2. Complete your SEBI Risk Profiling assessment\n3. Verify identity documents (PAN) & accept the Service Agreement\n\nReply *4* to check your live onboarding status, or *5* if you need help.";

            return ['reply_text' => $reply, 'next_state' => 'ASKING_QUESTIONS'];
        }

        if (str_contains($normalized, 'payment') || str_contains($normalized, 'upi') || str_contains($normalized, 'invoice') || str_contains($normalized, 'receipt') || str_contains($normalized, 'refund')) {
            $reply = $lang === 'hi'
                ? "💳 *भुगतान और चालान (Billing):*\n• आप अपने पोर्टल https://expertstocks.in/portal से UPI/बैंक द्वारा भुगतान कर सकते हैं और GST इनवॉइस डाउनलोड कर सकते हैं।\n• भुगतान के बाद यदि किसी सहायता की आवश्यकता हो तो *5* लिखकर सपोर्ट टिकट बनाएं।"
                : "💳 *Billing, Payments & Invoices:*\n• You can pay securely and download GST invoices directly from your Client Portal: https://expertstocks.in/portal\n• For payment verification or refund queries, reply *5* to log a priority billing ticket or *6* for an executive.";

            return ['reply_text' => $reply, 'next_state' => 'ASKING_QUESTIONS'];
        }

        if (str_contains($normalized, 'login') || str_contains($normalized, 'log in') || str_contains($normalized, 'sign in') || str_contains($normalized, 'password') || str_contains($normalized, 'otp')) {
            $reply = $lang === 'hi'
                ? "🔐 *पोर्टल लॉगिन सहायता:*\n1. https://expertstocks.in/portal पर जाएं\n2. अपना पंजीकृत ईमेल या मोबाइल नंबर दर्ज करें\n3. OTP या पासवर्ड से लॉगिन करें\n\nलॉगिन में समस्या हो तो *5* लिखकर सपोर्ट टिकट बनाएं या *4* से स्टेटस देखें।"
                : "🔐 *Client Portal Login Steps:*\n1. Visit https://expertstocks.in/portal\n2. Enter your registered mobile number or email\n3. Verify with OTP / password to access your research & onboarding desk\n\nHaving trouble logging in? Reply *5* to raise a support ticket or *4* to check your account status.";

            return ['reply_text' => $reply, 'next_state' => 'ASKING_QUESTIONS'];
        }

        if (str_contains($normalized, 'pdf') || str_contains($normalized, 'educat') || str_contains($normalized, 'guide') || str_contains($normalized, 'learn') || str_contains($normalized, 'शैक्षिक') || str_contains($normalized, 'पीडीएफ')) {
            $reply = $lang === 'hi'
                ? "📚 *शैक्षिक PDF और मार्केट गाइड:*\nआप हमारी निःशुल्क शैक्षिक सामग्री और जोखिम प्रबंधन गाइड यहाँ पढ़ सकते हैं:\n🔗 https://expertstocks.in/resources\n\nयदि आप 2-दिवसीय रिसर्च डेमो देखना चाहते हैं तो *1* लिखें, या मुख्य मेनू के लिए *Menu* लिखें।"
                : "📚 *Educational PDFs & Market Learning Library:*\nAccess our free educational guides on risk management, derivatives basics, and market discipline at:\n🔗 https://expertstocks.in/resources\n\nReply *1* to request a 2-Day Free Demo or *Menu* for all options.";

            return ['reply_text' => $reply, 'next_state' => 'ASKING_QUESTIONS'];
        }

        if (str_contains($normalized, 'signal') || str_contains($normalized, 'research') || str_contains($normalized, 'report') || str_contains($normalized, 'timing') || str_contains($normalized, 'capital')) {
            $reply = $lang === 'hi'
                ? "📈 *रिसर्च और सिग्नल डिलीवरी:*\n• प्री-मार्केट लेवल (9:00 AM IST से पहले), इंट्राडे और पोज़िशनल रिसर्च अलर्ट सीधे WhatsApp, ईमेल और पोर्टल पर भेजे जाते हैं।\n• प्रत्येक कॉल में एंट्री रेंज, स्टॉप-लॉस और टारगेट होते हैं।\n\nफ्री डेमो देखने के लिए *1* लिखें।"
                : "📈 *How Signals & Research Reports Work:*\n• Pre-market levels, intraday setups, and positional research reports are delivered via WhatsApp, Email, and your Client Portal.\n• Every recommendation includes an entry range, strict stop-loss, targets, and risk classification.\n\nReply *1* to request a 2-Day Free Demo or *3* to view plans.";

            return ['reply_text' => $reply, 'next_state' => 'ASKING_QUESTIONS'];
        }

        // Optional live LLM conversational response if a real provider (openai/anthropic/gemini) is configured
        $providerName = config('ai.default_provider', 'mock');
        if ($providerName !== 'mock' && $providerName !== 'local') {
            $llmReply = $this->generateLlmReply($lead, $conversation, $query, $lang);
            if ($llmReply !== null) {
                return ['reply_text' => $llmReply, 'next_state' => 'ASKING_QUESTIONS'];
            }
        }

        // Default graceful fallback: show interactive Main Menu
        return $this->buildMainMenuResponse($lead, $lang);
    }

    protected function generateLlmReply(Lead $lead, AiConversation $conversation, string $query, string $lang): ?string
    {
        try {
            $provider = AIProviderFactory::make();
            $history = $conversation->messages()
                ->latest('id')
                ->take(6)
                ->get()
                ->reverse()
                ->map(fn (AiConversationMessage $m) => [
                    'role' => $m->direction === 'inbound' ? 'user' : 'assistant',
                    'content' => $m->message_text,
                ])
                ->values()
                ->all();

            $systemPrompt = 'You are the official WhatsApp Customer Service & Advisory Desk Assistant for Expert Stocks Consultancy (India). '
                .'Be concise (max 120 words), polite, and helpful. Answer in '.($lang === 'hi' ? 'Hindi' : 'English').'. '
                .'Never promise guaranteed returns, 100% accuracy, or fixed profits (SEBI RA Regulations 2014). '
                ."If the user wants a demo tell them to reply '1', for a call reply '2', for pricing reply '3', for account/KYC status reply '4', for a support ticket reply '5', or for a human agent reply '6'.";

            $model = config("ai.providers.{$provider->name()}.default_model", 'gpt-4o-mini');
            $result = $provider->complete(new AICompletionRequest(
                model: $model,
                messages: $history ?: [['role' => 'user', 'content' => $query]],
                systemPrompt: $systemPrompt,
                temperature: 0.3,
                maxTokens: 250,
            ));

            $content = trim($result->content);

            return $content !== '' ? $content : null;
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp Bot] LLM fallback failed: '.$e->getMessage());

            return null;
        }
    }

    protected function classifyAndFallback(Lead $lead, AiConversation $conversation, string $text, string $lang): array
    {
        $intent = $this->classifyIntent($text, $this->isMenuIntent($text));

        return match ($intent['intent']) {
            'MAIN_MENU' => $this->buildMainMenuResponse($lead, $lang),
            'WANTS_FREE_DEMO' => $this->handleFreeDemoOption($lead, $conversation, $lang, $text),
            'WANTS_APPOINTMENT' => $this->handleAppointmentOption($lead, $conversation, $lang, $text),
            'WANTS_PRICING_PACKAGES' => $this->handlePricingOption($lead, $conversation, $lang),
            'WANTS_ACCOUNT_STATUS' => $this->handleAccountStatusOption($lead, $lang),
            'WANTS_SUPPORT_TICKET' => $this->handleSupportPromptOption($lang),
            'REQUESTS_HUMAN_AGENT' => $this->handleHumanHandoffOption($lead, $conversation, $lang, 'Client requested human representative'),
            'NOT_INTERESTED' => $this->handleNotInterestedOption($lead, $conversation, $lang),
            default => $this->handleApprovedFaqOrAiOption($lead, $conversation, $text, $lang),
        };
    }

    protected function handleNotInterestedOption(Lead $lead, AiConversation $conversation, string $lang): array
    {
        $lead->update([
            'status' => 'NOT_INTERESTED',
            'ai_conversation_state' => 'NOT_INTERESTED',
        ]);

        LeadActivity::create([
            'lead_id' => $lead->id,
            'type' => 'status_changed',
            'summary' => 'Lead expressed non-interest via WhatsApp. Marketing paused.',
            'occurred_at' => now(),
        ]);

        $reply = $lang === 'hi'
            ? 'धन्यवाद आपका समय देने के लिए। हमने आपकी प्राथमिकता दर्ज कर ली है। यदि भविष्य में आपको कभी भी रिसर्च सहायता की आवश्यकता हो, तो आप यहाँ पुनः संपर्क कर सकते हैं।'
            : 'Thank you for letting us know. We have recorded your preference and will not trouble you further. If you ever need research assistance in the future, feel free to message us anytime!';

        return [
            'reply_text' => $reply,
            'next_state' => 'NOT_INTERESTED',
        ];
    }

    protected function screenThroughComplianceGuardian(string $text): string
    {
        $prohibited = [
            '/guaranteed\s+returns?/i' => 'statutory risk-managed research',
            '/assured\s+profit/i' => 'disciplined risk-reward approach',
            '/100%\s+safe/i' => 'market-risk evaluated',
            '/loss\s+recovery\s+guarantee/i' => 'capital-protection framework',
        ];

        return preg_replace(array_keys($prohibited), array_values($prohibited), $text) ?: $text;
    }

    protected function detectLanguage(string $text, string $default = 'en'): string
    {
        if (preg_match('/[\x{0900}-\x{097F}]/u', $text)) {
            return 'hi';
        }

        $hindiWords = ['kya', 'hai', 'kaise', 'batao', 'mujhe', 'chahiye', 'namaste', 'shukriya', 'karo', 'hoga', 'mera', 'kab'];
        $words = explode(' ', mb_strtolower($text));
        $matches = array_intersect($words, $hindiWords);

        return count($matches) >= 2 ? 'hi' : $default;
    }

    protected function classifyIntent(string $text, bool $isMenu = false): array
    {
        $lower = mb_strtolower(trim($text));

        if ($isMenu || $lower === 'menu_main') {
            return ['intent' => 'MAIN_MENU', 'sentiment' => 'neutral', 'urgency' => 'normal'];
        }

        if ($lower === '1' || str_starts_with($lower, '1.') || $lower === 'menu_demo' || preg_match('/\b(demo|trial|sample|test)\b|फ्री|डेमो|ट्रायल/iu', $lower)) {
            return ['intent' => 'WANTS_FREE_DEMO', 'sentiment' => 'positive', 'urgency' => 'high'];
        }

        if ($lower === '2' || str_starts_with($lower, '2.') || $lower === 'menu_call' || preg_match('/\b(call|callback|appointment|talk|phone|meeting)\b|बात|कॉल|अपॉइंटमेंट/iu', $lower)) {
            return ['intent' => 'WANTS_APPOINTMENT', 'sentiment' => 'positive', 'urgency' => 'high'];
        }

        if ($lower === '3' || str_starts_with($lower, '3.') || $lower === 'menu_plans' || preg_match('/\b(price|cost|fee|fees|charge|package|packages|plan|plans|pricing)\b|रुपये|फीस|प्लान/iu', $lower)) {
            return ['intent' => 'WANTS_PRICING_PACKAGES', 'sentiment' => 'positive', 'urgency' => 'normal'];
        }

        if ($lower === '4' || str_starts_with($lower, '4.') || $lower === 'menu_status' || preg_match('/\b(status|account|subscription|validity|expiry)\b|स्टेटस|खाता/iu', $lower)) {
            return ['intent' => 'WANTS_ACCOUNT_STATUS', 'sentiment' => 'neutral', 'urgency' => 'normal'];
        }

        if ($lower === '5' || str_starts_with($lower, '5.') || $lower === 'menu_support' || preg_match('/\b(support|ticket|complaint|issue|problem|helpdesk)\b|शिकायत|टिकट|सहायता/iu', $lower)) {
            return ['intent' => 'WANTS_SUPPORT_TICKET', 'sentiment' => 'neutral', 'urgency' => 'high'];
        }

        if ($lower === '6' || str_starts_with($lower, '6.') || $lower === 'menu_agent' || preg_match('/\b(human|agent|person|representative|executive|advisor)\b|इंसान|अधिकारी|एजेंट/iu', $lower)) {
            return ['intent' => 'REQUESTS_HUMAN_AGENT', 'sentiment' => 'neutral', 'urgency' => 'high'];
        }

        if (preg_match('/not interested|nahi chahiye|no thanks|dont need/i', $lower)) {
            return ['intent' => 'NOT_INTERESTED', 'sentiment' => 'negative', 'urgency' => 'low'];
        }

        return ['intent' => 'GENERAL_QUERY', 'sentiment' => 'neutral', 'urgency' => 'normal'];
    }

    protected function notifyOfficeStaff(string $title, string $body): void
    {
        try {
            $recipients = User::query()->whereHas('employee')->take(10)->get();
            if ($recipients->isEmpty()) {
                return;
            }
            Notification::make()
                ->title($title)
                ->body($body)
                ->warning()
                ->sendToDatabase($recipients);
        } catch (\Throwable $e) {
            Log::warning('[WhatsApp Bot] Staff DB notification failed: '.$e->getMessage());
        }
    }
}
