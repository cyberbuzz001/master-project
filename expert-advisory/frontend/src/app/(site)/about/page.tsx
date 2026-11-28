import type { Metadata } from "next";
import { PageHero, Section } from "@/components/site/PageHero";
import { LinkButton, SectionHeading } from "@/components/ui";

export const metadata: Metadata = {
  title: "About Us | Expert Stocks Consultancy",
  description: "Learn about Expert Stocks Consultancy, a fintech platform providing stock market advisory, portfolio management, and SEBI-aligned market research.",
  alternates: { canonical: "/about" },
};

const STATS = [
  { value: "25+", label: "Years experience", description: "In-depth expertise navigating Indian capital markets." },
  { value: "150+", label: "Research frameworks", description: "Data-driven research reports and structured insights." },
  { value: "1:2.5+", label: "Risk-reward discipline", description: "Predefined invalidation levels and momentum models." },
  { value: "24/7", label: "Dedicated support", description: "Multi-channel assistance for active traders and investors." },
];

const TECHNICAL_PILLARS = [
  {
    title: "Chart and candlestick analysis",
    description: "Interpreting candlestick patterns, multi-timeframe price action, support and resistance levels, and dynamic trend lines.",
  },
  {
    title: "Technical indicators",
    description: "Utilizing RSI, MACD, Bollinger Bands, Moving Averages (EMA 20/50/200), and Fibonacci Retracements to confirm trend strength.",
  },
  {
    title: "Volume and order flow dynamics",
    description: "Tracking institutional volume profiles, order flow, and momentum shifts to spot breakouts and trend reversals.",
  },
  {
    title: "Structured trading strategies",
    description: "Crafting intraday setups, high-momentum swing trades, and long-term positional models tailored to varying capital scales.",
  },
  {
    title: "Disciplined risk management",
    description: "Implementing strict stop-loss rules, systematic position sizing, and calculated risk-to-reward ratios to preserve capital.",
  },
  {
    title: "Multi-segment asset coverage",
    description: "Research across NSE and BSE equities, NFO index and stock options, as well as MCX and NCDEX commodities.",
  },
];

const WHY_CHOOSE_US = [
  {
    title: "Accuracy and reliability",
    description: "Every recommendation is backed by quantitative backtesting and hands-on trading experience.",
  },
  {
    title: "Real-time market updates",
    description: "Stay ahead of intraday developments with live alerts, key market pivots, and entry/exit notifications.",
  },
  {
    title: "Customized trading plans",
    description: "Strategies aligned with your specific risk appetite, capital allocation, and individual wealth-building goals.",
  },
  {
    title: "Continuous model adaptation",
    description: "We refine our quantitative models and analytical software to adapt to changing market regimes.",
  },
];

