<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Top Summary Header --}}
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            SEBI Compliance Gate Active
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-400 border border-blue-200 dark:border-blue-800">
                            Meta WhatsApp API Ready
                        </span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-400 border border-purple-200 dark:border-purple-800">
                            SMTP Broadcast Online
                        </span>
                    </div>
                    <h2 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white">
                        Advisory Signal & Quantitative Research Generator
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        Generate validated technical setups, calculate automated entry/SL/target ladders, sign under SEBI separation of duties, and broadcast via WhatsApp & Email in 1 click.
                    </p>
                </div>

                {{-- Fast Action Buttons --}}
                <div class="flex items-center gap-2">
                    <button
                        wire:click="calculateLevels"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-200 bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 transition"
                    >
                        <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path></svg>
                        Recalculate Levels
                    </button>
                    <button
                        wire:click="saveDraft"
                        type="button"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-200 bg-white border border-gray-300 dark:bg-gray-800 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 transition"
                    >
                        Save as Draft
                    </button>
                    <button
                        wire:click="publishAndBroadcast"
                        wire:loading.attr="disabled"
                        type="button"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg text-xs font-bold text-white bg-emerald-600 hover:bg-emerald-500 active:bg-emerald-700 shadow-sm transition disabled:opacity-50"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        <span wire:loading.remove wire:target="publishAndBroadcast">Publish & Broadcast Signal</span>
                        <span wire:loading wire:target="publishAndBroadcast">Publishing & Dispatched...</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Main Two-Column Layout --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            {{-- Left Column: Interactive Generator Form (7 cols) --}}
            <div class="lg:col-span-7 space-y-6">

                {{-- Step 1: Quick Instrument Chips --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 mb-2">
                            1. Select Quick Instrument (Indices & Top F&O Equities)
                        </label>
                        <div class="flex flex-wrap gap-2">
                            @foreach(['NIFTY50' => 'NIFTY 50', 'BANKNIFTY' => 'BANKNIFTY', 'FINNIFTY' => 'FINNIFTY', 'MIDCPNIFTY' => 'MIDCPNIFTY', 'SENSEX' => 'SENSEX'] as $key => $label)
                                <button
                                    wire:click="quickSelectSymbol('{{ $key }}')"
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition {{ $symbol === $key ? 'bg-primary-600 text-white shadow-sm ring-2 ring-primary-400/40' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                            <div class="h-6 w-px bg-gray-200 dark:bg-gray-700 mx-1 self-center"></div>
                            @foreach(['RELIANCE' => 'RELIANCE', 'HDFCBANK' => 'HDFC BANK', 'ICICIBANK' => 'ICICI BANK', 'TCS' => 'TCS', 'INFY' => 'INFY', 'TATAMOTORS' => 'TATA MOTORS', 'SBIN' => 'SBI'] as $key => $label)
                                <button
                                    wire:click="quickSelectSymbol('{{ $key }}')"
                                    type="button"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold transition {{ $symbol === $key ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 hover:bg-gray-200 dark:hover:bg-gray-700' }}"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    {{-- Manual Input for custom symbol --}}
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-3 pt-2 border-t border-gray-100 dark:border-gray-800">
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Symbol</label>
                            <input
                                wire:model.defer="symbol"
                                wire:change="calculateLevels"
                                type="text"
                                class="w-full text-xs font-bold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white uppercase focus:ring-primary-500 focus:border-primary-500"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Exchange</label>
                            <select
                                wire:model="exchange"
                                wire:change="calculateLevels"
                                class="w-full text-xs font-semibold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500"
                            >
                                <option value="NSE">NSE</option>
                                <option value="BSE">BSE</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Segment</label>
                            <select
                                wire:model="segment"
                                wire:change="calculateLevels"
                                class="w-full text-xs font-semibold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500"
                            >
                                <option value="EQUITY_OPTIONS">Index / Stock Options</option>
                                <option value="EQUITY_CASH">Equity Cash</option>
                                <option value="EQUITY_FUTURES">Futures</option>
                                <option value="COMMODITY">Commodity (MCX)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Time Horizon</label>
                            <select
                                wire:model="time_horizon"
                                class="w-full text-xs font-semibold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500"
                            >
                                <option value="Intraday (Same Day)">Intraday</option>
                                <option value="1-3 Days (BTST/Positional)">1-3 Days</option>
                                <option value="1-2 Weeks (Swing)">1-2 Weeks</option>
                                <option value="1-3 Months (Medium Term)">1-3 Months</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Step 2: Strategy Preset & Direction Toggle --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            2. Strategy Setup & Direction
                        </label>

                        {{-- Direction Buttons --}}
                        <div class="flex items-center bg-gray-100 dark:bg-gray-800 p-1 rounded-lg">
                            <button
                                wire:click="quickSelectDirection('BUY')"
                                type="button"
                                class="px-4 py-1.5 rounded-md text-xs font-bold transition {{ $direction === 'BUY' ? 'bg-emerald-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}"
                            >
                                🟢 BUY / CALL (CE)
                            </button>
                            <button
                                wire:click="quickSelectDirection('SELL')"
                                type="button"
                                class="px-4 py-1.5 rounded-md text-xs font-bold transition {{ $direction === 'SELL' ? 'bg-rose-600 text-white shadow-sm' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900' }}"
                            >
                                🔴 SELL / PUT (PE)
                            </button>
                        </div>
                    </div>

                    {{-- Strategy Preset Pills --}}
                    <div class="grid grid-cols-2 md:grid-cols-3 gap-2">
                        @php
                            $strategies = [
                                'ORB_BREAKOUT' => ['name' => 'ORB Breakout', 'desc' => 'Opening Range Momentum'],
                                'VWAP_PULLBACK' => ['name' => 'VWAP Pullback', 'desc' => 'Institutional Average Reversal'],
                                'OPTION_MOMENTUM' => ['name' => 'Gamma Momentum', 'desc' => 'Fast Delta Option Scalp'],
                                'EMA_TREND' => ['name' => 'EMA 9/21 Trend', 'desc' => 'Trend-Following Crossover'],
                                'MEAN_REVERSION' => ['name' => 'Mean Reversion', 'desc' => 'Exhaustion Pivot Levels'],
                            ];
                        @endphp
                        @foreach($strategies as $k => $s)
                            <button
                                wire:click="quickSelectStrategy('{{ $k }}')"
                                type="button"
                                class="text-left p-3 rounded-lg border transition {{ $strategy === $k ? 'border-primary-500 bg-primary-50/50 dark:bg-primary-950/20 text-primary-700 dark:text-primary-300 ring-1 ring-primary-500' : 'border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40 text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800' }}"
                            >
                                <div class="text-xs font-bold">{{ $s['name'] }}</div>
                                <div class="text-[10px] text-gray-500 dark:text-gray-400 mt-0.5">{{ $s['desc'] }}</div>
                            </button>
                        @endforeach
                    </div>

                    {{-- Options Strike Helper (if in Options segment) --}}
                    @if($segment === 'EQUITY_OPTIONS')
                        <div class="flex items-center gap-3 pt-2 bg-blue-50/60 dark:bg-blue-950/20 p-3 rounded-lg border border-blue-200/60 dark:border-blue-900/40">
                            <div class="text-xs font-semibold text-blue-900 dark:text-blue-300">
                                Strike & Type:
                            </div>
                            <div class="flex items-center gap-2">
                                <input
                                    wire:model="strike_price"
                                    type="text"
                                    class="w-24 text-xs font-mono font-bold rounded border-blue-300 dark:border-blue-700 dark:bg-gray-800 text-blue-900 dark:text-white"
                                />
                                <div class="flex rounded border border-blue-300 dark:border-blue-700 overflow-hidden text-xs font-bold">
                                    <button
                                        wire:click="$set('option_type', 'CE'); $set('direction', 'BUY'); calculateLevels();"
                                        type="button"
                                        class="px-2.5 py-1 {{ $option_type === 'CE' ? 'bg-emerald-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300' }}"
                                    >CE</button>
                                    <button
                                        wire:click="$set('option_type', 'PE'); $set('direction', 'SELL'); calculateLevels();"
                                        type="button"
                                        class="px-2.5 py-1 {{ $option_type === 'PE' ? 'bg-rose-600 text-white' : 'bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300' }}"
                                    >PE</button>
                                </div>
                            </div>
                            <span class="text-[11px] text-blue-700 dark:text-blue-400">
                                (Computed ATM Strike: ₹{{ $strike_price }})
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Step 3: Quantitative Level Matrix --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                            3. Live Quantitative Execution Levels (Auto-Calculated)
                        </label>
                        <div class="text-xs font-semibold px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                            Spot LTP: ₹<span class="font-mono font-bold">{{ number_format($ltp, 2) }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Entry Low</label>
                            <input
                                wire:model="entry_low"
                                type="number"
                                step="0.05"
                                class="w-full text-xs font-mono font-bold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Entry High</label>
                            <input
                                wire:model="entry_high"
                                type="number"
                                step="0.05"
                                class="w-full text-xs font-mono font-bold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-rose-500 font-bold mb-1">Strict Stop Loss</label>
                            <input
                                wire:model="stop_loss"
                                type="number"
                                step="0.05"
                                class="w-full text-xs font-mono font-bold text-rose-600 rounded-lg border-rose-300 dark:border-rose-900/60 dark:bg-gray-800"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-emerald-600 font-bold mb-1">Target 1 (Primary)</label>
                            <input
                                wire:model="target_1"
                                type="number"
                                step="0.05"
                                class="w-full text-xs font-mono font-bold text-emerald-600 rounded-lg border-emerald-300 dark:border-emerald-900/60 dark:bg-gray-800"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 pt-2">
                        <div>
                            <label class="block text-[11px] font-medium text-emerald-600 mb-1">Target 2 (Extended)</label>
                            <input
                                wire:model="target_2"
                                type="number"
                                step="0.05"
                                class="w-full text-xs font-mono font-bold text-emerald-600 rounded-lg border-emerald-200 dark:border-gray-700 dark:bg-gray-800"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-emerald-600 mb-1">Target 3 (Runner)</label>
                            <input
                                wire:model="target_3"
                                type="number"
                                step="0.05"
                                class="w-full text-xs font-mono font-bold text-emerald-600 rounded-lg border-emerald-200 dark:border-gray-700 dark:bg-gray-800"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Lot Size (Units)</label>
                            <input
                                wire:model="lot_size"
                                type="number"
                                class="w-full text-xs font-mono font-bold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            />
                        </div>
                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">Risk : Reward Ratio</label>
                            <div class="h-[34px] flex items-center px-3 rounded-lg bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 text-xs font-bold text-gray-900 dark:text-white">
                                1 : {{ $risk_reward }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step 4: Distribution Audience & Outlets --}}
                <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm space-y-3">
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400">
                        4. Multi-Channel Distribution Target
                    </label>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300">
                                <input wire:model="distribute_active_clients" type="checkbox" class="rounded text-primary-600 focus:ring-primary-500" />
                                <span>Broadcast to <strong>Active Paid Subscribers</strong></span>
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300">
                                <input wire:model="distribute_trial_leads" type="checkbox" class="rounded text-primary-600 focus:ring-primary-500" />
                                <span>Broadcast to <strong>Active Free Trial Leads</strong></span>
                            </label>
                            <label class="flex items-center gap-2 text-xs font-medium text-gray-700 dark:text-gray-300">
                                <input wire:model="send_email" type="checkbox" class="rounded text-primary-600 focus:ring-primary-500" />
                                <span>Send Detailed Email Research Digest</span>
                            </label>
                        </div>

                        <div>
                            <label class="block text-[11px] font-medium text-gray-500 mb-1">WhatsApp Template</label>
                            <select
                                wire:model="whatsapp_template_key"
                                class="w-full text-xs font-semibold rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
                            >
                                <option value="daily_levels">daily_market_levels (5 params: Name, Instrument, SL, Target, Invalidation)</option>
                                <option value="research_report_ready">research_report_ready (3 params: Name, Title, Portal Link)</option>
                            </select>

                            <div class="mt-3 flex items-center gap-2">
                                <input
                                    wire:model.defer="test_phone"
                                    type="text"
                                    placeholder="+91..."
                                    class="w-full text-xs font-mono rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-800 text-gray-900 dark:text-white"
                                />
                                <button
                                    wire:click="sendTestWhatsApp"
                                    type="button"
                                    class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-bold text-blue-700 bg-blue-50 hover:bg-blue-100 dark:bg-blue-950 dark:text-blue-300 border border-blue-200 dark:border-blue-800 transition"
                                >
                                    Test Send
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            {{-- Right Column: Live Visual Ticket & WhatsApp Preview (5 cols) --}}
            <div class="lg:col-span-5 space-y-6">

                {{-- Visual Trading Signal Card --}}
                <div class="bg-gray-950 text-white rounded-xl p-5 border border-gray-800 shadow-xl relative overflow-hidden">
                    <div class="absolute top-0 right-0 w-36 h-36 bg-gradient-to-br {{ $direction === 'BUY' ? 'from-emerald-500/20' : 'from-rose-500/20' }} to-transparent rounded-full blur-2xl pointer-events-none"></div>

                    <div class="flex items-center justify-between pb-3 border-b border-gray-800">
                        <div class="flex items-center gap-2">
                            <span class="text-[11px] font-mono tracking-widest uppercase text-gray-400">EXPERT STOCKS ADVISORY</span>
                        </div>
                        <span class="px-2.5 py-0.5 rounded text-[10px] font-bold tracking-wider uppercase {{ $direction === 'BUY' ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/40' : 'bg-rose-500/20 text-rose-400 border border-rose-500/40' }}">
                            {{ $direction === 'BUY' ? '🟢 BUY / CALL' : '🔴 SELL / PUT' }}
                        </span>
                    </div>

                    {{-- Instrument & Strategy Title --}}
                    <div class="mt-3">
                        <div class="text-2xl font-black tracking-tight text-white flex items-center justify-between">
                            <span>
                                @if($segment === 'EQUITY_OPTIONS')
                                    {{ $symbol }} {{ $strike_price }} {{ $option_type }}
                                @else
                                    {{ $symbol }}
                                @endif
                            </span>
                            <span class="text-xs font-mono font-medium text-gray-400">LTP ₹{{ number_format($ltp, 2) }}</span>
                        </div>
                        <div class="text-xs text-gray-400 mt-0.5">
                            Strategy: <span class="text-gray-200 font-semibold">{{ str_replace('_', ' ', $strategy) }}</span> ({{ $time_horizon }})
                        </div>
                    </div>

                    {{-- Level Ladder --}}
                    <div class="mt-4 bg-gray-900/90 rounded-lg p-3.5 border border-gray-800 space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-gray-400">Entry Range:</span>
                            <span class="font-mono font-bold text-white text-sm">₹{{ $entry_low }} – ₹{{ $entry_high }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-rose-400 font-semibold">Strict Stop Loss:</span>
                            <span class="font-mono font-bold text-rose-400 text-sm">₹{{ $stop_loss }}</span>
                        </div>
                        <div class="h-px bg-gray-800"></div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-emerald-400 font-semibold">Target 1 (Primary):</span>
                            <span class="font-mono font-bold text-emerald-400 text-sm">₹{{ $target_1 }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-emerald-400/80">Target 2 (Extended):</span>
                            <span class="font-mono font-bold text-emerald-400/80">₹{{ $target_2 }}</span>
                        </div>
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-emerald-400/60">Target 3 (Runner):</span>
                            <span class="font-mono font-bold text-emerald-400/60">₹{{ $target_3 }}</span>
                        </div>
                        <div class="h-px bg-gray-800"></div>
                        <div class="flex items-center justify-between text-[11px] text-gray-400">
                            <span>Lot Size: <strong class="text-white">{{ $lot_size }} units</strong></span>
                            <span>R:R: <strong class="text-white">1 : {{ $risk_reward }}</strong></span>
                        </div>
                    </div>

                    {{-- Rationale Preview --}}
                    <div class="mt-3 text-[11px] text-gray-400 leading-relaxed">
                        {{ $summary_input }}
                    </div>

                    {{-- SEBI Disclaimer --}}
                    <div class="mt-3 pt-3 border-t border-gray-800/80 text-[10px] text-gray-500 leading-tight">
                        SEBI Registered RA Desk • Author & Approver Separation Enforced • Market investments subject to risk.
                    </div>
                </div>

                {{-- WhatsApp Message Preview --}}
                <div class="bg-[#EFEAE2] dark:bg-gray-900 border border-gray-300 dark:border-gray-800 rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-1.5 text-xs font-bold text-emerald-800 dark:text-emerald-400">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.664-.699c.971.53 1.77.813 2.796.814 3.184 0 5.77-2.587 5.77-5.767 0-3.181-2.586-5.766-5.77-5.766zm6.812 5.767c0 3.754-3.056 6.81-6.812 6.81-.979 0-1.928-.211-2.784-.616l-3.076.808.82-2.996c-.469-.914-.72-1.94-.72-3.006 0-3.754 3.056-6.81 6.812-6.81 3.756 0 6.812 3.056 6.812 6.81z"/></svg>
                            Live WhatsApp Message Preview
                        </div>
                        <span class="text-[10px] text-gray-500 font-mono">{{ $whatsapp_template_key }}</span>
                    </div>

                    <div class="bg-white dark:bg-gray-800 rounded-lg p-3.5 shadow text-xs font-sans text-gray-800 dark:text-gray-200 space-y-2 border-l-4 border-emerald-500">
                        <p class="font-bold text-gray-900 dark:text-white">
                            🔔 EXPERT STOCKS ADVISORY ALERT
                        </p>
                        <p>
                            Hello <strong>Trader</strong>,
                        </p>
                        @if($whatsapp_template_key === 'daily_levels')
                            <p>
                                🎯 <strong>{{ $direction }} Setup</strong>: {{ $segment === 'EQUITY_OPTIONS' ? "{$symbol} {$strike_price} {$option_type}" : $symbol }}
                            </p>
                            <p class="font-mono text-[11px] bg-gray-50 dark:bg-gray-900 p-2 rounded border border-gray-200 dark:border-gray-700">
                                • Entry: ₹{{ $entry_low }} – ₹{{ $entry_high }}<br>
                                • Stop Loss: ₹{{ $stop_loss }}<br>
                                • Target 1: ₹{{ $target_1 }} | T2: ₹{{ $target_2 }}<br>
                                • Risk/Reward: 1 : {{ $risk_reward }}
                            </p>
                            <p class="text-[11px] text-gray-500">
                                Invalidation: Sustained close beyond ₹{{ $stop_loss }}.
                            </p>
                        @else
                            <p>
                                {{ $title_input }}
                            </p>
                            <p class="text-[11px] text-gray-600 dark:text-gray-400">
                                Detailed technical report and trade management plan is ready in your portal.
                            </p>
                        @endif
                        <p class="text-[10px] text-gray-400 pt-1 border-t border-gray-100 dark:border-gray-700">
                            SEBI RA Desk • https://expertstocks.in/portal
                        </p>
                    </div>
                </div>

                {{-- Last Execution Card (if triggered) --}}
                @if($last_execution)
                    <div class="bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-300 dark:border-emerald-800 rounded-xl p-4 shadow-sm text-xs">
                        <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-300 font-bold mb-1">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            Dispatched Broadcast Summary
                        </div>
                        <div class="space-y-1 text-emerald-900 dark:text-emerald-200 mt-2 font-mono text-[11px]">
                            <div>Report Code: <strong>{{ $last_execution['report_code'] }}</strong> (v{{ $last_execution['version'] }})</div>
                            <div>Recipients Queued: <strong>{{ $last_execution['dispatched_count'] }}</strong></div>
                            <div>Content Hash: {{ $last_execution['hash'] }}</div>
                            <div class="text-[10px] text-emerald-700 dark:text-emerald-400 mt-1">Dispatched at {{ $last_execution['timestamp'] }}</div>
                        </div>
                    </div>
                @endif

            </div>

        </div>

        {{-- Bottom Section: Recent Signals & Research Reports Audit Table --}}
        <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-xl p-5 shadow-sm">
            <div class="flex items-center justify-between mb-4">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">
                        Recent Published Advisory Reports & Signal Audit
                    </h3>
                    <p class="text-xs text-gray-500">Live records from SEBI compliance and distribution ledger</p>
                </div>
                <a
                    href="{{ url('/office/research-reports') }}"
                    class="text-xs font-semibold text-primary-600 hover:text-primary-500 flex items-center gap-1"
                >
                    View All Reports ↗
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-gray-50 dark:bg-gray-800 text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-200 dark:border-gray-700">
                        <tr>
                            <th class="py-2.5 px-3">Report Code</th>
                            <th class="py-2.5 px-3">Title / Setup</th>
                            <th class="py-2.5 px-3">Direction</th>
                            <th class="py-2.5 px-3">Entry Zone</th>
                            <th class="py-2.5 px-3">Stop Loss</th>
                            <th class="py-2.5 px-3">Target 1</th>
                            <th class="py-2.5 px-3">Status</th>
                            <th class="py-2.5 px-3">Published At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 font-mono">
                        @forelse($this->recentPublishedReports as $rep)
                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
                                <td class="py-2 px-3 font-bold text-primary-600">{{ $rep['report_code'] }}</td>
                                <td class="py-2 px-3 font-sans text-gray-800 dark:text-gray-200 font-medium">{{ $rep['title'] }}</td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $rep['direction'] === 'BUY' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' }}">
                                        {{ $rep['direction'] }}
                                    </span>
                                </td>
                                <td class="py-2 px-3">{{ $rep['entry'] }}</td>
                                <td class="py-2 px-3 text-rose-600 font-semibold">{{ $rep['sl'] }}</td>
                                <td class="py-2 px-3 text-emerald-600 font-semibold">{{ $rep['target'] }}</td>
                                <td class="py-2 px-3">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300">
                                        {{ $rep['status'] }}
                                    </span>
                                </td>
                                <td class="py-2 px-3 font-sans text-gray-500">{{ $rep['published_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="py-4 text-center text-gray-400 font-sans">
                                    No published signals yet. Click "Publish & Broadcast Signal" to generate one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</x-filament-panels::page>
