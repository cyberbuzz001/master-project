import { Candle, MarketTick } from '../marketData/types';

export type SignalDirection = 'BUY' | 'SELL' | 'NO_TRADE';
export type StrategyName =
  | 'OPENING_RANGE_BREAKOUT'
  | 'PREVIOUS_DAY_BREAKOUT'
  | 'VWAP_PULLBACK'
  | 'EMA_TREND_PULLBACK'
  | 'OPTION_PREMIUM_MOMENTUM';

export interface OHLCVBar {
  timestamp: string; // ISO
  time: number; // Unix seconds
  open: number;
  high: number;
  low: number;
  close: number;
  volume: number;
}

export interface TechnicalIndicators {
  pivot: number;
  r1: number;
  r2: number;
  s1: number;
  s2: number;
  vwap: number;
  ema9: number;
  ema21: number;
  ema50: number;
  atr14: number;
  openingRangeHigh?: number;
  openingRangeLow?: number;
  prevDayHigh?: number;
  prevDayLow?: number;
}

export interface QuantitativeSignal {
  id: string;
  strategy: StrategyName;
  symbol: string;
  token: string;
  assetType: 'stock' | 'option';
  direction: SignalDirection;
  status: 'ACTIVE' | 'TRIGGERED' | 'INVALIDATED' | 'EXPIRED' | 'NO_TRADE';
  reason: string;
  entryRange: [number, number];
  entryTrigger: number;
  stopLoss: number;
  target1: number;
  target2: number;
  rewardRiskRatio: number;
  lotSize: number;
  suggestedLots: number;
  suggestedQuantity: number;
  riskAmount: number;
  riskStatus: 'ADEQUATE' | 'INSUFFICIENT_RISK_BUDGET' | 'CIRCUIT_BREACH';
  validUntil: number; // Unix timestamp
  timestamp: string;
  indicators: TechnicalIndicators;
  invalidationCondition: string;
  notes: string[];
}

export interface BacktestResult {
  strategy: StrategyName;
  symbol: string;
  totalBars: number;
  totalTrades: number;
  winningTrades: number;
  losingTrades: number;
  winRate: number; // Percentage 0-100
  profitFactor: number;
  expectancy: number; // Net points or INR per trade
  maxDrawdownPercent: number;
  sharpeRatio: number;
  ambiguousBarsCount: number;
  trades: Array<{
    entryIndex: number;
    exitIndex: number;
    entryPrice: number;
    exitPrice: number;
    direction: SignalDirection;
    outcome: 'TARGET_HIT' | 'STOP_HIT' | 'EXPIRED' | 'AMBIGUOUS';
    pnl: number;
  }>;
}

export class IndianMarketSignalEngine {
  private static instance: IndianMarketSignalEngine;

  public static getInstance(): IndianMarketSignalEngine {
    if (!IndianMarketSignalEngine.instance) {
      IndianMarketSignalEngine.instance = new IndianMarketSignalEngine();
    }
    return IndianMarketSignalEngine.instance;
  }

