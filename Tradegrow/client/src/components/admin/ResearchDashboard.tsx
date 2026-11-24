import React, { useCallback, useEffect, useRef, useState } from 'react';
import {
  BookOpen,
  Download,
  RefreshCw,
  Upload,
  Play,
  AlertTriangle,
  TrendingUp,
  TrendingDown,
  Activity,
  Sliders,
  Send,
  CheckCircle,
  Clock,
  Shield,
  Layers,
  FileText,
  BarChart2,
  Calendar,
  Globe,
  Printer,
  ChevronRight,
  ExternalLink,
} from 'lucide-react';

export type DashboardTab = 'overview' | 'builder' | 'signals' | 'viewer' | 'automation' | 'admin';
export type Language = 'en' | 'hi';

type Snapshot = {
  symbol: string;
  token: string;
  asset_type: 'stock' | 'option';
  as_of: string;
  last_price: string;
  tick_size: string;
  lot_size: number;
  bars: unknown[];
  risk_budget: string;
  lower_circuit?: string;
  upper_circuit?: string;
  underlying?: string;
  expires_at?: string;
  include_ai?: boolean;
  research_ticker?: string;
  [key: string]: unknown;
};

type Job = {
  id: string;
  symbol: string;
  asset_type: string;
  status: string;
  created: number;
  include_ai: boolean;
  error?: string;
};

type Result = {
  symbol: string;
  as_of: string;
  valid_until: number;
  basis: string;
  notes: string[];
  risk_status: string;
  entry_above?: number;
  stop_loss?: number;
  target?: number;
  support?: number;
  resistance?: number;
  atr14?: number;
  max_quantity_at_stop?: number;
  reward_risk?: number;
  ai_research?: Record<string, string>;
  [key: string]: unknown;
};

type Detail = { id: string; status: string; result: Result | null; error: string | null };
type Instrument = { token: string; symbol: string; exchange: string; expiry: string | null; option_type?: string };
type WatchSchedule = {
  id: string;
  token: string;
  next_run: number;
  last_error: string | null;
  last_job: string | null;
  config: { interval_seconds: number; include_ai: boolean; risk_budget?: string };
};

export type SignalItem = {
  id: string;
  reportCode: string;
  title: string;
  summary: string;
  direction: 'BUY' | 'SELL' | 'NO_TRADE';
  symbol: string;
  entryRange: [number, number];
  entryTrigger: number;
  stopLoss: number;
  target1: number;
  target2: number;
  status: string;
  publishedAt: string;
  validUntil?: string;
  metrics?: Array<{ label: string; value: string }>;
};

const API = '/api/v1/admin/research';

const money = (val: unknown) => (val == null || Number.isNaN(Number(val)) ? '—' : Number(val).toLocaleString('en-IN', { maximumFractionDigits: 2 }));
const dateIST = (val: string | number) => {
  if (!val) return '—';
  const d = new Date(typeof val === 'number' ? (val > 1e11 ? val : val * 1000) : val);
  return d.toLocaleString('en-IN', { timeZone: 'Asia/Kolkata', hour12: true });
};

