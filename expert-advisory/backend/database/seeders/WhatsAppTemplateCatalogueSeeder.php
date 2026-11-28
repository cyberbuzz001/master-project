<?php

namespace Database\Seeders;

use App\Models\MessageTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;

class WhatsAppTemplateCatalogueSeeder extends Seeder
{
    /**
     * Seed editable English & Hindi WhatsApp draft templates ready for manual Meta submission.
     * Never marks newly seeded drafts as internally or Meta-approved.
     */
    public function run(): void
    {
        $authorId = User::query()->value('id') ?? User::factory()->create()->id;

        foreach (self::catalogue() as $entry) {
            MessageTemplate::firstOrCreate(
                ['key' => $entry['key']],
                array_merge($entry, [
                    'channel' => 'whatsapp',
                    'status' => 'draft',
                    'author_id' => $authorId,
                    'provider_status' => null,
                    'provider_checked_at' => null,
                ])
            );
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function catalogue(): array
    {
        return [
            // 1. New-lead introduction (English & Hindi)
            [
                'key' => 'adv_lead_welcome_en',
                'name' => 'New Lead Introduction (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'expert_stocks_intro_en',
                'variables' => ['staff_name'],
                'body' => "Hello! This is {{staff_name}} from Expert Stocks Consultancy.\n\nWould you like to explore stock-market education, research updates, and information about our services?\n\nWe can share a sample educational PDF or arrange a discussion with our team.\n\nChoose an option below. Reply STOP to stop promotional messages.\n\nMarket investments involve risk. No assured returns.",
            ],
            [
                'key' => 'adv_lead_welcome_hi',
                'name' => 'New Lead Introduction (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'expert_stocks_intro_hi',
                'variables' => ['staff_name'],
                'body' => "नमस्ते! Expert Stocks Consultancy की टीम से {{staff_name}} आपसे संपर्क कर रहे हैं।\n\nक्या आप शेयर बाजार से जुड़ी शैक्षिक सामग्री, रिसर्च अपडेट और हमारी सेवाओं की जानकारी प्राप्त करना चाहेंगे?\n\nहम एक शैक्षिक PDF साझा कर सकते हैं या हमारी टीम से बातचीत की व्यवस्था कर सकते हैं।\n\nनीचे विकल्प चुनें। प्रचार संदेश बंद करने के लिए STOP लिखें।\n\nMarket investments involve risk. No assured returns.",
            ],
            // 2. Documented-enquiry follow-up
            [
                'key' => 'enquiry_followup_en',
                'name' => 'Enquiry Follow-Up (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'esc_enquiry_followup_en',
                'variables' => ['name', 'topic', 'portal_link'],
                'body' => "Hello {{name}}, thank you for your enquiry regarding {{topic}} with Expert Stocks Consultancy.\n\nYou can review our service scope, disclosures, and onboarding steps at {{portal_link}}.\n\nReply 'Demo', 'Plans', or 'Call' anytime. Reply STOP to opt out.\n\nMarket investments involve risk. No assured returns.",
            ],
            [
                'key' => 'enquiry_followup_hi',
                'name' => 'Enquiry Follow-Up (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'esc_enquiry_followup_hi',
                'variables' => ['name', 'topic', 'portal_link'],
                'body' => "नमस्ते {{name}}, Expert Stocks Consultancy में {{topic}} से जुड़ी आपकी पूछताछ के लिए धन्यवाद।\n\nआप हमारी सेवाओं और नियामक प्रकटीकरण की जानकारी {{portal_link}} पर देख सकते हैं।\n\nरोकने के लिए STOP लिखें।\n\nMarket investments involve risk. No assured returns.",
            ],
            // 3. Educational PDF offer
            [
                'key' => 'educational_material_en',
                'name' => 'Educational PDF Offer (English)',
                'purpose' => 'educational_content',
                'language_code' => 'en',
                'provider_template_name' => 'educational_material_en',
                'provider_header_format' => 'DOCUMENT',
                'variables' => ['name', 'material_title', 'material_link'],
                'body' => "Hello {{name}}, here is your requested educational guide: {{material_title}}.\n\nRead anytime via our authorized library: {{material_link}}\n\nMarket investments involve risk. No assured returns.",
            ],
            [
                'key' => 'educational_material_hi',
                'name' => 'Educational PDF Offer (Hindi)',
                'purpose' => 'educational_content',
                'language_code' => 'hi',
                'provider_template_name' => 'educational_material_hi',
                'provider_header_format' => 'DOCUMENT',
                'variables' => ['name', 'material_title', 'material_link'],
                'body' => "नमस्ते {{name}}, आपकी अनुरोधित शैक्षिक सामग्री तैयार है: {{material_title}}।\n\nअधिकृत पोर्टल से पढ़ें: {{material_link}}\n\nMarket investments involve risk. No assured returns.",
            ],
            // 4. Trial activation confirmation
            [
                'key' => 'free_trial_activation_en',
                'name' => 'Trial Activation Confirmation (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'free_trial_activation_v2',
                'variables' => ['name', 'expiry', 'portal_link'],
                'body' => "Hello {{name}}, your complimentary Expert Stocks research trial is now active until {{expiry}}.\n\nAccess your research desk & disclosures: {{portal_link}}\n\nMarket investments involve risk. No assured returns.",
            ],
            [
                'key' => 'free_trial_activation_hi',
                'name' => 'Trial Activation Confirmation (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'free_trial_activation_hi',
                'variables' => ['name', 'expiry', 'portal_link'],
                'body' => "नमस्ते {{name}}, आपका निःशुल्क Expert Stocks रिसर्च ट्रायल {{expiry}} तक सक्रिय कर दिया गया है।\n\nपोर्टल लिंक: {{portal_link}}\n\nMarket investments involve risk. No assured returns.",
            ],
            // 5. Trial day-one feedback request
            [
                'key' => 'trial_day1_review_en',
                'name' => 'Trial Day-One Feedback (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'trial_day1_review_v2',
                'variables' => ['name', 'support_link'],
                'body' => "Hello {{name}}, how was your first day exploring our research updates? Reply 'Good', 'Need Help', or 'Call Me', or visit {{support_link}}.\n\nMarket investments involve risk. No assured returns.",
            ],
            [
                'key' => 'trial_day1_review_hi',
                'name' => 'Trial Day-One Feedback (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'trial_day1_review_hi',
                'variables' => ['name', 'support_link'],
                'body' => "नमस्ते {{name}}, रिसर्च ट्रायल के पहले दिन का आपका अनुभव कैसा रहा? कृपया 'Good', 'Need Help', या 'Call Me' लिखें या {{support_link}} देखें।\n\nMarket investments involve risk. No assured returns.",
            ],
            // 6. Trial completion & service discussion
            [
                'key' => 'trial_completion_followup_en',
                'name' => 'Trial Completion Follow-Up (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'esc_trial_completion_en',
                'variables' => ['name', 'portal_link'],
                'body' => "Hello {{name}}, your complimentary trial period has concluded. To continue receiving research updates, complete your risk profile and view plans at {{portal_link}}.\n\nReply 'Call' to speak with our team or STOP to opt out.",
            ],
            [
                'key' => 'trial_completion_followup_hi',
                'name' => 'Trial Completion Follow-Up (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'esc_trial_completion_hi',
                'variables' => ['name', 'portal_link'],
                'body' => "नमस्ते {{name}}, आपका ट्रायल पूरा हो गया है। सेवाएं जारी रखने के लिए {{portal_link}} पर रिस्क प्रोफाइल और प्लान देखें।\n\nसलाहकार से बात करने के लिए 'Call' लिखें या रोकने के लिए STOP लिखें।",
            ],
            // 7. Appointment confirmation/reminder
            [
                'key' => 'appointment_confirmation_en',
                'name' => 'Appointment Confirmation (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'appointment_confirmation_v2',
                'variables' => ['name', 'appointment_type', 'appointment_time', 'advisor_name', 'support_link'],
                'body' => 'Hello {{name}}, your {{appointment_type}} is scheduled for {{appointment_time}} with {{advisor_name}}. Manage or reschedule at {{support_link}}.',
            ],
            [
                'key' => 'appointment_confirmation_hi',
                'name' => 'Appointment Confirmation (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'appointment_confirmation_hi',
                'variables' => ['name', 'appointment_type', 'appointment_time', 'advisor_name', 'support_link'],
                'body' => 'नमस्ते {{name}}, आपका {{appointment_type}} कॉल {{appointment_time}} पर {{advisor_name}} के साथ निर्धारित है। बदलाव के लिए {{support_link}} देखें।',
            ],
            // 8. Payment acknowledgement
            [
                'key' => 'payment_received_en',
                'name' => 'Payment Acknowledgement (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'payment_received_v2',
                'variables' => ['name', 'amount', 'service', 'portal_link'],
                'body' => 'Hello {{name}}, we have received your payment of INR {{amount}} for {{service}}. View your invoice and onboarding checklist at {{portal_link}}.',
            ],
            [
                'key' => 'payment_received_hi',
                'name' => 'Payment Acknowledgement (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'payment_received_hi',
                'variables' => ['name', 'amount', 'service', 'portal_link'],
                'body' => 'नमस्ते {{name}}, {{service}} के लिए आपका INR {{amount}} का भुगतान प्राप्त हो गया है। रसीद व ऑनबोर्डिंग के लिए {{portal_link}} देखें।',
            ],
            // 9. Subscription activation & renewal reminder
            [
                'key' => 'subscription_expiry_en',
                'name' => 'Subscription Renewal Reminder (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'subscription_expiry_notice_v2',
                'variables' => ['name', 'service', 'expiry_date', 'portal_link'],
                'body' => 'Hello {{name}}, your subscription for {{service}} is scheduled to expire on {{expiry_date}}. Renew seamlessly at {{portal_link}}.',
            ],
            [
                'key' => 'subscription_expiry_hi',
                'name' => 'Subscription Renewal Reminder (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'subscription_expiry_notice_hi',
                'variables' => ['name', 'service', 'expiry_date', 'portal_link'],
                'body' => 'नमस्ते {{name}}, आपकी {{service}} सदस्यता {{expiry_date}} को समाप्त हो रही है। नवीनीकरण के लिए {{portal_link}} पर जाएं।',
            ],
            // 10. Approved research/report availability
            [
                'key' => 'research_report_ready_en',
                'name' => 'Approved Research Report Ready (English)',
                'purpose' => 'research_communication',
                'language_code' => 'en',
                'provider_template_name' => 'research_report_ready_v2',
                'variables' => ['name', 'report_title', 'portal_link'],
                'body' => "Hello {{name}}, a new approved research report is available: {{report_title}}. Read the full report and disclosures at {{portal_link}}.\n\nMarket investments involve risk. No assured returns.",
            ],
            [
                'key' => 'research_report_ready_hi',
                'name' => 'Approved Research Report Ready (Hindi)',
                'purpose' => 'research_communication',
                'language_code' => 'hi',
                'provider_template_name' => 'research_report_ready_hi',
                'variables' => ['name', 'report_title', 'portal_link'],
                'body' => "नमस्ते {{name}}, नई अनुमोदित रिसर्च रिपोर्ट उपलब्ध है: {{report_title}}। पूरी रिपोर्ट {{portal_link}} पर पढ़ें।\n\nMarket investments involve risk. No assured returns.",
            ],
            // 11. Support acknowledgement & resolution
            [
                'key' => 'support_ticket_acknowledged_en',
                'name' => 'Support Ticket Acknowledgement (English)',
                'purpose' => 'whatsapp',
                'language_code' => 'en',
                'provider_template_name' => 'support_ticket_acknowledged_v2',
                'variables' => ['name', 'ticket_number', 'response_time', 'support_link'],
                'body' => 'Hello {{name}}, your support ticket {{ticket_number}} has been logged. Expected response time: {{response_time}}. Track updates at {{support_link}}.',
            ],
            [
                'key' => 'support_ticket_acknowledged_hi',
                'name' => 'Support Ticket Acknowledgement (Hindi)',
                'purpose' => 'whatsapp',
                'language_code' => 'hi',
                'provider_template_name' => 'support_ticket_acknowledged_hi',
                'variables' => ['name', 'ticket_number', 'response_time', 'support_link'],
                'body' => 'नमस्ते {{name}}, आपका सपोर्ट टिकट {{ticket_number}} दर्ज हो गया है। प्रतिक्रिया समय: {{response_time}}। स्थिति {{support_link}} पर देखें।',
            ],
        ];
    }
}
