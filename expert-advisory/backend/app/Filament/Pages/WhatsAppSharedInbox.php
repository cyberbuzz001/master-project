<?php

namespace App\Filament\Pages;

use App\Domain\Communications\WhatsAppInboxService;
use App\Domain\Communications\WhatsAppService;
use App\Filament\Resources\Leads\LeadResource;
use App\Models\AiConversation;
use App\Models\AiConversationMessage;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\MessageTemplate;
use App\Models\ResearchReport;
use App\Models\ResearchVersion;
use App\Models\SuppressionRecord;
use App\Models\WhatsAppAccount;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Url;
use Livewire\WithFileUploads;
use Throwable;
use UnitEnum;

class WhatsAppSharedInbox extends Page
{
    use WithFileUploads;
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'Communications';

    protected static ?int $navigationSort = 0;

    protected static ?string $navigationLabel = 'Shared Inbox (Live)';

    protected static ?string $title = 'WhatsApp Team Shared Inbox';

    protected string $view = 'filament.pages.whatsapp-shared-inbox';

    #[Url(as: 'c')]
    public ?int $selectedConversationId = null;

    public ?int $filterAccountId = null;

    public string $filterTab = 'all'; // all, mine, unassigned, unread, open, pending, resolved

    public string $search = '';

    // Composer state
    public string $composerMode = 'reply'; // reply, note, template, buttons

    public ?int $composerAccountId = null;

    public string $replyTransport = 'meta'; // meta, evolution

    public string $messageDraft = '';

    // Interactive Reply Buttons (24h Meta window)
    public string $interactiveBody = '';

    /** @var array<int, string> */
    public array $interactiveButtons = ['Request Free Trial', 'Complete KYC', 'Talk to Advisor'];

    public ?string $selectedTemplateKey = null;

    /** @var array<int, string> */
    public array $templateParams = [];

    public bool $showQuickReplies = false;

    public bool $showQuickReplyForm = false;

    public string $qrSearch = '';

    public string $qrShortcut = '';

    public string $qrTitle = '';

    public string $qrCategory = 'General';

    public string $qrBody = '';

    // Evolution Chat Discovery & Selective Import
    public bool $showDiscoverChats = false;

    public ?int $discoverAccountId = null;

    /** @var array<int, array<string, mixed>> */
    public array $discoveredChats = [];

    // Multi-Number WhatsApp / Evolution Linking Modal
    public bool $showLinkNumberModal = false;

    public string $newNumberLabel = '';

    public ?int $newNumberOwnerId = null;

    public ?int $qrAccountId = null;

    public ?string $qrBase64 = null;

    public ?string $qrPairingCode = null;

    public string $newTag = '';

    public ?int $newChatLeadId = null;

    public bool $showNewChatModal = false;

    // Research PDF / Media Attachment state
    public bool $showResearchAttach = false;

    public ?int $attachReportId = null;

    public $mediaUpload = null;

    // Broadcast drawer state
    public bool $showBroadcastModal = false;

    public string $broadcastStatusFilter = 'FOLLOW_UP';

    public string $broadcastMode = 'template'; // template, evolution

    public ?string $broadcastTemplateKey = null;

    public string $broadcastMessage = '';

