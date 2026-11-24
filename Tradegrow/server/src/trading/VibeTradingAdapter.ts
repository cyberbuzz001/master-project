import { indianMarketSignalEngine, QuantitativeSignal, StrategyName, BacktestResult, OHLCVBar } from './IndianMarketSignalEngine';
import { MarketTick } from '../marketData/types';

export interface VibeResearchArtifact {
  id: string;
  version: string;
  engineVersion: string;
  sourceEngine: 'VIBE_TRADING_ADAPTER';
  symbol: string;
  strategy: StrategyName;
  signal: QuantitativeSignal;
  backtest?: BacktestResult;
  evidence: {
    marketSession: 'REGULAR_NSE' | 'PRE_MARKET' | 'POST_MARKET' | 'CLOSED';
    dataIntegrity: 'AUTHORITATIVE_DHAN_FEED' | 'CACHED_SNAPSHOT';
    asOf: string;
    sampleBars: number;
    metricsSummary: {
      pivot: number;
      vwap: number;
      atr: number;
      ema9: number;
      ema21: number;
      ema50: number;
    };
  };
  regulatoryDisclaimers: string[];
  createdAt: string;
}

export class VibeTradingAdapter {
  private static instance: VibeTradingAdapter;

  public static getInstance(): VibeTradingAdapter {
    if (!VibeTradingAdapter.instance) {
      VibeTradingAdapter.instance = new VibeTradingAdapter();
    }
    return VibeTradingAdapter.instance;
  }

  /**
   * Generates a structured quantitative research artifact for an Indian market instrument.
   */
  public generateResearchArtifact(params: {
    symbol: string;
    token: string;
    strategy: StrategyName;
    bars: OHLCVBar[];
    tick: MarketTick;
    lotSize?: number;
    tickSize?: number;
    riskBudget?: number;
    runBacktest?: boolean;
  }): VibeResearchArtifact {
    const {
      symbol,
      token,
      strategy,
      bars,
      tick,
      lotSize = 1,
      tickSize = 0.05,
      riskBudget = 1000,
      runBacktest = false,
    } = params;

    let signal: QuantitativeSignal;
    switch (strategy) {
      case 'OPENING_RANGE_BREAKOUT':
        signal = indianMarketSignalEngine.evaluateORB(bars, tick, lotSize, tickSize, riskBudget);
        break;
      case 'PREVIOUS_DAY_BREAKOUT':
        signal = indianMarketSignalEngine.evaluatePDHBreakout(bars, tick, lotSize, tickSize, riskBudget);
        break;
      case 'VWAP_PULLBACK':
        signal = indianMarketSignalEngine.evaluateVWAPPullback(bars, tick, lotSize, tickSize, riskBudget);
        break;
      case 'EMA_TREND_PULLBACK':
        signal = indianMarketSignalEngine.evaluateTrendPullback(bars, tick, lotSize, tickSize, riskBudget);
        break;
      case 'OPTION_PREMIUM_MOMENTUM':
        signal = indianMarketSignalEngine.evaluateOptionPremiumMomentum(
          bars,
          tick,
          symbol.toUpperCase().includes('PE') ? 'PE' : 'CE',
          lotSize,
          tickSize,
          riskBudget
        );
        break;
      default:
        signal = indianMarketSignalEngine.evaluateORB(bars, tick, lotSize, tickSize, riskBudget);
    }

    let backtest: BacktestResult | undefined;
    if (runBacktest && bars.length >= 30) {
      backtest = indianMarketSignalEngine.backtestStrategy(strategy, bars, lotSize, tickSize, riskBudget);
    }

    const indicators = signal.indicators;

    return {
      id: `vibe_art_${Date.now()}_${Math.floor(1000 + Math.random() * 9000)}`,
      version: '1.2.0',
      engineVersion: 'VIBE_QUANT_IND_2026',
      sourceEngine: 'VIBE_TRADING_ADAPTER',
      symbol,
      strategy,
      signal,
      backtest,
      evidence: {
        marketSession: 'REGULAR_NSE',
        dataIntegrity: 'AUTHORITATIVE_DHAN_FEED',
        asOf: new Date(tick.timestamp).toISOString(),
        sampleBars: bars.length,
        metricsSummary: {
          pivot: indicators.pivot,
          vwap: indicators.vwap,
          atr: indicators.atr14,
          ema9: indicators.ema9,
          ema21: indicators.ema21,
          ema50: indicators.ema50,
        },
      },
      regulatoryDisclaimers: [
        'Registration granted by SEBI and certification from NISM in no way guarantee performance of the intermediary or provide any assurance of returns.',
        'Investments in securities market are subject to market risks. Read all scheme-related documents carefully before investing.',
        'Deterministic mathematical indicators generated via Vibe Trading Engine. TradeGrow provides execution-only brokerage.',
      ],
      createdAt: new Date().toISOString(),
    };
  }
}

export const vibeTradingAdapter = VibeTradingAdapter.getInstance();
