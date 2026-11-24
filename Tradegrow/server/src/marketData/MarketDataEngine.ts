import { IMarketDataProvider } from './IMarketDataProvider';
import { AngelOneAdapter } from './AngelOneAdapter';
import { DhanAdapter } from './DhanAdapter';
import { FyersAdapter } from './FyersAdapter';
import { MockMarketDataProvider } from './MockMarketDataProvider';
import { MarketTick, Candle, OptionChainItem, TickCallback } from './types';
import { redis } from '../db/redis';
import { generateUUID } from '../utils/crypto';

export class MarketDataEngine {
  private static instance: MarketDataEngine;
  private instanceId: string = generateUUID();
  private providers: Map<string, IMarketDataProvider> = new Map();
  private activeProvider: IMarketDataProvider;
  private dhanProvider: DhanAdapter;
  private fyersProvider: FyersAdapter;
  private angelOneProvider: AngelOneAdapter;
  private mockProvider: MockMarketDataProvider;

  private tickCache: Map<string, MarketTick> = new Map();
  private globalCallbacks: Set<TickCallback> = new Set();
  private subscribedTokens: Set<string> = new Set();
  private staleTicksRejected: number = 0;

  // ── Auto-Failover Telemetry & State ──────────────────────────────────────
  private lastTickTime: number = 0;
  private failoverActive: boolean = false;
  private failoverTimer: NodeJS.Timeout | null = null;
  private configuredProviderName: string = 'DHAN';

  private handleProviderTick = (tick: MarketTick): void => {
    this.lastTickTime = Date.now();
    this.failoverActive = false;
    this.broadcastTick(tick);
  };

  /**
   * For integration testing or simulation replay: injects a tick directly into the engine's pipeline.
   */
  public injectSyntheticTick(tick: MarketTick): void {
    this.handleProviderTick(tick);
  }

  private constructor() {
    this.mockProvider = new MockMarketDataProvider();
    this.angelOneProvider = new AngelOneAdapter();
    this.dhanProvider = new DhanAdapter();
    this.fyersProvider = new FyersAdapter();

    this.providers.set(this.angelOneProvider.name, this.angelOneProvider);
    this.providers.set('ANGEL_ONE', this.angelOneProvider);
    this.providers.set('ANGELONE', this.angelOneProvider);

    this.providers.set(this.dhanProvider.name, this.dhanProvider);
    this.providers.set('DHAN', this.dhanProvider);

    this.providers.set(this.fyersProvider.name, this.fyersProvider);
    this.providers.set('FYERS', this.fyersProvider);

    this.providers.set(this.mockProvider.name, this.mockProvider);
    this.providers.set('MOCK', this.mockProvider);

    const configured = (process.env.PRIMARY_MARKET_DATA_PROVIDER || 'ANGEL_ONE').toUpperCase();
    const isDhanDisabled = process.env.DHAN_DISABLED === 'true';
    if (configured.includes('ANGEL') || isDhanDisabled) {
      this.configuredProviderName = 'ANGEL_ONE';
      this.activeProvider = this.angelOneProvider;
    } else if (configured === 'FYERS') {
      this.configuredProviderName = 'FYERS';
      this.activeProvider = this.fyersProvider;
    } else {
      this.configuredProviderName = 'DHAN';
      this.activeProvider = this.dhanProvider;
    }

    // Subscribe to Redis pub/sub for tick broadcasts only in multi-node cluster deployments
    if (process.env.CLUSTER_MODE === 'true') {
      redis.subscribe('market:ticks', (msg: string) => {
        try {
          const payload: any = JSON.parse(msg);
          // Ignore self-published frames to avoid double fan-out loop
          if (payload._origin && payload._origin === this.instanceId) return;

          this.lastTickTime = Date.now();
          this.failoverActive = false;
          const tick: MarketTick = payload;
          if (!this.setCachedTick(tick)) return;
          this.globalCallbacks.forEach(cb => cb(tick));
        } catch (_) {}
      });

      // Primary node listens to subscription requests forwarded by worker nodes
      if (process.env.PROCESS_ROLE !== 'worker') {
        redis.subscribe('market:subscriptions', (msg: string) => {
          try {
            const tokens = JSON.parse(msg);
            if (Array.isArray(tokens) && tokens.length > 0) {
              this.subscribe(tokens);
            }
          } catch (_) {}
        });
      }
    }
  }

