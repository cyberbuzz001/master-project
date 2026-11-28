import Link from "next/link";
import { Container } from "../ui";

const SERVICES = [
  {
    num: "01",
    title: "Equity research",
    category: "Cash market and swing",
    desc: "Structured research reports on large and mid-cap Indian companies with fundamental audits and swing levels.",
    features: ["Multi-month horizon models", "Quarterly earnings impact analysis", "Clear invalidation stop levels"],
  },
  {
    num: "02",
    title: "Index derivatives",
    category: "Options and futures",
    desc: "Directional and delta-hedged research setups for NIFTY, BANK NIFTY and FINNIFTY with open interest structure.",
    features: ["Strike selection and risk curves", "Implied volatility skew tracking", "Strict risk-per-lot brackets"],
  },
  {
    num: "03",
    title: "Stock F&O research",
    category: "High-liquidity single stocks",
    desc: "Momentum and volatility breakout research on NSE stock futures and options with volume confirmation.",
    features: ["High liquidity contract screening", "Cash-futures basis tracking", "Event-risk avoidance protocols"],
  },
  {
    num: "04",
    title: "Commodity research",
    category: "MCX precious and energy",
    desc: "Systematic research coverage on MCX Gold, Silver, Crude Oil, and Natural Gas aligned with macro drivers.",
    features: ["Global currency correlation checks", "Inventory and supply cycles", "Session-based breakout triggers"],
  },
  {
    num: "05",
    title: "Bespoke HNI research",
    category: "Portfolio allocation desk",
    desc: "Custom multi-asset portfolio risk audits, tail-risk hedging structures, and long-term thesis development.",
    features: ["Dedicated senior analyst briefings", "Drawdown stress-testing models", "Quarterly portfolio reviews"],
  },
  {
    num: "06",
    title: "Investor education",
    category: "Expert Stocks Academy",
    desc: "Curriculum covering price action architecture, option pricing mathematics, risk management, and methodology.",
    features: ["Deterministic indicator formulas", "Risk-first position sizing models", "Institutional trade journaling"],
  },
];

export function ServicesGrid() {
  return (
    <section id="services" className="border-b border-rule bg-paper-3 py-24 lg:py-32">
      <Container>
        <div className="grid gap-6 lg:grid-cols-12 lg:items-end mb-14">
          <div className="lg:col-span-6">
            <h2 className="font-display font-medium tracking-display text-ink">
              Research-backed coverage across Indian asset classes.
            </h2>
          </div>
          <div className="lg:col-span-6">
            <p className="lead text-ink-2">
              Every service follows documented quantitative frameworks, predefined risk parameters, and SEBI regulatory disclosures.
            </p>
          </div>
        </div>

        <div className="console-panels grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
          {SERVICES.map((svc) => (
            <article key={svc.num} className="flex flex-col justify-between p-7 sm:p-8">
              <div>
                <div className="flex items-baseline justify-between gap-4 border-b border-rule pb-4">
                  <span className="measured text-sm text-cool">{svc.num}</span>
                  <span className="text-xs text-muted">{svc.category}</span>
                </div>

                <h3 className="mt-5 font-display font-medium text-ink">{svc.title}</h3>
                <p className="mt-3 text-sm leading-relaxed text-ink-2">{svc.desc}</p>

                <ul className="mt-5 space-y-2 border-t border-rule pt-4 text-sm text-muted">
                  {svc.features.map((feat) => (
                    <li key={feat}>{feat}</li>
                  ))}
                </ul>
              </div>

              <div className="mt-6 pt-2">
                <Link
                  href="/services"
                  className="text-sm font-medium text-accent underline underline-offset-4 hover:text-ink transition-colors duration-150"
                >
                  View specification
                </Link>
              </div>
            </article>
          ))}
        </div>
      </Container>
    </section>
  );
}
