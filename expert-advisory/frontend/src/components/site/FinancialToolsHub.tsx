"use client";

import { useState } from "react";
import { Container, inputClass } from "../ui";

type ToolId = "position" | "rr" | "options" | "brokerage" | "cagr" | "portfolio";

const TOOLS: Array<{ id: ToolId; label: string }> = [
  { id: "position", label: "Position size" },
  { id: "rr", label: "Risk to reward" },
  { id: "options", label: "Options Greeks" },
  { id: "brokerage", label: "Brokerage & STT" },
  { id: "cagr", label: "CAGR" },
  { id: "portfolio", label: "Allocation" },
];

export function FinancialToolsHub() {
  const [activeTool, setActiveTool] = useState<ToolId>("position");

  // 1. Position Size State
  const [capital, setCapital] = useState(500000);
  const [riskPct, setRiskPct] = useState(1.5);
  const [entryPrice, setEntryPrice] = useState(2500);
  const [slPrice, setSlPrice] = useState(2425);

  const riskAmount = (capital * riskPct) / 100;
  const riskPerShare = Math.max(0.1, entryPrice - slPrice);
  const calculatedShares = Math.floor(riskAmount / riskPerShare);
  const positionValue = calculatedShares * entryPrice;

  // 2. Risk/Reward State
  const [rrEntry, setRrEntry] = useState(1500);
  const [rrTarget, setRrTarget] = useState(1650);
  const [rrStop, setRrStop] = useState(1450);

  const rewardPts = Math.max(0, rrTarget - rrEntry);
  const riskPts = Math.max(0.1, rrEntry - rrStop);
  const rrRatio = (rewardPts / riskPts).toFixed(2);
  const breakevenWinRate = ((1 / (1 + parseFloat(rrRatio))) * 100).toFixed(1);

  // 3. Options Greeks Estimator State
  const [spotPrice, setSpotPrice] = useState(25400);
  const [strikePrice, setStrikePrice] = useState(25500);
  const [dte, setDte] = useState(7);
  const [iv, setIv] = useState(14);

  const approxCallDelta = Math.min(
    0.99,
    Math.max(0.01, 0.5 + (spotPrice - strikePrice) / (spotPrice * (iv / 100) * Math.sqrt(Math.max(1, dte) / 365) * 2)),
  ).toFixed(2);
  const approxTheta = (-((spotPrice * (iv / 100)) / (2 * Math.sqrt(Math.max(1, dte)) * 10))).toFixed(1);

  // 4. Brokerage & Charges State
  const [tradeTurnover, setTradeTurnover] = useState(200000);
  const brokerageFlat = 40;
  const stt = (tradeTurnover * 0.001).toFixed(1);
  const exchangeFees = (tradeTurnover * 0.0000325).toFixed(1);
  const gst = ((brokerageFlat + parseFloat(exchangeFees)) * 0.18).toFixed(1);
  const sebiCharges = (tradeTurnover * 0.000001).toFixed(1);
  const stampDuty = (tradeTurnover * 0.00015).toFixed(1);
  const totalTaxes = (
    brokerageFlat +
    parseFloat(stt) +
    parseFloat(exchangeFees) +
    parseFloat(gst) +
    parseFloat(sebiCharges) +
    parseFloat(stampDuty)
  ).toFixed(1);

  // 5. CAGR State
  const [initialInv, setInitialInv] = useState(100000);
  const [finalInv, setFinalInv] = useState(250000);
  const [years, setYears] = useState(5);
  const cagr = ((Math.pow(finalInv / Math.max(1, initialInv), 1 / Math.max(1, years)) - 1) * 100).toFixed(2);

  // 6. Portfolio Allocation State
  const [riskProfile, setRiskProfile] = useState<"conservative" | "balanced" | "dynamic">("balanced");
  const allocation = {
    conservative: { equity: 30, debt: 50, gold: 10, cash: 10 },
    balanced: { equity: 55, debt: 25, gold: 10, cash: 10 },
    dynamic: { equity: 75, debt: 10, gold: 10, cash: 5 },
  }[riskProfile];

  return (
    <section id="tools" className="border-b border-rule bg-paper-2 py-24 lg:py-32">
      <Container>
        <div className="grid gap-6 lg:grid-cols-12 lg:items-end mb-10">
          <div className="lg:col-span-6">
            <h2 className="font-display font-medium tracking-display text-ink">
              Quantitative risk and sizing calculators.
            </h2>
          </div>
          <div className="lg:col-span-6">
            <p className="lead text-ink-2">
              Compute position bounds, breakeven win rates, statutory NSE charges, and compounded returns before entering a trade.
            </p>
          </div>
        </div>

        {/* Tool selector */}
        <div role="tablist" aria-label="Financial calculators" className="flex flex-wrap gap-2 mb-6">
          {TOOLS.map((t) => {
            const selected = activeTool === t.id;
            return (
              <button
                key={t.id}
                type="button"
                role="tab"
                aria-selected={selected}
                onClick={() => setActiveTool(t.id)}
                className={`h-10 rounded-pill border px-4 text-sm font-medium transition-colors duration-150 active:translate-y-px disabled:opacity-55 cursor-pointer ${
                  selected
                    ? "border-cool bg-cool-soft text-cool"
                    : "border-rule bg-paper-3 text-ink-2 hover:border-rule-2 hover:text-ink"
                }`}
              >
                {t.label}
              </button>
            );
          })}
        </div>

        {/* Active Calculator Container */}
        <div className="console-panels">
          {activeTool === "position" && (
            <div className="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-rule">
              <div className="lg:col-span-6 p-6 sm:p-8 space-y-4">
                <h3 className="font-display font-medium text-ink">Position size and risk-per-trade</h3>
                <p className="text-sm text-ink-2">
                  Controls capital exposure so no single adverse move compromises account longevity.
                </p>
                <div className="space-y-4 pt-2">
                  <div>
                    <label htmlFor="tool-capital" className="block text-sm text-ink-2 mb-1.5">Total account capital (₹)</label>
                    <input id="tool-capital" type="number" value={capital} onChange={(e) => setCapital(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div>
                    <label htmlFor="tool-risk" className="block text-sm text-ink-2 mb-1.5">
                      Risk per trade: <span className="measured text-ink">{riskPct}%</span>
                    </label>
                    <input id="tool-risk" type="range" min="0.5" max="5" step="0.25" value={riskPct} onChange={(e) => setRiskPct(Number(e.target.value))} className="w-full accent-accent" />
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label htmlFor="tool-entry" className="block text-sm text-ink-2 mb-1.5">Planned entry (₹)</label>
                      <input id="tool-entry" type="number" value={entryPrice} onChange={(e) => setEntryPrice(Number(e.target.value))} className={inputClass} />
                    </div>
                    <div>
                      <label htmlFor="tool-sl" className="block text-sm text-ink-2 mb-1.5">Stop loss (₹)</label>
                      <input id="tool-sl" type="number" value={slPrice} onChange={(e) => setSlPrice(Number(e.target.value))} className={inputClass} />
                    </div>
                  </div>
                </div>
              </div>

              <div className="lg:col-span-6 bg-paper-3 p-6 sm:p-8 flex flex-col justify-between gap-6">
                <div>
                  <p className="text-sm font-medium text-cool">Calculated allocation bounds</p>
                  <p className="measured mt-4 text-4xl font-normal text-ink">{calculatedShares} shares</p>
                  <p className="measured mt-1 text-sm text-muted">
                    Position value: ₹{positionValue.toLocaleString("en-IN")} ({((positionValue / (capital || 1)) * 100).toFixed(1)}% of capital)
                  </p>
                </div>
                <div className="grid grid-cols-2 gap-4 border-t border-rule pt-5">
                  <div>
                    <span className="text-xs text-muted block">Max risk amount</span>
                    <span className="measured text-lg text-bad">₹{riskAmount.toLocaleString("en-IN")}</span>
                  </div>
                  <div>
                    <span className="text-xs text-muted block">Risk per share</span>
                    <span className="measured text-lg text-accent">₹{riskPerShare.toFixed(2)}</span>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeTool === "rr" && (
            <div className="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-rule">
              <div className="lg:col-span-6 p-6 sm:p-8 space-y-4">
                <h3 className="font-display font-medium text-ink">Risk to reward and breakeven</h3>
                <p className="text-sm text-ink-2">
                  Evaluates whether a setup offers sufficient payoff asymmetry. Institutional minimum threshold: 1 : 2.0.
                </p>
                <div className="space-y-4 pt-2">
                  <div>
                    <label htmlFor="rr-entry" className="block text-sm text-ink-2 mb-1.5">Entry price (₹)</label>
                    <input id="rr-entry" type="number" value={rrEntry} onChange={(e) => setRrEntry(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div className="grid grid-cols-2 gap-4">
                    <div>
                      <label htmlFor="rr-target" className="block text-sm text-ink-2 mb-1.5">Target price (₹)</label>
                      <input id="rr-target" type="number" value={rrTarget} onChange={(e) => setRrTarget(Number(e.target.value))} className={inputClass} />
                    </div>
                    <div>
                      <label htmlFor="rr-stop" className="block text-sm text-ink-2 mb-1.5">Stop loss (₹)</label>
                      <input id="rr-stop" type="number" value={rrStop} onChange={(e) => setRrStop(Number(e.target.value))} className={inputClass} />
                    </div>
                  </div>
                </div>
              </div>

              <div className="lg:col-span-6 bg-paper-3 p-6 sm:p-8 flex flex-col justify-between gap-6">
                <div>
                  <p className="text-sm font-medium text-cool">Asymmetry metrics</p>
                  <p className="measured mt-4 text-4xl font-normal text-ink">1 : {rrRatio}</p>
                  <p className="measured mt-1 text-sm text-muted">Breakeven win rate: {breakevenWinRate}%</p>
                </div>
                <div className="grid grid-cols-2 gap-4 border-t border-rule pt-5">
                  <div>
                    <span className="text-xs text-muted block">Reward potential</span>
                    <span className="measured text-lg text-ok">+{rewardPts} pts</span>
                  </div>
                  <div>
                    <span className="text-xs text-muted block">Risk exposure</span>
                    <span className="measured text-lg text-bad">-{riskPts} pts</span>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeTool === "options" && (
            <div className="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-rule">
              <div className="lg:col-span-6 p-6 sm:p-8 space-y-4">
                <h3 className="font-display font-medium text-ink">Options Greeks estimator</h3>
                <p className="text-sm text-ink-2">
                  Approximates call delta sensitivity and daily theta decay from spot, strike, days to expiry, and IV.
                </p>
                <div className="grid grid-cols-2 gap-4 pt-2">
                  <div>
                    <label htmlFor="opt-spot" className="block text-sm text-ink-2 mb-1.5">Spot price</label>
                    <input id="opt-spot" type="number" value={spotPrice} onChange={(e) => setSpotPrice(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div>
                    <label htmlFor="opt-strike" className="block text-sm text-ink-2 mb-1.5">Strike price</label>
                    <input id="opt-strike" type="number" value={strikePrice} onChange={(e) => setStrikePrice(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div>
                    <label htmlFor="opt-dte" className="block text-sm text-ink-2 mb-1.5">Days to expiry</label>
                    <input id="opt-dte" type="number" min="1" value={dte} onChange={(e) => setDte(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div>
                    <label htmlFor="opt-iv" className="block text-sm text-ink-2 mb-1.5">Implied volatility (%)</label>
                    <input id="opt-iv" type="number" min="1" value={iv} onChange={(e) => setIv(Number(e.target.value))} className={inputClass} />
                  </div>
                </div>
              </div>

              <div className="lg:col-span-6 bg-paper-3 p-6 sm:p-8 flex flex-col justify-between gap-6">
                <div>
                  <p className="text-sm font-medium text-cool">Estimated sensitivities</p>
                  <p className="measured mt-4 text-4xl font-normal text-ink">{approxCallDelta} Δ</p>
                  <p className="measured mt-1 text-sm text-muted">Approximate Call Delta</p>
                </div>
                <div className="grid grid-cols-2 gap-4 border-t border-rule pt-5">
                  <div>
                    <span className="text-xs text-muted block">Daily theta decay</span>
                    <span className="measured text-lg text-bad">{approxTheta} pts</span>
                  </div>
                  <div>
                    <span className="text-xs text-muted block">Spot / strike ratio</span>
                    <span className="measured text-lg text-ink-2">{(spotPrice / Math.max(1, strikePrice)).toFixed(4)}</span>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeTool === "brokerage" && (
            <div className="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-rule">
              <div className="lg:col-span-6 p-6 sm:p-8 space-y-4">
                <h3 className="font-display font-medium text-ink">Equity delivery brokerage and STT</h3>
                <p className="text-sm text-ink-2">
                  Breaks down statutory STT, NSE exchange transaction charges, GST, SEBI turnover fees, and stamp duty.
                </p>
                <div className="pt-2">
                  <label htmlFor="brk-turn" className="block text-sm text-ink-2 mb-1.5">Total trade turnover (₹)</label>
                  <input id="brk-turn" type="number" value={tradeTurnover} onChange={(e) => setTradeTurnover(Number(e.target.value))} className={inputClass} />
                </div>
              </div>

              <div className="lg:col-span-6 bg-paper-3 p-6 sm:p-8 space-y-4">
                <div className="flex items-baseline justify-between border-b border-rule pb-4">
                  <span className="text-sm font-medium text-cool">Total statutory and brokerage</span>
                  <span className="measured text-3xl text-ink">₹{totalTaxes}</span>
                </div>
                <div className="grid grid-cols-2 gap-3 text-sm">
                  <div className="flex justify-between">
                    <span className="text-muted">Brokerage</span>
                    <span className="measured text-ink-2">₹{brokerageFlat}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-muted">STT (0.1%)</span>
                    <span className="measured text-ink-2">₹{stt}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-muted">Exchange fees</span>
                    <span className="measured text-ink-2">₹{exchangeFees}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-muted">GST (18%)</span>
                    <span className="measured text-ink-2">₹{gst}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-muted">SEBI charges</span>
                    <span className="measured text-ink-2">₹{sebiCharges}</span>
                  </div>
                  <div className="flex justify-between">
                    <span className="text-muted">Stamp duty</span>
                    <span className="measured text-ink-2">₹{stampDuty}</span>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeTool === "cagr" && (
            <div className="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-rule">
              <div className="lg:col-span-6 p-6 sm:p-8 space-y-4">
                <h3 className="font-display font-medium text-ink">Compounded annual growth rate</h3>
                <p className="text-sm text-ink-2">
                  Measures annualized return across multi-year holding horizons.
                </p>
                <div className="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                  <div>
                    <label htmlFor="cagr-init" className="block text-sm text-ink-2 mb-1.5">Initial (₹)</label>
                    <input id="cagr-init" type="number" value={initialInv} onChange={(e) => setInitialInv(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div>
                    <label htmlFor="cagr-final" className="block text-sm text-ink-2 mb-1.5">Final (₹)</label>
                    <input id="cagr-final" type="number" value={finalInv} onChange={(e) => setFinalInv(Number(e.target.value))} className={inputClass} />
                  </div>
                  <div>
                    <label htmlFor="cagr-yrs" className="block text-sm text-ink-2 mb-1.5">Years</label>
                    <input id="cagr-yrs" type="number" min="1" value={years} onChange={(e) => setYears(Number(e.target.value))} className={inputClass} />
                  </div>
                </div>
              </div>

              <div className="lg:col-span-6 bg-paper-3 p-6 sm:p-8 flex flex-col justify-center">
                <p className="text-sm font-medium text-cool">Annualized return</p>
                <p className="measured mt-3 text-4xl font-normal text-ok">{cagr}%</p>
                <p className="measured mt-2 text-sm text-muted">
                  Absolute gain: ₹{(finalInv - initialInv).toLocaleString("en-IN")}
                </p>
              </div>
            </div>
          )}

          {activeTool === "portfolio" && (
            <div className="grid grid-cols-1 lg:grid-cols-12 divide-y lg:divide-y-0 lg:divide-x divide-rule">
              <div className="lg:col-span-6 p-6 sm:p-8 space-y-4">
                <h3 className="font-display font-medium text-ink">Model asset allocation</h3>
                <p className="text-sm text-ink-2">
                  Compare indicative multi-asset weights by risk tolerance.
                </p>
                <div className="flex flex-wrap gap-2 pt-2">
                  {(["conservative", "balanced", "dynamic"] as const).map((tier) => (
                    <button
                      key={tier}
                      type="button"
                      onClick={() => setRiskProfile(tier)}
                      className={`h-10 rounded-pill border px-4 text-sm font-medium capitalize transition-colors duration-150 active:translate-y-px disabled:opacity-55 cursor-pointer ${
                        riskProfile === tier
                          ? "border-accent bg-accent text-accent-ink"
                          : "border-rule bg-paper-3 text-ink-2 hover:border-rule-2 hover:text-ink"
                      }`}
                    >
                      {tier}
                    </button>
                  ))}
                </div>
              </div>

              <div className="lg:col-span-6 bg-paper-3 p-6 sm:p-8 grid grid-cols-2 gap-4">
                <div className="border-b border-rule pb-3">
                  <span className="text-xs text-muted block">Equities</span>
                  <span className="measured text-2xl text-ink">{allocation.equity}%</span>
                </div>
                <div className="border-b border-rule pb-3">
                  <span className="text-xs text-muted block">Fixed income</span>
                  <span className="measured text-2xl text-ink">{allocation.debt}%</span>
                </div>
                <div>
                  <span className="text-xs text-muted block">Gold hedge</span>
                  <span className="measured text-2xl text-accent">{allocation.gold}%</span>
                </div>
                <div>
                  <span className="text-xs text-muted block">Liquid cash</span>
                  <span className="measured text-2xl text-cool">{allocation.cash}%</span>
                </div>
              </div>
            </div>
          )}
        </div>
      </Container>
    </section>
  );
}
