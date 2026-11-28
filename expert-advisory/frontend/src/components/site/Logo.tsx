import Link from "next/link";

export function LogoMark({ className = "size-8" }: { className?: string }) {
  return (
    <svg viewBox="0 0 32 32" className={className} fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
      <rect width="32" height="32" rx="6" fill="currentColor" fillOpacity="0.06" stroke="currentColor" strokeOpacity="0.22" strokeWidth="1.25" />
      <line x1="7" y1="16" x2="25" y2="16" stroke="currentColor" strokeOpacity="0.16" strokeWidth="1" />
      <line x1="16" y1="7" x2="16" y2="25" stroke="currentColor" strokeOpacity="0.16" strokeWidth="1" />
      <path
        d="M7 21L13 15L17.5 18.5L25 10.5"
        stroke="var(--color-accent)"
        strokeWidth="2"
        strokeLinecap="round"
        strokeLinejoin="round"
      />
      <circle cx="25" cy="10.5" r="2" fill="var(--color-cool)" />
    </svg>
  );
}

export function Logo({ href = "/" }: { href?: string }) {
  return (
    <Link
      href={href}
      className="group inline-flex items-center gap-3 rounded-pill text-ink transition-colors duration-150 hover:text-accent"
      aria-label="Expert Stocks Consultancy home"
    >
      <LogoMark className="size-8 shrink-0" />
      <span className="text-[15px] font-medium tracking-tight text-ink font-display">
        Expert Stocks
      </span>
    </Link>
  );
}
