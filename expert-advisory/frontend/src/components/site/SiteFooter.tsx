import Link from "next/link";
import { getSiteData } from "@/lib/api-server";
import { FOOTER_NAV, LEGAL_PAGES, MARKET_RISK_NOTE, SITE } from "@/lib/site";
import { Container } from "../ui";
import { CookieSettingsLink } from "./CookieConsent";
import { Logo } from "./Logo";
import { TRUST_CONFIG } from "@/lib/trust-config";
import { Mail, MessageCircle, MapPin } from "lucide-react";

export async function SiteFooter() {
  const site = await getSiteData();
  const settings = site.ok ? site.data.settings : {};
  const contact = settings.contact ?? {};

  const email = contact.email || "info@expertstocks.in";

  return (
    <footer className="mt-auto border-t border-rule bg-paper-3 text-muted">
      <Container className="grid gap-10 py-14 lg:grid-cols-[1.4fr_1fr_1fr_1fr]">
        <div>
          <Logo />
          <p className="mt-4 max-w-sm text-sm leading-relaxed text-ink-2">
            {SITE.description}
          </p>

          <div className="mt-6 space-y-2.5 text-sm text-muted">
            <div className="flex items-center gap-2">
              <Mail className="size-4 text-cool shrink-0" aria-hidden="true" />
              <a href={`mailto:${email}`} className="text-ink-2 hover:text-accent transition-colors duration-150">
                {email}
              </a>
            </div>
            <div className="flex items-center gap-2">
              <MessageCircle className="size-4 text-ok shrink-0" aria-hidden="true" />
              <a
                href="https://wa.me/919201800995"
                target="_blank"
                rel="noopener noreferrer"
                className="text-ink-2 hover:text-ok transition-colors duration-150"
              >
                Chat on WhatsApp
              </a>
            </div>
            <div className="flex items-start gap-2 pt-1">
              <MapPin className="size-4 text-cool shrink-0 mt-0.5" aria-hidden="true" />
              <span>Navi Mumbai, Maharashtra, India</span>
            </div>
          </div>
        </div>

        <div>
          <p className="text-sm font-medium text-ink">Company</p>
          <ul className="mt-4 space-y-2.5 text-sm">
            {FOOTER_NAV.Company.map((link) => (
              <li key={link.href}>
                <Link href={link.href} className="text-muted hover:text-ink transition-colors duration-150">
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        <div>
          <p className="text-sm font-medium text-ink">Research &amp; markets</p>
          <ul className="mt-4 space-y-2.5 text-sm">
            {FOOTER_NAV.Research.map((link) => (
              <li key={link.href}>
                <Link href={link.href} className="text-muted hover:text-ink transition-colors duration-150">
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>

        <div>
          <p className="text-sm font-medium text-ink">Trust &amp; compliance</p>
          <ul className="mt-4 space-y-2.5 text-sm">
            {FOOTER_NAV.Trust.map((link) => (
              <li key={link.href}>
                <Link href={link.href} className="text-muted hover:text-ink transition-colors duration-150">
                  {link.label}
                </Link>
              </li>
            ))}
          </ul>
        </div>
      </Container>

      <div className="border-t border-rule bg-paper">
        <Container className="py-6 space-y-4">
          <div className="rounded-card border border-rule bg-paper-2 p-4 text-sm text-ink-2 leading-relaxed">
            <span className="font-medium text-accent block mb-1">
              Mandatory Market Risk Disclosure
            </span>
            {MARKET_RISK_NOTE}
          </div>

          <div className="flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-xs text-muted pt-1">
            <nav aria-label="Legal" className="flex flex-wrap gap-x-4 gap-y-2">
              {LEGAL_PAGES.map((page) => (
                <Link
                  key={page.slug}
                  href={`/legal/${page.slug}`}
                  className="hover:text-ink transition-colors duration-150"
                >
                  {page.label}
                </Link>
              ))}
              <CookieSettingsLink />
            </nav>

            <div className="text-xs text-muted">
              © {new Date().getFullYear()} {TRUST_CONFIG.entityName}
            </div>
          </div>
        </Container>
      </div>
    </footer>
  );
}
