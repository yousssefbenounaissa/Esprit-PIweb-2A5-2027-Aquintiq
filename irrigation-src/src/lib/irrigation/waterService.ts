import type { IrrigationOperation, IrrigationState, Result } from "@/types/irrigation";
import { addDays, parseYmd, startOfWeek, ymd } from "./utils";

export type Granularity = "day" | "week" | "month";
export interface Bucket { key: string; label: string; liters: number; saved: number; ops: number }

const counted = (o: IrrigationOperation) => o.status !== "cancelled";
const savedOf = (o: IrrigationOperation) => (o.status === "running" ? 0 : Math.max(0, o.baselineLiters - o.waterQuantity));

export function opsBetween(state: IrrigationState, from: string, to: string) {
  return state.operations.filter((o) => counted(o) && ymd(new Date(o.startTime)) >= from && ymd(new Date(o.startTime)) <= to);
}

export function totals(ops: IrrigationOperation[]) {
  const used = ops.reduce((a, o) => a + o.waterQuantity, 0);
  const baseline = ops.reduce((a, o) => a + (o.status === "running" ? 0 : o.baselineLiters), 0);
  const saved = ops.reduce((a, o) => a + savedOf(o), 0);
  const finished = ops.filter((o) => o.status !== "running");
  return {
    used: Math.round(used),
    saved: Math.round(saved),
    savedPct: baseline > 0 ? (saved / baseline) * 100 : 0,
    count: ops.length,
    avgPerOp: finished.length ? Math.round(finished.reduce((a, o) => a + o.waterQuantity, 0) / finished.length) : 0,
  };
}

export function series(state: IrrigationState, from: string, to: string, g: Granularity): Bucket[] {
  const map = new Map<string, Bucket>();
  const keyOf = (d: Date): { key: string; label: string } => {
    if (g === "day") return { key: ymd(d), label: d.toLocaleDateString([], { day: "2-digit", month: "short" }) };
    if (g === "week") {
      const w = startOfWeek(d);
      return { key: ymd(w), label: `Wk ${w.toLocaleDateString([], { day: "2-digit", month: "short" })}` };
    }
    return { key: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}`, label: d.toLocaleDateString([], { month: "short", year: "2-digit" }) };
  };
  // pre-fill empty buckets so the chart axis is continuous
  const start = parseYmd(from);
  const end = parseYmd(to);
  for (let d = start; d <= end; d = addDays(d, 1)) {
    const k = keyOf(d);
    if (!map.has(k.key)) map.set(k.key, { ...k, liters: 0, saved: 0, ops: 0 });
  }
  for (const o of opsBetween(state, from, to)) {
    const k = keyOf(new Date(o.startTime));
    const b = map.get(k.key);
    if (!b) continue;
    b.liters += o.waterQuantity;
    b.saved += savedOf(o);
    b.ops += 1;
  }
  return [...map.values()].sort((a, b) => a.key.localeCompare(b.key)).map((b) => ({ ...b, liters: Math.round(b.liters), saved: Math.round(b.saved) }));
}

export function groupBy(state: IrrigationState, from: string, to: string, by: "zone" | "crop") {
  const map = new Map<string, { name: string; liters: number; ops: number; area: number; saved: number }>();
  for (const o of opsBetween(state, from, to)) {
    const z = state.zones.find((x) => x.id === o.zoneId);
    const key = by === "zone" ? o.zoneId : z?.cropType ?? "Unknown";
    const name = by === "zone" ? z?.name ?? `${o.zoneId} (deleted)` : key;
    const e = map.get(key) ?? { name, liters: 0, ops: 0, area: 0, saved: 0 };
    e.liters += o.waterQuantity;
    e.saved += savedOf(o);
    e.ops += 1;
    map.set(key, e);
  }
  for (const [key, e] of map) {
    e.area = by === "zone" ? state.zones.find((z) => z.id === key)?.area ?? 0 : state.zones.filter((z) => z.cropType === key).reduce((a, z) => a + z.area, 0);
    e.liters = Math.round(e.liters);
  }
  return [...map.values()].sort((a, b) => b.liters - a.liters);
}

export function todayStats(state: IrrigationState, now = Date.now()) {
  const day = ymd(new Date(now));
  const yday = ymd(addDays(new Date(now), -1));
  const t = totals(opsBetween(state, day, day));
  const y = totals(opsBetween(state, yday, yday));
  return { today: t, yesterday: y, comparable: y.used >= 300, deltaPct: y.used >= 300 ? ((t.used - y.used) / y.used) * 100 : 0 };
}

export function tankCapacityInfo(state: IrrigationState, now = Date.now()) {
  const recent = opsBetween(state, ymd(addDays(new Date(now), -30)), ymd(new Date(now))).filter((o) => o.status === "completed");
  const avg = recent.length ? recent.reduce((a, o) => a + o.waterQuantity, 0) / recent.length : state.pump.flowRate * 15;
  const usable = Math.max(0, state.tank.currentLevel - (state.tank.capacity * 5) / 100);
  return { available: Math.round(state.tank.currentLevel), avgPerOp: Math.round(avg), opsRemaining: Math.floor(usable / Math.max(1, avg)), pumpMinutes: Math.floor(usable / state.pump.flowRate) };
}

export function refillTank(state: IrrigationState, mode: "full" | "half", now = Date.now()): Result {
  const s = structuredClone(state);
  const target = mode === "full" ? s.tank.capacity : Math.min(s.tank.capacity, s.tank.currentLevel + s.tank.capacity / 2);
  s.tank.currentLevel = target;
  s.tank.percentage = (target / s.tank.capacity) * 100;
  s.events.unshift({ id: `E-${String(++s.counters.event).padStart(4, "0")}`, type: "system", message: `Tank refilled to ${Math.round(s.tank.percentage)}% (simulated)`, createdAt: new Date(now).toISOString() });
  return { ok: true, state: s, message: `Simulated refill complete — tank at ${Math.round(s.tank.percentage)}%` };
}
