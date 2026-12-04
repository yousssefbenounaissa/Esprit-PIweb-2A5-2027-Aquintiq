import type { IrrigationSettings } from "@/types/irrigation";

export const clamp = (v: number, min: number, max: number) => Math.min(max, Math.max(min, v));
export const round1 = (v: number) => Math.round(v * 10) / 10;
export const pad = (n: number, w = 2) => String(n).padStart(w, "0");

/** Local YYYY-MM-DD */
export function ymd(d: Date): string {
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}
export function parseYmd(s: string): Date {
  const [y, m, d] = s.split("-").map(Number);
  return new Date(y, (m ?? 1) - 1, d ?? 1);
}
export function addDays(d: Date, n: number): Date {
  const x = new Date(d);
  x.setDate(x.getDate() + n);
  return x;
}
export function startOfDay(d: Date): Date {
  return new Date(d.getFullYear(), d.getMonth(), d.getDate());
}
/** Whole days between two YYYY-MM-DD strings (DST-safe) */
export function daysBetween(a: string, b: string): number {
  const [ay, am, ad] = a.split("-").map(Number);
  const [by, bm, bd] = b.split("-").map(Number);
  return Math.round((Date.UTC(by, bm - 1, bd) - Date.UTC(ay, am - 1, ad)) / 86400000);
}
export function startOfWeek(d: Date): Date {
  const x = startOfDay(d);
  const dow = (x.getDay() + 6) % 7; // Monday first
  return addDays(x, -dow);
}
export const toMinutes = (hhmm: string) => {
  const [h, m] = hhmm.split(":").map(Number);
  return (h || 0) * 60 + (m || 0);
};
export const fromMinutes = (min: number) => `${pad(Math.floor(min / 60) % 24)}:${pad(min % 60)}`;

export const fmtTime = (iso: string | null) =>
  iso ? new Date(iso).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" }) : "—";
export const fmtDate = (iso: string | null) =>
  iso ? new Date(iso).toLocaleDateString([], { day: "2-digit", month: "short", year: "numeric" }) : "—";
export const fmtDateTime = (iso: string | null) => (iso ? `${fmtDate(iso)} · ${fmtTime(iso)}` : "Never");

export function relTime(iso: string | null, now = Date.now()): string {
  if (!iso) return "Never";
  const diff = Math.max(0, now - new Date(iso).getTime());
  const min = Math.floor(diff / 60000);
  if (min < 1) return "Just now";
  if (min < 60) return `${min} min ago`;
  const h = Math.floor(min / 60);
  if (h < 24) return `${h} h ago`;
  const d = Math.floor(h / 24);
  return d === 1 ? "Yesterday" : `${d} days ago`;
}

export function fmtDuration(min: number): string {
  const total = Math.round(min);
  if (total < 60) return `${total} min`;
  const h = Math.floor(total / 60);
  const m = total % 60;
  return m ? `${h} h ${m} min` : `${h} h`;
}
export function fmtClock(sec: number): string {
  const s = Math.max(0, Math.floor(sec));
  return `${pad(Math.floor(s / 3600))}:${pad(Math.floor((s % 3600) / 60))}:${pad(s % 60)}`;
}

const L_PER_GAL = 3.78541;
export function fmtVolume(liters: number, unit: IrrigationSettings["volumeUnit"] = "L", withUnit = true): string {
  const v = unit === "gal" ? liters / L_PER_GAL : liters;
  const text = Math.round(v).toLocaleString("en-US");
  return withUnit ? `${text} ${unit}` : text;
}
export function fmtFlow(lpm: number, unit: IrrigationSettings["volumeUnit"] = "L"): string {
  const v = unit === "gal" ? lpm / L_PER_GAL : lpm;
  return `${round1(v)} ${unit}/min`;
}
export function fmtArea(m2: number, unit: IrrigationSettings["areaUnit"] = "m2"): string {
  return unit === "ha" ? `${round1(m2 / 10000).toFixed(2)} ha` : `${Math.round(m2).toLocaleString("en-US")} m²`;
}
export const pct = (n: number, digits = 0) => `${n.toFixed(digits)}%`;

export function csvCell(v: unknown): string {
  const s = v === null || v === undefined ? "" : String(v);
  return /[",\n]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s;
}