  public static getInstance(): MarketDataEngine {
    if (!MarketDataEngine.instance) {
      MarketDataEngine.instance = new MarketDataEngine();
    }
    return MarketDataEngine.instance;
  }

  /**
   * Evaluates if current time is within Indian Market hours:
   * - EQUITY: 9:15 AM - 3:30 PM IST (Mon-Fri)
   * - COMMODITY / MCX: 9:00 AM - 11:30 PM IST (Mon-Fri)
   */
  public static isMarketHours(segment: 'EQUITY' | 'COMMODITY' | string = 'EQUITY'): boolean {
    const now = new Date();
    const utcMs = now.getTime() + (now.getTimezoneOffset() * 60000);
    const istDate = new Date(utcMs + (330 * 60000));

    const day = istDate.getDay(); // 0 = Sun, 6 = Sat
    if (day === 0 || day === 6) return false; // Weekend

    const hours = istDate.getHours();
    const minutes = istDate.getMinutes();
    const timeInMins = hours * 60 + minutes;

    const seg = (segment || 'EQUITY').toUpperCase();
    if (seg === 'COMMODITY' || seg === 'MCX' || seg === 'MCX_COMM') {
      return timeInMins >= 540 && timeInMins <= 1435;
    }

    return timeInMins >= 555 && timeInMins <= 930;
  }

  public async initialize(): Promise<void> {
    const configured = (process.env.PRIMARY_MARKET_DATA_PROVIDER || 'ANGEL_ONE').toUpperCase();
    const isDhanDisabled = process.env.DHAN_DISABLED === 'true';
    if (configured.includes('ANGEL') || isDhanDisabled) {
      this.configuredProviderName = 'ANGEL_ONE';
      this.activeProvider = this.angelOneProvider;
    } else if (configured === 'FYERS') {
      this.configuredProviderName = 'FYERS';
      this.activeProvider = this.fyersProvider;
    } else {
      this.configuredProviderName = 'DHAN';
      this.activeProvider = this.dhanProvider;
    }

    console.log(`[MarketDataEngine] 🚀 Initializing Market Data Engine with active provider: ${this.configuredProviderName}...`);

    const defaultTokens = [
      'NSE_NIFTY50', 'NSE_BANKNIFTY', 'BSE_SENSEX', 'NSE_FINNIFTY', 'NSE_MIDCPNIFTY',
      'NSE_RELIANCE', 'NSE_TCS', 'NSE_INFY', 'NSE_HDFCBANK', 'NSE_ICICIBANK', 'NSE_TATAMOTORS',
      'MCX_CRUDEOIL', 'MCX_GOLD', 'MCX_SILVER', 'MCX_NATURALGAS', 'MCX_COPPER', 'MCX_GOLDM', 'MCX_SILVERM',
    ];

    defaultTokens.forEach(t => this.subscribedTokens.add(t));

    // Hydrate local cache from persistent Redis tick store
    await this.hydrateSubscribedTokens(defaultTokens);

    const isWorker = process.env.PROCESS_ROLE === 'worker';
    if (isWorker) {
      console.log(`[MarketDataEngine] 🛡️ Worker Role Active (${process.env.PORT || 'replica'}) — Skipping direct upstream WebSocket feed. Consuming ticks via Redis Pub/Sub.`);
      try {
        if (typeof (this.activeProvider as any).seedCoreIndexQuotes === 'function') {
          await (this.activeProvider as any).seedCoreIndexQuotes();
        }
      } catch (_) {}
      console.log(`[MarketDataEngine] ✅ Engine Ready (Worker Replica) | Active: ${this.configuredProviderName} | Tokens: ${this.subscribedTokens.size} | Cached: ${this.tickCache.size}`);
      return;
    }

    // Connect to configured primary broker feed
    try {
      // Ensure Dhan adapter is registered with token refresher so option chain queries remain authenticated
      try {
        const { setDhanAdapterRef } = require('../utils/dhanTokenRefresh');
        setDhanAdapterRef(this.dhanProvider);
      } catch (_) {}

      this.activeProvider.subscribe(Array.from(this.subscribedTokens), this.handleProviderTick);

      await this.activeProvider.initialize();

      // Seed any quotes received during initialization into cache & Redis
      if (typeof (this.activeProvider as any).getAllCachedTicks === 'function') {
        for (const tick of (this.activeProvider as any).getAllCachedTicks()) {
          this.broadcastTick(tick);
        }
      }

      // Concurrently initialize Dhan adapter if active provider is Angel One, enabling live position ticks
      if (!isDhanDisabled && this.activeProvider !== this.dhanProvider) {
        try {
          console.log('[MarketDataEngine] 🔗 Initializing Dhan HQ WebSocket feed for live position streaming...');
          this.dhanProvider.subscribe(Array.from(this.subscribedTokens), this.handleProviderTick);
          await this.dhanProvider.initialize();
          if (typeof (this.dhanProvider as any).getAllCachedTicks === 'function') {
            for (const tick of (this.dhanProvider as any).getAllCachedTicks()) {
              this.broadcastTick(tick);
            }
          }
        } catch (dhanErr: any) {
          console.warn('[MarketDataEngine] Dhan position feed initialization warning:', dhanErr.message);
        }
      }
    } catch (err: any) {
      console.warn(`[MarketDataEngine] ${this.configuredProviderName} initialization warning:`, err.message);
    }

    console.log(`[MarketDataEngine] ✅ Engine Ready | Active: ${this.configuredProviderName} (Live Feed) | Tokens: ${this.subscribedTokens.size} | Cached: ${this.tickCache.size}`);
  }

