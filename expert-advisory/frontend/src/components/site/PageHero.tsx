import type { ReactNode } from "react";
import { Container } from "../ui";

export function PageHero({
  title,
  lead,
  children,
}: {
  eyebrow?: string;
  title: ReactNode;
  lead?: ReactNode;
  children?: ReactNode;
}) {
  return (
    <section className="border-b border-rule bg-paper py-16 sm:py-24">
      <Container>
        <h1 className="max-w-3xl font-display font-medium tracking-display text-ink text-balance">
          {title}
        </h1>
        {lead && (
          <p className="mt-4 lead text-ink-2 text-pretty">
            {lead}
          </p>
        )}
        {children && <div className="mt-8">{children}</div>}
      </Container>
    </section>
  );
}

export function Section({
  children,
  className = "",
  tone = "plain",
}: {
  children: ReactNode;
  className?: string;
  tone?: "plain" | "muted";
}) {
  return (
    <section
      className={`${
        tone === "muted" ? "bg-paper-3" : "bg-paper"
      } py-16 sm:py-24 border-b border-rule text-ink ${className}`}
    >
      <Container>{children}</Container>
    </section>
  );
}
