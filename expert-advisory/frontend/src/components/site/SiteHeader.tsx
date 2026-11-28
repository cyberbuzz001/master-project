"use client";

import { Menu, Search, X } from "lucide-react";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useState } from "react";
import { PRIMARY_NAV } from "@/lib/site";
import { cx, LinkButton } from "../ui";
import { Logo } from "./Logo";

export function SiteHeader() {
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  const [scrolled, setScrolled] = useState(false);
  const [lastPath, setLastPath] = useState(pathname);

  if (lastPath !== pathname) {
    setLastPath(pathname);
    setOpen(false);
  }

  useEffect(() => {
    const onScroll = () => setScrolled(window.scrollY > 12);
    onScroll();
    window.addEventListener("scroll", onScroll, { passive: true });
    return () => window.removeEventListener("scroll", onScroll);
  }, []);

  return (
    <header
      className={cx(
        "sticky top-0 z-[var(--z-sticky-nav)] border-b border-rule bg-paper transition-colors duration-150",
        scrolled && "bg-paper-3",
      )}
    >
      <a
        href="#main"
        className="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-3 focus:z-50 focus:rounded-pill focus:bg-accent focus:text-accent-ink focus:px-3 focus:py-1.5 focus:font-medium"
      >
        Skip to content
      </a>

      <div className="container flex h-16 items-center justify-between gap-6">
        <div className="flex items-center gap-8 min-w-0">
          <Logo />

          <nav aria-label="Primary" className="hidden lg:block">
            <ul className="flex items-center gap-1">
              {PRIMARY_NAV.map((item) => {
                const isAnchor = item.href.includes("#");
                const active = !isAnchor && (pathname === item.href || pathname.startsWith(`${item.href}/`));
                return (
                  <li key={item.label}>
                    <Link
                      href={item.href}
                      aria-current={active ? "page" : undefined}
                      className={cx(
                        "rounded-pill px-3 py-1.5 text-sm font-medium whitespace-nowrap transition-colors duration-150",
                        active
                          ? "text-ink bg-paper-2"
                          : "text-muted hover:text-ink hover:bg-paper-2",
                      )}
                    >
                      {item.label}
                    </Link>
                  </li>
                );
              })}
            </ul>
          </nav>
        </div>

        <div className="hidden items-center gap-3 lg:flex">
          <Link
            href="/research"
            className="inline-flex h-10 items-center gap-2 rounded-pill border border-rule bg-paper-3 px-3.5 text-sm text-muted transition-colors duration-150 hover:border-rule-2 hover:text-ink whitespace-nowrap"
          >
            <Search className="size-4 shrink-0" aria-hidden="true" />
            <span>Search research</span>
          </Link>
          <LinkButton href="/login" variant="secondary" size="sm">
            Client login
          </LinkButton>
          <LinkButton href="/contact" variant="primary" size="sm">
            Talk to expert
          </LinkButton>
        </div>

        <button
          type="button"
          className="grid size-11 place-items-center rounded-pill border border-rule bg-paper-2 text-ink hover:border-rule-2 lg:hidden cursor-pointer"
          aria-expanded={open}
          aria-controls="mobile-nav"
          aria-label={open ? "Close navigation menu" : "Open navigation menu"}
          onClick={() => setOpen((v) => !v)}
        >
          {open ? <X className="size-5" aria-hidden="true" /> : <Menu className="size-5" aria-hidden="true" />}
        </button>
      </div>

      {open && (
        <nav
          id="mobile-nav"
          aria-label="Mobile Navigation"
          className="border-t border-rule bg-paper-3 px-4 pb-6 pt-3 lg:hidden"
        >
          <ul className="flex flex-col space-y-1">
            {PRIMARY_NAV.map((item) => (
              <li key={item.label}>
                <Link
                  href={item.href}
                  className="block rounded-pill px-3 py-2.5 text-base font-medium text-ink hover:bg-paper-2 transition-colors duration-150"
                  onClick={() => setOpen(false)}
                >
                  {item.label}
                </Link>
              </li>
            ))}
          </ul>
          <div className="mt-4 grid grid-cols-2 gap-3 border-t border-rule pt-4">
            <LinkButton href="/login" variant="secondary" size="md" className="w-full">
              Client login
            </LinkButton>
            <LinkButton href="/contact" variant="primary" size="md" className="w-full">
              Talk to expert
            </LinkButton>
          </div>
        </nav>
      )}
    </header>
  );
}
