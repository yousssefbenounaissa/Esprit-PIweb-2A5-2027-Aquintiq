"use client";

import { createContext, useCallback, useContext, useEffect, useId, useRef, useState, type ButtonHTMLAttributes, type ReactNode } from "react";
import { Icon, type IconName } from "./icons";

/* ───────── Toasts ───────── */
type ToastKind = "success" | "error" | "warning" | "info";
interface ToastItem { id: number; kind: ToastKind; text: string }
const ToastCtx = createContext<(kind: ToastKind, text: string) => void>(() => {});
export const useToast = () => useContext(ToastCtx);

export function ToastProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<ToastItem[]>([]);
  const seq = useRef(0);
  const push = useCallback((kind: ToastKind, text: string) => {
    const id = ++seq.current;
    setItems((l) => [...l.slice(-3), { id, kind, text }]);
    window.setTimeout(() => setItems((l) => l.filter((t) => t.id !== id)), kind === "error" ? 7000 : 4500);
  }, []);
  const icon: Record<ToastKind, IconName> = { success: "checkCircle", error: "alert", warning: "alert", info: "info" };
  return (
    <ToastCtx.Provider value={push}>
      {children}
      <div className="irr-toasts" role="status" aria-live="polite">
        {items.map((t) => (
          <div key={t.id} className={`irr-toast irr-toast-${t.kind}`}>
            <Icon name={icon[t.kind]} size={18} />
            <span>{t.text}</span>
            <button className="irr-iconbtn" aria-label="Dismiss" onClick={() => setItems((l) => l.filter((x) => x.id !== t.id))}>
              <Icon name="x" size={14} />
            </button>
          </div>
        ))}
      </div>
    </ToastCtx.Provider>
  );
}

/* ───────── Layout atoms ───────── */
export function Card({ children, className = "", ...rest }: { children: ReactNode; className?: string } & React.HTMLAttributes<HTMLElement>) {
  return <section className={`irr-card ${className}`} {...rest}>{children}</section>;
}
export function CardHeader({ title, subtitle, icon, action }: { title: string; subtitle?: string; icon?: IconName; action?: ReactNode }) {
  return (
    <header className="irr-cardHead">
      <div className="irr-cardHeadMain">
        {icon && <span className="irr-cardIcon"><Icon name={icon} size={18} /></span>}
        <div>
          <h2 className="irr-cardTitle">{title}</h2>
          {subtitle && <p className="irr-cardSub">{subtitle}</p>}
        </div>
      </div>
      {action && <div className="irr-cardAction">{action}</div>}
    </header>
  );
}
export function PageHeader({ title, subtitle, actions }: { title: string; subtitle?: string; actions?: ReactNode }) {
  return (
    <div className="irr-pageHead">
      <div>
        <h1 className="irr-pageTitle">{title}</h1>
        {subtitle && <p className="irr-pageSub">{subtitle}</p>}
      </div>
      {actions && <div className="irr-pageActions">{actions}</div>}
    </div>
  );
}

export type Tone = "green" | "blue" | "orange" | "red" | "gray";
export function Badge({ tone = "gray", children, icon }: { tone?: Tone; children: ReactNode; icon?: IconName }) {
  return <span className={`irr-badge irr-badge-${tone}`}>{icon && <Icon name={icon} size={12} />}{children}</span>;
}
export function StatusDot({ tone, pulse }: { tone: Tone; pulse?: boolean }) {
  return <span className={`irr-dot irr-dot-${tone} ${pulse ? "irr-dot-pulse" : ""}`} aria-hidden />;
}
export function ProgressBar({ value, tone = "green", label, markers }: { value: number; tone?: Tone; label?: string; markers?: { at: number; label: string }[] }) {
  const v = Math.max(0, Math.min(100, value));
  return (
    <div className="irr-progress" role="progressbar" aria-valuenow={Math.round(v)} aria-valuemin={0} aria-valuemax={100} aria-label={label}>
      <div className={`irr-progressFill irr-fill-${tone}`} style={{ width: `${v}%` }} />
      {markers?.map((m) => (
        <span key={m.label} className="irr-progressMark" style={{ left: `${m.at}%` }} title={`${m.label}: ${m.at}%`} />
      ))}
    </div>
  );
}
export function Spinner({ label = "Loading" }: { label?: string }) {
  return <span className="irr-spinner" role="status" aria-label={label} />;
}
export function EmptyState({ icon = "info", title, text, action }: { icon?: IconName; title: string; text?: string; action?: ReactNode }) {
  return (
    <div className="irr-empty">
      <span className="irr-emptyIcon"><Icon name={icon} size={26} /></span>
      <h3>{title}</h3>
      {text && <p>{text}</p>}
      {action}
    </div>
  );
}
export function ErrorState({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <div className="irr-empty irr-empty-error" role="alert">
      <span className="irr-emptyIcon"><Icon name="alert" size={26} /></span>
      <h3>Something went wrong</h3>
      <p>{message}</p>
      {onRetry && <Button onClick={onRetry} variant="secondary">Try again</Button>}
    </div>
  );
}
export function SimTag({ children = "Simulated" }: { children?: ReactNode }) {
  return <span className="irr-simtag" title="Demo data — not a live hardware measurement"><Icon name="flask" size={11} />{children}</span>;
}