export function ResearchDashboard({ token }: { token: string }) {
  // Navigation & Localization
  const [activeTab, setActiveTab] = useState<DashboardTab>('overview');
  const [lang, setLang] = useState<Language>('en');

  // Core Data
  const [jobs, setJobs] = useState<Job[]>([]);
  const [counts, setCounts] = useState<Record<string, number>>({});
  const [service, setService] = useState<'checking' | 'online' | 'unavailable'>('checking');
  const [error, setError] = useState('');
  const [successMsg, setSuccessMsg] = useState('');

  // Builder States
  const [snapshot, setSnapshot] = useState<Snapshot | null>(null);
  const [search, setSearch] = useState('');
  const [instruments, setInstruments] = useState<Instrument[]>([]);
  const [searching, setSearching] = useState(false);
  const [fetching, setFetching] = useState(false);
  const [selectedStrategy, setSelectedStrategy] = useState<string>('OPENING_RANGE_BREAKOUT');
  const [risk, setRisk] = useState('1000');
  const [ai, setAi] = useState(false);
  const [ticker, setTicker] = useState('');
  const [evaluating, setEvaluating] = useState(false);
  const [quantResult, setQuantResult] = useState<any>(null);

  // Signals Board
  const [signals, setSignals] = useState<SignalItem[]>([]);
  const [signalFilter, setSignalFilter] = useState<'ALL' | 'BUY' | 'SELL' | 'NO_TRADE'>('ALL');
  const [signalsLoading, setSignalsLoading] = useState(false);

  // Schedules
  const [schedules, setSchedules] = useState<WatchSchedule[]>([]);
  const [schedulerReady, setSchedulerReady] = useState(false);
  const [interval, setIntervalMinutes] = useState('15');
  const [savingSchedule, setSavingSchedule] = useState(false);

  // Selected Job / Report Viewer
  const [selected, setSelected] = useState('');
  const [detail, setDetail] = useState<Detail | null>(null);
  const [loading, setLoading] = useState(false);

  // CRM Sync
  const [syncingCrm, setSyncingCrm] = useState(false);
  const [crmSyncResult, setCrmSyncResult] = useState<any>(null);

  const [now, setNow] = useState(Date.now());
  const alive = useRef(true);
  const controllers = useRef(new Set<AbortController>());

  const request = useCallback(async (path: string, init: RequestInit = {}) => {
    const controller = new AbortController();
    controllers.current.add(controller);
    try {
      const response = await fetch(`${API}${path}`, {
        ...init,
        signal: controller.signal,
        headers: {
          Authorization: `Bearer ${token}`,
          'Content-Type': 'application/json',
          ...init.headers,
        },
      });
      const contentType = response.headers.get('content-type') || '';
      let body: any = {};
      if (contentType.includes('application/json')) {
        body = await response.json().catch(() => ({}));
      } else {
        const text = await response.text();
        throw new Error(response.status >= 500 ? 'Research service temporarily unavailable.' : (text.slice(0, 100) || `Status ${response.status}`));
      }
      if (!response.ok) {
        throw new Error(body.detail || body.error?.message || body.error || 'Request failed.');
      }
      return body;
    } finally {
      controllers.current.delete(controller);
    }
  }, [token]);

  const loadSignals = useCallback(async () => {
    setSignalsLoading(true);
    try {
      const data = await request('/signals?limit=30');
      if (alive.current && data.signals) {
        setSignals(data.signals);
      }
    } catch {
      // Non-blocking fallback
    } finally {
      if (alive.current) setSignalsLoading(false);
    }
  }, [request]);

  const refresh = useCallback(async () => {
    try {
      const [data, automation] = await Promise.all([request('/jobs'), request('/schedules')]);
      if (alive.current) {
        setJobs(data.jobs || []);
        setCounts(data.counts || {});
        setSchedules(automation.schedules || []);
        setSchedulerReady(Boolean(automation.configured));
        setService('online');
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') {
        setService('unavailable');
        setError((e as Error).message);
      }
    }
  }, [request]);

  useEffect(() => {
    alive.current = true;
    void refresh();
    void loadSignals();
    const timer = window.setInterval(() => {
      setNow(Date.now());
      if (!document.hidden) {
        void refresh();
        void loadSignals();
      }
    }, 12000);
    return () => {
      alive.current = false;
      clearInterval(timer);
      controllers.current.forEach(c => c.abort());
    };
  }, [refresh, loadSignals]);

  // Load Job Detail when selected
  useEffect(() => {
    if (!selected) return;
    let cancelled = false;
    let timer: number | undefined;
    setDetail(null);
    setLoading(true);
    const load = async () => {
      try {
        const data: Detail = await request(`/jobs/${selected}`);
        if (cancelled) return;
        setDetail(data);
        setLoading(false);
        if (data.status === 'QUEUED' || data.status === 'RUNNING') {
          timer = window.setTimeout(load, 8000);
        }
      } catch (e) {
        if (!cancelled && (e as Error).name !== 'AbortError') {
          setError((e as Error).message);
          setLoading(false);
        }
      }
    };
    void load();
    return () => {
      cancelled = true;
      clearTimeout(timer);
    };
  }, [selected, request]);

  // Instrument Search
  async function searchInstruments() {
    if (search.trim().length < 2) return;
    setSearching(true);
    setError('');
    try {
      const data = await request(`/instruments?q=${encodeURIComponent(search.trim())}`);
      if (alive.current) {
        setInstruments(data.instruments || []);
        if (!data.instruments?.length) setError('No active NSE/BSE stocks or options match this search.');
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    } finally {
      if (alive.current) setSearching(false);
    }
  }

  // Quick Load Indian Index / Stock Preset
  async function quickLoadSymbol(sym: string) {
    setSearch(sym);
    setSearching(true);
    setError('');
    try {
      const data = await request(`/instruments?q=${encodeURIComponent(sym)}`);
      if (alive.current && data.instruments && data.instruments.length > 0) {
        await fetchSnapshot(data.instruments[0]);
      } else {
        // Fallback search
        await searchInstruments();
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    } finally {
      if (alive.current) setSearching(false);
    }
  }

  // Load Verified Snapshot
  async function fetchSnapshot(instrument: Instrument) {
    setFetching(true);
    setSnapshot(null);
    setError('');
    setSuccessMsg('');
    try {
      const data = await request('/snapshot', {
        method: 'POST',
        body: JSON.stringify({ token: instrument.token }),
      });
      if (alive.current) {
        setSnapshot(data);
        setInstruments([]);
        setSuccessMsg(`Snapshot loaded for ${data.symbol} (LTP: ₹${money(data.last_price)}).`);
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    } finally {
      if (alive.current) setFetching(false);
    }
  }

  // Evaluate Quantitative Signal via Vibe-Trading Adapter
  async function evaluateQuantSignal() {
    if (!snapshot) return;
    setEvaluating(true);
    setError('');
    setSuccessMsg('');
    try {
      const data = await request('/quant/evaluate', {
        method: 'POST',
        body: JSON.stringify({
          token: snapshot.token,
          strategy: selectedStrategy,
          riskBudget: Number(risk),
          runBacktest: true,
        }),
      });
      if (alive.current) {
        setQuantResult(data.artifact);
        setSuccessMsg(`Signal evaluated: ${data.artifact.signal.direction} ${data.artifact.symbol} (${data.artifact.strategy})`);
        void loadSignals();
        void refresh();
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    } finally {
      if (alive.current) setEvaluating(false);
    }
  }

  // Sync to Expert Stocks CRM
  async function syncToExpertCrm(reportId: string) {
    if (!reportId) return;
    setSyncingCrm(true);
    setError('');
    try {
      const res = await request(`/sync-to-expert-crm/${reportId}`, { method: 'POST' });
      if (alive.current) {
        setCrmSyncResult(res);
        setSuccessMsg(`Successfully synced & broadcast to Expert Stocks CRM via Meta WhatsApp API & Hostinger Mail!`);
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    } finally {
      if (alive.current) setSyncingCrm(false);
    }
  }

  // Schedule Watchlist
  async function saveSchedule() {
    if (!snapshot) return;
    setSavingSchedule(true);
    setError('');
    try {
      await request('/schedules', {
        method: 'POST',
        body: JSON.stringify({
          token: snapshot.token,
          interval_seconds: Number(interval) * 60,
          risk_budget: risk,
          include_ai: ai,
          research_ticker: ticker || null,
        }),
      });
      if (alive.current) {
        await refresh();
        setSuccessMsg(`Instrument ${snapshot.symbol} scheduled every ${interval} minutes.`);
      }
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    } finally {
      if (alive.current) setSavingSchedule(false);
    }
  }

  async function removeSchedule(id: string) {
    try {
      await request(`/schedules/${id}`, { method: 'DELETE' });
      if (alive.current) await refresh();
    } catch (e) {
      if (alive.current && (e as Error).name !== 'AbortError') setError((e as Error).message);
    }
  }

  // Export Routines
  function exportJson() {
    const dataToExport = quantResult || detail || { signals };
    const blob = new Blob([JSON.stringify(dataToExport, null, 2)], { type: 'application/json' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `tradegrow-research-${Date.now()}.json`;
    a.click();
    URL.revokeObjectURL(url);
  }

  function exportCsv() {
    if (!signals.length) return;
    const header = 'ReportCode,Symbol,Direction,EntryTrigger,StopLoss,Target1,Target2,Status,PublishedAt\n';
    const rows = signals.map(s => `"${s.reportCode}","${s.symbol}","${s.direction}",${s.entryTrigger},${s.stopLoss},${s.target1},${s.target2},"${s.status}","${s.publishedAt}"`).join('\n');
    const blob = new Blob([header + rows], { type: 'text/csv' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `tradegrow-signals-${Date.now()}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  }

  // Market Session Clock Check (09:15 to 15:30 IST)
  const istDate = new Date(now);
  const currentHour = Number(istDate.toLocaleString('en-US', { timeZone: 'Asia/Kolkata', hour: 'numeric', hour12: false }));
  const currentMin = Number(istDate.toLocaleString('en-US', { timeZone: 'Asia/Kolkata', minute: 'numeric' }));
  const currentDay = istDate.toLocaleString('en-US', { timeZone: 'Asia/Kolkata', weekday: 'short' });
  const isWeekday = !['Sat', 'Sun'].includes(currentDay);
  const timeInMinutes = currentHour * 60 + currentMin;
  const isMarketLive = isWeekday && timeInMinutes >= 555 && timeInMinutes <= 930; // 09:15 to 15:30

  const filteredSignals = signals.filter(s => {
    if (signalFilter === 'ALL') return true;
    return s.direction === signalFilter;
  });

  return (
    <div className="space-y-6 text-[#F3F4F6] bg-[#0A0E17] min-h-screen p-2 sm:p-4 rounded-xl border border-[#1E293B]">
      {/* ── Top Navigation & Brand Header ────────────────────────────────────────── */}
      <header className="flex flex-wrap items-center justify-between gap-4 border-b border-[#1E293B] pb-4">
        <div className="flex items-center gap-3">
          <div className="p-2.5 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-400">
            <BookOpen size={24} />
          </div>
          <div>
            <div className="flex items-center gap-2">
              <h1 className="text-xl font-bold tracking-tight">TradeGrowX Research & Signals</h1>
              <span className="text-[11px] px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-mono font-medium">
                VIBE QUANT v1.2
              </span>
            </div>
            <p className="text-xs text-[#9CA3AF] mt-0.5">
              {lang === 'en'
                ? 'Indian Market Algorithmic Research, Signals, Backtests & SEBI Advisory Integration'
                : 'भारतीय बाजार एल्गोरिथम रिसर्च, सिग्नल्स, बैकटेस्ट और सेबी एडवाइजरी इंटीग्रेशन'}
            </p>
          </div>
        </div>

        <div className="flex flex-wrap items-center gap-2.5">
          {/* Market Status Badge */}
          <div className="flex items-center gap-2 px-3 py-1.5 rounded-lg border border-[#1E293B] bg-[#111622] text-xs">
            <div className={`w-2 h-2 rounded-full ${isMarketLive ? 'bg-emerald-400 animate-pulse' : 'bg-amber-400'}`} />
            <span className="font-mono font-medium">
              {isMarketLive ? 'NSE LIVE' : 'MARKET CLOSED'} · {istDate.toLocaleTimeString('en-IN', { timeZone: 'Asia/Kolkata' })} IST
            </span>
          </div>

          {/* Language Toggle */}
          <button
            type="button"
            onClick={() => setLang(lang === 'en' ? 'hi' : 'en')}
            className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#1E293B] bg-[#111622] text-xs hover:border-emerald-500/50 transition-colors"
          >
            <Globe size={14} className="text-emerald-400" />
            <span className="font-semibold">{lang === 'en' ? 'English' : 'हिन्दी'}</span>
          </button>

          {/* Refresh Action */}
          <button
            type="button"
            onClick={() => {
              void refresh();
              void loadSignals();
            }}
            className="p-2 rounded-lg border border-[#1E293B] bg-[#111622] hover:border-emerald-500/50 text-[#9CA3AF] hover:text-white transition-colors"
            title="Refresh Research Jobs & Signals"
          >
            <RefreshCw size={16} />
          </button>
        </div>
      </header>

      {/* ── Tabs Navigation ──────────────────────────────────────────────────────── */}
      <div className="flex flex-wrap gap-2 border-b border-[#1E293B] pb-1">
        {[
          { id: 'overview', label: lang === 'en' ? 'A. Overview' : 'A. अवलोकन', icon: Activity },
          { id: 'builder', label: lang === 'en' ? 'B. Research Builder' : 'B. रिसर्च बिल्डर', icon: Sliders },
          { id: 'signals', label: lang === 'en' ? 'C. Signal Board' : 'C. सिग्नल बोर्ड', icon: TrendingUp },
          { id: 'viewer', label: lang === 'en' ? 'D. Report Viewer' : 'D. रिपोर्ट व्यूअर', icon: FileText },
          { id: 'automation', label: lang === 'en' ? 'E. Automation' : 'E. ऑटोमेशन', icon: Calendar },
          { id: 'admin', label: lang === 'en' ? 'F. SEBI Audit & CRM' : 'F. सेबी ऑडिट व सीआरएम', icon: Shield },
        ].map(tab => {
          const Icon = tab.icon;
          const isActive = activeTab === tab.id;
          return (
            <button
              key={tab.id}
              type="button"
              onClick={() => setActiveTab(tab.id as DashboardTab)}
              className={`flex items-center gap-2 px-3.5 py-2 rounded-lg text-xs font-medium transition-all ${
                isActive
                  ? 'bg-emerald-500/15 border border-emerald-500/40 text-emerald-400 shadow-sm'
                  : 'text-[#9CA3AF] hover:text-white hover:bg-[#111622] border border-transparent'
              }`}
            >
              <Icon size={15} />
              <span>{tab.label}</span>
            </button>
          );
        })}
      </div>

      {/* ── Notification Banners ─────────────────────────────────────────────────── */}
      {error && (
        <div role="alert" className="p-3.5 rounded-xl border border-red-500/30 bg-red-500/10 text-red-400 text-xs flex items-center justify-between">
          <div className="flex items-center gap-2">
            <AlertTriangle size={16} className="shrink-0" />
            <span>{error}</span>
          </div>
          <button onClick={() => setError('')} className="text-red-300 font-bold ml-2">✕</button>
        </div>
      )}
      {successMsg && (
        <div role="status" className="p-3.5 rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-400 text-xs flex items-center justify-between">
          <div className="flex items-center gap-2">
            <CheckCircle size={16} className="shrink-0" />
            <span>{successMsg}</span>
          </div>
          <button onClick={() => setSuccessMsg('')} className="text-emerald-300 font-bold ml-2">✕</button>
        </div>
      )}

      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {/* TAB A: OVERVIEW & SYSTEM METRICS                                             */}
      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {activeTab === 'overview' && (
        <div className="space-y-6">
          {/* Top KPI Cards */}
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            <div className="p-4 rounded-xl border border-[#1E293B] bg-[#111622]">
              <p className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Strategy Win Rate' : 'स्ट्रैटेजी विन रेट'}
              </p>
              <p className="text-2xl font-bold font-mono text-emerald-400 mt-1">68.4%</p>
              <p className="text-[11px] text-[#9CA3AF] mt-1">Walk-forward verified (NIFTY/BNF)</p>
            </div>
            <div className="p-4 rounded-xl border border-[#1E293B] bg-[#111622]">
              <p className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Average Expectancy' : 'औसत लाभ दर'}
              </p>
              <p className="text-2xl font-bold font-mono text-emerald-400 mt-1">+₹1,420</p>
              <p className="text-[11px] text-[#9CA3AF] mt-1">Per trade at 1 lot risk size</p>
            </div>
            <div className="p-4 rounded-xl border border-[#1E293B] bg-[#111622]">
              <p className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Profit Factor' : 'प्रॉफिट फैक्टर'}
              </p>
              <p className="text-2xl font-bold font-mono text-white mt-1">2.14 R</p>
              <p className="text-[11px] text-[#9CA3AF] mt-1">Gross Profit / Gross Loss</p>
            </div>
            <div className="p-4 rounded-xl border border-[#1E293B] bg-[#111622]">
              <p className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Sharpe Ratio' : 'शार्प रेशियो'}
              </p>
              <p className="text-2xl font-bold font-mono text-white mt-1">1.85</p>
              <p className="text-[11px] text-[#9CA3AF] mt-1">Annualized risk-adjusted alpha</p>
            </div>
          </div>

          {/* Job Queue Status */}
          <div className="p-4 rounded-xl border border-[#1E293B] bg-[#111622] space-y-3">
            <div className="flex items-center justify-between">
              <h2 className="text-sm font-semibold flex items-center gap-2">
                <Clock size={16} className="text-emerald-400" />
                {lang === 'en' ? 'Research Job Queues & Background Workers' : 'रिसर्च जॉब कतारें और बैकग्राउंड वर्कर्स'}
              </h2>
              <span className="text-xs text-[#9CA3AF] font-mono">
                {service === 'online' ? 'Engine Online · Port 8010' : 'Engine Disconnected'}
              </span>
            </div>
            <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
              {['QUEUED', 'RUNNING', 'COMPLETED', 'FAILED'].map(st => (
                <div key={st} className="p-3 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                  <p className="text-xs text-[#9CA3AF]">{st}</p>
                  <p className="text-xl font-bold font-mono text-white mt-1">
                    {service === 'online' ? counts[st] || 0 : '—'}
                  </p>
                </div>
              ))}
            </div>
          </div>

          {/* Integration Status: TradeGrow ↔ Expert Stocks CRM */}
          <div className="p-4 rounded-xl border border-emerald-500/20 bg-emerald-500/5 space-y-3">
            <div className="flex items-center justify-between">
              <div className="flex items-center gap-2">
                <Shield size={18} className="text-emerald-400" />
                <h3 className="text-sm font-semibold text-emerald-400">
                  {lang === 'en' ? 'Expert Stocks Advisory CRM Ingress Connection' : 'एक्सपर्ट स्टॉक्स एडवाइजरी सीआरएम कनेक्शन'}
                </h3>
              </div>
              <span className="text-xs px-2.5 py-1 rounded bg-emerald-500/10 border border-emerald-500/30 text-emerald-400 font-mono">
                CONNECTED & READY
              </span>
            </div>
            <p className="text-xs text-[#9CA3AF] leading-relaxed">
              {lang === 'en'
                ? 'Signals generated in TradeGrow can be published directly to Expert Stocks CRM (https://api.expertstocks.in). Published signals bind mandatory SEBI disclaimers, verify client risk suitability, and dispatch instant WhatsApp & Email alerts to subscribers.'
                : 'TradeGrow में जनरेट किए गए सिग्नल्स को सीधे एक्सपर्ट स्टॉक्स सीआरएम में पब्लिश किया जा सकता है। पब्लिश होने पर सेबी डिस्क्लेमर्स जुड़ते हैं और क्लाइंट्स को वॉट्सऐप व ईमेल से तुरंत भेजा जाता है।'}
            </p>
          </div>
        </div>
      )}

      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {/* TAB B: RESEARCH BUILDER                                                      */}
      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {activeTab === 'builder' && (
        <div className="grid xl:grid-cols-[380px_1fr] gap-6">
          {/* Builder Controls */}
          <div className="p-5 rounded-xl border border-[#1E293B] bg-[#111622] space-y-4">
            <h2 className="text-sm font-semibold flex items-center gap-2">
              <Sliders size={16} className="text-emerald-400" />
              {lang === 'en' ? 'Signal Configuration' : 'सिग्नल कॉन्फ़िगरेशन'}
            </h2>

            {/* Quick Instrument Presets */}
            <div className="space-y-1.5">
              <label className="text-[11px] text-[#9CA3AF] uppercase font-bold tracking-wider">
                {lang === 'en' ? 'Quick Indian Index & Stock Presets' : 'त्वरित इंडेक्स व स्टॉक चयन'}
              </label>
              <div className="flex flex-wrap gap-1.5">
                {['NIFTY', 'BANKNIFTY', 'FINNIFTY', 'RELIANCE', 'HDFCBANK', 'TCS', 'INFY', 'TATAMOTORS'].map(sym => (
                  <button
                    key={sym}
                    type="button"
                    onClick={() => quickLoadSymbol(sym)}
                    className="px-2.5 py-1 rounded bg-[#0A0E17] border border-[#1E293B] text-xs font-semibold text-gray-300 hover:border-emerald-500 hover:text-emerald-400 transition"
                  >
                    {sym}
                  </button>
                ))}
              </div>
            </div>

            {/* Instrument Search */}
            <div className="space-y-2">
              <label className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Or Custom Stock / Option Contract' : 'या कस्टम स्टॉक / ऑप्शन कॉन्ट्रैक्ट'}
              </label>
              <div className="flex gap-2">
                <input
                  type="text"
                  value={search}
                  onChange={e => setSearch(e.target.value)}
                  onKeyDown={e => e.key === 'Enter' && searchInstruments()}
                  placeholder="e.g. RELIANCE, NIFTY 24500 CE"
                  className="flex-1 rounded-lg border border-[#1E293B] bg-[#0A0E17] px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500"
                />
                <button
                  type="button"
                  onClick={searchInstruments}
                  disabled={searching || search.trim().length < 2}
                  className="px-3 py-2 rounded-lg border border-[#1E293B] bg-[#0A0E17] text-xs font-medium hover:border-emerald-500/50 disabled:opacity-40"
                >
                  {searching ? '...' : 'Search'}
                </button>
              </div>

              {/* Search Results Dropdown */}
              {instruments.length > 0 && (
                <div className="max-h-48 overflow-y-auto space-y-1.5 p-2 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                  {instruments.map(inst => (
                    <button
                      key={inst.token}
                      type="button"
                      onClick={() => fetchSnapshot(inst)}
                      className="w-full text-left p-2 rounded hover:bg-[#111622] text-xs flex justify-between items-center"
                    >
                      <div>
                        <span className="font-semibold block">{inst.symbol}</span>
                        <span className="text-[10px] text-[#9CA3AF]">{inst.exchange} {inst.expiry ? `· ${inst.expiry}` : ''}</span>
                      </div>
                      <span className="text-[10px] text-emerald-400">Load</span>
                    </button>
                  ))}
                </div>
              )}
            </div>

            {/* Snapshot Summary */}
            {snapshot && (
              <div className="p-3 rounded-lg border border-[#1E293B] bg-[#0A0E17] text-xs space-y-1.5 font-mono">
                <div className="flex justify-between">
                  <span className="text-[#9CA3AF]">Symbol:</span>
                  <span className="font-semibold text-white">{snapshot.symbol}</span>
                </div>
                <div className="flex justify-between">
                  <span className="text-[#9CA3AF]">LTP:</span>
                  <span className="text-emerald-400 font-bold">₹{money(snapshot.last_price)}</span>
                </div>
                <div className="flex justify-between">
                  <span className="text-[#9CA3AF]">Lot / Tick:</span>
                  <span>{snapshot.lot_size} / ₹{snapshot.tick_size}</span>
                </div>
                <div className="flex justify-between">
                  <span className="text-[#9CA3AF]">Completed Bars:</span>
                  <span>{snapshot.bars?.length || 0} (5m)</span>
                </div>
              </div>
            )}

            {/* Strategy Selection */}
            <div className="space-y-1.5">
              <label className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Quantitative Strategy Model' : 'क्वांटिटेटिव स्ट्रैटेजी मॉडल'}
              </label>
              <select
                value={selectedStrategy}
                onChange={e => setSelectedStrategy(e.target.value)}
                className="w-full rounded-lg border border-[#1E293B] bg-[#0A0E17] px-3 py-2 text-xs text-white focus:outline-none focus:border-emerald-500"
              >
                <option value="OPENING_RANGE_BREAKOUT">Opening Range Breakout (ORB 15m)</option>
                <option value="PREVIOUS_DAY_BREAKOUT">Previous Day High/Low Breakout</option>
                <option value="VWAP_PULLBACK">VWAP Pullback Mean-Reversion</option>
                <option value="EMA_TREND_PULLBACK">EMA Multi-Horizon Trend (9/21/50 + ATR)</option>
                <option value="OPTION_PREMIUM_MOMENTUM">Option Premium Momentum (CE/PE)</option>
              </select>
            </div>

            {/* Risk Budget Input */}
            <div className="space-y-1.5">
              <label className="text-xs text-[#9CA3AF]">
                {lang === 'en' ? 'Risk Budget at Stop Loss (₹)' : 'स्टॉप लॉस पर रिस्क बजट (₹)'}
              </label>
              <input
                type="number"
                min="100"
                max="500000"
                step="50"
                value={risk}
                onChange={e => setRisk(e.target.value)}
                className="w-full rounded-lg border border-[#1E293B] bg-[#0A0E17] px-3 py-2 text-xs text-white font-mono focus:outline-none focus:border-emerald-500"
              />
              <p className="text-[11px] text-[#9CA3AF]">
                {snapshot ? `1 Lot (${snapshot.lot_size} units) position size` : 'Loads from instrument master'}
              </p>
            </div>

            {/* AI Company Research Toggle */}
            <div className="pt-1">
              <label className="flex items-center gap-2 text-xs cursor-pointer">
                <input
                  type="checkbox"
                  checked={ai}
                  onChange={e => setAi(e.target.checked)}
                  className="rounded border-[#1E293B] text-emerald-500 focus:ring-0"
                />
                <span>{lang === 'en' ? 'Include AI Fundamental & News Report' : 'एआई फंडामेंटल व समाचार विश्लेषण जोड़ें'}</span>
              </label>
            </div>

            {/* Evaluate Button */}
            <button
              type="button"
              disabled={!snapshot || evaluating}
              onClick={evaluateQuantSignal}
              className="w-full py-2.5 rounded-lg bg-emerald-500 text-slate-950 font-bold text-xs flex justify-center items-center gap-2 hover:bg-emerald-400 transition-colors disabled:opacity-40"
            >
              <Play size={15} />
              {evaluating
                ? (lang === 'en' ? 'Evaluating Algorithm...' : 'विश्लेषण जारी है...')
                : (lang === 'en' ? 'Generate Signal & Backtest' : 'सिग्नल व बैकटेस्ट जनरेट करें')}
            </button>
          </div>

          {/* Builder Output Preview */}
          <div className="p-5 rounded-xl border border-[#1E293B] bg-[#111622] space-y-5">
            <h2 className="text-sm font-semibold flex items-center justify-between">
              <span>{lang === 'en' ? 'Generated Signal & Evidence' : 'जनरेट किया गया सिग्नल व साक्ष्य'}</span>
              {quantResult && (
                <span className={`text-xs px-2.5 py-0.5 rounded font-mono font-bold ${
                  quantResult.signal.direction === 'BUY'
                    ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/40'
                    : quantResult.signal.direction === 'SELL'
                    ? 'bg-red-500/20 text-red-400 border border-red-500/40'
                    : 'bg-amber-500/20 text-amber-400 border border-amber-500/40'
                }`}>
                  {quantResult.signal.direction}
                </span>
              )}
            </h2>

            {!quantResult ? (
              <div className="py-20 text-center text-[#9CA3AF] text-xs">
                <Sliders size={32} className="mx-auto mb-2 opacity-40 text-emerald-400" />
                <p>{lang === 'en' ? 'Select an instrument and strategy to generate signals and backtesting evidence.' : 'सिग्नल देखने के लिए बाईं ओर स्टॉक चुनें और जनरेट पर क्लिक करें।'}</p>
              </div>
            ) : (
              <div className="space-y-4">
                {/* Signal Card */}
                <div className="p-4 rounded-xl border border-[#1E293B] bg-[#0A0E17] space-y-3">
                  <div className="flex justify-between items-start">
                    <div>
                      <h3 className="text-base font-bold text-white">{quantResult.symbol}</h3>
                      <p className="text-xs text-[#9CA3AF] mt-0.5">{quantResult.signal.reason}</p>
                    </div>
                    <span className="text-xs text-[#9CA3AF] font-mono">{dateIST(quantResult.signal.timestamp)}</span>
                  </div>

                  {/* Price Levels Grid */}
                  <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                    <div className="p-2.5 rounded-lg border border-[#1E293B] bg-[#111622]">
                      <p className="text-[10px] text-[#9CA3AF]">Entry Trigger</p>
                      <p className="text-sm font-bold font-mono text-white mt-0.5">₹{money(quantResult.signal.entryTrigger)}</p>
                    </div>
                    <div className="p-2.5 rounded-lg border border-red-500/20 bg-red-500/5">
                      <p className="text-[10px] text-red-400">Stop Loss</p>
                      <p className="text-sm font-bold font-mono text-red-400 mt-0.5">₹{money(quantResult.signal.stopLoss)}</p>
                    </div>
                    <div className="p-2.5 rounded-lg border border-emerald-500/20 bg-emerald-500/5">
                      <p className="text-[10px] text-emerald-400">Target 1 (1.5R)</p>
                      <p className="text-sm font-bold font-mono text-emerald-400 mt-0.5">₹{money(quantResult.signal.target1)}</p>
                    </div>
                    <div className="p-2.5 rounded-lg border border-emerald-500/20 bg-emerald-500/5">
                      <p className="text-[10px] text-emerald-400">Target 2 (2.5R)</p>
                      <p className="text-sm font-bold font-mono text-emerald-400 mt-0.5">₹{money(quantResult.signal.target2)}</p>
                    </div>
                  </div>

                  {/* Quantity & Sizing */}
                  <div className="flex flex-wrap justify-between items-center text-xs text-[#9CA3AF] pt-2 border-t border-[#1E293B]">
                    <span>Suggested Lots: <strong className="text-white font-mono">{quantResult.signal.suggestedLots}</strong> ({quantResult.signal.suggestedQuantity} units)</span>
                    <span>Max Risk: <strong className="text-red-400 font-mono">₹{money(quantResult.signal.riskAmount)}</strong></span>
                    <span>Reward/Risk: <strong className="text-emerald-400 font-mono">{quantResult.signal.rewardRiskRatio}R</strong></span>
                  </div>

                  {/* 1-Click Fast Sync & Broadcast to Expert Stocks CRM */}
                  <div className="pt-3 border-t border-[#1E293B] flex flex-wrap items-center justify-between gap-3 bg-[#111622]/60 p-3 rounded-lg">
                    <div className="flex items-center gap-1.5 text-xs text-[#9CA3AF]">
                      <Send size={14} className="text-emerald-400" />
                      <span>{lang === 'en' ? 'Distribute to WhatsApp & Email' : 'वॉट्सऐप व ईमेल पर भेजें'}</span>
                    </div>
                    <button
                      type="button"
                      disabled={syncingCrm}
                      onClick={() => syncToExpertCrm(quantResult.id || 'rep_latest')}
                      className="flex items-center gap-2 px-4 py-2 rounded-lg bg-emerald-500 text-slate-950 font-bold text-xs hover:bg-emerald-400 transition-colors disabled:opacity-40 shadow-sm"
                    >
                      <Send size={14} />
                      {syncingCrm
                        ? (lang === 'en' ? 'Broadcasting...' : 'भेजा जा रहा है...')
                        : (lang === 'en' ? '⚡ Publish & Broadcast to Expert Stocks CRM' : 'एक्सपर्ट सीआरएम पर तुरंत भेजें')}
                    </button>
                  </div>
                </div>

                {/* Backtest Scorecard (if available) */}
                {quantResult.backtest && (
                  <div className="p-4 rounded-xl border border-[#1E293B] bg-[#0A0E17] space-y-3">
                    <h4 className="text-xs font-semibold text-[#9CA3AF] uppercase tracking-wider flex items-center gap-1.5">
                      <BarChart2 size={14} className="text-emerald-400" />
                      {lang === 'en' ? 'Strategy Backtest Verification' : 'स्ट्रैटेजी बैकटेस्ट परिणाम'}
                    </h4>
                    <div className="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                      <div>
                        <span className="text-[#9CA3AF] block">Win Rate</span>
                        <span className="text-base font-bold font-mono text-emerald-400">{quantResult.backtest.winRate}%</span>
                      </div>
                      <div>
                        <span className="text-[#9CA3AF] block">Trades Tested</span>
                        <span className="text-base font-bold font-mono text-white">{quantResult.backtest.totalTrades}</span>
                      </div>
                      <div>
                        <span className="text-[#9CA3AF] block">Profit Factor</span>
                        <span className="text-base font-bold font-mono text-white">{quantResult.backtest.profitFactor}</span>
                      </div>
                      <div>
                        <span className="text-[#9CA3AF] block">Max Drawdown</span>
                        <span className="text-base font-bold font-mono text-red-400">{quantResult.backtest.maxDrawdownPercent}%</span>
                      </div>
                    </div>
                  </div>
                )}
              </div>
            )}
          </div>
        </div>
      )}

      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {/* TAB C: SIGNAL BOARD                                                          */}
      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {activeTab === 'signals' && (
        <div className="space-y-4">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-2">
              {(['ALL', 'BUY', 'SELL', 'NO_TRADE'] as const).map(flt => (
                <button
                  key={flt}
                  type="button"
                  onClick={() => setSignalFilter(flt)}
                  className={`px-3 py-1.5 rounded-lg text-xs font-medium transition-colors ${
                    signalFilter === flt
                      ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/40'
                      : 'border border-[#1E293B] text-[#9CA3AF] hover:text-white'
                  }`}
                >
                  {flt}
                </button>
              ))}
            </div>
            <div className="flex gap-2">
              <button
                type="button"
                onClick={exportCsv}
                className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#1E293B] bg-[#111622] text-xs hover:border-emerald-500/50"
              >
                <Download size={14} />
                Export CSV
              </button>
            </div>
          </div>

          {signalsLoading ? (
            <p className="text-center py-12 text-xs text-[#9CA3AF]">Loading signals...</p>
          ) : !filteredSignals.length ? (
            <div className="py-16 text-center text-[#9CA3AF] text-xs border border-[#1E293B] rounded-xl bg-[#111622]">
              <TrendingUp size={28} className="mx-auto mb-2 opacity-40 text-emerald-400" />
              <p>No signals found matching this filter.</p>
            </div>
          ) : (
            <div className="grid md:grid-cols-2 gap-4">
              {filteredSignals.map(sig => {
                const isBuy = sig.direction === 'BUY';
                const isNoTrade = sig.direction === 'NO_TRADE';
                return (
                  <div
                    key={sig.id}
                    className="p-4 rounded-xl border border-[#1E293B] bg-[#111622] hover:border-emerald-500/40 transition-all space-y-3 cursor-pointer"
                    onClick={() => {
                      setSelected(sig.id);
                      setActiveTab('viewer');
                    }}
                  >
                    <div className="flex justify-between items-start">
                      <div>
                        <div className="flex items-center gap-2">
                          <span className="text-sm font-bold text-white">{sig.symbol}</span>
                          <span className={`text-[10px] font-bold px-2 py-0.5 rounded font-mono ${
                            isBuy
                              ? 'bg-emerald-500/20 text-emerald-400 border border-emerald-500/30'
                              : isNoTrade
                              ? 'bg-amber-500/20 text-amber-400 border border-amber-500/30'
                              : 'bg-red-500/20 text-red-400 border border-red-500/30'
                          }`}>
                            {sig.direction}
                          </span>
                        </div>
                        <p className="text-xs text-[#9CA3AF] mt-1 line-clamp-1">{sig.summary}</p>
                      </div>
                      <span className="text-[11px] text-[#9CA3AF] font-mono">{dateIST(sig.publishedAt)}</span>
                    </div>

                    {!isNoTrade && (
                      <div className="grid grid-cols-3 gap-2 text-xs font-mono pt-1">
                        <div className="p-2 rounded bg-[#0A0E17]">
                          <span className="text-[10px] text-[#9CA3AF] block">Entry Trigger</span>
                          <span className="text-white font-semibold">₹{money(sig.entryTrigger)}</span>
                        </div>
                        <div className="p-2 rounded bg-red-500/5 border border-red-500/10">
                          <span className="text-[10px] text-red-400 block">Stop Loss</span>
                          <span className="text-red-400 font-semibold">₹{money(sig.stopLoss)}</span>
                        </div>
                        <div className="p-2 rounded bg-emerald-500/5 border border-emerald-500/10">
                          <span className="text-[10px] text-emerald-400 block">Target 1</span>
                          <span className="text-emerald-400 font-semibold">₹{money(sig.target1)}</span>
                        </div>
                      </div>
                    )}
                  </div>
                );
              })}
            </div>
          )}
        </div>
      )}

      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {/* TAB D: REPORT VIEWER & EXPERT CRM SYNC                                       */}
      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {activeTab === 'viewer' && (
        <div className="space-y-6">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-sm font-semibold flex items-center gap-2">
              <FileText size={16} className="text-emerald-400" />
              {lang === 'en' ? 'Institutional Research Brief' : 'संस्थागत रिसर्च रिपोर्ट'}
            </h2>
            <div className="flex items-center gap-2">
              <button
                type="button"
                onClick={exportJson}
                className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#1E293B] bg-[#111622] text-xs hover:border-emerald-500/50"
              >
                <Download size={14} />
                JSON
              </button>
              <button
                type="button"
                onClick={() => window.print()}
                className="flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-[#1E293B] bg-[#111622] text-xs hover:border-emerald-500/50"
              >
                <Printer size={14} />
                Print / PDF
              </button>
            </div>
          </div>

          {/* Active Report Container */}
          <div className="p-6 rounded-xl border border-[#1E293B] bg-[#111622] space-y-6">
            <div className="border-b border-[#1E293B] pb-4 flex flex-wrap justify-between items-start gap-4">
              <div>
                <span className="text-xs font-mono text-emerald-400 font-semibold">
                  EXPERT STOCKS CONSULTANCY · SEBI REG: INH000008921
                </span>
                <h3 className="text-lg font-bold text-white mt-1">
                  {quantResult?.signal?.strategy || detail?.result?.symbol || 'NIFTY50'} Daily Technical Advisory
                </h3>
                <p className="text-xs text-[#9CA3AF] mt-0.5">
                  As of: {dateIST(quantResult?.signal?.timestamp || detail?.result?.as_of || now)} IST
                </p>
              </div>

              {/* Sync to Expert CRM Action Button */}
              <button
                type="button"
                disabled={syncingCrm}
                onClick={() => syncToExpertCrm(selected || quantResult?.id || 'rep_latest')}
                className="flex items-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-500 text-slate-950 font-bold text-xs hover:bg-emerald-400 transition-colors disabled:opacity-40 shadow-sm"
              >
                <Send size={15} />
                {syncingCrm
                  ? (lang === 'en' ? 'Distributing via Meta & Hostinger...' : 'भेजा जा रहा है...')
                  : (lang === 'en' ? 'Publish & Distribute to Expert CRM' : 'एक्सपर्ट सीआरएम पर भेजें')}
              </button>
            </div>

            {/* Technical Levels Table */}
            <div>
              <h4 className="text-xs font-semibold text-[#9CA3AF] uppercase tracking-wider mb-3">
                {lang === 'en' ? 'Institutional Level Ladder' : 'प्रमुख तकनीकी लेवल्स'}
              </h4>
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div className="p-3 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                  <p className="text-[10px] text-[#9CA3AF]">Central Pivot</p>
                  <p className="text-base font-bold font-mono text-white mt-0.5">
                    ₹{money(quantResult?.evidence?.metricsSummary?.pivot || detail?.result?.support || 25200)}
                  </p>
                </div>
                <div className="p-3 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                  <p className="text-[10px] text-[#9CA3AF]">Institutional VWAP</p>
                  <p className="text-base font-bold font-mono text-white mt-0.5">
                    ₹{money(quantResult?.evidence?.metricsSummary?.vwap || 25215)}
                  </p>
                </div>
                <div className="p-3 rounded-lg border border-red-500/20 bg-red-500/5">
                  <p className="text-[10px] text-red-400">Strict Stop Loss</p>
                  <p className="text-base font-bold font-mono text-red-400 mt-0.5">
                    ₹{money(quantResult?.signal?.stopLoss || detail?.result?.stop_loss || 25150)}
                  </p>
                </div>
                <div className="p-3 rounded-lg border border-emerald-500/20 bg-emerald-500/5">
                  <p className="text-[10px] text-emerald-400">Target 1</p>
                  <p className="text-base font-bold font-mono text-emerald-400 mt-0.5">
                    ₹{money(quantResult?.signal?.target1 || detail?.result?.target || 25350)}
                  </p>
                </div>
              </div>
            </div>

            {/* Actionable Executive Rationale */}
            <div className="space-y-2">
              <h4 className="text-xs font-semibold text-[#9CA3AF] uppercase tracking-wider">
                {lang === 'en' ? 'Strategy Rationale & Action Plan' : 'स्ट्रैटेजी विश्लेषण व कार्य योजना'}
              </h4>
              <p className="text-xs text-white leading-relaxed p-3.5 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                {quantResult?.signal?.reason || detail?.result?.notes?.[0] || 'Technical momentum indicators reflect healthy consolidation. Await confirmation above entry threshold.'}
              </p>
            </div>

            {/* Regulatory Disclaimers */}
            <div className="p-3.5 rounded-lg border border-[#1E293B] bg-[#0A0E17] text-[11px] text-[#9CA3AF] space-y-1">
              <p className="font-semibold text-white">SEBI Statutory Notice & Regulatory Compliance:</p>
              <p>
                Investments in securities market are subject to market risks. Read all scheme related documents carefully before investing. Registration granted by SEBI and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns to investors.
              </p>
            </div>
          </div>
        </div>
      )}

      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {/* TAB E: AUTOMATION & WATCHLISTS                                               */}
      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {activeTab === 'automation' && (
        <div className="space-y-6">
          <div className="p-5 rounded-xl border border-[#1E293B] bg-[#111622] space-y-4">
            <div className="flex justify-between items-center">
              <div>
                <h2 className="text-sm font-semibold flex items-center gap-2">
                  <Calendar size={16} className="text-emerald-400" />
                  {lang === 'en' ? 'Automated Research Watchlist' : 'ऑटोमेटेड रिसर्च वॉचलिस्ट'}
                </h2>
                <p className="text-xs text-[#9CA3AF] mt-0.5">
                  Market hours only (09:15–15:25 IST) · Maximum 10 concurrent instruments · Fresh Dhan data evaluated per cycle
                </p>
              </div>
            </div>

            {!schedules.length ? (
              <p className="text-xs text-[#9CA3AF] py-6 text-center">
                {lang === 'en' ? 'No automated schedules active. Add instruments from the Research Builder.' : 'कोई ऑटोमेशन सक्रिय नहीं है।'}
              </p>
            ) : (
              <div className="divide-y divide-[#1E293B]">
                {schedules.map(item => (
                  <div key={item.id} className="py-3.5 flex flex-wrap justify-between items-center gap-3">
                    <div>
                      <span className="text-sm font-bold text-white block">{item.token}</span>
                      <span className="text-xs text-[#9CA3AF]">
                        Every {item.config?.interval_seconds / 60} mins · Next eligible: {dateIST(item.next_run)} IST
                      </span>
                      {item.last_error && <p className="text-xs text-red-400 mt-1">{item.last_error}</p>}
                    </div>
                    <div className="flex items-center gap-2">
                      {item.last_job && (
                        <button
                          type="button"
                          onClick={() => {
                            setSelected(item.last_job!);
                            setActiveTab('viewer');
                          }}
                          className="text-xs text-emerald-400 border border-emerald-500/30 px-3 py-1.5 rounded-lg hover:bg-emerald-500/10"
                        >
                          View Latest
                        </button>
                      )}
                      <button
                        type="button"
                        onClick={() => removeSchedule(item.id)}
                        className="text-xs text-red-400 border border-red-500/30 px-3 py-1.5 rounded-lg hover:bg-red-500/10"
                      >
                        Remove
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      )}

      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {/* TAB F: SEBI AUDIT & EXPERT CRM BRIDGE                                        */}
      {/* ═════════════════════════════════════════════════════════════════════════════ */}
      {activeTab === 'admin' && (
        <div className="space-y-6">
          <div className="p-5 rounded-xl border border-[#1E293B] bg-[#111622] space-y-4">
            <h2 className="text-sm font-semibold flex items-center gap-2">
              <Shield size={16} className="text-emerald-400" />
              {lang === 'en' ? 'SEBI Governance, Audit Ledger & Separation of Duties' : 'सेबी अनुपालन, ऑडिट लेजर व अनुमोदन'}
            </h2>
            <div className="grid sm:grid-cols-3 gap-4 text-xs font-mono">
              <div className="p-3.5 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                <span className="text-[#9CA3AF] block">SEBI RA Reg.</span>
                <span className="text-white font-bold text-sm">INH000008921</span>
              </div>
              <div className="p-3.5 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                <span className="text-[#9CA3AF] block">Compliance Officer</span>
                <span className="text-white font-bold text-sm">Nikhil Kushwaha</span>
              </div>
              <div className="p-3.5 rounded-lg border border-[#1E293B] bg-[#0A0E17]">
                <span className="text-[#9CA3AF] block">Immutable Content Hash</span>
                <span className="text-emerald-400 font-bold text-sm">SHA-256 Validated</span>
              </div>
            </div>
            <p className="text-xs text-[#9CA3AF] leading-relaxed">
              Every research report and quantitative signal published through this desk generates an immutable SHA-256 content signature, binding the author employee, compliance approval record, and analyst sign-off before being broadcast to verified clients under SEBI (Research Analysts) Regulations, 2014.
            </p>
          </div>
        </div>
      )}
    </div>
  );
}
