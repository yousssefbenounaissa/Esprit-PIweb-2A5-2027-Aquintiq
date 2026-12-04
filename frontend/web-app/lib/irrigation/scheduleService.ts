import type { IrrigationSchedule, IrrigationState, Result } from "@/types/irrigation";
import { DAY_LABELS } from "./constants";
import { daysBetween, fromMinutes, parseYmd, pad, toMinutes, ymd, addDays } from "./utils";
import { pushEvent, pushNotification } from "./notificationService";

export type ScheduleInput = Omit<IrrigationSchedule, "id" | "skipDates" | "lastTriggered" | "cropType"> & { id?: string };

export function occursOn(s: IrrigationSchedule, date: string): boolean {
  if (date < s.startDate) return false;
  const dow = parseYmd(date).getDay();
  switch (s.recurrence) {
    case "once":
      return date === s.startDate;
    case "daily":
      return true;
    case "weekly":
      return s.selectedDays.includes(dow);
    case "biweekly":
      return s.selectedDays.includes(dow) && Math.floor(daysBetween(s.startDate, date) / 7) % 2 === 0;
  }
}

export type OccurrenceStatus = "scheduled" | "completed" | "cancelled";
export interface Occurrence {
  schedule: IrrigationSchedule;
  date: string;
  startMin: number;
  endMin: number;
  status: OccurrenceStatus;
}

export function occurrencesBetween(state: IrrigationState, from: string, to: string, now = Date.now()): Occurrence[] {
  const out: Occurrence[] = [];
  const nowDate = ymd(new Date(now));
  const nowMin = new Date(now).getHours() * 60 + new Date(now).getMinutes();
  const ranOn = new Set(
    state.operations.filter((o) => o.scheduleId && o.status !== "cancelled").map((o) => `${o.scheduleId}|${ymd(new Date(o.startTime))}`),
  );
  const n = daysBetween(from, to);
  for (let i = 0; i <= n; i++) {
    const date = ymd(addDays(parseYmd(from), i));
    for (const s of state.schedules) {
      if (!s.enabled || !occursOn(s, date)) continue;
      const startMin = toMinutes(s.startTime);
      let status: OccurrenceStatus = "scheduled";
      if (s.skipDates.includes(date)) status = "cancelled";
      else if (ranOn.has(`${s.id}|${date}`)) status = "completed";
      else if (date < nowDate || (date === nowDate && startMin + 2 < nowMin)) status = "cancelled";
      out.push({ schedule: s, date, startMin, endMin: startMin + s.duration, status });
    }
  }
  return out.sort((a, b) => a.date.localeCompare(b.date) || a.startMin - b.startMin);
}

export function upcoming(state: IrrigationState, count = 6, now = Date.now()): Occurrence[] {
  const from = ymd(new Date(now));
  const to = ymd(addDays(new Date(now), 30));
  return occurrencesBetween(state, from, to, now).filter((o) => o.status === "scheduled").slice(0, count);
}

/** Single pump: two schedules may not overlap in time on a shared day. */
export function findConflicts(candidate: ScheduleInput, others: IrrigationSchedule[], now = Date.now(), horizonDays = 28): string[] {
  if (!candidate.enabled) return [];
  const c = { ...candidate, id: candidate.id ?? "__new__", cropType: "", skipDates: [] } as IrrigationSchedule;
  const msgs: string[] = [];
  const today = new Date(now);
  const cs = toMinutes(c.startTime);
  for (const o of others) {
    if (!o.enabled || o.id === c.id) continue;
    const os = toMinutes(o.startTime);
    if (!(cs < os + o.duration && os < cs + c.duration)) continue;
    for (let i = 0; i < horizonDays; i++) {
      const date = ymd(addDays(today, i));
      if (occursOn(c, date) && occursOn(o, date)) {
        msgs.push(
          `Overlaps “${o.name}” on ${parseYmd(date).toLocaleDateString([], { weekday: "short", day: "numeric", month: "short" })} (${o.startTime}–${fromMinutes(os + o.duration)}). The pump can serve only one zone at a time.`,
        );
        break;
      }
    }
  }
  return msgs;
}

export type ScheduleErrors = Partial<Record<"name" | "zoneId" | "startTime" | "duration" | "selectedDays" | "startDate", string>>;

