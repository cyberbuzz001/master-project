import Link from "next/link";
import { Container, LinkButton } from "../ui";
import { TRUST_CONFIG } from "@/lib/trust-config";

const TRUST_CARDS = [
  {
    id: "methodology",
    title: "Research methodology",
    version: TRUST_CONFIG.documents[0]?.version ?? "v2.4",
    updated: TRUST_CONFIG.documents[0]?.lastUpdated ?? "2026",
    desc: "Deterministic framework combining multi-timeframe price action, liquidity sweeps, and balance-sheet solvency ratios.",
    href: "/methodology",
    action: "Read methodology",
  },
  {
    id: "disclosures",
    title: "Disclosures and conflicts",
    version: TRUST_CONFIG.documents[1]?.version ?? "v1.8",
    updated: TRUST_CONFIG.documents[1]?.lastUpdated ?? "2026",
    desc: "Mandatory personal trading blackout windows for analysts (T-30 to T+5), proprietary holding disclosures, and compensation rules.",
    href: "/trust-center#disclosures",
    action: "Inspect policy",
  },
  {
    id: "governance",
    title: "Governance and standards",
    version: TRUST_CONFIG.documents[2]?.version ?? "v2.1",
    updated: TRUST_CONFIG.documents[2]?.lastUpdated ?? "2026",
    desc: "Dual-control research sign-offs, statutory boundaries, and transparent communication protocols aligned with market regulations.",
    href: "/trust-center#governance",
    action: "Review standards",
  },
  {
    id: "grievance",
    title: "Grievance redressal",
    version: TRUST_CONFIG.documents[3]?.version ?? "v1.4",
    updated: TRUST_CONFIG.documents[3]?.lastUpdated ?? "2026",
    desc: "Formal investor charter, designated compliance officer escalation matrix, and dedicated internal grievance resolution cell.",
    href: "/legal/grievance-redressal",
    action: "Escalation matrix",
  },
];

export function TrustCenterCards() {
  return (
    <section id="trust-center" className="border-b border-rule bg-paper py-24 lg:py-32">
      <Container>
        <div className="flex flex-col sm:flex-row sm:items-end justify-between gap-6 mb-12">
          <div className="max-w-2xl">
            <h2 className="font-display font-medium tracking-display text-ink">
              Transparency is part of the product.
            </h2>
            <p className="mt-4 lead text-ink-2">
              Every published document carries a version, an effective date, and a named compliance boundary.
            </p>
          </div>
          <LinkButton href="/trust-center" variant="secondary" size="md">
            Open Trust Center
          </LinkButton>
        </div>

        <div className="console-panels divide-y divide-rule">
          {TRUST_CARDS.map((card) => (
            <div
              key={card.id}
              className="grid gap-4 p-6 sm:p-7 lg:grid-cols-12 lg:items-center"
            >
              <div className="lg:col-span-3">
                <h3 className="text-lg font-medium text-ink">{card.title}</h3>
                <p className="measured mt-1 text-xs text-cool">
                  {card.version} · {card.updated}
                </p>
              </div>
              <p className="lg:col-span-7 text-sm leading-relaxed text-ink-2">
                {card.desc}
              </p>
              <div className="lg:col-span-2 lg:text-right">
                <Link
                  href={card.href}
                  className="text-sm font-medium text-accent underline underline-offset-4 hover:text-ink transition-colors duration-150"
                >
                  {card.action}
                </Link>
              </div>
            </div>
          ))}
        </div>
      </Container>
    </section>
  );
}
