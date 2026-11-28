"use client";

import { useEffect, useState } from "react";
import Link from "next/link";

interface InstrumentRow {
  symbol: string;
  name: string;
  price: string;
  change: string;
  isPositive: boolean;
}

const FALLBACK_INSTRUMENTS: InstrumentRow[] = [
  { symbol: "NIFTY 50", name: "NSE Benchmark", price: "25,418.50", change: "+0.64%", isPositive: true },
  { symbol: "BANK NIFTY", name: "Banking Sector", price: "53,890.15", change: "+0.72%", isPositive: true },
  { symbol: "INDIA VIX", name: "Volatility Index", price: "12.42", change: "-3.25%", isPositive: false },
  { symbol: "NIFTY IT", name: "Technology Sector", price: "42,310.20", change: "+0.88%", isPositive: true },
];

const DESK_TRAIL = [
  {
    id: "ES-EQ-104",
    instrument: "NIFTY 50",
    note: "Weekly derivatives range and institutional OI skew",
    reviewer: "Research Desk",
    status: "Verified",
  },
  {
    id: "ES-EQ-103",
    instrument: "BANK NIFTY",
    note: "Credit growth dispersion across private lenders",
    reviewer: "Risk Committee",
    status: "Published",
  },
  {
    id: "ES-EQ-102",
    instrument: "NIFTY IT",
    note: "Margin sensitivity to USD/INR forward curve",
    reviewer: "Research Desk",
    status: "Published",
  },
];

export function HeroInstrumentPanel() {
  const [rows, setRows] = useState<InstrumentRow[]>(FALLBACK_INSTRUMENTS);
  const [activeTab, setActiveTab] = useState<"instruments" | "trail">("instruments");

  useEffect(() => {
    let mounted = true;
    fetch("/api/v1/public/market-data")
      .then((r) => r.json())
      .then((json) => {
        if (mounted && json?.success && Array.isArray(json.data) && json.data.length > 0) {
          setRows(json.data.slice(0, 4));
        }
      })
      .catch(() => {});
    return () => {
      mounted = false;
    };
  }, []);

  return (
    <div className="console-panels w-full" data-slot="hero" data-kind="product" data-alt="Live NSE and BSE market instrument console">
      {/* Panel header */}
      <div className="flex items-center justify-between gap-4 px-5 py-3.5 bg-paper-3">
        <span className="text-sm font-medium text-ink">Market instrument desk</span>
        <div role="tablist" aria-label="Console view" className="inline-flex rounded-sm border border-rule bg-paper-2 p-0.5">
          <button
            type="button"
            role="tab"
            aria-selected={activeTab === "instruments"}
            onClick={() => setActiveTab("instruments")}
            className={`rounded-sm px-2.5 py-1 text-xs font-medium transition-colors duration-150 active:translate-y-px disabled:opacity-55 cursor-pointer ${
              activeTab === "instruments" ? "bg-cool-soft text-cool" : "text-muted hover:text-ink"
            }`}
          >
            Benchmarks
          </button>
          <button
            type="button"
            role="tab"
            aria-selected={activeTab === "trail"}
            onClick={() => setActiveTab("trail")}
            className={`rounded-sm px-2.5 py-1 text-xs font-medium transition-colors duration-150 active:translate-y-px disabled:opacity-55 cursor-pointer ${
              activeTab === "trail" ? "bg-cool-soft text-cool" : "text-muted hover:text-ink"
            }`}
          >
            Audit trail
          </button>
        </div>
      </div>

      {/* Primary readout */}
      <div className="px-5 py-5 bg-paper-2">
        <div className="flex items-baseline justify-between gap-4 border-b border-rule pb-4">
          <div>
            <p className="text-xs text-muted">Primary index</p>
            <p className="mt-1 text-base font-medium text-ink">{rows[0]?.symbol ?? "NIFTY 50"}</p>
          </div>
          <div className="text-right">
            <p className="measured text-2xl sm:text-3xl font-normal tracking-tight text-ink">
              {rows[0]?.price ?? "25,418.50"}
            </p>
            <p className={`measured text-sm ${rows[0]?.isPositive ? "text-ok" : "text-bad"}`}>
              {rows[0]?.change ?? "+0.64%"}
            </p>
          </div>
        </div>

        {activeTab === "instruments" ? (
          <div className="divide-y divide-rule">
            {rows.map((item) => (
              <div key={item.symbol} className="grid grid-cols-[1.2fr_1fr_auto] items-center gap-3 py-3 text-sm">
                <div className="min-w-0">
                  <p className="font-medium text-ink truncate">{item.symbol}</p>
                  <p className="text-xs text-muted truncate">{item.name}</p>
                </div>
                <span className="measured text-right text-ink-2">{item.price}</span>
                <span className={`measured text-right font-medium ${item.isPositive ? "text-ok" : "text-bad"}`}>
                  {item.change}
                </span>
              </div>
            ))}
          </div>
        ) : (
          <div className="divide-y divide-rule">
            {DESK_TRAIL.map((entry) => (
              <div key={entry.id} className="py-3 text-sm space-y-1">
                <div className="flex items-center justify-between gap-2">
                  <span className="measured text-xs text-cool">{entry.id}</span>
                  <span className="text-xs font-medium text-accent">{entry.reviewer}</span>
                </div>
                <p className="text-ink-2">{entry.note}</p>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Panel footer */}
      <div className="flex items-center justify-between gap-4 px-5 py-3 bg-paper-3 text-xs">
        <span className="text-muted">Human-reviewed methodology</span>
        <Link href="/research" className="font-medium text-accent hover:underline">
          Open archive
        </Link>
      </div>
    </div>
  );
}
