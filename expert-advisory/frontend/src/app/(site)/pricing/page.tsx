import type { Metadata } from "next";
import { Check } from "lucide-react";
import { PageHero, Section } from "@/components/site/PageHero";
import { LinkButton, SectionHeading } from "@/components/ui";

export const metadata: Metadata = {
  title: "Advisory Plans & Pricing | Expert Stocks Consultancy",
  description: "Transparent, research-driven advisory plans for Indian equity cash, index options, F&O derivatives, and HNI wealth strategies.",
  alternates: { canonical: "/pricing" },
};

const PLANS = [
  {
    code: "equity-cash",
    name: "Equity Cash Advisory",
    tagline: "For delivery investors and swing traders in cash equities.",
    priceMonthly: "₹14,999",
    priceAnnual: "₹1,49,999",
    popular: false,
    badge: "Consistent momentum",
    features: [
      "2 to 4 high-probability equity cash setups per week",
      "Coverage across NSE and BSE large-cap and growth mid-caps",
      "Strict predefined stop-loss and dual-target levels",
      "Technical chart thesis and fundamental rationale included",
      "Weekly portfolio review and sector rotation updates",
      "Suitability and Risk Assessment report included",
    ],
    idealFor: "Traders and investors deploying ₹2 Lakhs to ₹10 Lakhs in cash delivery and swing trades.",
    cta: "Enquire about Equity Plan",
  },
  {
    code: "index-options",
    name: "Index Options & Futures",
    tagline: "High-momentum derivative setups for active intraday traders.",
    priceMonthly: "₹49,999",
    priceAnnual: "₹4,99,999",
    popular: true,
    badge: "Most popular",
    features: [
      "1 to 2 focused index options or futures setups daily",
      "Coverage: NIFTY 50, Bank Nifty and FinNifty",
      "Disciplined risk-to-reward ratio (1:2.5+ standard)",
      "Real-time alerts with trailing stop-loss adjustments",
      "Open Interest (OI) and Option Greeks analysis",
      "Instant mobile and portal notification dispatch",
    ],
    idealFor: "Active derivative traders operating in benchmark index options with disciplined risk limits.",
    cta: "Select Index Options",
  },
  {
    code: "multi-segment",
    name: "Stock F&O & Commodities",
    tagline: "Comprehensive coverage across high-beta stock options and MCX commodities.",
    priceMonthly: "₹79,999",
    priceAnnual: "₹7,99,999",
    popular: false,
    badge: "Multi-asset",
    features: [
      "High-beta stock options (directional and spread setups)",
      "MCX Commodities: Gold, Silver, Crude Oil, Natural Gas",
      "Volume profile and institutional order-flow insights",
      "Weekly expiry rollover strategies and hedge guidelines",
      "Direct consultative analyst desk access during market hours",
      "Priority customer ticket resolution within 2 hours",
    ],
    idealFor: "Experienced traders seeking diversified opportunities across stock derivatives and commodities.",
    cta: "Enquire about Multi-Segment",
  },
  {
    code: "hni-wealth",
    name: "HNI Wealth Generator Strategy",
    tagline: "Bespoke absolute momentum portfolio strategy for high-net-worth investors.",
    priceMonthly: "Custom",
    priceAnnual: "Bespoke retainer",
    popular: false,
    badge: "Exclusive HNI",
    features: [
      "Minimum capital deployment: ₹25 Lakhs to ₹1 Crore+",
      "Non-discretionary algorithmic momentum allocation model",
      "Dynamic downside hedging during high market volatility",
      "1-on-1 quarterly review with Lead Research Analyst",
      "Full portfolio health audit and underperformer restructuring",
      "Dedicated Relationship Officer and priority support",
    ],
    idealFor: "HNI families, business owners, and corporate treasuries seeking capital appreciation and risk mitigation.",
    cta: "Schedule private consultation",
  },
];

const STEPS = [
  {
    num: "01",
    title: "Risk profiling",
    body: "Complete our mandatory suitability questionnaire to evaluate your trading experience, time horizon, and risk tolerance.",
  },
  {
    num: "02",
    title: "Plan matching",
    body: "Our advisory desk presents plan options strictly compatible with your designated suitability score and financial capital.",
  },
  {
    num: "03",
    title: "Agreement and KYC",
    body: "Review and electronically execute the SEBI-compliant Client Advisory Agreement and provide identity proof.",
  },
  {
    num: "04",
    title: "Verified invoice",
    body: "Receive a GST-compliant invoice and complete payment through secure, verified banking channels.",
  },
  {
    num: "05",
    title: "Service activation",
    body: "Your subscription is activated upon verification, and research delivery begins through the portal and alerts.",
  },
];

