import { Container, LinkButton } from "../ui";

export function FinalCtaSection() {
  return (
    <section className="border-b border-rule bg-paper-3 py-24 lg:py-32">
      <Container>
        <div className="grid gap-8 lg:grid-cols-12 lg:items-end">
          <div className="lg:col-span-7 space-y-4">
            <h2 className="font-display font-medium tracking-display text-ink">
              Understand the market. Manage the risk. Research with discipline.
            </h2>
            <p className="lead text-ink-2">
              Replace speculation with structured quantitative frameworks, transparent invalidation stops, and human-reviewed market intelligence.
            </p>
          </div>

          <div className="lg:col-span-5 flex flex-wrap items-center gap-3 lg:justify-end">
            <LinkButton href="/research" variant="primary" size="lg">
              Explore Research Archive
            </LinkButton>
            <LinkButton href="/contact" variant="secondary" size="lg">
              Talk to Our Team
            </LinkButton>
          </div>
        </div>

        <div className="mt-10 border-t border-rule pt-6 flex flex-wrap items-center justify-between gap-4 text-sm text-muted">
          <span>Zero unverified return claims</span>
          <span>SEBI conflict-of-interest policies enforced</span>
        </div>
      </Container>
    </section>
  );
}
