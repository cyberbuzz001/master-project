"use client";

import { useEffect, useState } from "react";
import { ArrowDownRight, ArrowUpRight, Pause, Play } from "lucide-react";

interface IndexItem {
  symbol: string;
  name: string;
  price: string;
  change: string;
  isPositive: boolean;
}

const DEFAULT_INDICES: IndexItem[] = [
  { symbol: "NIFTY 50", name: "NSE Benchmark", price: "25,418.50", change: "+0.64%", isPositive: true },
  { symbol: "SENSEX", name: "BSE Benchmark", price: "83,184.80", change: "+0.58%", isPositive: true },
  { symbol: "BANK NIFTY", name: "Banking Sector", price: "53,890.15", change: "+0.72%", isPositive: true },
  { symbol: "INDIA VIX", name: "Volatility Index", price: "12.42", change: "-3.25%", isPositive: false },
  { symbol: "NIFTY IT", name: "Technology Sector", price: "42,310.20", change: "+0.88%", isPositive: true },
  { symbol: "NIFTY AUTO", name: "Automobile Sector", price: "26,140.90", change: "+1.16%", isPositive: true },
  { symbol: "GOLD (MCX)", name: "Commodity", price: "₹75,420", change: "+0.35%", isPositive: true },
  { symbol: "CRUDE OIL", name: "MCX Futures", price: "₹6,180", change: "-0.45%", isPositive: false },
];

export function MarketTicker() {
  const [indices, setIndices] = useState<IndexItem[]>(DEFAULT_INDICES);
  const [paused, setPaused] = useState(false);

  useEffect(() => {
    let isMounted = true;

    async function fetchLiveQuotes() {
      try {
        const res = await fetch("/api/v1/public/market-data");
        const json = await res.json();
        if (isMounted && json.success && Array.isArray(json.data) && json.data.length > 0) {
          setIndices(json.data);
        }
      } catch (_) {}
    }

    fetchLiveQuotes();
    const interval = setInterval(fetchLiveQuotes, 20000);
    return () => {
      isMounted = false;
      clearInterval(interval);
    };
  }, []);

  const tickerItems = [...indices, ...indices];

  return (
    <div
      className="relative z-30 border-b border-rule bg-paper-3 py-2 overflow-hidden select-none"
      role="region"
      aria-label="Live Market Pulse Ticker"
    >
      <div className="flex items-center">
        <div className="z-10 flex shrink-0 items-center gap-2 border-r border-rule bg-paper-2 px-4 py-1 text-xs font-medium text-cool">
          <span>Market pulse</span>
          <button
            type="button"
            onClick={() => setPaused((p) => !p)}
            aria-label={paused ? "Resume market ticker" : "Pause market ticker"}
            aria-pressed={paused}
            className="grid size-6 place-items-center rounded-sm border border-rule bg-paper-3 text-ink-2 hover:text-ink cursor-pointer"
          >
            {paused ? <Play className="size-3" aria-hidden="true" /> : <Pause className="size-3" aria-hidden="true" />}
          </button>
        </div>

        <div className="flex overflow-x-auto no-scrollbar">
          <div
            className="flex shrink-0 animate-marquee items-center gap-8 pl-8 hover:[animation-play-state:paused] focus-within:[animation-play-state:paused]"
            style={{ animationPlayState: paused ? "paused" : "running" }}
          >
            {tickerItems.map((item, idx) => (
              <div key={`${item.symbol}-${idx}`} className="flex items-center gap-2.5 text-sm">
                <span className="font-medium text-ink whitespace-nowrap">{item.symbol}</span>
                <span className="measured text-ink-2">{item.price}</span>
                <span
                  className={`measured inline-flex items-center gap-0.5 font-medium ${
                    item.isPositive ? "text-ok" : "text-bad"
                  }`}
                >
                  {item.isPositive ? (
                    <ArrowUpRight className="size-3.5" aria-hidden="true" />
                  ) : (
                    <ArrowDownRight className="size-3.5" aria-hidden="true" />
                  )}
                  {item.change}
                </span>
              </div>
            ))}
          </div>
        </div>
      </div>
    </div>
  );
}
