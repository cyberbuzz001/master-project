import Link from "next/link";
import { Container, LinkButton } from "@/components/ui";
import { MarketTicker } from "@/components/site/MarketTicker";
import { HeroInstrumentPanel } from "@/components/site/HeroInstrumentPanel";
import { MarketSnapshot } from "@/components/site/MarketSnapshot";
import { ServicesGrid } from "@/components/site/ServicesGrid";
import { FinancialToolsHub } from "@/components/site/FinancialToolsHub";
import { TrustCenterCards } from "@/components/site/TrustCenterCards";
import { FinalCtaSection } from "@/components/site/FinalCtaSection";

export default function HomePage() {
  return (
    <div className="flex flex-col bg-paper text-ink">
      <MarketTicker />

      <section className="border-b border-rule bg-paper py-14 sm:py-16 lg:min-h-[calc(100svh-112px)] lg:flex lg:items-center">
        <Container className="grid items-center gap-10 lg:grid-cols-12 lg:gap-12">
          <div className="lg:col-span-5 space-y-6">
            <h1 className="font-display font-medium tracking-display text-ink">
              Market intelligence, engineered.
            </h1>

            <p className="lead text-ink-2">
              Structured research and risk-aware analysis for Indian equities and derivatives.
            </p>

            <div className="flex flex-wrap items-center gap-3 pt-1">
              <LinkButton href="/research" variant="primary" size="lg">
                Explore Research
              </LinkButton>
              <LinkButton href="/login" variant="secondary" size="lg">
                Client Portal
              </LinkButton>
            </div>

            <div className="flex flex-wrap items-center gap-6 pt-1 text-sm text-muted">
              <Link href="/contact" className="text-ink-2 underline underline-offset-4 hover:text-accent transition-colors duration-150">
                Talk to Our Team
              </Link>
              <span>Zero unverified claims</span>
            </div>
          </div>

          <div className="lg:col-span-7">
            <HeroInstrumentPanel />
          </div>
        </Container>
      </section>

      <MarketSnapshot />

      <ServicesGrid />

      <FinancialToolsHub />

      <TrustCenterCards />

      <FinalCtaSection />
    </div>
  );
}