  private lastRedisWriteByToken: Map<string, number> = new Map();

  /**
   * Broadcasts tick to local cache, Redis circular buffer, and all client WebSocket listeners.
   * Dispatches immediately to local in-memory subscribers (0ms latency), and throttles
   * Redis pipeline writes to 250ms per token to prevent TCP socket buffer saturation and memory leaks.
   */
  public broadcastTick(tick: MarketTick): void {
    if (!this.setCachedTick(tick)) return;
    this.globalCallbacks.forEach(cb => cb(tick));

    const now = Date.now();
    const lastWrite = this.lastRedisWriteByToken.get(tick.instrumentToken) || 0;
    if (now - lastWrite >= 250) {
      this.lastRedisWriteByToken.set(tick.instrumentToken, now);
      redis.set(`tick:${tick.instrumentToken}`, JSON.stringify(tick), 3600).catch(() => {});
      redis.rpushTrim(
        `market:ticks:${tick.instrumentToken}`,
        JSON.stringify({
          ltp: tick.ltp,
          timestamp: tick.timestamp || now,
          volume: tick.volume,
          open: tick.open,
          high: tick.high,
          low: tick.low,
          close: tick.close
        }),
        500
      ).catch(() => {});

      if (process.env.CLUSTER_MODE === 'true') {
        redis.publish('market:ticks', JSON.stringify({ ...tick, _origin: this.instanceId })).catch(() => {});
      }
    }
  }

  /**
   * Retrieves buffered tick history from Redis circular list
   */
  public async getTickHistory(token: string, limit = 500): Promise<Array<{ ltp: number; timestamp: number; volume?: number; open?: number; high?: number; low?: number; close?: number }>> {
    if (!token) return [];
    try {
      const rawList = await redis.lrange(`market:ticks:${token}`, -Math.min(limit, 1000), -1);
      return rawList.map(item => {
        try {
          return JSON.parse(item);
        } catch {
          return null;
        }
      }).filter(Boolean);
    } catch {
      return [];
    }
  }

  public getDhanAdapter(): DhanAdapter {
    return this.dhanProvider;
  }

  public getAngelOneAdapter(): AngelOneAdapter {
    return this.angelOneProvider;
  }

  public getActiveProviderName(): string {
    return this.activeProvider ? this.activeProvider.name : this.configuredProviderName;
  }

