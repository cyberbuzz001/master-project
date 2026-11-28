import type { Metadata } from "next";
import { Check } from "lucide-react";
import Link from "next/link";
import { PageHero, Section } from "@/components/site/PageHero";
import { LinkButton, SectionHeading } from "@/components/ui";

export const metadata: Metadata = {
  title: "Advisory Services | Expert Stocks Consultancy",
  description: "Comprehensive stock market advisory across Equity Cash, Index Options, Stock Futures, MCX Commodities, and HNI Wealth Strategies.",
  alternates: { canonical: "/services" },
};

const SERVICE_SEGMENTS = [
  {
    num: "01",
    badge: "Cash market",
    title: "Equity Cash & Delivery Advisory",
    description: "Designed for positional investors and swing traders seeking steady wealth creation in Indian equities.",
    points: [
      "Technical chart analysis combined with fundamental quarterly earnings health",
      "Large-cap resilience and high-growth mid-cap momentum selections",
      "Explicit entry zones, dual profit targets, and invalidation stop-loss thresholds",
      "Typical holding period: 1 to 6 weeks with ongoing trailing alerts",
    ],
    link: "/pricing",
  },
  {
    num: "02",
    badge: "Derivatives",
    title: "Index Options & Futures Intraday",
    description: "Precision-driven momentum setups across NIFTY 50, Bank Nifty, and FinNifty for active derivative participants.",
    points: [
      "Real-time Open Interest (OI) analysis, strike concentration, and PCR tracking",
      "Disciplined risk-to-reward ratio of 1:2.5+ on all directional setups",
      "Option Greeks evaluation to optimize strike selection and manage theta decay",
      "Intraday updates during key market reversal and breakout sessions",
    ],
    link: "/pricing",
  },
  {
    num: "03",
    badge: "High beta F&O",
    title: "Stock Options & Futures Advisory",
    description: "Capturing high-momentum breakout and breakdown moves in high-liquidity F&O underlying stocks.",
    points: [
      "Directional option buying setups and risk-defined spread strategies",
      "Institutional order flow detection and volume surge confirmation",
      "Weekly and monthly contract rollover recommendations",
      "Strict single-position sizing limits to preserve trading capital",
    ],
    link: "/pricing",
  },
  {
    num: "04",
    badge: "Commodities",
    title: "MCX & NCDEX Commodity Research",
    description: "Specialized research reports covering Indian commodity exchanges, bullion, energy, and base metals.",
    points: [
      "Gold and Silver multi-timeframe technical support and resistance levels",
      "Crude Oil and Natural Gas inventory impact and price volatility analysis",
      "Global macro correlation tracking (US Dollar Index, Treasury Yields)",
      "Evening session live market alerts for active commodity traders",
    ],
    link: "/pricing",
  },
  {
    num: "05",
    badge: "HNI bespoke",
    title: "HNI Wealth Generator Strategy",
    description: "Non-discretionary portfolio framework designed for capital pools of ₹25 Lakhs to ₹1 Crore+.",
    points: [
      "Dynamic capital allocation across relative-strength sectors",
      "Systematic market-neutral hedging during heightened market volatility",
      "Quarterly portfolio restructuring and non-performing asset cleanup",
      "Dedicated consultative analyst desk support during market hours",
    ],
    link: "/testimonials",
  },
  {
    num: "06",
    badge: "Investor education",
    title: "Technical Mentorship & Education",
    description: "Foundational curriculum for traders to make disciplined, independent market decisions.",
    points: [
      "Multi-module masterclasses on candlestick patterns, chart structures, and volume profiles",
      "Comprehensive derivatives risk education and portfolio sizing rules",
      "Behavioral psychology modules addressing overtrading and revenge trading",
      "Accessible educational resources, investor checklists, and explainers",
    ],
    link: "/resources",
  },
];

const METHODOLOGY_HIGHLIGHTS = [
  {
    title: "Data-driven price action",
    desc: "Every recommendation is anchored on multi-timeframe candlestick patterns, support and resistance pivots, and trend structures.",
  },
  {
    title: "Dual compliance gate",
    desc: "No research note is dispatched without secondary verification by our authorized Research Analyst desk.",
  },
  {
    title: "Explicit risk parameters",
    desc: "Every advisory note clearly states what price condition would invalidate the thesis, enforcing capital preservation.",
  },
  {
    title: "Zero return promises",
    desc: "We never make profit promises or claim 100% accuracy. We focus on probabilistic execution and risk management.",
  },
];

export default function ServicesPage() {
  return (
    <>
      <PageHero
        title="Comprehensive advisory across all major asset classes"
        lead="Actionable research, disciplined risk management, and transparent levels across Indian Equities, Index Options, Stock Futures, and MCX Commodities."
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/risk-assessment">Take Risk Assessment</LinkButton>
          <LinkButton href="/pricing" variant="secondary">
            View Advisory Plans
          </LinkButton>
        </div>
      </PageHero>

      <Section>
        <div className="console-panels grid-cols-1 md:grid-cols-2 lg:grid-cols-3">
          {SERVICE_SEGMENTS.map((service) => (
            <div key={service.title} className="flex flex-col justify-between p-6 sm:p-8">
              <div>
                <div className="flex items-baseline justify-between gap-3 border-b border-rule pb-4">
                  <span className="measured text-sm text-cool">{service.num}</span>
                  <span className="text-xs text-muted">{service.badge}</span>
                </div>

                <h2 className="mt-5 text-xl font-medium text-ink font-display">{service.title}</h2>
                <p className="mt-2 text-sm leading-relaxed text-ink-2">{service.description}</p>

                <ul className="mt-6 space-y-2.5 border-t border-rule pt-5 text-sm leading-relaxed text-ink-2">
                  {service.points.map((pt) => (
                    <li key={pt} className="flex items-start gap-2.5">
                      <Check className="mt-1 size-4 shrink-0 text-cool" aria-hidden="true" />
                      <span>{pt}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="mt-6 pt-4 border-t border-rule">
                <Link
                  href={service.link}
                  className="text-sm font-medium text-accent underline underline-offset-4 hover:text-ink transition-colors duration-150"
                >
                  View plans
                </Link>
              </div>
            </div>
          ))}
        </div>
      </Section>

      <Section tone="muted">
        <SectionHeading
          title="How our research desk operates"
          lead="We combine quantitative market indicators, volume analysis, and compliance review to deliver institutional-grade research."
        />
        <div className="console-panels mt-10 grid-cols-1 sm:grid-cols-2 lg:grid-cols-4">
          {METHODOLOGY_HIGHLIGHTS.map((item, i) => (
            <div key={item.title} className="p-6">
              <span className="measured text-sm text-cool">0{i + 1}</span>
              <h3 className="mt-3 text-base font-medium text-ink">{item.title}</h3>
              <p className="mt-2 text-sm leading-relaxed text-ink-2">{item.desc}</p>
            </div>
          ))}
        </div>
      </Section>

      <Section className="py-12">
        <div className="rounded-card border border-rule bg-paper-2 p-6 sm:p-8">
          <div className="flex flex-col gap-4 sm:flex-row sm:items-center justify-between">
            <div>
              <h3 className="text-base font-medium text-ink">Mandatory risk profiling notice</h3>
              <p className="mt-1 max-w-2xl text-sm leading-relaxed text-ink-2">
                In adherence to SEBI regulations, client access to specific segments (especially derivatives and leveraged commodities) is contingent upon completing our suitability assessment.
              </p>
            </div>
            <LinkButton href="/risk-assessment" className="shrink-0">
              Start Risk Assessment
            </LinkButton>
          </div>
        </div>
      </Section>
    </>
  );
}