export default function AboutPage() {
  return (
    <>
      <PageHero
        title="About Expert Stocks Consultancy"
        lead="A financial consultation and market intelligence firm delivering stock market advisory, portfolio management, and structured research across Indian capital markets."
      />

      <Section tone="muted" className="py-14">
        <div className="console-panels grid-cols-2 md:grid-cols-4">
          {STATS.map((stat) => (
            <div key={stat.label} className="p-6">
              <p className="measured text-3xl sm:text-4xl text-cool">{stat.value}</p>
              <h2 className="mt-2 text-base font-medium text-ink">{stat.label}</h2>
              <p className="mt-1 text-sm text-ink-2 leading-relaxed">{stat.description}</p>
            </div>
          ))}
        </div>
      </Section>

      <Section>
        <div className="grid gap-12 lg:grid-cols-12 lg:items-start">
          <div className="lg:col-span-7 space-y-5 text-base leading-7 text-ink-2">
            <h2 className="text-section font-medium tracking-display text-ink font-display">
              Simplifying stock market research through data and discipline
            </h2>
            <p>
              <strong className="text-ink font-medium">Expert Stocks Consultancy</strong> is a specialized financial consultation and market intelligence firm. We specialize in stock market advisory, portfolio management, and market research tailored to distinct investment horizons.
            </p>
            <p>
              We provide structured guidance across equity cash, index and stock options, futures, and mutual funds, backed by technical and quantitative market research.
            </p>
            <p>
              With a team of seasoned analysts and portfolio researchers, we focus on strategies that match your financial goals and risk tolerance, with transparent disclosures in every interaction.
            </p>
            <div className="pt-2 flex flex-wrap gap-3">
              <LinkButton href="/services">Explore Advisory Services</LinkButton>
              <LinkButton href="/testimonials" variant="secondary">Client Portfolio Reviews</LinkButton>
            </div>
          </div>

          <div className="lg:col-span-5 console-panels divide-y divide-rule">
            <div className="p-6 sm:p-8 space-y-3">
              <h3 className="text-lg font-medium text-ink">Our mission</h3>
              <p className="text-sm leading-6 text-ink-2">
                We work continuously on training our analytical staff, updating market models, and using verified market software and newswires to help clients protect capital and build sustainable wealth.
              </p>
            </div>
            <div className="p-6 sm:p-8 space-y-3">
              <h3 className="text-lg font-medium text-ink">Our vision</h3>
              <p className="text-sm leading-6 text-ink-2">
                We strive to be a benchmark in client satisfaction, risk-aware performance, and analytical depth in India&apos;s financial markets through enduring consultative partnerships.
              </p>
            </div>
          </div>
        </div>
      </Section>

      <Section tone="muted">
        <SectionHeading
          title="Our technical analysis approach"
          lead="Our analytical desk delivers data-driven market insights and precision-based trading strategies across Indian equity and derivative platforms."
        />
        <div className="console-panels mt-10 grid-cols-1 sm:grid-cols-2 lg:grid-cols-3">
          {TECHNICAL_PILLARS.map((pillar, idx) => (
            <div key={pillar.title} className="p-6 sm:p-7">
              <span className="measured text-sm text-cool">0{idx + 1}</span>
              <h3 className="mt-3 text-base font-medium text-ink">{pillar.title}</h3>
              <p className="mt-2 text-sm leading-6 text-ink-2">{pillar.description}</p>
            </div>
          ))}
        </div>
      </Section>

      <Section>
        <SectionHeading
          title="Why choose our market advisory"
          lead="Whether you are an intraday trader or an HNI investor, our structured methodology provides an institutional edge."
        />
        <div className="console-panels mt-10 grid-cols-1 sm:grid-cols-2">
          {WHY_CHOOSE_US.map((item, i) => (
            <div key={item.title} className="p-6 sm:p-8">
              <span className="measured text-sm text-cool">0{i + 1}</span>
              <h3 className="mt-3 text-lg font-medium text-ink">{item.title}</h3>
              <p className="mt-2 text-sm leading-6 text-ink-2">{item.description}</p>
            </div>
          ))}
        </div>
      </Section>

      <Section tone="muted">
        <div className="grid gap-8 lg:grid-cols-2 lg:items-center">
          <div>
            <h2 className="text-section font-medium tracking-display text-ink font-display">
              Connect with our advisory desk
            </h2>
            <p className="mt-3 text-base text-ink-2">
              Partner with our desk to identify high-probability setups and manage portfolio risks with discipline.
            </p>
            <div className="mt-6 flex flex-wrap gap-6 text-sm">
              <a
                href="https://wa.me/919201800995"
                target="_blank"
                rel="noopener noreferrer"
                className="font-medium text-ok underline underline-offset-4 hover:text-ink"
              >
                Chat on WhatsApp
              </a>
              <a href="mailto:info@expertstocks.in" className="font-medium text-accent underline underline-offset-4 hover:text-ink">
                info@expertstocks.in
              </a>
            </div>
          </div>
          <div className="flex flex-wrap gap-3 lg:justify-end">
            <LinkButton href="/contact">Schedule a Consultation</LinkButton>
            <LinkButton href="/disclaimer" variant="secondary">Regulatory Disclaimer</LinkButton>
          </div>
        </div>
      </Section>

      <Section className="py-10 text-xs text-muted leading-relaxed">
        <p>
          <strong className="text-accent font-medium">Regulatory Notice:</strong> Investment in securities market are subject to market risks. Read all related documents carefully before investing. Registration granted by SEBI, membership of BASL and certification from NISM in no way guarantees performance of the intermediary or provide any assurance of returns to investors.
        </p>
      </Section>
    </>
  );
}