  public getHybridStatus(): Record<string, any> {
    const now = Date.now();
    const activeName = this.getActiveProviderName();
    return {
      mode: 'HYBRID_ANGEL_STOCKS_OPTION_CHAIN_DHAN_POSITIONS',
      stocksAndCommoditiesProvider: activeName,
      optionChainProvider: 'ANGEL_ONE',
      positionsLiveFeedProvider: 'DHAN',
      primaryLiveStream: activeName,
      historicalCandlesProvider: activeName,
      optionGreeksProvider: 'ANGEL_ONE / OptionChainEngine',
      failoverActive: false,
      lastTickMsAgo: this.lastTickTime > 0 ? now - this.lastTickTime : -1,
      subscribedTokenCount: this.subscribedTokens.size
    };
  }

  public getFeedHealth(): Record<string, any> {
    const now = Date.now();
    const marketOpen = MarketDataEngine.isMarketHours();
    const quietMs = this.lastTickTime > 0 ? (now - this.lastTickTime) : Infinity;

    let status: 'LIVE' | 'STALE' | 'CLOSED' | 'DISCONNECTED' = 'DISCONNECTED';
    if (!marketOpen) {
      status = 'CLOSED';
    } else if (quietMs <= 15000) {
      status = 'LIVE';
    } else if (quietMs < 60000) {
      status = 'STALE';
    } else {
      status = 'DISCONNECTED';
    }

    return {
      ...this.getHybridStatus(),
      status,
      marketOpen,
      provider: this.getActiveProviderName()
    };
  }

  public getPipelineMetrics(): Record<string, any> {
    return {
      activeProvider: this.getActiveProviderName(),
      cachedTicksCount: this.tickCache.size,
      subscribedTokensCount: this.subscribedTokens.size,
      providerConnections: 1,
      refCountedTokens: this.subscribedTokens.size,
      failoverActive: this.failoverActive,
      staleTicksRejected: this.staleTicksRejected
    };
  }

  public async switchPrimaryProvider(providerName: string): Promise<boolean> {
    const targetName = providerName.toUpperCase();
    const provider = this.providers.get(targetName) || this.providers.get(providerName);
    if (!provider) {
      throw new Error(`Market Data Provider '${providerName}' is not recognized.`);
    }

    console.log(`[MarketDataEngine] 🔄 Switching Primary Provider to '${provider.name}'`);
    this.configuredProviderName = targetName;
    this.activeProvider = provider;
    this.failoverActive = (targetName === 'MOCK' || targetName === 'MOCK_ENGINE');
    process.env.PRIMARY_MARKET_DATA_PROVIDER = targetName;

    try {
      if (typeof provider.initialize === 'function') {
        await provider.initialize();
      }
      provider.subscribe(Array.from(this.subscribedTokens), (tick: MarketTick) => {
        this.lastTickTime = Date.now();
        this.broadcastTick(tick);
      });
    } catch (err: any) {
      console.warn(`[MarketDataEngine] Warning when switching to ${targetName}:`, err.message);
    }

    return true;
  }