/* ───────── Buttons ───────── */
type BtnProps = ButtonHTMLAttributes<HTMLButtonElement> & { variant?: "primary" | "secondary" | "danger" | "ghost" | "water"; size?: "sm" | "md"; icon?: IconName };
export function Button({ variant = "primary", size = "md", icon, children, className = "", type = "button", ...rest }: BtnProps) {
  return (
    <button type={type} className={`irr-btn irr-btn-${variant} irr-btn-${size} ${className}`} {...rest}>
      {icon && <Icon name={icon} size={size === "sm" ? 14 : 16} />}
      {children}
    </button>
  );
}
export function IconButton({ icon, label, ...rest }: { icon: IconName; label: string } & ButtonHTMLAttributes<HTMLButtonElement>) {
  return <button type="button" className="irr-iconbtn" aria-label={label} title={label} {...rest}><Icon name={icon} size={16} /></button>;
}

export function Toggle({ checked, onChange, label, disabled }: { checked: boolean; onChange: (v: boolean) => void; label: string; disabled?: boolean }) {
  return (
    <button type="button" role="switch" aria-checked={checked} aria-label={label} disabled={disabled} className={`irr-toggle ${checked ? "irr-toggle-on" : ""}`} onClick={() => onChange(!checked)}>
      <span />
    </button>
  );
}
export function Segmented<T extends string>({ value, options, onChange, label }: { value: T; options: { value: T; label: string }[]; onChange: (v: T) => void; label: string }) {
  return (
    <div className="irr-seg" role="group" aria-label={label}>
      {options.map((o) => (
        <button key={o.value} type="button" aria-pressed={o.value === value} className={o.value === value ? "irr-seg-on" : ""} onClick={() => onChange(o.value)}>
          {o.label}
        </button>
      ))}
    </div>
  );
}

/* ───────── Form fields ───────── */
export function FormField({ label, error, hint, children }: { label: string; error?: string; hint?: string; children: (id: string, describedBy?: string) => ReactNode }) {
  const id = useId();
  const msgId = `${id}-msg`;
  return (
    <div className={`irr-field ${error ? "irr-field-err" : ""}`}>
      <label htmlFor={id}>{label}</label>
      {children(id, error || hint ? msgId : undefined)}
      {(error || hint) && <small id={msgId} className={error ? "irr-fieldError" : "irr-fieldHint"} role={error ? "alert" : undefined}>{error ?? hint}</small>}
    </div>
  );
}
export function TextField({ label, value, onChange, error, hint, type = "text", placeholder, min, max, step }: { label: string; value: string | number; onChange: (v: string) => void; error?: string; hint?: string; type?: string; placeholder?: string; min?: number; max?: number; step?: number }) {
  return (
    <FormField label={label} error={error} hint={hint}>
      {(id, d) => <input id={id} aria-describedby={d} aria-invalid={!!error} className="irr-input" type={type} value={value} placeholder={placeholder} min={min} max={max} step={step} onChange={(e) => onChange(e.target.value)} />}
    </FormField>
  );
}
export function SelectField({ label, value, onChange, options, error, hint }: { label: string; value: string; onChange: (v: string) => void; options: { value: string; label: string }[]; error?: string; hint?: string }) {
  return (
    <FormField label={label} error={error} hint={hint}>
      {(id, d) => (
        <select id={id} aria-describedby={d} aria-invalid={!!error} className="irr-input" value={value} onChange={(e) => onChange(e.target.value)}>
          {options.map((o) => <option key={o.value} value={o.value}>{o.label}</option>)}
        </select>
      )}
    </FormField>
  );
}
export const num = (v: string) => (v.trim() === "" ? NaN : Number(v));

