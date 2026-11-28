"use client";

import { useState, useEffect } from "react";
import { ArrowDownRight, ArrowUpRight } from "lucide-react";
import { Container } from "../ui";

interface MarketItem {
  id: string;
  symbol: string;
  name: string;
  price: string;
  change: string;
  isPositive: boolean;
  high: string;
  low: string;
  sparkline: number[];
}

const INITIAL_MARKETS: MarketItem[] = [
  {
    id: "nifty",
    symbol: "NIFTY 50",
    name: "NSE Benchmark Index",
    price: "25,418.50",
    change: "+0.64%",
    isPositive: true,
    high: "25,462.10",
    low: "25,320.40",
    sparkline: [25320, 25350, 25340, 25390, 25370, 25440, 25418],
  },
  {
    id: "sensex",
    symbol: "SENSEX",
    name: "BSE 30 Core",
    price: "83,184.80",
    change: "+0.58%",
    isPositive: true,
    high: "83,310.00",
    low: "82,920.15",
    sparkline: [82920, 83010, 82980, 83120, 83090, 83220, 83184],
  },
  {
    id: "banknifty",
    symbol: "BANK NIFTY",
    name: "High Beta Banking",
    price: "53,890.15",
    change: "+0.72%",
    isPositive: true,
    high: "54,015.30",
    low: "53,620.00",
    sparkline: [53620, 53710, 53690, 53820, 53790, 53950, 53890],
  },
  {
    id: "indiavix",
    symbol: "INDIA VIX",
    name: "Market Volatility",
    price: "12.42",
    change: "-3.25%",
    isPositive: false,
    high: "12.95",
    low: "12.18",
    sparkline: [12.95, 12.82, 12.88, 12.65, 12.71, 12.50, 12.42],
  },
];

function Sparkline({ data, isPositive }: { data: number[]; isPositive: boolean }) {
  const min = Math.min(...data);
  const max = Math.max(...data);
  const range = max - min || 1;
  const pts = data
    .map((val, i) => {
      const x = (i / (data.length - 1)) * 100;
      const y = 26 - ((val - min) / range) * 22;
      return `${x},${y}`;
    })
    .join(" ");

  return (
    <svg viewBox="0 0 100 28" className="h-7 w-24 shrink-0" fill="none" aria-hidden="true">
      <polyline
        points={pts}
        stroke={isPositive ? "var(--color-ok)" : "var(--color-bad)"}
        strokeWidth="1.5"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
    </svg>
  );
}

export function MarketSnapshot() {
  const [markets, setMarkets] = useState<MarketItem[]>(INITIAL_MARKETS);

  useEffect(() => {
    let mounted = true;
    fetch("/api/v1/public/market-data")
      .then((r) => r.json())
      .then((json) => {
        if (mounted && json?.success && Array.isArray(json.data) && json.data.length > 0) {
          setMarkets((prev) =>
            prev.map((m) => {
              const live = json.data.find((d: { symbol?: string }) => d.symbol === m.symbol);
              return live ? { ...m, price: live.price, change: live.change, isPositive: live.isPositive } : m;
            }),
          );
        }
      })
      .catch(() => {});
    return () => {
      mounted = false;
    };
  }, []);

  return (
    <section id="markets" className="border-b border-rule bg-paper py-24 lg:py-32">
      <Container>
        <div className="grid gap-6 lg:grid-cols-12 lg:items-end mb-12">
          <div className="lg:col-span-6">
            <h2 className="font-display font-medium tracking-display text-ink">
              Benchmark telemetry across NSE and BSE.
            </h2>
          </div>
          <div className="lg:col-span-6">
            <p className="lead text-ink-2">
              Intraday range, spot levels, and volatility readings tracked on one hairline surface.
            </p>
          </div>
        </div>

        <div className="console-panels grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
          {markets.map((m) => (
            <div key={m.id} className="p-6 flex flex-col justify-between gap-6">
              <div className="flex items-start justify-between gap-3">
                <div>
                  <h3 className="text-base font-medium text-ink">{m.symbol}</h3>
                  <p className="text-xs text-muted">{m.name}</p>
                </div>
                <span
                  className={`measured inline-flex items-center gap-1 rounded-sm px-2 py-0.5 text-xs font-medium ${
                    m.isPositive ? "bg-ok-soft text-ok" : "bg-bad-soft text-bad"
                  }`}
                >
                  {m.isPositive ? (
                    <ArrowUpRight className="size-3.5" aria-hidden="true" />
                  ) : (
                    <ArrowDownRight className="size-3.5" aria-hidden="true" />
                  )}
                  {m.change}
                </span>
              </div>

              <div className="flex items-end justify-between gap-4">
                <p className="measured text-2xl font-normal tracking-tight text-ink">{m.price}</p>
                <Sparkline data={m.sparkline} isPositive={m.isPositive} />
              </div>

              <div className="grid grid-cols-2 gap-3 border-t border-rule pt-3 text-xs">
                <div>
                  <span className="text-muted block">Day high</span>
                  <span className="measured text-ink-2">{m.high}</span>
                </div>
                <div className="text-right">
                  <span className="text-muted block">Day low</span>
                  <span className="measured text-ink-2">{m.low}</span>
                </div>
              </div>
            </div>
          ))}
        </div>
      </Container>
    </section>
  );
}