export function validateSchedule(input: ScheduleInput, state: IrrigationState): ScheduleErrors {
  const e: ScheduleErrors = {};
  if (!input.name.trim()) e.name = "Give the schedule a name.";
  else if (input.name.length > 60) e.name = "Name is too long (60 characters max).";
  const zone = state.zones.find((z) => z.id === input.zoneId);
  if (!zone) e.zoneId = "Select an agricultural zone.";
  if (!/^\d{2}:\d{2}$/.test(input.startTime)) e.startTime = "Choose a start time.";
  if (!Number.isFinite(input.duration) || input.duration < 1) e.duration = "Duration must be at least 1 minute.";
  else if (zone && input.duration > zone.maxDurationMin) e.duration = `Exceeds ${zone.name}'s maximum of ${zone.maxDurationMin} min.`;
  else if (/^\d{2}:\d{2}$/.test(input.startTime) && toMinutes(input.startTime) + input.duration > 1440)
    e.duration = "The operation must finish before midnight.";
  if ((input.recurrence === "weekly" || input.recurrence === "biweekly") && input.selectedDays.length === 0)
    e.selectedDays = "Select at least one day.";
  if (!input.startDate) e.startDate = "Choose a start date.";
  return e;
}

export function saveSchedule(state: IrrigationState, input: ScheduleInput, now = Date.now()): Result<IrrigationSchedule> {
  const errors = validateSchedule(input, state);
  if (Object.keys(errors).length) return { ok: false, error: Object.values(errors)[0] as string };
  const conflicts = findConflicts(input, state.schedules, now);
  if (conflicts.length) return { ok: false, error: conflicts[0] };
  const s = structuredClone(state);
  const zone = s.zones.find((z) => z.id === input.zoneId)!;
  const days = input.recurrence === "daily" || input.recurrence === "once" ? [0, 1, 2, 3, 4, 5, 6] : [...input.selectedDays].sort();
  if (input.id) {
    const i = s.schedules.findIndex((x) => x.id === input.id);
    if (i < 0) return { ok: false, error: "Schedule not found." };
    s.schedules[i] = { ...s.schedules[i], ...input, id: input.id, name: input.name.trim(), cropType: zone.cropType, selectedDays: days };
    return { ok: true, state: s, message: `Schedule “${input.name.trim()}” updated`, data: s.schedules[i] };
  }
  const sch: IrrigationSchedule = {
    ...input,
    id: `SCH-${pad(++s.counters.schedule, 3)}`,
    name: input.name.trim(),
    cropType: zone.cropType,
    selectedDays: days,
    skipDates: [],
  };
  s.schedules.push(sch);
  pushNotification(s, { title: "Schedule created", message: `“${sch.name}” for ${zone.name} at ${sch.startTime}.`, severity: "info", zoneId: zone.id }, now, "schedule");
  pushEvent(s, "schedule", `Schedule “${sch.name}” created`, now, zone.id);
  return { ok: true, state: s, message: `Schedule “${sch.name}” created`, data: sch };
}

export function deleteSchedule(state: IrrigationState, id: string): Result {
  const s = structuredClone(state);
  const sch = s.schedules.find((x) => x.id === id);
  if (!sch) return { ok: false, error: "Schedule not found." };
  s.schedules = s.schedules.filter((x) => x.id !== id);
  return { ok: true, state: s, message: `Schedule “${sch.name}” deleted` };
}

export function toggleSchedule(state: IrrigationState, id: string, now = Date.now()): Result {
  const sch = state.schedules.find((x) => x.id === id);
  if (!sch) return { ok: false, error: "Schedule not found." };
  if (!sch.enabled) {
    const conflicts = findConflicts({ ...sch, enabled: true }, state.schedules, now);
    if (conflicts.length) return { ok: false, error: conflicts[0] };
  }
  const s = structuredClone(state);
  const t = s.schedules.find((x) => x.id === id)!;
  t.enabled = !t.enabled;
  return { ok: true, state: s, message: `“${t.name}” ${t.enabled ? "activated" : "deactivated"}` };
}

export function cancelOccurrence(state: IrrigationState, id: string, date: string, restore = false): Result {
  const s = structuredClone(state);
  const sch = s.schedules.find((x) => x.id === id);
  if (!sch) return { ok: false, error: "Schedule not found." };
  sch.skipDates = restore ? sch.skipDates.filter((d) => d !== date) : Array.from(new Set([...sch.skipDates, date]));
  return { ok: true, state: s, message: restore ? "Occurrence restored" : `Occurrence on ${date} cancelled` };
}

export const describeRecurrence = (s: IrrigationSchedule) => {
  if (s.recurrence === "once") return `Once on ${s.startDate}`;
  if (s.recurrence === "daily") return "Every day";
  const days = s.selectedDays.map((d) => DAY_LABELS[d]).join(", ");
  return `${s.recurrence === "weekly" ? "Weekly" : "Every 2 weeks"}: ${days}`;
};