export default function PricingPage() {
  return (
    <>
      <PageHero
        title="Predictable pricing, institutional research"
        lead="Select an advisory plan aligned with your market segment and trading style. All services require prior risk suitability assessment."
      >
        <div className="flex flex-wrap gap-3">
          <LinkButton href="/risk-assessment">Complete Risk Assessment</LinkButton>
          <LinkButton href="/contact" variant="secondary">
            Speak to an Advisor
          </LinkButton>
        </div>
      </PageHero>

      <Section>
        <div className="console-panels grid-cols-1 lg:grid-cols-2 xl:grid-cols-4">
          {PLANS.map((plan) => (
            <div
              key={plan.code}
              className={`flex flex-col justify-between p-6 sm:p-8 ${
                plan.popular ? "bg-paper-3" : "bg-paper-2"
              }`}
            >
              <div>
                <div className="flex items-center justify-between gap-2 border-b border-rule pb-4">
                  <span
                    className={`rounded-sm border px-2.5 py-0.5 text-xs font-medium ${
                      plan.popular
                        ? "border-accent bg-accent-soft text-accent"
                        : "border-rule bg-paper-3 text-muted"
                    }`}
                  >
                    {plan.badge}
                  </span>
                </div>

                <h2 className="mt-5 text-xl font-medium text-ink font-display">{plan.name}</h2>
                <p className="mt-2 text-sm leading-relaxed text-ink-2">{plan.tagline}</p>

                <div className="mt-6 border-y border-rule py-4">
                  <div className="flex items-baseline gap-2">
                    <span className="measured text-2xl sm:text-3xl text-ink">{plan.priceMonthly}</span>
                    <span className="text-xs text-muted">{plan.code === "hni-wealth" ? "retainer" : "/ month"}</span>
                  </div>
                  {plan.code !== "hni-wealth" && (
                    <p className="mt-1 text-xs text-muted">
                      Annual: <span className="measured text-ink-2">{plan.priceAnnual}</span>
                    </p>
                  )}
                </div>

                <p className="mt-4 text-xs leading-relaxed text-muted">
                  <strong className="text-ink-2 font-medium">Capital profile:</strong> {plan.idealFor}
                </p>

                <ul className="mt-6 space-y-2.5 text-sm leading-relaxed text-ink-2">
                  {plan.features.map((feature) => (
                    <li key={feature} className="flex items-start gap-2.5">
                      <Check className="mt-1 size-4 shrink-0 text-cool" aria-hidden="true" />
                      <span>{feature}</span>
                    </li>
                  ))}
                </ul>
              </div>

              <div className="mt-8 pt-4 border-t border-rule">
                <LinkButton
                  href={`/contact?plan=${plan.code}`}
                  variant={plan.popular ? "primary" : "secondary"}
                  className="w-full justify-center"
                >
                  {plan.cta}
                </LinkButton>
              </div>
            </div>
          ))}
        </div>

        <div className="mt-10 rounded-card border border-rule bg-paper-2 p-6">
          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
              <h3 className="text-base font-medium text-ink">Payment and account information</h3>
              <p className="mt-1 text-sm text-ink-2 leading-relaxed">
                Payments must be remitted exclusively to the authorized entity accounts of Expert Stocks Consultancy. We never accept cash or deposits into personal employee accounts.
              </p>
            </div>
            <LinkButton href="/contact" size="sm" variant="secondary" className="shrink-0">
              Custom billing enquiry
            </LinkButton>
          </div>
        </div>
      </Section>

      <Section tone="muted">
        <SectionHeading
          title="From initial enquiry to verified service activation"
          lead="We follow a 5-stage regulatory onboarding process to ensure investor suitability and transparent service delivery."
        />
        <ol className="console-panels mt-10 grid-cols-1 sm:grid-cols-2 lg:grid-cols-5">
          {STEPS.map((step) => (
            <li key={step.num} className="p-6 flex flex-col justify-between">
              <div>
                <span className="measured text-sm text-cool">{step.num}</span>
                <h3 className="mt-3 text-base font-medium text-ink">{step.title}</h3>
                <p className="mt-2 text-sm leading-relaxed text-ink-2">{step.body}</p>
              </div>
            </li>
          ))}
        </ol>
      </Section>

      <Section>
        <div className="max-w-3xl space-y-6">
          <h2 className="text-section font-medium tracking-display text-ink font-display">Plans and billing FAQ</h2>

          <div className="console-panels divide-y divide-rule">
            <div className="p-6">
              <h3 className="text-base font-medium text-ink">Can I switch plans mid-way through my subscription?</h3>
              <p className="mt-2 text-sm leading-relaxed text-ink-2">
                Yes. If your risk assessment category permits participation in higher-volatility segments (such as F&amp;O), you can upgrade your plan at any time by paying the prorated difference.
              </p>
            </div>
            <div className="p-6">
              <h3 className="text-base font-medium text-ink">Do you offer free trials or guaranteed profit sharing?</h3>
              <p className="mt-2 text-sm leading-relaxed text-ink-2">
                In strict compliance with regulatory standards, we do not provide free trials, profit-sharing models, or performance-contingent fees. All fees are fixed advisory subscriptions charged for verified research and commentary.
              </p>
            </div>
            <div className="p-6">
              <h3 className="text-base font-medium text-ink">What payment methods are supported?</h3>
              <p className="mt-2 text-sm leading-relaxed text-ink-2">
                We accept payments via NEFT, RTGS, IMPS, UPI, and major credit/debit cards through our verified institutional payment gateway. You receive a digitally signed GST invoice immediately upon payment verification.
              </p>
            </div>
          </div>
        </div>
      </Section>

      <Section tone="muted" className="py-10 text-xs text-muted leading-relaxed">
        <p>
          <strong className="text-accent font-medium">SEBI Mandatory Warning:</strong> Investments in securities market are subject to market risks. Read all related documents carefully before investing. Registration granted by SEBI and certification from NISM in no way guarantees performance of the intermediary or provide any assurance of returns to investors.
        </p>
      </Section>
    </>
  );
}