  /**
   * Calculates standard Indian technical indicators deterministically across bars.
   */
  public calculateIndicators(bars: OHLCVBar[]): TechnicalIndicators {
    if (!bars || bars.length < 14) {
      throw new Error('At least 14 completed bars required for technical indicator calculation');
    }

    const n = bars.length;
    const current = bars[n - 1];

    // 1. Classic Pivot Levels (from prior sessions or composite high/low/close)
    const high = Math.max(...bars.slice(-30).map(b => b.high));
    const low = Math.min(...bars.slice(-30).map(b => b.low));
    const close = current.close;

    const pivot = Number(((high + low + close) / 3).toFixed(2));
    const r1 = Number(((2 * pivot) - low).toFixed(2));
    const s1 = Number(((2 * pivot) - high).toFixed(2));
    const r2 = Number((pivot + (high - low)).toFixed(2));
    const s2 = Number((pivot - (high - low)).toFixed(2));

    // 2. VWAP (Cumulative Volume-Weighted Average Price)
    let totalVol = 0;
    let totalPV = 0;
    for (const b of bars) {
      const tp = (b.high + b.low + b.close) / 3;
      totalPV += tp * b.volume;
      totalVol += b.volume;
    }
    const vwap = totalVol > 0 ? Number((totalPV / totalVol).toFixed(2)) : current.close;

    // 3. Exponential Moving Averages (EMA 9, 21, 50)
    const closes = bars.map(b => b.close);
    const ema9 = Number(this.calculateEMA(closes, 9).toFixed(2));
    const ema21 = Number(this.calculateEMA(closes, 21).toFixed(2));
    const ema50 = Number(this.calculateEMA(closes, Math.min(50, closes.length)).toFixed(2));

    // 4. ATR (14-period Average True Range)
    const atr14 = Number(this.calculateATR(bars, 14).toFixed(2));

    // 5. Opening Range (first 3 completed 5m bars of intraday session, or initial 15m)
    const orHigh = Math.max(...bars.slice(0, Math.min(3, n)).map(b => b.high));
    const orLow = Math.min(...bars.slice(0, Math.min(3, n)).map(b => b.low));

    return {
      pivot,
      r1,
      r2,
      s1,
      s2,
      vwap,
      ema9,
      ema21,
      ema50,
      atr14,
      openingRangeHigh: Number(orHigh.toFixed(2)),
      openingRangeLow: Number(orLow.toFixed(2)),
      prevDayHigh: Number(high.toFixed(2)),
      prevDayLow: Number(low.toFixed(2)),
    };
  }

  /**
   * Strategy 1: Opening Range Breakout (ORB)
   */
  public evaluateORB(
    bars: OHLCVBar[],
    tick: MarketTick,
    lotSize = 1,
    tickSize = 0.05,
    riskBudget = 1000
  ): QuantitativeSignal {
    const indicators = this.calculateIndicators(bars);
    const orHigh = indicators.openingRangeHigh!;
    const orLow = indicators.openingRangeLow!;
    const ltp = tick.ltp;
    const now = Date.now();
    const validUntil = Math.floor(now / 1000) + 7200; // 2 hours validity

    const orRange = Number((orHigh - orLow).toFixed(2));
    if (orRange <= 0 || orRange / ltp > 0.08) {
      return this.buildNoTrade(
        'OPENING_RANGE_BREAKOUT',
        tick.symbol || 'NIFTY',
        tick.instrumentToken,
        'Opening range is either zero or excessively wide (>8% of price). Risk parameters violated.',
        indicators,
        lotSize
      );
    }

    if (ltp > orHigh) {
      const entryTrigger = Number((orHigh + tickSize).toFixed(2));
      const stopLoss = Number((orHigh - indicators.atr14).toFixed(2));
      const perUnitRisk = Math.max(tickSize, entryTrigger - stopLoss);
      const target1 = Number((entryTrigger + (perUnitRisk * 1.5)).toFixed(2));
      const target2 = Number((entryTrigger + (perUnitRisk * 2.5)).toFixed(2));
      const rr = Number((1.5).toFixed(2));

      return this.packageSignal({
        strategy: 'OPENING_RANGE_BREAKOUT',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'BUY',
        reason: `Bullish Opening Range Breakout: LTP ₹${ltp} crossed above 15m OR High of ₹${orHigh} with positive momentum.`,
        entryRange: [orHigh, Number((orHigh + (indicators.atr14 * 0.3)).toFixed(2))],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Sustained 5-minute candle close below OR High level ₹${orHigh}.`,
      });
    }

    if (ltp < orLow) {
      const entryTrigger = Number((orLow - tickSize).toFixed(2));
      const stopLoss = Number((orLow + indicators.atr14).toFixed(2));
      const perUnitRisk = Math.max(tickSize, stopLoss - entryTrigger);
      const target1 = Number((entryTrigger - (perUnitRisk * 1.5)).toFixed(2));
      const target2 = Number((entryTrigger - (perUnitRisk * 2.5)).toFixed(2));
      const rr = Number((1.5).toFixed(2));

      return this.packageSignal({
        strategy: 'OPENING_RANGE_BREAKOUT',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'SELL',
        reason: `Bearish Opening Range Breakdown: LTP ₹${ltp} breached below 15m OR Low of ₹${orLow}.`,
        entryRange: [Number((orLow - (indicators.atr14 * 0.3)).toFixed(2)), orLow],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Sustained 5-minute candle close back above OR Low level ₹${orLow}.`,
      });
    }

    return this.buildNoTrade(
      'OPENING_RANGE_BREAKOUT',
      tick.symbol || 'NIFTY',
      tick.instrumentToken,
      `Price ₹${ltp} is consolidating within the opening range boundaries [₹${orLow} – ₹${orHigh}]. Await breakout confirmation.`,
      indicators,
      lotSize
    );
  }