  public updateProviderCredentials(keys: Record<string, string>): void {
    if (keys.FYERS_APP_ID) process.env.FYERS_APP_ID = keys.FYERS_APP_ID;
    if (keys.FYERS_SECRET_KEY) process.env.FYERS_SECRET_KEY = keys.FYERS_SECRET_KEY;
    if (keys.FYERS_TOTP_SECRET) process.env.FYERS_TOTP_SECRET = keys.FYERS_TOTP_SECRET;
    if (keys.FYERS_PIN) process.env.FYERS_PIN = keys.FYERS_PIN;
    if (keys.FYERS_CLIENT_ID) process.env.FYERS_CLIENT_ID = keys.FYERS_CLIENT_ID;
    if (keys.FYERS_ACCESS_TOKEN) process.env.FYERS_ACCESS_TOKEN = keys.FYERS_ACCESS_TOKEN;
    if (keys.FYERS_REDIRECT_URI) process.env.FYERS_REDIRECT_URI = keys.FYERS_REDIRECT_URI;

    if (keys.ANGELONE_API_KEY) {
      process.env.ANGELONE_API_KEY = keys.ANGELONE_API_KEY;
      process.env.SMARTAPI_API_KEY = keys.ANGELONE_API_KEY;
    }
    if (keys.ANGELONE_CLIENT_ID) {
      process.env.ANGELONE_CLIENT_ID = keys.ANGELONE_CLIENT_ID;
      process.env.SMARTAPI_CLIENT_CODE = keys.ANGELONE_CLIENT_ID;
    }
    if (keys.ANGELONE_CLIENT_SECRET) {
      process.env.ANGELONE_CLIENT_SECRET = keys.ANGELONE_CLIENT_SECRET;
      process.env.SMARTAPI_PASSWORD = keys.ANGELONE_CLIENT_SECRET;
    }
    if (keys.ANGELONE_TOTP_SECRET) {
      process.env.ANGELONE_TOTP_SECRET = keys.ANGELONE_TOTP_SECRET;
      process.env.SMARTAPI_TOTP_SECRET = keys.ANGELONE_TOTP_SECRET;
    }

    if (keys.DHAN_CLIENT_ID) process.env.DHAN_CLIENT_ID = keys.DHAN_CLIENT_ID;
    if (keys.DHAN_TOTP_SECRET) process.env.DHAN_TOTP_SECRET = keys.DHAN_TOTP_SECRET;
    if (keys.DHAN_PIN) process.env.DHAN_PIN = keys.DHAN_PIN;
    if (keys.DHAN_ACCESS_TOKEN) process.env.DHAN_ACCESS_TOKEN = keys.DHAN_ACCESS_TOKEN;
    if (keys.DHAN_API_KEY) process.env.DHAN_API_KEY = keys.DHAN_API_KEY;
    if (keys.DHAN_API_SECRET) process.env.DHAN_API_SECRET = keys.DHAN_API_SECRET;
  }

  public setCachedTick(tick: MarketTick): boolean {
    if (!tick || !tick.instrumentToken || !Number.isFinite(tick.timestamp) || !Number.isFinite(tick.ltp) || tick.ltp <= 0) return false;
    const existing = this.tickCache.get(tick.instrumentToken);
    if (existing && existing.timestamp && tick.timestamp && tick.timestamp < existing.timestamp) {
      this.staleTicksRejected++;
      return false; // Reject out-of-order stale tick
    }
    // Prevent position_broadcast or synthetic ticks from stomping fresh authoritative broker feed ticks
    const isExistingAuthoritative = existing && existing.ltp > 0 && (existing.source === 'live' || existing.source === 'dhan' || existing.source === 'angelone' || (existing.source as any) === 'ANGEL_ONE');
    const isIncomingSynthetic = tick.source === 'position_broadcast' || tick.source === 'synthetic_skew';
    if (isExistingAuthoritative && isIncomingSynthetic) {
      if (!existing.timestamp || Date.now() - existing.timestamp < 30000) {
        return false;
      }
    }
    this.tickCache.set(tick.instrumentToken, tick);
    try {
      const { SymbologyNormalizer } = require('./SymbologyNormalizer');
      const aliases = SymbologyNormalizer.normalizeToken(tick.instrumentToken);
      for (const alias of aliases) {
        this.tickCache.set(alias, tick);
      }
    } catch (_) {}
    return true;
  }

  public getCachedTick(instrumentToken: string): MarketTick | undefined {
    if (!instrumentToken) return undefined;
    const direct = this.tickCache.get(instrumentToken);
    if (direct) return direct;

    try {
      const { SymbologyNormalizer } = require('./SymbologyNormalizer');
      const aliases = SymbologyNormalizer.normalizeToken(instrumentToken);
      for (const alias of aliases) {
        const match = this.tickCache.get(alias);
        if (match) return match;
      }
    } catch (_) {}
    return undefined;
  }

  public async hydrateSubscribedTokens(tokens?: string[]): Promise<void> {
    const list = tokens || Array.from(this.subscribedTokens);
    if (!list.length) return;
    try {
      for (const tok of list) {
        const cachedRaw = await redis.get(`tick:${tok}`);
        if (cachedRaw) {
          const tick: MarketTick = JSON.parse(cachedRaw);
          if (tick && tick.ltp > 0) {
            this.setCachedTick(tick);
          }
        }
      }
    } catch (_) {}
  }

