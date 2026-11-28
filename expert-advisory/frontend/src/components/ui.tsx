import Link from "next/link";
import type { ComponentProps, ReactNode } from "react";

export function cx(...classes: Array<string | false | null | undefined>): string {
  return classes.filter(Boolean).join(" ");
}

type Variant = "primary" | "secondary" | "ghost" | "danger";
type Size = "sm" | "md" | "lg";

const VARIANTS: Record<Variant, string> = {
  primary:
    "bg-accent text-accent-ink border border-accent font-medium hover:brightness-105 active:translate-y-px disabled:opacity-55 disabled:pointer-events-none",
  secondary:
    "bg-paper-2 text-ink border border-rule-2 font-medium hover:bg-paper-3 active:translate-y-px disabled:opacity-55 disabled:pointer-events-none",
  ghost:
    "bg-transparent text-ink-2 border border-transparent hover:text-ink hover:bg-paper-2 active:translate-y-px disabled:opacity-55 disabled:pointer-events-none",
  danger:
    "bg-bad-soft text-bad border border-bad/40 hover:bg-bad/20 active:translate-y-px disabled:opacity-55",
};

const SIZES: Record<Size, string> = {
  sm: "h-10 px-4 text-sm gap-2",
  md: "h-11 px-5 text-sm gap-2",
  lg: "h-12 px-6 text-md gap-2.5",
};

const BUTTON_BASE =
  "inline-flex items-center justify-center rounded-pill font-medium transition-[background-color,border-color,color,transform] duration-150 ease-out disabled:cursor-not-allowed whitespace-nowrap cursor-pointer";

export function Button({
  variant = "primary",
  size = "md",
  className,
  ...props
}: ComponentProps<"button"> & { variant?: Variant; size?: Size }) {
  return <button className={cx(BUTTON_BASE, VARIANTS[variant], SIZES[size], className)} {...props} />;
}

export function LinkButton({
  variant = "primary",
  size = "md",
  className,
  ...props
}: ComponentProps<typeof Link> & { variant?: Variant; size?: Size }) {
  return <Link className={cx(BUTTON_BASE, VARIANTS[variant], SIZES[size], className)} {...props} />;
}

export function Container({ className, ...props }: ComponentProps<"div">) {
  return <div className={cx("container", className)} {...props} />;
}

export function Card({ className, ...props }: ComponentProps<"div">) {
  return (
    <div
      className={cx("rounded-card border border-rule bg-paper-2 p-6 text-ink", className)}
      {...props}
    />
  );
}

type Tone = "neutral" | "brand" | "cyan" | "violet" | "teal" | "positive" | "warning" | "danger";

const TONES: Record<Tone, string> = {
  neutral: "bg-paper-3 border border-rule text-ink-2",
  brand: "bg-cool-soft border border-rule text-cool",
  cyan: "bg-cool-soft border border-rule text-cool",
  violet: "bg-accent-soft border border-rule text-accent",
  teal: "bg-cool-soft border border-rule text-cool",
  positive: "bg-ok-soft border border-rule text-ok",
  warning: "bg-accent-soft border border-rule text-accent",
  danger: "bg-bad-soft border border-rule text-bad",
};

export function Badge({ tone = "neutral", className, ...props }: ComponentProps<"span"> & { tone?: Tone }) {
  return (
    <span
      className={cx("inline-flex items-center gap-1.5 rounded-sm px-2.5 py-0.5 text-xs font-medium", TONES[tone], className)}
      {...props}
    />
  );
}

export function Eyebrow({ children, className }: { children: ReactNode; className?: string }) {
  return (
    <p className={cx("text-sm font-medium text-muted", className)}>{children}</p>
  );
}

export function SectionHeading({
  title,
  lead,
  align = "left",
}: {
  eyebrow?: string;
  title: ReactNode;
  lead?: ReactNode;
  align?: "left" | "center";
}) {
  return (
    <div className={cx("max-w-3xl", align === "center" && "mx-auto text-center")}>
      <h2 className="text-section font-medium tracking-display text-ink text-balance font-display">{title}</h2>
      {lead && <p className="mt-4 lead text-ink-2 text-pretty">{lead}</p>}
    </div>
  );
}

export function Notice({
  tone = "warning",
  title,
  children,
  className,
}: {
  tone?: "warning" | "brand" | "danger" | "neutral";
  title?: string;
  children: ReactNode;
  className?: string;
}) {
  const tones = {
    warning: "bg-accent-soft border border-rule text-ink-2",
    brand: "bg-cool-soft border border-rule text-ink-2",
    danger: "bg-bad-soft border border-rule text-bad",
    neutral: "bg-paper-2 border border-rule text-ink-2",
  };

  return (
    <div role="note" className={cx("rounded-card p-5", tones[tone], className)}>
      {title && <h4 className="font-medium text-sm mb-1 text-ink">{title}</h4>}
      <div className="text-sm leading-relaxed">{children}</div>
    </div>
  );
}

export function Field({
  label,
  htmlFor,
  error,
  hint,
  children,
  optional,
}: {
  label: string;
  htmlFor: string;
  error?: string;
  hint?: string;
  optional?: boolean;
  children: ReactNode;
}) {
  return (
    <div>
      <label htmlFor={htmlFor} className="flex items-baseline justify-between text-sm font-medium text-ink">
        {label}
        {optional && <span className="text-xs font-normal text-muted">Optional</span>}
      </label>
      <div className="mt-1.5">{children}</div>
      {hint && !error && <p className="mt-1 min-h-[1lh] text-xs text-muted">{hint}</p>}
      {error && (
        <p id={`${htmlFor}-error`} className="mt-1 min-h-[1lh] text-xs font-medium text-bad">
          {error}
        </p>
      )}
    </div>
  );
}

export const inputClass =
  "block w-full min-h-11 rounded-pill border border-rule bg-paper-3 px-3.5 py-2.5 text-sm text-ink placeholder-muted focus:outline-2 focus:outline-focus focus:outline-offset-0 aria-[invalid=true]:border-bad transition-[border-color] duration-150 font-sans";

export function Input({ className, ...props }: ComponentProps<"input">) {
  return <input className={cx(inputClass, className)} {...props} />;
}

export function Textarea({ className, ...props }: ComponentProps<"textarea">) {
  return <textarea className={cx(inputClass, "min-h-28", className)} {...props} />;
}

export function Select({ className, ...props }: ComponentProps<"select">) {
  return <select className={cx(inputClass, "pr-8", className)} {...props} />;
}

export function EmptyState({
  icon,
  title,
  children,
  action,
}: {
  icon?: ReactNode;
  title: string;
  children?: ReactNode;
  action?: ReactNode;
}) {
  return (
    <div className="flex flex-col items-center rounded-card border border-dashed border-rule bg-paper-2 px-6 py-12 text-center text-ink">
      {icon && <div className="mb-3 grid size-11 place-items-center rounded-pill border border-rule bg-paper-3 text-cool">{icon}</div>}
      <p className="text-base font-medium text-ink">{title}</p>
      {children && <div className="mt-1.5 max-w-md text-sm leading-6 text-muted">{children}</div>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  );
}