/* ───────── Modal / Confirmation ───────── */
export function Modal({ open, title, onClose, children, footer, wide }: { open: boolean; title: string; onClose: () => void; children: ReactNode; footer?: ReactNode; wide?: boolean }) {
  const ref = useRef<HTMLDivElement>(null);
  const titleId = useId();
  useEffect(() => {
    if (!open) return;
    const prev = document.activeElement as HTMLElement | null;
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") onClose();
      if (e.key === "Tab" && ref.current) {
        const f = ref.current.querySelectorAll<HTMLElement>('button:not([disabled]),input,select,textarea,[href],[tabindex]:not([tabindex="-1"])');
        if (!f.length) return;
        const first = f[0], last = f[f.length - 1];
        if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
        else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
      }
    };
    document.addEventListener("keydown", onKey);
    document.body.style.overflow = "hidden";
    window.setTimeout(() => ref.current?.querySelector<HTMLElement>("input,select,textarea,.irr-btn-primary,.irr-btn-danger")?.focus(), 30);
    return () => {
      document.removeEventListener("keydown", onKey);
      document.body.style.overflow = "";
      prev?.focus?.();
    };
  }, [open, onClose]);
  if (!open) return null;
  return (
    <div className="irr-overlay" onMouseDown={(e) => e.target === e.currentTarget && onClose()}>
      <div ref={ref} className={`irr-modal ${wide ? "irr-modal-wide" : ""}`} role="dialog" aria-modal="true" aria-labelledby={titleId}>
        <header className="irr-modalHead">
          <h2 id={titleId}>{title}</h2>
          <IconButton icon="x" label="Close dialog" onClick={onClose} />
        </header>
        <div className="irr-modalBody">{children}</div>
        {footer && <footer className="irr-modalFoot">{footer}</footer>}
      </div>
    </div>
  );
}

export interface ConfirmState { title: string; message: ReactNode; confirmLabel: string; danger?: boolean; warnings?: string[]; onConfirm: () => void }
export function ConfirmationDialog({ state, onClose }: { state: ConfirmState | null; onClose: () => void }) {
  return (
    <Modal
      open={!!state}
      title={state?.title ?? ""}
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button variant={state?.danger ? "danger" : "primary"} onClick={() => { state?.onConfirm(); onClose(); }}>{state?.confirmLabel}</Button>
        </>
      }
    >
      <div className="irr-confirm">{state?.message}</div>
      {state?.warnings && state.warnings.length > 0 && (
        <ul className="irr-warnList">{state.warnings.map((w) => <li key={w}><Icon name="alert" size={14} />{w}</li>)}</ul>
      )}
    </Modal>
  );
}
export function useConfirm() {
  const [state, setState] = useState<ConfirmState | null>(null);
  const close = useCallback(() => setState(null), []);
  return { confirm: setState, dialog: <ConfirmationDialog state={state} onClose={close} /> };
}

/** Responsive pagination footer */
export function Pager({ page, pages, total, onPage }: { page: number; pages: number; total: number; onPage: (p: number) => void }) {
  return (
    <div className="irr-pager">
      <span>{total} result{total === 1 ? "" : "s"}</span>
      <div>
        <IconButton icon="chevronLeft" label="Previous page" disabled={page <= 1} onClick={() => onPage(page - 1)} />
        <span className="irr-pagerNum">Page {page} / {Math.max(1, pages)}</span>
        <IconButton icon="chevronRight" label="Next page" disabled={page >= pages} onClick={() => onPage(page + 1)} />
      </div>
    </div>
  );
}