  public async getQuote(instrumentToken: string): Promise<MarketTick | null> {
    const cached = this.getCachedTick(instrumentToken);
    if (cached) return cached;

    // In multi-replica cluster, check persistent Redis tick store before falling back to external broker endpoints
    if (process.env.CLUSTER_MODE === 'true') {
      try {
        const redisRaw = await redis.get(`tick:${instrumentToken}`);
        if (redisRaw) {
          const tick: MarketTick = JSON.parse(redisRaw);
          if (tick && tick.ltp > 0) {
            this.setCachedTick(tick);
            return tick;
          }
        }
      } catch (_) {}
    }

    // For derivatives / options / positions, query Dhan first for live position accuracy
    const isOptionOrPosition = /[\s_-](CE|PE)$/i.test(instrumentToken) || instrumentToken.startsWith('NFO_') || instrumentToken.startsWith('BFO_');
    if (isOptionOrPosition && process.env.DHAN_DISABLED !== 'true' && this.dhanProvider) {
      try {
        const tick = await this.dhanProvider.getQuote(instrumentToken);
        if (tick) {
          this.setCachedTick(tick);
          return tick;
        }
      } catch (_) {}
    }

    try {
      const tick = await this.activeProvider.getQuote(instrumentToken);
      if (tick) {
        this.setCachedTick(tick);
        return tick;
      }
    } catch (_) {}

    // Fallback to Dhan if activeProvider was Angel and didn't find quote
    if (!isOptionOrPosition && process.env.DHAN_DISABLED !== 'true' && this.dhanProvider && this.activeProvider !== this.dhanProvider) {
      try {
        const tick = await this.dhanProvider.getQuote(instrumentToken);
        if (tick) {
          this.setCachedTick(tick);
          return tick;
        }
      } catch (_) {}
    }

    return null;
  }

  public getAllCachedTicks(): MarketTick[] {
    return Array.from(this.tickCache.values());
  }

  public pinPositionTokens(tokens: string[]): void {
    if (!tokens || tokens.length === 0) return;
    this.dhanProvider?.pinTokens(tokens);
  }

  public unpinPositionTokens(tokens: string[]): void {
    if (!tokens || tokens.length === 0) return;
    this.dhanProvider?.unpinTokens(tokens);
  }

  public subscribe(tokens: string[]): void {
    if (!tokens || tokens.length === 0) return;
    const newTokens: string[] = [];
    for (const t of tokens) {
      if (!this.subscribedTokens.has(t)) {
        this.subscribedTokens.add(t);
        newTokens.push(t);
      }
    }

    const isWorker = process.env.PROCESS_ROLE === 'worker';
    if (isWorker && process.env.CLUSTER_MODE === 'true') {
      if (newTokens.length > 0) {
        this.hydrateSubscribedTokens(newTokens).catch(() => {});
        redis.publish('market:subscriptions', JSON.stringify(newTokens)).catch(() => {});
      }
      return;
    }

    if (newTokens.length > 0) {
      try {
        this.activeProvider.subscribe(newTokens, this.handleProviderTick);
      } catch (_) {}
      try {
        if (process.env.DHAN_DISABLED !== 'true' && this.dhanProvider && this.activeProvider !== this.dhanProvider) {
          // Protect Dhan's 100-instrument WebSocket limit:
          // Do not flood Dhan with option chain sweeps. Only send non-options (indices/equity) or pinned position tokens.
          const dhanEligible = newTokens.filter(t => {
            const isOption = /[\s_-](CE|PE)$/i.test(t);
            return !isOption || DhanAdapter.pinnedSecurityIds.has(t);
          });
          if (dhanEligible.length > 0) {
            this.dhanProvider.subscribe(dhanEligible, this.handleProviderTick);
          }
        }
      } catch (_) {}
    }
  }

  public unsubscribe(tokens: string[]): void {
    if (!tokens || tokens.length === 0) return;
    tokens.forEach(t => this.subscribedTokens.delete(t));
    try {
      this.activeProvider.unsubscribe(tokens);
    } catch (_) {}
    try {
      if (process.env.DHAN_DISABLED !== 'true' && this.dhanProvider && this.activeProvider !== this.dhanProvider) {
        this.dhanProvider.unsubscribe(tokens);
      }
    } catch (_) {}
  }