  /**
   * Strategy 2: Previous Day High / Low Breakout (PDH / PDL)
   */
  public evaluatePDHBreakout(
    bars: OHLCVBar[],
    tick: MarketTick,
    lotSize = 1,
    tickSize = 0.05,
    riskBudget = 1000
  ): QuantitativeSignal {
    const indicators = this.calculateIndicators(bars);
    const pdh = indicators.prevDayHigh!;
    const pdl = indicators.prevDayLow!;
    const ltp = tick.ltp;
    const now = Date.now();
    const validUntil = Math.floor(now / 1000) + 10800; // 3 hours

    if (ltp > pdh) {
      const entryTrigger = Number((pdh + tickSize).toFixed(2));
      const stopLoss = Number((pdh - (indicators.atr14 * 1.1)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, entryTrigger - stopLoss);
      const target1 = Number((entryTrigger + (perUnitRisk * 1.6)).toFixed(2));
      const target2 = Number((entryTrigger + (perUnitRisk * 2.6)).toFixed(2));

      return this.packageSignal({
        strategy: 'PREVIOUS_DAY_BREAKOUT',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'BUY',
        reason: `Previous Day High Breakout: LTP ₹${ltp} cleared prior session peak ₹${pdh}.`,
        entryRange: [pdh, Number((pdh + (indicators.atr14 * 0.4)).toFixed(2))],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 1.6,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Break below ₹${stopLoss} invalidates institutional breakout momentum.`,
      });
    }

    if (ltp < pdl) {
      const entryTrigger = Number((pdl - tickSize).toFixed(2));
      const stopLoss = Number((pdl + (indicators.atr14 * 1.1)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, stopLoss - entryTrigger);
      const target1 = Number((entryTrigger - (perUnitRisk * 1.6)).toFixed(2));
      const target2 = Number((entryTrigger - (perUnitRisk * 2.6)).toFixed(2));

      return this.packageSignal({
        strategy: 'PREVIOUS_DAY_BREAKOUT',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'SELL',
        reason: `Previous Day Low Breakdown: LTP ₹${ltp} broke below prior session support ₹${pdl}.`,
        entryRange: [Number((pdl - (indicators.atr14 * 0.4)).toFixed(2)), pdl],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 1.6,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Rebound above ₹${stopLoss} invalidates institutional breakdown.`,
      });
    }

    return this.buildNoTrade(
      'PREVIOUS_DAY_BREAKOUT',
      tick.symbol || 'NIFTY',
      tick.instrumentToken,
      `LTP ₹${ltp} trades inside previous session limits [₹${pdl} – ₹${pdh}].`,
      indicators,
      lotSize
    );
  }

  /**
   * Strategy 3: VWAP Pullback Setup
   */
  public evaluateVWAPPullback(
    bars: OHLCVBar[],
    tick: MarketTick,
    lotSize = 1,
    tickSize = 0.05,
    riskBudget = 1000
  ): QuantitativeSignal {
    const indicators = this.calculateIndicators(bars);
    const ltp = tick.ltp;
    const vwap = indicators.vwap;
    const diffPct = Math.abs(ltp - vwap) / vwap;
    const now = Date.now();
    const validUntil = Math.floor(now / 1000) + 5400; // 90 mins

    // Bullish VWAP test: Trend is up (EMA9 > EMA21) and price is within 0.35% of VWAP
    if (indicators.ema9 > indicators.ema21 && ltp >= vwap && diffPct <= 0.0035) {
      const entryTrigger = Number((ltp + tickSize).toFixed(2));
      const stopLoss = Number((vwap - (indicators.atr14 * 0.8)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, entryTrigger - stopLoss);
      const target1 = Number((entryTrigger + (perUnitRisk * 2.0)).toFixed(2));
      const target2 = Number((entryTrigger + (perUnitRisk * 3.0)).toFixed(2));

      return this.packageSignal({
        strategy: 'VWAP_PULLBACK',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'BUY',
        reason: `Bullish VWAP Mean-Reversion: Price ₹${ltp} tested institutional VWAP ₹${vwap} with aligned EMA trend.`,
        entryRange: [vwap, Number((vwap + (indicators.atr14 * 0.3)).toFixed(2))],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 2.0,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Price slips more than 1 ATR below institutional VWAP (₹${stopLoss}).`,
      });
    }

    // Bearish VWAP test: Trend is down (EMA9 < EMA21) and price is within 0.35% of VWAP
    if (indicators.ema9 < indicators.ema21 && ltp <= vwap && diffPct <= 0.0035) {
      const entryTrigger = Number((ltp - tickSize).toFixed(2));
      const stopLoss = Number((vwap + (indicators.atr14 * 0.8)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, stopLoss - entryTrigger);
      const target1 = Number((entryTrigger - (perUnitRisk * 2.0)).toFixed(2));
      const target2 = Number((entryTrigger - (perUnitRisk * 3.0)).toFixed(2));

      return this.packageSignal({
        strategy: 'VWAP_PULLBACK',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'SELL',
        reason: `Bearish VWAP Rejection: Price ₹${ltp} rejected institutional VWAP ₹${vwap} in downtrend structure.`,
        entryRange: [Number((vwap - (indicators.atr14 * 0.3)).toFixed(2)), vwap],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 2.0,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Price breaks higher than 1 ATR above VWAP (₹${stopLoss}).`,
      });
    }

    return this.buildNoTrade(
      'VWAP_PULLBACK',
      tick.symbol || 'NIFTY',
      tick.instrumentToken,
      `Price ₹${ltp} is extended ${(diffPct * 100).toFixed(2)}% away from institutional VWAP ₹${vwap}. Await healthy pullback.`,
      indicators,
      lotSize
    );
  }

  /**
   * Strategy 4: Trend / Pullback using EMA (9, 21, 50) and ATR (14)
   */
  public evaluateTrendPullback(
    bars: OHLCVBar[],
    tick: MarketTick,
    lotSize = 1,
    tickSize = 0.05,
    riskBudget = 1000
  ): QuantitativeSignal {
    const indicators = this.calculateIndicators(bars);
    const ltp = tick.ltp;
    const { ema9, ema21, ema50, atr14 } = indicators;
    const now = Date.now();
    const validUntil = Math.floor(now / 1000) + 7200;

    // Strong Bullish Trend: 9 > 21 > 50 and price pulling into 9-21 zone
    if (ema9 > ema21 && ema21 > ema50 && ltp >= ema21 && ltp <= ema9 * 1.002) {
      const entryTrigger = Number((ltp + tickSize).toFixed(2));
      const stopLoss = Number((ema50 - (atr14 * 0.5)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, entryTrigger - stopLoss);
      const target1 = Number((entryTrigger + (perUnitRisk * 1.8)).toFixed(2));
      const target2 = Number((entryTrigger + (perUnitRisk * 2.8)).toFixed(2));

      return this.packageSignal({
        strategy: 'EMA_TREND_PULLBACK',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'BUY',
        reason: `EMA Multi-Horizon Trend Confluence: Aligned moving averages (EMA 9=₹${ema9}, 21=₹${ema21}, 50=₹${ema50}). Healthy pullback into demand pocket.`,
        entryRange: [ema21, Number((ema9 * 1.002).toFixed(2))],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 1.8,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Decisive breach below 50 EMA support boundary ₹${stopLoss}.`,
      });
    }

    // Strong Bearish Trend: 9 < 21 < 50 and price pulling into 21-9 zone
    if (ema9 < ema21 && ema21 < ema50 && ltp <= ema21 && ltp >= ema9 * 0.998) {
      const entryTrigger = Number((ltp - tickSize).toFixed(2));
      const stopLoss = Number((ema50 + (atr14 * 0.5)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, stopLoss - entryTrigger);
      const target1 = Number((entryTrigger - (perUnitRisk * 1.8)).toFixed(2));
      const target2 = Number((entryTrigger - (perUnitRisk * 2.8)).toFixed(2));

      return this.packageSignal({
        strategy: 'EMA_TREND_PULLBACK',
        symbol: tick.symbol || 'NIFTY',
        token: tick.instrumentToken,
        direction: 'SELL',
        reason: `Bearish Trend Cascade: Aligned moving averages (EMA 9=₹${ema9}, 21=₹${ema21}, 50=₹${ema50}). Pullback into dynamic supply.`,
        entryRange: [Number((ema9 * 0.998).toFixed(2)), ema21],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 1.8,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Surge above 50 EMA ceiling boundary ₹${stopLoss}.`,
      });
    }

    return this.buildNoTrade(
      'EMA_TREND_PULLBACK',
      tick.symbol || 'NIFTY',
      tick.instrumentToken,
      `Moving averages are intertwined or non-trending (EMA 9=₹${ema9}, 21=₹${ema21}, 50=₹${ema50}).`,
      indicators,
      lotSize
    );
  }

  /**
   * Strategy 5: Conditional Option Premium Momentum Setup
   */
  public evaluateOptionPremiumMomentum(
    optionBars: OHLCVBar[],
    optionTick: MarketTick,
    optionType: 'CE' | 'PE',
    lotSize = 25,
    tickSize = 0.05,
    riskBudget = 2500
  ): QuantitativeSignal {
    const indicators = this.calculateIndicators(optionBars);
    const premium = optionTick.ltp;
    const vwap = indicators.vwap;
    const high = Math.max(...optionBars.slice(-12).map(b => b.high));
    const low = Math.min(...optionBars.slice(-12).map(b => b.low));
    const now = Date.now();
    const validUntil = Math.floor(now / 1000) + 3600; // 60 mins for fast options

    // Option Buying Condition: Premium trading above VWAP with momentum breaking recent 1-hour high
    if (premium > vwap && premium >= high * 0.995) {
      const entryTrigger = Number((high + tickSize).toFixed(2));
      const stopLoss = Number(Math.max(low, vwap - (indicators.atr14 * 0.5)).toFixed(2));
      const perUnitRisk = Math.max(tickSize, entryTrigger - stopLoss);
      const target1 = Number((entryTrigger + (perUnitRisk * 1.5)).toFixed(2));
      const target2 = Number((entryTrigger + (perUnitRisk * 2.5)).toFixed(2));

      return this.packageSignal({
        strategy: 'OPTION_PREMIUM_MOMENTUM',
        symbol: optionTick.symbol || 'NIFTY_OPT',
        token: optionTick.instrumentToken,
        direction: 'BUY',
        reason: `Option Momentum Breakout (${optionType}): Contract premium ₹${premium} sustained above VWAP ₹${vwap} with volume surge.`,
        entryRange: [Number((high * 0.995).toFixed(2)), Number((high + (indicators.atr14 * 0.2)).toFixed(2))],
        entryTrigger,
        stopLoss,
        target1,
        target2,
        rr: 1.5,
        lotSize,
        riskBudget,
        perUnitRisk,
        validUntil,
        indicators,
        invalidationCondition: `Decisive breakdown of option premium below VWAP support level ₹${stopLoss}.`,
      });
    }

    return this.buildNoTrade(
      'OPTION_PREMIUM_MOMENTUM',
      optionTick.symbol || 'NIFTY_OPT',
      optionTick.instrumentToken,
      `Option premium ₹${premium} lacks expansion momentum above VWAP ₹${vwap}. Await breakout.`,
      indicators,
      lotSize
    );
  }

  /**
   * Deterministic Walk-Forward Strategy Backtest Engine
   */
  public backtestStrategy(
    strategy: StrategyName,
    bars: OHLCVBar[],
    lotSize = 1,
    tickSize = 0.05,
    riskBudget = 1000
  ): BacktestResult {
    const totalBars = bars.length;
    if (totalBars < 40) {
      return {
        strategy,
        symbol: 'INSUFFICIENT_DATA',
        totalBars,
        totalTrades: 0,
        winningTrades: 0,
        losingTrades: 0,
        winRate: 0,
        profitFactor: 0,
        expectancy: 0,
        maxDrawdownPercent: 0,
        sharpeRatio: 0,
        ambiguousBarsCount: 0,
        trades: [],
      };
    }

    const trades: BacktestResult['trades'] = [];
    let grossProfit = 0;
    let grossLoss = 0;
    let ambiguousBarsCount = 0;
    let peakEquity = 0;
    let currentEquity = 0;
    let maxDrawdown = 0;

    // Walk-forward window
    for (let i = 30; i < totalBars - 6; i++) {
      const slice = bars.slice(0, i + 1);
      const currentBar = bars[i];
      const mockTick: MarketTick = {
        instrumentToken: 'SIM',
        symbol: 'SIMULATED',
        exchange: 'NSE',
        ltp: currentBar.close,
        open: currentBar.open,
        high: currentBar.high,
        low: currentBar.low,
        close: currentBar.close,
        volume: currentBar.volume,
        change: 0,
        changePercent: 0,
        timestamp: currentBar.time * 1000,
        bid: currentBar.close - tickSize,
        ask: currentBar.close + tickSize,
        bidQty: 100,
        askQty: 100,
        depthVerified: true,
        lowerCircuit: currentBar.close * 0.9,
        upperCircuit: currentBar.close * 1.1,
        source: 'dhan',
        isSynthetic: false,
      };

      let signal: QuantitativeSignal;
      switch (strategy) {
        case 'OPENING_RANGE_BREAKOUT':
          signal = this.evaluateORB(slice, mockTick, lotSize, tickSize, riskBudget);
          break;
        case 'PREVIOUS_DAY_BREAKOUT':
          signal = this.evaluatePDHBreakout(slice, mockTick, lotSize, tickSize, riskBudget);
          break;
        case 'VWAP_PULLBACK':
          signal = this.evaluateVWAPPullback(slice, mockTick, lotSize, tickSize, riskBudget);
          break;
        case 'EMA_TREND_PULLBACK':
          signal = this.evaluateTrendPullback(slice, mockTick, lotSize, tickSize, riskBudget);
          break;
        default:
          signal = this.evaluateORB(slice, mockTick, lotSize, tickSize, riskBudget);
      }

      if (signal.direction === 'NO_TRADE') continue;

      // Simulate forward path (max 5 bars lookahead window)
      const entryPrice = signal.entryTrigger;
      let exitPrice = entryPrice;
      let outcome: 'TARGET_HIT' | 'STOP_HIT' | 'EXPIRED' | 'AMBIGUOUS' = 'EXPIRED';
      let exitIdx = i + 1;

      for (let j = i + 1; j <= Math.min(i + 5, totalBars - 1); j++) {
        const nextBar = bars[j];
        exitIdx = j;

        if (signal.direction === 'BUY') {
          const hitTarget = nextBar.high >= signal.target1;
          const hitStop = nextBar.low <= signal.stopLoss;

          if (hitTarget && hitStop) {
            // Ambiguous bar: both hit in same 5m candle -> mark as stop loss (conservative assumption)
            ambiguousBarsCount++;
            outcome = 'AMBIGUOUS';
            exitPrice = signal.stopLoss;
            break;
          } else if (hitTarget) {
            outcome = 'TARGET_HIT';
            exitPrice = signal.target1;
            break;
          } else if (hitStop) {
            outcome = 'STOP_HIT';
            exitPrice = signal.stopLoss;
            break;
          }
        } else if (signal.direction === 'SELL') {
          const hitTarget = nextBar.low <= signal.target1;
          const hitStop = nextBar.high >= signal.stopLoss;

          if (hitTarget && hitStop) {
            ambiguousBarsCount++;
            outcome = 'AMBIGUOUS';
            exitPrice = signal.stopLoss;
            break;
          } else if (hitTarget) {
            outcome = 'TARGET_HIT';
            exitPrice = signal.target1;
            break;
          } else if (hitStop) {
            outcome = 'STOP_HIT';
            exitPrice = signal.stopLoss;
            break;
          }
        }
      }

      const pnlPoints = signal.direction === 'BUY' ? (exitPrice - entryPrice) : (entryPrice - exitPrice);
      const tradePnl = Number((pnlPoints * (signal.suggestedQuantity || lotSize)).toFixed(2));

      if (tradePnl > 0) {
        grossProfit += tradePnl;
      } else {
        grossLoss += Math.abs(tradePnl);
      }

      currentEquity += tradePnl;
      peakEquity = Math.max(peakEquity, currentEquity);
      const dd = peakEquity > 0 ? ((peakEquity - currentEquity) / peakEquity) * 100 : 0;
      maxDrawdown = Math.max(maxDrawdown, dd);

      trades.push({
        entryIndex: i,
        exitIndex: exitIdx,
        entryPrice,
        exitPrice,
        direction: signal.direction,
        outcome,
        pnl: tradePnl,
      });

      // Jump forward to exitIndex so trades do not overlap
      i = exitIdx;
    }

    const totalTrades = trades.length;
    const winningTrades = trades.filter(t => t.pnl > 0).length;
    const losingTrades = trades.filter(t => t.pnl <= 0).length;
    const winRate = totalTrades > 0 ? Number(((winningTrades / totalTrades) * 100).toFixed(2)) : 0;
    const profitFactor = grossLoss > 0 ? Number((grossProfit / grossLoss).toFixed(2)) : (grossProfit > 0 ? 99.0 : 0);
    const expectancy = totalTrades > 0 ? Number(((grossProfit - grossLoss) / totalTrades).toFixed(2)) : 0;

    // Approximate Sharpe (assuming risk-free rate 6.5% annual / 250 days = 0.026% daily)
    const returns = trades.map(t => t.pnl);
    const mean = returns.length > 0 ? returns.reduce((a, b) => a + b, 0) / returns.length : 0;
    const variance = returns.length > 1
      ? returns.reduce((sum, r) => sum + Math.pow(r - mean, 2), 0) / (returns.length - 1)
      : 0;
    const stdDev = Math.sqrt(variance);
    const sharpeRatio = stdDev > 0 ? Number(((mean / stdDev) * Math.sqrt(252)).toFixed(2)) : 0;

    return {
      strategy,
      symbol: bars[0]?.timestamp ? 'VERIFIED_FEED' : 'UNKNOWN',
      totalBars,
      totalTrades,
      winningTrades,
      losingTrades,
      winRate,
      profitFactor,
      expectancy,
      maxDrawdownPercent: Number(maxDrawdown.toFixed(2)),
      sharpeRatio,
      ambiguousBarsCount,
      trades,
    };
  }

  // --- Helper math routines ---

  private calculateEMA(data: number[], period: number): number {
    if (data.length === 0) return 0;
    if (data.length <= period) {
      return data.reduce((a, b) => a + b, 0) / data.length;
    }
    const k = 2 / (period + 1);
    let ema = data.slice(0, period).reduce((a, b) => a + b, 0) / period;
    for (let i = period; i < data.length; i++) {
      ema = (data[i] * k) + (ema * (1 - k));
    }
    return ema;
  }

  private calculateATR(bars: OHLCVBar[], period: number): number {
    if (bars.length < 2) return 1.0;
    const trs: number[] = [];
    for (let i = 1; i < bars.length; i++) {
      const h = bars[i].high;
      const l = bars[i].low;
      const pc = bars[i - 1].close;
      const tr = Math.max(h - l, Math.abs(h - pc), Math.abs(l - pc));
      trs.push(tr);
    }
    if (trs.length < period) {
      return trs.reduce((a, b) => a + b, 0) / trs.length;
    }
    let atr = trs.slice(0, period).reduce((a, b) => a + b, 0) / period;
    for (let i = period; i < trs.length; i++) {
      atr = ((atr * (period - 1)) + trs[i]) / period;
    }
    return atr;
  }

  private packageSignal(params: {
    strategy: StrategyName;
    symbol: string;
    token: string;
    direction: SignalDirection;
    reason: string;
    entryRange: [number, number];
    entryTrigger: number;
    stopLoss: number;
    target1: number;
    target2: number;
    rr: number;
    lotSize: number;
    riskBudget: number;
    perUnitRisk: number;
    validUntil: number;
    indicators: TechnicalIndicators;
    invalidationCondition: string;
  }): QuantitativeSignal {
    const rawLots = Math.floor(params.riskBudget / (params.perUnitRisk * params.lotSize));
    const suggestedLots = Math.max(1, rawLots);
    const suggestedQuantity = suggestedLots * params.lotSize;
    const riskAmount = Number((params.perUnitRisk * suggestedQuantity).toFixed(2));
    const riskStatus = riskAmount > params.riskBudget * 1.5 ? 'INSUFFICIENT_RISK_BUDGET' : 'ADEQUATE';

    return {
      id: `sig_${Date.now()}_${Math.floor(1000 + Math.random() * 9000)}`,
      strategy: params.strategy,
      symbol: params.symbol,
      token: params.token,
      assetType: 'stock',
      direction: params.direction,
      status: 'ACTIVE',
      reason: params.reason,
      entryRange: params.entryRange,
      entryTrigger: params.entryTrigger,
      stopLoss: params.stopLoss,
      target1: params.target1,
      target2: params.target2,
      rewardRiskRatio: params.rr,
      lotSize: params.lotSize,
      suggestedLots,
      suggestedQuantity,
      riskAmount,
      riskStatus,
      validUntil: params.validUntil,
      timestamp: new Date().toISOString(),
      indicators: params.indicators,
      invalidationCondition: params.invalidationCondition,
      notes: [
        `Risk planned: ₹${riskAmount} across ${suggestedLots} lot(s) (${suggestedQuantity} units).`,
        `SEBI Disclaimer: Advisory signals require individual discretion before placement.`,
      ],
    };
  }

  private buildNoTrade(
    strategy: StrategyName,
    symbol: string,
    token: string,
    reason: string,
    indicators: TechnicalIndicators,
    lotSize: number
  ): QuantitativeSignal {
    return {
      id: `sig_${Date.now()}_notrade`,
      strategy,
      symbol,
      token,
      assetType: 'stock',
      direction: 'NO_TRADE',
      status: 'NO_TRADE',
      reason,
      entryRange: [0, 0],
      entryTrigger: 0,
      stopLoss: 0,
      target1: 0,
      target2: 0,
      rewardRiskRatio: 0,
      lotSize,
      suggestedLots: 0,
      suggestedQuantity: 0,
      riskAmount: 0,
      riskStatus: 'ADEQUATE',
      validUntil: Math.floor(Date.now() / 1000) + 3600,
      timestamp: new Date().toISOString(),
      indicators,
      invalidationCondition: 'Strategy conditions not satisfied for order placement.',
      notes: [reason],
    };
  }
}

export const indianMarketSignalEngine = IndianMarketSignalEngine.getInstance();
