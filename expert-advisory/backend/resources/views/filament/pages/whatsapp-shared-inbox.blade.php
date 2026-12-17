<x-filament-panels::page>
    <style>
        .wa-root { display: flex; flex-direction: column; gap: 14px; color: #0f172a; font-size: 13px; }
        .wa-root svg { width: 15px; height: 15px; flex-shrink: 0; }
        .wa-bar {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px 16px;
        }
        .wa-pill {
            display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 9999px;
            font-size: 11.5px; font-weight: 600; border: 1px solid #e2e8f0; background: #f8fafc; color: #334155;
        }
        .wa-pill--ok { background: #ecfdf5; border-color: #a7f3d0; color: #047857; }
        .wa-pill--warn { background: #fffbeb; border-color: #fde68a; color: #b45309; }
        .wa-pill--danger { background: #fef2f2; border-color: #fecaca; color: #b91c1c; }
        .wa-pill--blue { background: #eff6ff; border-color: #bfdbfe; color: #1d4ed8; }
        .wa-btn {
            display: inline-flex; align-items: center; gap: 6px; height: 32px; padding: 0 12px; border-radius: 8px;
            font-size: 12px; font-weight: 600; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a; cursor: pointer; text-decoration: none;
        }
        .wa-btn:hover { background: #f8fafc; }
        .wa-btn--primary { background: #1f56d6; border-color: #1f56d6; color: #ffffff; }
        .wa-btn--primary:hover { background: #1744b0; }
        .wa-btn--emerald { background: #059669; border-color: #059669; color: #ffffff; }
        .wa-btn--amber { background: #d97706; border-color: #d97706; color: #ffffff; }
        .wa-shell {
            display: grid; grid-template-columns: 310px minmax(0, 1fr) 285px;
            background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;
            min-height: 640px; max-height: 760px;
        }
        @media (max-width: 1180px) { .wa-shell { grid-template-columns: 270px minmax(0, 1fr); } .wa-right { display: none; } }
        @media (max-width: 820px) { .wa-shell { grid-template-columns: 1fr; max-height: none; } }
        .wa-left { border-right: 1px solid #e2e8f0; display: flex; flex-direction: column; min-height: 0; background: #fcfcfd; }
        .wa-left-head { padding: 12px; border-bottom: 1px solid #e2e8f0; display: flex; flex-direction: column; gap: 8px; }
        .wa-tabs { display: flex; flex-wrap: wrap; gap: 4px; }
        .wa-tab {
            padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 600; cursor: pointer;
            background: #f1f5f9; color: #475569; border: none;
        }
        .wa-tab--active { background: #0f172a; color: #ffffff; }
        .wa-list { flex: 1; overflow-y: auto; }
        .wa-conv {
            width: 100%; text-align: left; padding: 11px 12px; border-bottom: 1px solid #f1f5f9;
            background: transparent; border-left: 3px solid transparent; cursor: pointer; display: block;
        }
        .wa-conv:hover { background: #f8fafc; }
        .wa-conv--active { background: #eff6ff; border-left-color: #1f56d6; }
        .wa-center { display: flex; flex-direction: column; min-height: 0; background: #f8fafc; }
        .wa-thread-head {
            background: #ffffff; border-bottom: 1px solid #e2e8f0; padding: 11px 16px;
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
        }
        .wa-messages { flex: 1; overflow-y: auto; padding: 16px; display: flex; flex-direction: column; gap: 10px; }
        .wa-msg-row { display: flex; flex-direction: column; max-width: 78%; }
        .wa-msg-row--in { align-self: flex-start; }
        .wa-msg-row--out { align-self: flex-end; align-items: flex-end; }
        .wa-msg-row--note { align-self: center; max-width: 86%; width: 100%; }
        .wa-bubble {
            padding: 9px 12px; border-radius: 12px; font-size: 13px; line-height: 1.45; white-space: pre-wrap; word-break: break-word;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }
        .wa-bubble--in { background: #ffffff; border: 1px solid #e2e8f0; color: #0f172a; border-bottom-left-radius: 3px; }
        .wa-bubble--ai { background: #eef2ff; border: 1px solid #c7d2fe; color: #1e1b4b; border-bottom-right-radius: 3px; }
        .wa-bubble--human { background: #1f56d6; color: #ffffff; border-bottom-right-radius: 3px; }
        .wa-bubble--note { background: #fffbeb; border: 1px dashed #f59e0b; color: #78350f; }
        .wa-meta { font-size: 10.5px; color: #64748b; margin-top: 3px; display: flex; align-items: center; gap: 6px; }
        .wa-composer { background: #ffffff; border-top: 1px solid #e2e8f0; padding: 10px 14px; display: flex; flex-direction: column; gap: 8px; }
        .wa-right { border-left: 1px solid #e2e8f0; background: #ffffff; overflow-y: auto; padding: 14px; display: flex; flex-direction: column; gap: 14px; }
        .wa-input, .wa-select {
            height: 33px; padding: 0 9px; border-radius: 7px; border: 1px solid #cbd5e1;
            background: #ffffff; color: #0f172a; font-size: 12.5px;
        }
        .wa-chip {
            display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 9999px; font-size: 11px; font-weight: 600;
            border: 1px solid #e2e8f0; background: #f8fafc; color: #475569; cursor: pointer;
        }
        .wa-chip--on { background: #1f56d6; border-color: #1f56d6; color: #ffffff; }
    </style>

    @php($meta = $providerHealth['meta'] ?? [])
    @php($evo = $providerHealth['evolution'] ?? [])
    @php($active = $this->activeConversation)
    @php($activeLead = $active?->lead)
    @php($windowOpen = $activeLead ? app(\App\Domain\Communications\WhatsAppService::class)->isInsideCustomerServiceWindow($activeLead) : false)

    <div class="wa-root" wire:poll.6s="pollInbox">
        {{-- Top Transport Health + Team Stats Bar --}}
        <div class="wa-bar">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;">
                <span class="wa-pill {{ !empty($meta['connected']) ? 'wa-pill--ok' : 'wa-pill--warn' }}">
                    Meta Cloud: {{ !empty($meta['connected']) ? ($meta['phone'] ?? 'Connected') : 'Offline / Check Token' }}
                    @if (!empty($meta['quality'])) · {{ $meta['quality'] }} @endif
                </span>
                <span class="wa-pill {{ !empty($evo['connected']) ? 'wa-pill--ok' : 'wa-pill--warn' }}">
                    Evolution Session ({{ $evo['instance'] ?? 'shreesvarn' }}): {{ !empty($evo['connected']) ? 'OPEN (+91 95896 15649)' : 'Disconnected' }}
                </span>
                <span class="wa-pill wa-pill--blue">
                    Open: {{ $this->stats['open'] }} · Unread: {{ $this->stats['unread'] }} · Unassigned: {{ $this->stats['unassigned'] }}
                </span>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <button wire:click="refreshHealth" type="button" class="wa-btn">Refresh Status</button>
                <button wire:click="openLinkNumberModal" type="button" class="wa-btn wa-btn--emerald">+ Link Number</button>
                <button wire:click="openDiscoverEvolutionChats" wire:loading.attr="disabled" type="button" class="wa-btn">Import Evolution Chats</button>
                <button wire:click="$toggle('showBroadcastModal')" type="button" class="wa-btn wa-btn--amber">Broadcast</button>
                <button wire:click="$toggle('showNewChatModal')" type="button" class="wa-btn wa-btn--primary">+ New Chat</button>
            </div>
        </div>

        {{-- Linked WhatsApp Numbers Filter Bar --}}
        @php($waAccounts = $this->accounts)
        @php($unreadByAccount = $this->accountUnreadCounts)
        @if ($waAccounts->isNotEmpty())
            <div class="wa-bar" style="padding:8px 14px;gap:6px;justify-content:flex-start;">
                <span style="font-size:11.5px;font-weight:700;color:#475569;margin-right:4px;">Numbers:</span>
                <button type="button" wire:click="setFilterAccount(null)" class="wa-chip {{ $filterAccountId === null ? 'wa-chip--on' : '' }}" style="padding:4px 10px;">
                    All Numbers
                </button>
                @foreach ($waAccounts as $acc)
                    @php($accUnread = (int) ($unreadByAccount[$acc->id] ?? 0))
                    @php($dotColor = $acc->connection_status === 'open' ? '#10b981' : ($acc->connection_status === 'connecting' ? '#f59e0b' : '#94a3b8'))
                    <div style="display:inline-flex;align-items:center;border-radius:9999px;border:1px solid {{ $filterAccountId === $acc->id ? '#1f56d6' : '#e2e8f0' }};background:{{ $filterAccountId === $acc->id ? '#1f56d6' : '#f8fafc' }};overflow:hidden;">
                        <button type="button" wire:click="setFilterAccount({{ $acc->id }})" style="display:inline-flex;align-items:center;gap:6px;padding:4px 10px;border:none;background:transparent;color:{{ $filterAccountId === $acc->id ? '#ffffff' : '#334155' }};font-size:11.5px;font-weight:600;cursor:pointer;">
                            <span style="width:7px;height:7px;border-radius:9999px;background:{{ $dotColor }};display:inline-block;"></span>
                            <span>{{ $acc->label }}</span>
                            @if ($acc->phone_e164)
                                <span style="opacity:0.8;font-weight:500;">({{ $acc->phone_e164 }})</span>
                            @endif
                            @if ($accUnread > 0)
                                <span style="background:#059669;color:#ffffff;font-size:10px;font-weight:700;padding:0 5px;border-radius:9999px;">{{ $accUnread }}</span>
                            @endif
                        </button>
                        @if ($acc->isEvolution())
                            <button type="button" wire:click="openLinkNumberModal({{ $acc->id }})" title="Manage / QR for {{ $acc->label }}" style="padding:4px 8px;border:none;border-left:1px solid {{ $filterAccountId === $acc->id ? 'rgba(255,255,255,0.25)' : '#e2e8f0' }};background:transparent;color:{{ $filterAccountId === $acc->id ? '#ffffff' : '#64748b' }};font-size:10.5px;font-weight:700;cursor:pointer;">
                                QR
                            </button>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif

        @if ($showLinkNumberModal)
            <div class="wa-bar" style="background:#f8fafc;border-color:#cbd5e1;flex-direction:column;align-items:stretch;gap:12px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <strong style="font-size:13.5px;color:#0f172a;">Linked WhatsApp Numbers &amp; Evolution Multi-Number QR Setup</strong>
                    <button wire:click="$set('showLinkNumberModal', false)" type="button" class="wa-btn">Close</button>
                </div>

                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:12px;">
                    {{-- Left: Existing Accounts + New Link Form --}}
                    <div style="display:flex;flex-direction:column;gap:10px;">
                        <div style="padding:10px;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;display:flex;flex-direction:column;gap:8px;">
                            <div style="font-weight:700;font-size:12px;color:#334155;">+ Link Additional Mobile Number (Evolution API)</div>
                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
                                <input type="text" wire:model="newNumberLabel" class="wa-input" placeholder="Desk label (e.g. Sales Desk 2)" />
                                <select wire:model="newNumberOwnerId" class="wa-select">
                                    <option value="">Owner: Shared Team</option>
                                    @foreach ($this->employees as $empId => $empName)
                                        <option value="{{ $empId }}">{{ $empName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:11px;color:#64748b;">Creates an isolated Evolution session &amp; webhook automatically.</span>
                                <button wire:click="createNewNumberAccount" wire:loading.attr="disabled" type="button" class="wa-btn wa-btn--emerald">Generate QR</button>
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:6px;max-height:240px;overflow-y:auto;">
                            @foreach ($waAccounts as $acc)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:8px 10px;background:#ffffff;border:1px solid #e2e8f0;border-radius:8px;">
                                    <div style="min-width:0;">
                                        <div style="font-weight:700;font-size:12px;display:flex;align-items:center;gap:6px;">
                                            <span>{{ $acc->label }}</span>
                                            <span class="wa-pill {{ $acc->connection_status === 'open' ? 'wa-pill--ok' : 'wa-pill--warn' }}" style="padding:1px 6px;font-size:10px;">{{ strtoupper($acc->connection_status) }}</span>
                                        </div>
                                        <div style="font-size:11px;color:#64748b;">
                                            {{ $acc->phone_e164 ?: 'Scan QR to bind phone' }} · {{ strtoupper($acc->provider) }} ({{ $acc->instance_name ?: 'meta_cloud' }})
                                        </div>
                                    </div>
                                    <div style="display:flex;gap:5px;flex-shrink:0;">
                                        @if ($acc->isEvolution())
                                            <button wire:click="refreshQrForAccount({{ $acc->id }})" wire:loading.attr="disabled" type="button" class="wa-btn" style="height:27px;padding:0 9px;font-size:11px;">
                                                {{ $acc->connection_status === 'open' ? 'Check Status' : 'Show QR' }}
                                            </button>
                                            @if (! $acc->is_default && $acc->instance_name !== config('services.whatsapp.evolution.instance', 'shreesvarn'))
                                                <button wire:click="removeNumberAccount({{ $acc->id }})" wire:confirm="Disconnect and remove {{ $acc->label }}?" type="button" class="wa-btn" style="height:27px;padding:0 9px;font-size:11px;color:#b91c1c;border-color:#fecaca;background:#fef2f2;">
                                                    Remove
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Right: Live QR Preview --}}
                    <div style="padding:12px;background:#ffffff;border:1px solid #e2e8f0;border-radius:10px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;min-height:220px;">
                        @php($inspectAccount = $qrAccountId ? $waAccounts->firstWhere('id', $qrAccountId) : null)
                        @if ($inspectAccount)
                            <div style="font-weight:700;font-size:12.5px;color:#0f172a;">
                                {{ $inspectAccount->label }} ({{ $inspectAccount->instance_name }})
                            </div>
                            @if ($inspectAccount->connection_status === 'open')
                                <span class="wa-pill wa-pill--ok">Connected: {{ $inspectAccount->phone_e164 ?: 'Active Session' }}</span>
                                <p style="font-size:11.5px;color:#475569;text-align:center;margin:4px 0;">
                                    Inbound &amp; outbound messages on this number now route through the Shared Inbox.
                                </p>
                            @elseif ($qrBase64)
                                <img src="{{ str_starts_with($qrBase64, 'data:') ? $qrBase64 : 'data:image/png;base64,' . $qrBase64 }}" alt="WhatsApp QR Code" style="width:190px;height:190px;border:1px solid #e2e8f0;border-radius:8px;padding:6px;background:#ffffff;" />
                                @if ($qrPairingCode)
                                    <div style="font-size:12px;font-weight:700;color:#1d4ed8;">Pairing Code: {{ $qrPairingCode }}</div>
                                @endif
                                <div style="font-size:11px;color:#475569;text-align:center;">
                                    Open WhatsApp on mobile → <b>Linked Devices</b> → <b>Link a Device</b> → Scan QR
                                </div>
                            @else
                                <div style="font-size:12px;color:#64748b;text-align:center;">
                                    Click <b>Check Status</b> or <b>Show QR</b> to load the latest pairing QR.
                                </div>
                            @endif
                            <button wire:click="refreshQrForAccount({{ $inspectAccount->id }})" wire:loading.attr="disabled" type="button" class="wa-btn wa-btn--primary" style="height:29px;">
                                Refresh QR / Verify Connection
                            </button>
                        @else
                            <div style="font-size:12px;color:#64748b;text-align:center;">
                                Create a new WhatsApp instance on the left or click <b>Show QR</b> on any Evolution number to pair a phone.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @if ($showDiscoverChats)
            @php($discoverEvoAccounts = $waAccounts->where('provider', 'evolution'))
            <div class="wa-bar" style="background:#f0fdf4;border-color:#bbf7d0;flex-direction:column;align-items:stretch;">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
                    <strong style="font-size:13px;color:#166534;">Recent 1-on-1 Chats on Evolution Session</strong>
                    <div style="display:flex;align-items:center;gap:8px;">
                        @if ($discoverEvoAccounts->isNotEmpty())
                            <select wire:model.live="discoverAccountId" class="wa-select" style="height:29px;font-size:12px;">
                                @foreach ($discoverEvoAccounts as $dAcc)
                                    <option value="{{ $dAcc->id }}">{{ $dAcc->displayTitle() }} ({{ $dAcc->instance_name }})</option>
                                @endforeach
                            </select>
                        @endif
                        <button wire:click="$set('showDiscoverChats', false)" type="button" class="wa-btn">Close</button>
                    </div>
                </div>
                <div style="max-height:240px;overflow-y:auto;display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;">
                    @forelse ($discoveredChats as $idx => $dc)
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;padding:7px 10px;background:#ffffff;border:1px solid #dcfce7;border-radius:8px;">
                            <div style="min-width:0;">
                                <div style="font-weight:700;font-size:12px;">{{ $dc['name'] }} <span style="font-weight:400;color:#64748b;">({{ $dc['phone_e164'] }})</span></div>
                                <div style="font-size:11px;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $dc['last_message'] }}</div>
                            </div>
                            <button wire:click="importDiscoveredChat({{ $idx }})" wire:loading.attr="disabled" type="button" class="wa-btn {{ !empty($dc['in_crm']) ? '' : 'wa-btn--emerald' }}" style="height:28px;white-space:nowrap;">
                                {{ !empty($dc['in_crm']) ? 'Sync CRM' : 'Import & Sync' }}
                            </button>
                        </div>
                    @empty
                        <div style="grid-column:1/-1;color:#64748b;padding:10px;">No recent individual chats returned by Evolution API.</div>
                    @endforelse
                </div>
            </div>
        @endif

        @if ($showBroadcastModal)
            <div class="wa-bar" style="background:#fffbeb;border-color:#fde68a;flex-direction:column;align-items:stretch;">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
                    <strong style="font-size:13px;color:#92400e;">WhatsApp Audience Broadcast (DND &amp; Opt-Outs Automatically Excluded)</strong>
                    <span class="wa-pill wa-pill--ok">Eligible in batch: {{ $this->broadcastEligibleCount }} (max 50)</span>
                </div>
                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;">
                    <select wire:model.live="broadcastStatusFilter" class="wa-select">
                        @foreach (\App\Models\Lead::STATUSES as $st)
                            @if ($st !== 'DND' && $st !== 'INVALID')
                                <option value="{{ $st }}">Stage: {{ $st }}</option>
                            @endif
                        @endforeach
                    </select>
                    <select wire:model.live="broadcastMode" class="wa-select">
                        <option value="template">Meta Cloud Approved Template</option>
                        <option value="evolution">Evolution Web Session (+91 95896 15649)</option>
                    </select>
                    @if ($broadcastMode === 'template')
                        <select wire:model="broadcastTemplateKey" class="wa-select">
                            <option value="">— Choose Approved Template —</option>
                            @foreach ($this->approvedTemplates as $tpl)
                                <option value="{{ $tpl->key }}">{{ $tpl->name }} ({{ $tpl->language_code }})</option>
                            @endforeach
                        </select>
                    @else
                        <input type="text" wire:model="broadcastMessage" class="wa-input" placeholder="Message (supports @{{name}})..." />
                    @endif
                </div>
                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button wire:click="$set('showBroadcastModal', false)" type="button" class="wa-btn">Cancel</button>
                    <button wire:click="sendBroadcast" wire:confirm="Dispatch WhatsApp broadcast to up to {{ $this->broadcastEligibleCount }} eligible contacts?" type="button" class="wa-btn wa-btn--primary">Send Broadcast</button>
                </div>
            </div>
        @endif

        @if ($showNewChatModal)
            <div class="wa-bar" style="background:#f8fafc;">
                <div style="display:flex;align-items:center;gap:10px;flex:1;">
                    <strong style="font-size:12.5px;">Start Shared Inbox Thread for Lead:</strong>
                    <select wire:model="newChatLeadId" class="wa-select" style="min-width:260px;">
                        <option value="">— Select Lead / Prospect —</option>
                        @foreach ($this->recentLeads as $l)
                            <option value="{{ $l->id }}">{{ $l->full_name }} ({{ $l->mobile }}) · {{ $l->status }}</option>
                        @endforeach
                    </select>
                    <button wire:click="startNewChat" type="button" class="wa-btn wa-btn--emerald">Open Thread</button>
                </div>
                <button wire:click="$set('showNewChatModal', false)" type="button" class="wa-btn">Cancel</button>
            </div>
        @endif

        {{-- 3-Pane wacrm-Style Shared Inbox --}}
        <div class="wa-shell">
            {{-- LEFT PANE: Conversations --}}
            <div class="wa-left">
                <div class="wa-left-head">
                    <input type="text" wire:model.live.debounce.300ms="search" class="wa-input" placeholder="Search name, phone, message..." />
                    <div class="wa-tabs">
                        @foreach (['all' => 'All', 'mine' => 'Mine', 'unread' => 'Unread', 'unassigned' => 'Unassigned', 'open' => 'Open', 'pending' => 'Pending', 'resolved' => 'Resolved'] as $key => $label)
                            <button type="button" wire:click="setFilterTab('{{ $key }}')" class="wa-tab {{ $filterTab === $key ? 'wa-tab--active' : '' }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                <div class="wa-list">
                    @forelse ($this->conversations as $conv)
                        @php($isSelected = $selectedConversationId === $conv->id)
                        <button type="button" wire:click="selectConversation({{ $conv->id }})" class="wa-conv {{ $isSelected ? 'wa-conv--active' : '' }}">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <strong style="font-size:13px;color:#0f172a;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                    {{ $conv->lead?->full_name ?? 'Unknown Contact' }}
                                </strong>
                                <span style="font-size:10.5px;color:#64748b;white-space:nowrap;">
                                    {{ $conv->last_activity_at?->diffForHumans(short: true) }}
                                </span>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;margin-top:2px;font-size:11px;color:#64748b;gap:6px;">
                                <span>{{ $conv->lead?->mobile }}</span>
                                <span style="font-weight:700;color:{{ $conv->transport === 'evolution' ? '#047857' : '#1d4ed8' }};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                    {{ $conv->whatsappAccount?->label ?: strtoupper($conv->transport ?? 'meta') }}
                                </span>
                            </div>
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;margin-top:5px;">
                                <span style="font-size:11.5px;color:#475569;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                    {{ $conv->last_message_preview ?: ($conv->lead_intent ?? $conv->current_state) }}
                                </span>
                                @if ($conv->unread_count > 0)
                                    <span style="background:#059669;color:#ffffff;font-size:10px;font-weight:700;padding:1px 6px;border-radius:9999px;">
                                        {{ $conv->unread_count }}
                                    </span>
                                @endif
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:5px;">
                                <span style="font-size:10px;padding:1px 6px;border-radius:4px;background:{{ ($conv->inbox_status ?? 'open') === 'resolved' ? '#f1f5f9' : (($conv->inbox_status ?? 'open') === 'pending' ? '#fef3c7' : '#dcfce7') }};color:#0f172a;font-weight:600;">
                                    {{ ucfirst($conv->inbox_status ?? 'open') }}
                                </span>
                                @if ($conv->is_paused_for_human)
                                    <span style="font-size:10px;padding:1px 6px;border-radius:4px;background:#fee2e2;color:#991b1b;font-weight:600;">Human Active</span>
                                @endif
                                @if ($conv->assignedEmployee)
                                    <span style="font-size:10px;padding:1px 6px;border-radius:4px;background:#e0e7ff;color:#1e40af;">{{ $conv->assignedEmployee->displayName() }}</span>
                                @endif
                            </div>
                        </button>
                    @empty
                        <div style="padding:28px 16px;text-align:center;color:#64748b;">
                            No WhatsApp conversations match this filter yet. Click <b>+ New Chat</b> to message a lead.
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- CENTER PANE: Message Stream + Composer --}}
            <div class="wa-center">
                @if ($active && $activeLead)
                    <div class="wa-thread-head">
                        <div>
                            <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                                <strong style="font-size:14.5px;">{{ $activeLead->full_name }}</strong>
                                <span style="font-size:12px;color:#64748b;">{{ $activeLead->mobile }}</span>
                                @if ($active->whatsappAccount)
                                    <span class="wa-pill {{ $active->whatsappAccount->isEvolution() ? 'wa-pill--ok' : 'wa-pill--blue' }}" style="padding:2px 8px;font-size:10.5px;">
                                        Via: {{ $active->whatsappAccount->displayTitle() }}
                                    </span>
                                @endif
                                <span class="wa-pill {{ $windowOpen ? 'wa-pill--ok' : 'wa-pill--warn' }}" style="padding:2px 8px;font-size:10.5px;">
                                    {{ $windowOpen ? '24h Meta Window Open' : '24h Meta Closed (Use Template or Evolution)' }}
                                </span>
                            </div>
                        </div>
                        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                            <select wire:change="assignEmployee($event.target.value)" class="wa-select" style="width:145px;">
                                <option value="">Unassigned</option>
                                @foreach ($this->employees as $empId => $empName)
                                    <option value="{{ $empId }}" @selected($active->assigned_employee_id === $empId)>{{ $empName }}</option>
                                @endforeach
                            </select>
                            <select wire:change="changeStatus($event.target.value)" class="wa-select" style="width:105px;">
                                <option value="open" @selected(($active->inbox_status ?? 'open') === 'open')>Open</option>
                                <option value="pending" @selected($active->inbox_status === 'pending')>Pending</option>
                                <option value="resolved" @selected($active->inbox_status === 'resolved')>Resolved</option>
                            </select>
                            <button wire:click="syncEvolutionHistory" wire:loading.attr="disabled" type="button" class="wa-btn" title="Pull latest messages from Evolution API (+91 95896 15649)">
                                Sync History
                            </button>
                            <button wire:click="toggleTakeover" type="button" class="wa-btn {{ $active->is_paused_for_human ? 'wa-btn--amber' : '' }}">
                                {{ $active->is_paused_for_human ? 'Resume AI Bot' : 'Take Over (Pause AI)' }}
                            </button>
                        </div>
                    </div>

                    <div class="wa-messages" id="wa-message-stream" x-data x-init="$el.scrollTop = $el.scrollHeight" x-effect="$el.scrollTop = $el.scrollHeight">
                        @foreach ($active->messages as $msg)
                            @if ($msg->is_internal_note)
                                <div class="wa-msg-row wa-msg-row--note">
                                    <div class="wa-bubble wa-bubble--note">
                                        <div style="font-size:10.5px;font-weight:700;margin-bottom:2px;color:#92400e;">
                                            PRIVATE TEAM NOTE · {{ $msg->senderUser?->name ?? 'Agent' }} · {{ $msg->created_at?->timezone('Asia/Kolkata')->format('d M, h:i A') }}
                                        </div>
                                        {{ $msg->message_text }}
                                    </div>
                                </div>
                            @elseif ($msg->direction === 'inbound')
                                <div class="wa-msg-row wa-msg-row--in">
                                    <div class="wa-bubble wa-bubble--in">{{ $msg->message_text }}</div>
                                    <div class="wa-meta">
                                        <span>{{ $activeLead->full_name }}</span>
                                        <span>· {{ strtoupper($msg->transport ?? 'meta') }}</span>
                                        <span>· {{ $msg->created_at?->timezone('Asia/Kolkata')->format('d M, h:i A') }}</span>
                                    </div>
                                </div>
                            @else
                                @php($isAi = $msg->sender_type === 'ai_assistant')
                                <div class="wa-msg-row wa-msg-row--out">
                                    <div class="wa-bubble {{ $isAi ? 'wa-bubble--ai' : 'wa-bubble--human' }}">
                                        @if ($msg->media_filename)
                                            <div style="font-size:11px;font-weight:700;padding:3px 7px;margin-bottom:4px;border-radius:5px;background:rgba(255,255,255,0.18);display:inline-block;">
                                                Attachment ({{ strtoupper($msg->media_type ?? 'file') }}): {{ $msg->media_filename }}
                                            </div><br>
                                        @endif
                                        {{ $msg->message_text }}
                                    </div>
                                    <div class="wa-meta">
                                        <span>{{ $isAi ? 'AI Bot' : ($msg->senderUser?->name ?? 'Agent') }}</span>
                                        @if ($msg->template_name) <span>· Tpl: {{ $msg->template_name }}</span> @endif
                                        <span>· {{ strtoupper($msg->transport ?? 'meta') }}</span>
                                        <span>· {{ $msg->created_at?->timezone('Asia/Kolkata')->format('h:i A') }}</span>
                                        <span style="font-weight:700;color:{{ $msg->delivery_status === 'failed' || $msg->delivery_status === 'window_expired' ? '#b91c1c' : ($msg->delivery_status === 'read' ? '#1d4ed8' : '#059669') }};">
                                            {{ $msg->delivery_status === 'read' ? '✓✓ Read' : ($msg->delivery_status === 'delivered' ? '✓✓ Delivered' : ucfirst($msg->delivery_status)) }}
                                        </span>
                                    </div>
                                    @if ($msg->error_message)
                                        <div style="font-size:10.5px;color:#b91c1c;margin-top:2px;">{{ $msg->error_message }}</div>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>

                    {{-- Composer --}}
                    <div class="wa-composer">
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px;">
                            <div style="display:flex;gap:4px;flex-wrap:wrap;">
                                <button type="button" wire:click="setComposerMode('reply')" class="wa-tab {{ $composerMode === 'reply' ? 'wa-tab--active' : '' }}">Reply to Client</button>
                                <button type="button" wire:click="setComposerMode('note')" class="wa-tab {{ $composerMode === 'note' ? 'wa-tab--active' : '' }}" style="{{ $composerMode === 'note' ? 'background:#d97706;color:#fff;' : '' }}">Internal Note</button>
                                <button type="button" wire:click="setComposerMode('template')" class="wa-tab {{ $composerMode === 'template' ? 'wa-tab--active' : '' }}">Meta Template</button>
                                <button type="button" wire:click="setComposerMode('buttons')" class="wa-tab {{ $composerMode === 'buttons' ? 'wa-tab--active' : '' }}">Interactive Buttons</button>
                            </div>
                            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;">
                                @if ($composerMode === 'reply')
                                    @if ($waAccounts->isNotEmpty())
                                        <select wire:change="selectComposerAccount($event.target.value)" class="wa-select" style="height:28px;font-size:11.5px;max-width:235px;">
                                            @foreach ($waAccounts as $acc)
                                                <option value="{{ $acc->id }}" @selected((int) $composerAccountId === (int) $acc->id)>
                                                    {{ $acc->displayTitle() }} {{ $acc->connection_status === 'open' ? '' : '[' . strtoupper($acc->connection_status) . ']' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @else
                                        <select wire:model="replyTransport" class="wa-select" style="height:28px;font-size:11.5px;">
                                            <option value="meta">Meta Cloud (+91 78692 07797)</option>
                                            <option value="evolution">Evolution Web (+91 95896 15649)</option>
                                        </select>
                                    @endif
                                    <button type="button" wire:click="$toggle('showQuickReplies')" class="wa-btn" style="height:28px;">/ Quick Replies</button>
                                    <button type="button" wire:click="$toggle('showResearchAttach')" class="wa-btn" style="height:28px;">Send PDF</button>
                                    <label class="wa-btn" style="height:28px;cursor:pointer;margin:0;">
                                        Attach
                                        <input type="file" wire:model="mediaUpload" accept=".pdf,.jpg,.jpeg,.png,.webp" style="display:none;" />
                                    </label>
                                    <button type="button" wire:click="generateAiDraft" wire:loading.attr="disabled" class="wa-btn" style="height:28px;border-color:#c7d2fe;background:#eef2ff;color:#3730a3;">
                                        <span wire:loading.remove wire:target="generateAiDraft">AI Draft Reply</span>
                                        <span wire:loading wire:target="generateAiDraft">Drafting...</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        @if ($showResearchAttach)
                            <div style="display:flex;flex-wrap:wrap;gap:6px;align-items:center;padding:8px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;">
                                <select wire:model="attachReportId" class="wa-select" style="flex:1;min-width:220px;">
                                    <option value="">— Choose Approved / Published Research PDF —</option>
                                    @foreach ($this->publishableReports as $rep)
                                        <option value="{{ $rep->id }}">{{ $rep->report_code }} — {{ \Illuminate\Support\Str::limit($rep->title, 55) }}</option>
                                    @endforeach
                                </select>
                                <button type="button" wire:click="sendAttachedResearchPdf" wire:loading.attr="disabled" class="wa-btn wa-btn--primary">Send PDF Now</button>
                            </div>
                        @endif

                        @if ($showQuickReplies)
                            <div style="display:flex;flex-direction:column;gap:8px;padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;">
                                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;">
                                    <input type="text" wire:model.live.debounce.200ms="qrSearch" class="wa-input" style="flex:1;min-width:180px;height:28px;" placeholder="Filter /shortcut or keyword..." />
                                    <button type="button" wire:click="$toggle('showQuickReplyForm')" class="wa-btn wa-btn--primary" style="height:28px;">
                                        {{ $showQuickReplyForm ? 'Cancel' : '+ Add Quick Reply' }}
                                    </button>
                                </div>
                                @if ($showQuickReplyForm)
                                    <div style="display:grid;grid-template-columns:120px 1fr 120px;gap:6px;padding:8px;background:#ffffff;border:1px solid #cbd5e1;border-radius:6px;">
                                        <input type="text" wire:model="qrShortcut" class="wa-input" style="height:28px;" placeholder="/shortcut" />
                                        <input type="text" wire:model="qrTitle" class="wa-input" style="height:28px;" placeholder="Short title" />
                                        <input type="text" wire:model="qrCategory" class="wa-input" style="height:28px;" placeholder="Category" />
                                        <textarea wire:model="qrBody" rows="2" placeholder="Quick reply message text..." style="grid-column:1/-1;padding:6px 8px;border:1px solid #cbd5e1;border-radius:6px;font-size:12px;"></textarea>
                                        <div style="grid-column:1/-1;display:flex;justify-content:flex-end;">
                                            <button type="button" wire:click="saveCustomQuickReply" class="wa-btn wa-btn--emerald" style="height:28px;">Save Quick Reply</button>
                                        </div>
                                    </div>
                                @endif
                                <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;max-height:190px;overflow-y:auto;">
                                    @foreach ($this->quickReplies as $qr)
                                        @if ($qrSearch === '' || str_contains(strtolower($qr['shortcut'].' '.$qr['title'].' '.$qr['body']), strtolower($qrSearch)))
                                            <div style="display:flex;align-items:stretch;background:#ffffff;border:1px solid #e2e8f0;border-radius:6px;overflow:hidden;">
                                                <button type="button" wire:click="insertQuickReply(@js($qr['body']))" style="flex:1;min-width:0;text-align:left;padding:7px 9px;background:transparent;border:none;cursor:pointer;">
                                                    <div style="font-size:11px;font-weight:700;color:#1d4ed8;">{{ $qr['shortcut'] }} — {{ $qr['title'] }}</div>
                                                    <div style="font-size:11px;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $qr['body'] }}</div>
                                                </button>
                                                @if (!empty($qr['id']))
                                                    <button type="button" wire:click="removeQuickReply({{ $qr['id'] }})" wire:confirm="Delete quick reply {{ $qr['shortcut'] }}?" title="Delete" style="padding:0 8px;border:none;border-left:1px solid #f1f5f9;background:#fef2f2;color:#b91c1c;font-size:11px;cursor:pointer;">✕</button>
                                                @endif
                                            </div>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if ($composerMode === 'buttons')
                            <div style="display:flex;flex-direction:column;gap:6px;padding:8px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;">
                                <textarea wire:model="interactiveBody" rows="2" placeholder="Question / prompt shown above the interactive buttons (24h Meta window required)..." style="padding:7px 9px;border:1px solid #cbd5e1;border-radius:6px;font-size:12.5px;"></textarea>
                                <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;">
                                    <input type="text" wire:model="interactiveButtons.0" maxlength="20" class="wa-input" placeholder="Button 1 (max 20)" />
                                    <input type="text" wire:model="interactiveButtons.1" maxlength="20" class="wa-input" placeholder="Button 2 (optional)" />
                                    <input type="text" wire:model="interactiveButtons.2" maxlength="20" class="wa-input" placeholder="Button 3 (optional)" />
                                </div>
                                <div style="display:flex;justify-content:space-between;align-items:center;">
                                    <span style="font-size:11px;color:#64748b;">Meta Cloud Interactive Reply Buttons (max 20 chars/button)</span>
                                    <button wire:click="sendMessage" type="button" class="wa-btn wa-btn--primary">Send Buttons</button>
                                </div>
                            </div>
                        @elseif ($composerMode === 'template')
                            <div style="display:flex;flex-direction:column;gap:6px;">
                                <select wire:change="selectTemplate($event.target.value)" class="wa-select">
                                    <option value="">— Select Approved WhatsApp Template —</option>
                                    @foreach ($this->approvedTemplates as $tpl)
                                        <option value="{{ $tpl->key }}" @selected($selectedTemplateKey === $tpl->key)>{{ $tpl->name }} ({{ $tpl->language_code }})</option>
                                    @endforeach
                                </select>
                                @if ($selectedTemplateKey)
                                    <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px;">
                                        @foreach ($templateParams as $idx => $val)
                                            <input type="text" wire:model="templateParams.{{ $idx }}" class="wa-input" placeholder="Param {{ $idx + 1 }}" />
                                        @endforeach
                                    </div>
                                @endif
                                <div style="display:flex;justify-content:flex-end;">
                                    <button wire:click="sendMessage" type="button" class="wa-btn wa-btn--primary">Send Approved Template</button>
                                </div>
                            </div>
                        @else
                            <div
                                style="display:flex;gap:8px;align-items:flex-end;"
                                x-data="{
                                    rec: null,
                                    recording: false,
                                    secs: 0,
                                    timer: null,
                                    async toggleRec() {
                                        if (this.recording && this.rec) {
                                            this.rec.stop();
                                            return;
                                        }
                                        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                                            alert('Microphone recording requires HTTPS and browser permission.');
                                            return;
                                        }
                                        try {
                                            const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                                            const mime = MediaRecorder.isTypeSupported('audio/ogg;codecs=opus') ? 'audio/ogg;codecs=opus' : 'audio/webm';
                                            const chunks = [];
                                            this.rec = new MediaRecorder(stream, { mimeType: mime });
                                            this.rec.ondataavailable = (e) => { if (e.data.size > 0) chunks.push(e.data); };
                                            this.rec.onstop = () => {
                                                clearInterval(this.timer);
                                                this.recording = false;
                                                stream.getTracks().forEach(t => t.stop());
                                                const blob = new Blob(chunks, { type: mime });
                                                const reader = new FileReader();
                                                reader.onloadend = () => {
                                                    if (typeof reader.result === 'string' && blob.size > 0) {
                                                        $wire.sendVoiceNote(reader.result, mime);
                                                    }
                                                };
                                                reader.readAsDataURL(blob);
                                            };
                                            this.secs = 0;
                                            this.recording = true;
                                            this.rec.start();
                                            this.timer = setInterval(() => {
                                                this.secs++;
                                                if (this.secs >= 180 && this.rec) this.rec.stop();
                                            }, 1000);
                                        } catch (err) {
                                            alert('Could not access microphone: ' + (err.message || err));
                                        }
                                    }
                                }"
                            >
                                <textarea
                                    wire:model="messageDraft"
                                    rows="2"
                                    x-on:input="if ($event.target.value === '/') { $wire.set('showQuickReplies', true); }"
                                    placeholder="{{ $composerMode === 'note' ? 'Write a private internal note for your team (never sent on WhatsApp)...' : 'Type a WhatsApp reply (or / for Quick Replies)...' }}"
                                    style="flex:1;padding:8px 10px;border-radius:8px;border:1px solid {{ $composerMode === 'note' ? '#f59e0b' : '#cbd5e1' }};background:{{ $composerMode === 'note' ? '#fffbeb' : '#ffffff' }};font-size:13px;"
                                ></textarea>
                                @if ($composerMode === 'reply')
                                    <button type="button" x-on:click="toggleRec()" :class="recording ? 'wa-btn wa-btn--amber' : 'wa-btn'" style="height:38px;white-space:nowrap;" title="Record & Send Voice Note">
                                        <span x-show="!recording">Mic</span>
                                        <span x-show="recording" x-text="'Stop (' + secs + 's)'"></span>
                                    </button>
                                @endif
                                <button wire:click="sendMessage" wire:loading.attr="disabled" type="button" class="wa-btn {{ $composerMode === 'note' ? 'wa-btn--amber' : 'wa-btn--emerald' }}" style="height:38px;padding:0 16px;">
                                    {{ $composerMode === 'note' ? 'Save Note' : 'Send' }}
                                </button>
                            </div>
                        @endif
                    </div>
                @else
                    <div style="flex:1;display:flex;align-items:center;justify-content:center;color:#64748b;padding:40px;text-align:center;">
                        Select a conversation on the left or click <b>+ New Chat</b> to start messaging.
                    </div>
                @endif
            </div>

            {{-- RIGHT PANE: Contact CRM Sidebar --}}
            <div class="wa-right">
                @if ($active && $activeLead)
                    <div>
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;letter-spacing:.04em;">Contact Profile</div>
                        <div style="font-size:15px;font-weight:700;margin-top:4px;">{{ $activeLead->full_name }}</div>
                        <div style="font-size:12px;color:#475569;margin-top:2px;">{{ $activeLead->mobile }}</div>
                        @if ($activeLead->email)
                            <div style="font-size:12px;color:#475569;">{{ $activeLead->email }}</div>
                        @endif
                        <div style="display:flex;flex-wrap:wrap;gap:4px;margin-top:8px;">
                            <span class="wa-pill">{{ $activeLead->status }}</span>
                            <span class="wa-pill">{{ strtoupper($activeLead->preferred_language ?: 'en') }}</span>
                            @if ($activeLead->ai_score !== null)
                                <span class="wa-pill wa-pill--blue">Score {{ $activeLead->ai_score }}</span>
                            @endif
                        </div>
                        <div style="margin-top:8px;">
                            <span class="wa-pill {{ $activeLead->communication_state === 'OPTED_OUT' ? 'wa-pill--danger' : 'wa-pill--ok' }}">
                                {{ $activeLead->communication_state ?? 'CONSENT_UNKNOWN' }}
                            </span>
                            @if (! in_array($activeLead->communication_state, ['CONSENT_VERIFIED', 'OPTED_OUT'], true))
                                <button
                                    wire:click="grantActiveLeadConsent"
                                    wire:confirm="Record explicit WhatsApp & Call consent for {{ $activeLead->full_name }}?"
                                    type="button"
                                    class="wa-btn wa-btn--primary"
                                    style="margin-top:6px;width:100%;justify-content:center;font-size:12px;"
                                >
                                    Record Consent
                                </button>
                            @endif
                        </div>
                        @if ($url = $this->getLeadUrl($activeLead))
                            <div style="margin-top:10px;">
                                <a href="{{ $url }}" class="wa-btn" style="width:100%;justify-content:center;">Open Full Lead 360°</a>
                            </div>
                        @endif
                    </div>

                    <div style="border-top:1px solid #f1f5f9;padding-top:12px;">
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;letter-spacing:.04em;margin-bottom:6px;">Conversation Tags</div>
                        @php($activeTags = is_array($active->tags) ? $active->tags : [])
                        <div style="display:flex;flex-wrap:wrap;gap:5px;">
                            @foreach (array_unique(array_merge(['Hot Lead', 'NIFTY Options', 'SENSEX', 'Equity Cash', 'KYC Pending', 'Payment Follow-up'], $activeTags)) as $tag)
                                <button type="button" wire:click="toggleTag('{{ $tag }}')" class="wa-chip {{ in_array($tag, $activeTags, true) ? 'wa-chip--on' : '' }}">
                                    {{ $tag }}
                                </button>
                            @endforeach
                        </div>
                        <div style="display:flex;gap:5px;margin-top:8px;">
                            <input type="text" wire:model="newTag" wire:keydown.enter.prevent="addCustomTag" class="wa-input" style="flex:1;height:28px;" placeholder="Add tag..." />
                            <button type="button" wire:click="addCustomTag" class="wa-btn" style="height:28px;">Add</button>
                        </div>
                    </div>

                    <div style="border-top:1px solid #f1f5f9;padding-top:12px;">
                        <div style="font-size:11px;font-weight:700;text-transform:uppercase;color:#64748b;letter-spacing:.04em;margin-bottom:6px;">AI Funnel &amp; Compliance</div>
                        <div style="font-size:12px;color:#334155;">State: <strong>{{ $active->current_state }}</strong></div>
                        <div style="font-size:12px;color:#334155;margin-top:2px;">Intent: <strong>{{ $active->lead_intent ?? '—' }}</strong></div>
                        <div style="font-size:12px;color:#334155;margin-top:2px;">Total Messages: <strong>{{ $active->total_messages }}</strong></div>

                        @if ($activeLead->communication_state !== 'OPTED_OUT')
                            <button
                                wire:click="suppressActiveContact"
                                wire:confirm="Opt out and suppress this contact from future WhatsApp messages?"
                                type="button"
                                class="wa-btn"
                                style="margin-top:12px;width:100%;justify-content:center;border-color:#fecaca;color:#b91c1c;background:#fef2f2;"
                            >
                                Mark Opt-Out / DND
                            </button>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