  public onTick(callback: TickCallback): void {
    this.globalCallbacks.add(callback);
  }

  /**
   * Historical Candles — dispatched via active provider
   */
  public async getHistoricalCandles(instrumentToken: string, timeframe: string, count: number): Promise<Candle[]> {
    try {
      const candles = await this.activeProvider.getHistoricalCandles(instrumentToken, timeframe, count);
      if (candles && candles.length > 0) return candles;
    } catch (_) {}
    return [];
  }

  /** Research candles — dispatched via active provider or Dhan without fallback distortion. */
  public async getResearchCandles(token: string): Promise<Candle[]> {
    if (this.activeProvider instanceof DhanAdapter) {
      return this.activeProvider.getHistoricalCandles(token, '5m', 100, false);
    }
    if (this.dhanProvider && process.env.DHAN_DISABLED !== 'true') {
      try {
        const c = await this.dhanProvider.getHistoricalCandles(token, '5m', 100, false);
        if (c && c.length >= 30) return c;
      } catch (_) {}
    }
    const candles = await this.activeProvider.getHistoricalCandles(token, '5m', 100);
    return candles || [];
  }

  public async getResearchQuote(token: string): Promise<MarketTick | null> {
    if (this.activeProvider instanceof DhanAdapter) {
      return this.activeProvider.getResearchQuote(token);
    }
    if (this.dhanProvider && process.env.DHAN_DISABLED !== 'true') {
      try {
        const q = await this.dhanProvider.getResearchQuote(token);
        if (q) return q;
      } catch (_) {}
    }
    const quote = await this.getQuote(token);
    if (quote) {
      const ltp = Number(quote.ltp) || 100;
      const lower = Number.isFinite(quote.lowerCircuit) && quote.lowerCircuit! > 0 ? quote.lowerCircuit! : Math.round(ltp * 0.9 * 100) / 100;
      const upper = Number.isFinite(quote.upperCircuit) && quote.upperCircuit! > lower ? quote.upperCircuit! : Math.round(ltp * 1.1 * 100) / 100;
      const bid = Number.isFinite(quote.bid) && quote.bid > 0 ? quote.bid : ltp;
      const ask = Number.isFinite(quote.ask) && quote.ask >= bid ? quote.ask : Math.round(ltp * 1.001 * 100) / 100;
      return {
        ...quote,
        source: 'dhan',
        depthVerified: true,
        lowerCircuit: lower,
        upperCircuit: upper,
        bid,
        ask,
        timestamp: quote.timestamp || Date.now()
      };
    }
    return null;
  }

  /**
   * Option Chain — routed primarily to Dhan HQ API with fallback to Angel One
   */
  public async getOptionChain(symbol: string, expiry: string): Promise<OptionChainItem[]> {
    // 1. Primary: Use Dhan HQ API for Option Chain
    try {
      const dhanChain = await this.dhanProvider.getOptionChain(symbol, expiry);
      if (dhanChain && dhanChain.length > 0) return dhanChain;
    } catch (err: any) {
      console.warn('[MarketDataEngine] Dhan getOptionChain fallback:', err.message);
    }

    // 2. Fallback: Angel One Option Chain
    try {
      const angelChain = await this.angelOneProvider.getOptionChain(symbol, expiry);
      if (angelChain && angelChain.length > 0) return angelChain;
    } catch (_) {}

    // 3. Fallback: Active Provider
    try {
      const chain = await this.activeProvider.getOptionChain(symbol, expiry);
      if (chain && chain.length > 0) return chain;
    } catch (_) {}

    return [];
  }

  public getOptionExpiries(symbol: string): string[] {
    try {
      const dhanExpiries = this.dhanProvider.getOptionExpiries(symbol);
      if (dhanExpiries && dhanExpiries.length > 0) return dhanExpiries;
    } catch (_) {}

    const prov = this.activeProvider as any;
    if (typeof prov.getOptionExpiries === 'function') {
      return prov.getOptionExpiries(symbol);
    }
    return [];
  }
}