    /** @var array<string, mixed> */
    public array $providerHealth = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->can('messages.send_approved');
    }

    public function mount(): void
    {
        $this->refreshHealth();
        $first = $this->conversationsQuery()->orderByDesc('last_activity_at')->first();
        if ($this->selectedConversationId === null && $first !== null) {
            $this->selectConversation($first->id);
        } elseif ($this->selectedConversationId !== null) {
            $this->selectConversation($this->selectedConversationId);
        }
    }

    public function refreshHealth(): void
    {
        try {
            cache()->remember(
                'whatsapp_accounts_sync_lock',
                now()->addSeconds(15),
                fn () => app(WhatsAppInboxService::class)->syncAccountsRegistry()->count()
            );
        } catch (Throwable) {
            // Non-fatal if Evolution HTTP is momentarily unavailable
        }

        try {
            $this->providerHealth = cache()->remember(
                'whatsapp_shared_inbox_health',
                now()->addSeconds(30),
                fn () => app(WhatsAppService::class)->healthStatus()
            );
        } catch (Throwable) {
            $this->providerHealth = [];
        }
    }

    public function setFilterAccount(?int $accountId): void
    {
        $this->filterAccountId = $accountId;
        $first = $this->conversationsQuery()->orderByDesc('last_activity_at')->first();
        if ($first !== null) {
            $this->selectConversation($first->id);
        } else {
            $this->selectedConversationId = null;
        }
    }

    public function selectComposerAccount(int $accountId): void
    {
        $account = WhatsAppAccount::where('is_active', true)->find($accountId);
        if ($account) {
            $this->composerAccountId = $account->id;
            $this->replyTransport = $account->isEvolution() ? 'evolution' : 'meta';
        }
    }

    public function openLinkNumberModal(?int $inspectAccountId = null): void
    {
        $this->showLinkNumberModal = true;
        $this->newNumberLabel = '';
        $this->newNumberOwnerId = auth()->user()?->employee?->id;
        $this->qrBase64 = null;
        $this->qrPairingCode = null;
        $this->qrAccountId = $inspectAccountId;

        if ($inspectAccountId !== null) {
            $this->refreshQrForAccount($inspectAccountId);
        }
    }

    public function createNewNumberAccount(): void
    {
        try {
            $res = app(WhatsAppInboxService::class)->createAndLinkEvolutionAccount(
                auth()->user(),
                $this->newNumberLabel,
                $this->newNumberOwnerId
            );
            $this->qrAccountId = $res['account']->id;
            $this->qrBase64 = $res['qrcode'] ?: null;
            $this->qrPairingCode = $res['pairingCode'] ?: null;
            $this->newNumberLabel = '';
            cache()->forget('whatsapp_accounts_sync_lock');
            cache()->forget('whatsapp_shared_inbox_health');
            Notification::make()->title("Created instance '{$res['account']->label}' — scan QR from WhatsApp Linked Devices")->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function refreshQrForAccount(int $accountId): void
    {
        $account = WhatsAppAccount::find($accountId);
        if (! $account) {
            return;
        }
        try {
            $res = app(WhatsAppInboxService::class)->refreshAccountQr(auth()->user(), $account);
            $this->qrAccountId = $account->id;
            $this->qrBase64 = $res['qrcode'] ?: null;
            $this->qrPairingCode = $res['pairingCode'] ?: null;
            cache()->forget('whatsapp_accounts_sync_lock');
            if ($res['connected']) {
                Notification::make()->title("{$account->label} is CONNECTED ({$res['phone_e164']})")->success()->send();
            } elseif ($this->qrBase64) {
                Notification::make()->title("QR refreshed for {$account->label}")->info()->send();
            } else {
                Notification::make()->title("Status: {$res['state']} (waiting on QR)")->warning()->send();
            }
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function removeNumberAccount(int $accountId): void
    {
        $account = WhatsAppAccount::find($accountId);
        if (! $account) {
            return;
        }
        try {
            app(WhatsAppInboxService::class)->removeEvolutionAccount(auth()->user(), $account);
            if ($this->filterAccountId === $accountId) {
                $this->filterAccountId = null;
            }
            if ($this->qrAccountId === $accountId) {
                $this->qrAccountId = null;
                $this->qrBase64 = null;
                $this->qrPairingCode = null;
            }
            cache()->forget('whatsapp_accounts_sync_lock');
            cache()->forget('whatsapp_shared_inbox_health');
            Notification::make()->title("Disconnected {$account->label}")->warning()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function pollInbox(): void
    {
        if ($this->selectedConversationId !== null) {
            $conv = AiConversation::find($this->selectedConversationId);
            if ($conv && $conv->unread_count > 0) {
                app(WhatsAppInboxService::class)->markRead($conv);
            }
        }
    }

    public function selectConversation(int $conversationId): void
    {
        $conv = AiConversation::with(['lead', 'whatsappAccount'])->find($conversationId);
        if (! $conv) {
            return;
        }
        $this->selectedConversationId = $conversationId;
        app(WhatsAppInboxService::class)->markRead($conv);

        // Auto-select appropriate sending account & transport
        $wa = app(WhatsAppService::class);
        $convAccount = ($conv->whatsappAccount && $conv->whatsappAccount->is_active) ? $conv->whatsappAccount : null;

        if ($convAccount) {
            // If conversation belongs to Meta, verify 24h window; if expired & Evolution is available, offer Evolution fallback cleanly
            if ($convAccount->isMeta() && $conv->lead && ! $wa->isInsideCustomerServiceWindow($conv->lead)) {
                $fallbackEvo = WhatsAppAccount::where('provider', WhatsAppAccount::PROVIDER_EVOLUTION)
                    ->where('is_active', true)
                    ->orderByDesc('is_default')
                    ->first();
                if ($fallbackEvo) {
                    $this->composerAccountId = $fallbackEvo->id;
                    $this->replyTransport = 'evolution';
                } else {
                    $this->composerAccountId = $convAccount->id;
                    $this->replyTransport = 'meta';
                }
            } else {
                $this->composerAccountId = $convAccount->id;
                $this->replyTransport = $convAccount->isEvolution() ? 'evolution' : 'meta';
            }
        } elseif ($conv->lead && $wa->isInsideCustomerServiceWindow($conv->lead)) {
            $metaAcc = WhatsAppAccount::where('provider', WhatsAppAccount::PROVIDER_META)->where('is_active', true)->first();
            $this->composerAccountId = $metaAcc?->id;
            $this->replyTransport = 'meta';
        } elseif ($wa->evolutionEnabled()) {
            $evoAcc = WhatsAppAccount::where('provider', WhatsAppAccount::PROVIDER_EVOLUTION)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->first();
            $this->composerAccountId = $evoAcc?->id;
            $this->replyTransport = 'evolution';
        } else {
            $this->composerAccountId = null;
            $this->replyTransport = 'meta';
        }
        $this->showQuickReplies = false;
    }

    public function setFilterTab(string $tab): void
    {
        $this->filterTab = $tab;
    }

    public function setComposerMode(string $mode): void
    {
        $this->composerMode = $mode;
        if ($mode === 'template' && $this->selectedTemplateKey === null) {
            $tpl = MessageTemplate::where('channel', 'whatsapp')->where('status', 'approved')->first();
            if ($tpl) {
                $this->selectTemplate($tpl->key);
            }
        }
    }

    public function selectTemplate(?string $key): void
    {
        $this->selectedTemplateKey = $key ?: null;
        $this->templateParams = [];
        if (! $key) {
            return;
        }
        $tpl = MessageTemplate::where('channel', 'whatsapp')->where('key', $key)->first();
        $conv = $this->activeConversation;
        if (! $tpl) {
            return;
        }
        $leadName = $conv?->lead?->full_name ?? 'Client';
        foreach (array_values($tpl->variables ?? []) as $idx => $varName) {
            $vLower = strtolower((string) $varName);
            $this->templateParams[$idx] = match (true) {
                str_contains($vLower, 'name') => $leadName,
                str_contains($vLower, 'portal') || str_contains($vLower, 'link') => rtrim((string) config('platform.frontend_url', 'https://www.expertstocks.in'), '/').'/portal',
                str_contains($vLower, 'date') || str_contains($vLower, 'expiry') => now()->addDays(7)->toDateString(),
                default => '',
            };
        }
    }

    public function insertQuickReply(string $body): void
    {
        $this->composerMode = 'reply';
        $this->messageDraft = $body;
        $this->showQuickReplies = false;
    }

    public function generateAiDraft(): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }
        try {
            $this->composerMode = 'reply';
            $this->messageDraft = app(WhatsAppInboxService::class)->draftAiReply(auth()->user(), $conv);
            Notification::make()->title('AI draft generated — review before sending')->info()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function sendMessage(): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }

        $inbox = app(WhatsAppInboxService::class);

        try {
            if ($this->composerMode === 'note') {
                if (trim($this->messageDraft) === '') {
                    return;
                }
                $inbox->addInternalNote(auth()->user(), $conv, $this->messageDraft);
                $this->messageDraft = '';
                Notification::make()->title('Internal team note added')->success()->send();

                return;
            }

            if ($this->composerMode === 'template') {
                if (! $this->selectedTemplateKey) {
                    Notification::make()->title('Choose an approved Meta template first')->warning()->send();

                    return;
                }
                $msg = $inbox->sendTemplateReply(auth()->user(), $conv, $this->selectedTemplateKey, array_values($this->templateParams));
                if (in_array($msg->delivery_status, ['accepted', 'sent', 'delivered', 'read'], true)) {
                    Notification::make()->title('Meta template dispatched')->success()->send();
                } else {
                    Notification::make()->title('Template failed: '.$msg->error_message)->warning()->send();
                }

                return;
            }

            if ($this->composerMode === 'buttons') {
                $inbox->sendInteractiveReply(
                    auth()->user(),
                    $conv,
                    $this->interactiveBody,
                    $this->interactiveButtons
                );
                $this->interactiveBody = '';
                Notification::make()->title('Interactive buttons sent via Meta Cloud')->success()->send();

                return;
            }

            if (trim($this->messageDraft) === '') {
                return;
            }

            $selectedAccount = $this->composerAccountId ? WhatsAppAccount::find($this->composerAccountId) : null;
            $transport = $selectedAccount ? ($selectedAccount->isEvolution() ? 'evolution' : 'meta') : $this->replyTransport;

            $msg = $inbox->reply(auth()->user(), $conv, $this->messageDraft, (string) Str::uuid(), $transport, $selectedAccount);
            if (in_array($msg->delivery_status, ['accepted', 'sent', 'delivered', 'read'], true)) {
                $this->messageDraft = '';
                $sentViaLabel = $selectedAccount?->displayTitle() ?? ($transport === 'evolution' ? 'Evolution Web (+91 95896 15649)' : 'Meta Cloud (+91 78692 07797)');
                Notification::make()->title('Sent via '.$sentViaLabel)->success()->send();
            } else {
                Notification::make()->title('Delivery notice: '.$msg->delivery_status)->body($msg->error_message)->warning()->send();
            }
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function saveCustomQuickReply(): void
    {
        try {
            app(WhatsAppInboxService::class)->saveQuickReply(auth()->user(), [
                'shortcut' => $this->qrShortcut,
                'title' => $this->qrTitle,
                'category' => $this->qrCategory,
                'body' => $this->qrBody,
            ]);
            $this->qrShortcut = '';
            $this->qrTitle = '';
            $this->qrBody = '';
            $this->showQuickReplyForm = false;
            Notification::make()->title('Quick reply saved')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function removeQuickReply(int $id): void
    {
        try {
            app(WhatsAppInboxService::class)->deleteQuickReply(auth()->user(), $id);
            Notification::make()->title('Quick reply removed')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function sendVoiceNote(string $base64Data, string $mimeType = 'audio/ogg'): void
    {
        $conv = $this->activeConversation;
        if (! $conv || trim($base64Data) === '') {
            return;
        }
        try {
            $cleanB64 = preg_replace('/^data:[^;]+;base64,/', '', $base64Data) ?: $base64Data;
            $bytes = base64_decode($cleanB64, true);
            if ($bytes === false || $bytes === '') {
                Notification::make()->title('Empty or invalid voice recording')->warning()->send();

                return;
            }
            $ext = str_contains($mimeType, 'ogg') ? 'ogg' : (str_contains($mimeType, 'mp4') ? 'm4a' : 'webm');
            $cleanMime = explode(';', $mimeType)[0] ?: 'audio/ogg';
            $filename = 'voice-note-'.now()->format('His').'.'.$ext;

            $selectedAccount = $this->composerAccountId ? WhatsAppAccount::find($this->composerAccountId) : null;
            $transport = $selectedAccount ? ($selectedAccount->isEvolution() ? 'evolution' : 'meta') : $this->replyTransport;

            $msg = app(WhatsAppInboxService::class)->sendMediaAttachment(
                auth()->user(),
                $conv,
                'audio',
                $bytes,
                $filename,
                $cleanMime,
                'Voice Note',
                $transport,
                $selectedAccount
            );
            if (in_array($msg->delivery_status, ['accepted', 'sent', 'delivered', 'read'], true)) {
                Notification::make()->title('Voice note dispatched')->success()->send();
            } else {
                Notification::make()->title('Voice note status: '.$msg->delivery_status)->body($msg->error_message)->warning()->send();
            }
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function grantActiveLeadConsent(): void
    {
        $lead = $this->activeConversation?->lead;
        if (! $lead || $lead->status === 'DND' || $lead->communication_state === 'OPTED_OUT') {
            Notification::make()->title('Cannot record consent for DND/opted-out lead.')->warning()->send();

            return;
        }
        $recorder = app(\App\Domain\Compliance\ConsentRecorder::class);
        $basis = 'Recorded in Shared Inbox by '.(auth()->user()?->name ?? 'Staff');
        $recorder->record('lead', $lead->id, 'whatsapp', true, 'shared_inbox', $basis);
        $recorder->record('lead', $lead->id, 'calls', true, 'shared_inbox', $basis);
        $lead->update(['communication_state' => 'CONSENT_VERIFIED']);
        app(\App\Domain\Audit\AuditLogger::class)->record(
            'lead.consent_recorded',
            $lead,
            new: ['communication_state' => 'CONSENT_VERIFIED', 'source' => 'shared_inbox'],
            actor: auth()->user()
        );
        Notification::make()->success()->title('Consent Recorded')->body("{$lead->full_name} is now CONSENT_VERIFIED.")->send();
    }

    public function openDiscoverEvolutionChats(?int $accountId = null): void
    {
        if ($accountId !== null) {
            $this->discoverAccountId = $accountId;
            $this->showDiscoverChats = true;
        } else {
            $this->showDiscoverChats = ! $this->showDiscoverChats;
        }
        if (! $this->showDiscoverChats) {
            return;
        }
        try {
            $evoAccounts = WhatsAppAccount::where('provider', WhatsAppAccount::PROVIDER_EVOLUTION)
                ->where('is_active', true)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->get();

            $targetAcc = $this->discoverAccountId
                ? $evoAccounts->firstWhere('id', $this->discoverAccountId)
                : ($this->filterAccountId ? $evoAccounts->firstWhere('id', $this->filterAccountId) : $evoAccounts->first());

            if ($targetAcc) {
                $this->discoverAccountId = $targetAcc->id;
            }

            $rawChats = app(WhatsAppService::class)->discoverEvolutionChats(30, $targetAcc?->instance_name);
            $phones = collect($rawChats)->pluck('phone_e164')->all();
            $existingLeads = Lead::whereIn('mobile', $phones)->pluck('id', 'mobile')->all();

            $this->discoveredChats = array_map(function (array $c) use ($existingLeads): array {
                $c['in_crm'] = isset($existingLeads[$c['phone_e164']]);

                return $c;
            }, $rawChats);
        } catch (Throwable $e) {
            $this->discoveredChats = [];
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function updatedDiscoverAccountId(): void
    {
        if ($this->showDiscoverChats) {
            $this->openDiscoverEvolutionChats($this->discoverAccountId);
        }
    }

    public function importDiscoveredChat(int $index): void
    {
        $item = $this->discoveredChats[$index] ?? null;
        if (! is_array($item)) {
            return;
        }
        try {
            $targetAcc = $this->discoverAccountId ? WhatsAppAccount::find($this->discoverAccountId) : null;
            $conv = app(WhatsAppInboxService::class)->importEvolutionChat(
                auth()->user(),
                (string) $item['phone_e164'],
                (string) ($item['name'] ?? ''),
                $targetAcc
            );
            $this->showDiscoverChats = false;
            $this->selectConversation($conv->id);
            Notification::make()->title("Imported & synced thread for {$item['name']}")->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function toggleTakeover(): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }
        try {
            $nextPause = ! $conv->is_paused_for_human;
            $reason = $nextPause
                ? 'Human advisor took over thread from CRM Shared Inbox.'
                : 'Human advisor handed thread back to AI assistant.';
            app(WhatsAppInboxService::class)->takeover(auth()->user(), $conv, $nextPause, $reason);
            Notification::make()->title($nextPause ? 'AI paused — Human active' : 'AI assistant resumed')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function changeStatus(string $status): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }
        try {
            app(WhatsAppInboxService::class)->updateStatus(auth()->user(), $conv, $status);
            Notification::make()->title('Conversation marked '.ucfirst($status))->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function assignEmployee(?string $employeeId): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }
        try {
            $id = $employeeId !== null && $employeeId !== '' ? (int) $employeeId : null;
            app(WhatsAppInboxService::class)->assign(auth()->user(), $conv, $id);
            Notification::make()->title($id ? 'Conversation assigned' : 'Conversation unassigned')->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function toggleTag(string $tag): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }
        $tags = is_array($conv->tags) ? $conv->tags : [];
        if (in_array($tag, $tags, true)) {
            $tags = array_values(array_diff($tags, [$tag]));
        } else {
            $tags[] = $tag;
        }
        app(WhatsAppInboxService::class)->updateTags(auth()->user(), $conv, $tags);
    }

    public function addCustomTag(): void
    {
        if (trim($this->newTag) === '') {
            return;
        }
        $this->toggleTag(trim($this->newTag));
        $this->newTag = '';
    }

    public function syncEvolutionHistory(): void
    {
        $conv = $this->activeConversation;
        if (! $conv) {
            return;
        }
        try {
            $count = app(WhatsAppInboxService::class)->syncEvolutionHistoryForConversation(auth()->user(), $conv);
            Notification::make()
                ->title($count > 0 ? "Synced {$count} message(s) from Evolution API" : 'Conversation is already up to date')
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function sendAttachedResearchPdf(): void
    {
        $conv = $this->activeConversation;
        if (! $conv || ! $this->attachReportId) {
            return;
        }
        $report = ResearchReport::with('currentVersion')->find($this->attachReportId);
        if (! $report) {
            return;
        }
        try {
            $selectedAccount = $this->composerAccountId ? WhatsAppAccount::find($this->composerAccountId) : null;
            $transport = $selectedAccount ? ($selectedAccount->isEvolution() ? 'evolution' : 'meta') : $this->replyTransport;

            $msg = app(WhatsAppInboxService::class)->sendResearchReportPdf(
                auth()->user(),
                $conv,
                $report,
                $this->messageDraft ?: null,
                $transport,
                $selectedAccount
            );
            $this->showResearchAttach = false;
            $this->attachReportId = null;
            if (in_array($msg->delivery_status, ['accepted', 'sent', 'delivered', 'read'], true)) {
                $this->messageDraft = '';
                Notification::make()->title("Research PDF {$report->report_code} dispatched")->success()->send();
            } else {
                Notification::make()->title('PDF delivery notice: '.$msg->delivery_status)->body($msg->error_message)->warning()->send();
            }
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function updatedMediaUpload(): void
    {
        $conv = $this->activeConversation;
        if (! $conv || ! $this->mediaUpload) {
            return;
        }
        try {
            $this->validate(['mediaUpload' => 'file|max:8192|mimes:pdf,jpg,jpeg,png,webp']);
            $bytes = file_get_contents($this->mediaUpload->getRealPath());
            $mime = (string) ($this->mediaUpload->getMimeType() ?: 'application/octet-stream');
            $name = (string) $this->mediaUpload->getClientOriginalName();
            $mediaType = str_starts_with($mime, 'image/') ? 'image' : 'document';

            $selectedAccount = $this->composerAccountId ? WhatsAppAccount::find($this->composerAccountId) : null;
            $transport = $selectedAccount ? ($selectedAccount->isEvolution() ? 'evolution' : 'meta') : $this->replyTransport;

            $msg = app(WhatsAppInboxService::class)->sendMediaAttachment(
                auth()->user(),
                $conv,
                $mediaType,
                $bytes ?: '',
                $name,
                $mime,
                $this->messageDraft ?: null,
                $transport,
                $selectedAccount
            );
            $this->mediaUpload = null;
            if (in_array($msg->delivery_status, ['accepted', 'sent', 'delivered', 'read'], true)) {
                $this->messageDraft = '';
                Notification::make()->title("Attachment {$name} sent")->success()->send();
            } else {
                Notification::make()->title('Attachment notice: '.$msg->delivery_status)->body($msg->error_message)->warning()->send();
            }
        } catch (Throwable $e) {
            $this->mediaUpload = null;
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function sendBroadcast(): void
    {
        try {
            $leadIds = $this->broadcastAudienceQuery()->limit(50)->pluck('id')->all();
            if (empty($leadIds)) {
                Notification::make()->title('No eligible non-DND leads found in this segment')->warning()->send();

                return;
            }
            $res = app(WhatsAppInboxService::class)->broadcastToAudience(
                auth()->user(),
                $leadIds,
                $this->broadcastMode,
                $this->broadcastMessage,
                $this->broadcastTemplateKey
            );
            $this->showBroadcastModal = false;
            $this->broadcastMessage = '';
            Notification::make()
                ->title("Broadcast complete: {$res['sent']} sent, {$res['skipped']} skipped, {$res['failed']} failed")
                ->success()
                ->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function startNewChat(): void
    {
        if (! $this->newChatLeadId) {
            return;
        }
        $lead = Lead::find($this->newChatLeadId);
        if (! $lead) {
            return;
        }
        try {
            $targetAcc = $this->filterAccountId
                ? WhatsAppAccount::find($this->filterAccountId)
                : ($this->composerAccountId ? WhatsAppAccount::find($this->composerAccountId) : null);
            $transport = $targetAcc ? ($targetAcc->isEvolution() ? 'evolution' : 'meta') : 'meta';
            $conv = app(WhatsAppInboxService::class)->openOrCreateForLead(auth()->user(), $lead, $transport, $targetAcc);
            $this->showNewChatModal = false;
            $this->newChatLeadId = null;
            $this->selectConversation($conv->id);
            Notification::make()->title("Opened conversation with {$lead->full_name}")->success()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function suppressActiveContact(): void
    {
        $conv = $this->activeConversation;
        if (! $conv || ! $conv->lead) {
            return;
        }
        try {
            Gate::authorize('update', $conv->lead);
            SuppressionRecord::create([
                'phone_e164' => $conv->lead->mobile,
                'email' => $conv->lead->email,
                'reason' => 'STAFF_MANUAL_OPTOUT',
                'channel' => 'whatsapp',
                'evidence_text' => 'Suppressed via Shared Inbox by user #'.auth()->id(),
                'source' => 'CRM_SHARED_INBOX',
                'suppressed_at' => now(),
            ]);
            $conv->lead->update([
                'communication_state' => 'OPTED_OUT',
                'status' => 'DND',
                'is_ai_paused' => true,
                'whatsapp_opted_out_at' => now(),
            ]);
            $conv->update(['inbox_status' => 'resolved', 'is_paused_for_human' => true]);
            Notification::make()->title('Contact opted out & suppressed cleanly')->warning()->send();
        } catch (Throwable $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public function getConversationsProperty()
    {
        $q = $this->conversationsQuery();

        if ($this->filterTab === 'mine') {
            $empId = auth()->user()?->employee?->id ?? -1;
            $q->where('assigned_employee_id', $empId);
        } elseif ($this->filterTab === 'unassigned') {
            $q->whereNull('assigned_employee_id');
        } elseif ($this->filterTab === 'unread') {
            $q->where('unread_count', '>', 0);
        } elseif (in_array($this->filterTab, ['open', 'pending', 'resolved'], true)) {
            $q->where('inbox_status', $this->filterTab);
        }

        if (trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $q->where(function ($sub) use ($term): void {
                $sub->where('last_message_preview', 'like', $term)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('full_name', 'like', $term)->orWhere('mobile', 'like', $term));
            });
        }

        return $q->orderByDesc('last_activity_at')->limit(60)->get();
    }

    public function getActiveConversationProperty(): ?AiConversation
    {
        if ($this->selectedConversationId === null) {
            return null;
        }

        return AiConversation::with([
            'lead',
            'whatsappAccount',
            'assignedEmployee.user:id,name',
            'messages.senderUser:id,name',
        ])->find($this->selectedConversationId);
    }

    public function getAccountsProperty()
    {
        return WhatsAppAccount::query()
            ->where('is_active', true)
            ->with('ownerEmployee.user:id,name')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();
    }

    public function getAccountUnreadCountsProperty(): array
    {
        return $this->conversationsQuery(ignoreAccountFilter: true)
            ->where('unread_count', '>', 0)
            ->whereNotNull('whatsapp_account_id')
            ->selectRaw('whatsapp_account_id, COUNT(*) as cnt')
            ->groupBy('whatsapp_account_id')
            ->pluck('cnt', 'whatsapp_account_id')
            ->all();
    }

    public function getStatsProperty(): array
    {
        $base = $this->conversationsQuery();

        return [
            'total' => (clone $base)->count(),
            'open' => (clone $base)->where('inbox_status', 'open')->count(),
            'unread' => (clone $base)->where('unread_count', '>', 0)->count(),
            'unassigned' => (clone $base)->whereNull('assigned_employee_id')->count(),
        ];
    }

    public function getEmployeesProperty()
    {
        return Employee::with('user:id,name')
            ->where('status', 'active')
            ->get()
            ->mapWithKeys(fn (Employee $e) => [$e->id => $e->displayName()])
            ->all();
    }

    public function getApprovedTemplatesProperty()
    {
        return MessageTemplate::where('channel', 'whatsapp')
            ->where('status', 'approved')
            ->orderBy('name')
            ->get();
    }

    public function getQuickRepliesProperty(): array
    {
        return app(WhatsAppInboxService::class)->quickReplies();
    }

    public function getPublishableReportsProperty()
    {
        return ResearchReport::query()
            ->whereHas('currentVersion', fn ($q) => $q->whereIn('status', [
                ResearchVersion::STATUS_APPROVED,
                ResearchVersion::STATUS_PUBLISHED,
            ]))
            ->latest('id')
            ->limit(25)
            ->get(['id', 'report_code', 'title']);
    }

    public function getBroadcastEligibleCountProperty(): int
    {
        return $this->broadcastAudienceQuery()->limit(50)->count();
    }

    private function broadcastAudienceQuery()
    {
        $user = auth()->user();
        $q = Lead::query()
            ->where('status', $this->broadcastStatusFilter)
            ->whereNotIn('communication_state', ['OPTED_OUT', 'DO_NOT_CONTACT', 'CHANNEL_RESTRICTED'])
            ->whereNotNull('mobile');

        if ($user && ! $user->can('leads.view_all') && $user->employee) {
            $q->where('assigned_employee_id', $user->employee->id);
        }

        return $q;
    }

    public function getRecentLeadsProperty()
    {
        $user = auth()->user();
        $q = Lead::query()->orderByDesc('id')->limit(60);
        if (! $user?->can('leads.view_all') && $user?->employee) {
            $q->where('assigned_employee_id', $user->employee->id);
        }

        return $q->get(['id', 'full_name', 'mobile', 'status']);
    }

    public function getLeadUrl(?Lead $lead): ?string
    {
        if (! $lead) {
            return null;
        }

        return LeadResource::getUrl('view', ['record' => $lead->id]);
    }

    private function conversationsQuery(bool $ignoreAccountFilter = false)
    {
        $user = auth()->user();
        $q = AiConversation::query()
            ->where('channel', 'whatsapp')
            ->with(['lead', 'whatsappAccount', 'assignedEmployee.user:id,name']);

        if (! $ignoreAccountFilter && $this->filterAccountId !== null) {
            $q->where('whatsapp_account_id', $this->filterAccountId);
        }

        if ($user && ! $user->can('leads.view_all') && $user->employee) {
            $empId = $user->employee->id;
            $q->whereHas('lead', fn ($lq) => $lq->where('assigned_employee_id', $empId));
        }

        return $q;
    }
}
