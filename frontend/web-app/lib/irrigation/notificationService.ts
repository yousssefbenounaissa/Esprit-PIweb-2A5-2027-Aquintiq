import type { ActivityType, IrrigationState, Notification, NotificationPrefs, Result, Severity } from "@/types/irrigation";
import { pad } from "./utils";

export interface NewNotification {
  title: string;
  message: string;
  severity: Severity;
  zoneId?: string;
}

/** Mutates `s`. Respects the farmer's notification preferences. */
export function pushNotification(s: IrrigationState, n: NewNotification, now: number, pref?: keyof NotificationPrefs): boolean {
  const prefs = s.settings.notifications;
  if (n.severity === "critical" && !prefs.critical) return false;
  if (pref && n.severity !== "critical" && !prefs[pref]) return false;
  const item: Notification = { id: `N-${pad(++s.counters.notif, 4)}`, ...n, createdAt: new Date(now).toISOString(), isRead: false };
  s.notifications.unshift(item);
  if (s.notifications.length > 200) s.notifications.length = 200;
  return true;
}

export function pushEvent(s: IrrigationState, type: ActivityType, message: string, now: number, zoneId?: string) {
  s.events.unshift({ id: `E-${pad(++s.counters.event, 4)}`, type, message, createdAt: new Date(now).toISOString(), zoneId });
  if (s.events.length > 100) s.events.length = 100;
}

/** Raise an alert once until `clearAlert` is called for the same key. */
export function raiseAlert(s: IrrigationState, key: string, n: NewNotification, now: number, pref?: keyof NotificationPrefs) {
  if (s.activeAlerts.includes(key)) return;
  s.activeAlerts.push(key);
  pushNotification(s, n, now, pref);
}
export function clearAlert(s: IrrigationState, key: string) {
  const i = s.activeAlerts.indexOf(key);
  if (i >= 0) s.activeAlerts.splice(i, 1);
}

export const unreadCount = (s: IrrigationState) => s.notifications.filter((n) => !n.isRead).length;

export function markRead(state: IrrigationState, id: string): Result {
  const s = structuredClone(state);
  const n = s.notifications.find((x) => x.id === id);
  if (n) n.isRead = true;
  return { ok: true, state: s };
}
export function markAllRead(state: IrrigationState): Result {
  const s = structuredClone(state);
  s.notifications.forEach((n) => (n.isRead = true));
  return { ok: true, state: s, message: "All notifications marked as read" };
}
export function removeNotification(state: IrrigationState, id: string): Result {
  const s = structuredClone(state);
  s.notifications = s.notifications.filter((n) => n.id !== id);
  return { ok: true, state: s, message: "Notification removed" };
}
export function clearNotifications(state: IrrigationState): Result {
  const s = structuredClone(state);
  s.notifications = [];
  return { ok: true, state: s, message: "Notification history cleared" };
}
