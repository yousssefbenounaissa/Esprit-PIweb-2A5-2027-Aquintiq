"use client";

/**
 * Irrigation store: owns the IrrigationState, runs the simulation clock and persists to localStorage.
 * All business rules live in the pure services; this file only wires them to React.
 * To move to a real backend, replace `advance` with telemetry subscriptions and the service calls
 * with API requests — UI components do not need to change.
 */
import { createContext, useCallback, useContext, useEffect, useMemo, useRef, useState, type ReactNode } from "react";
import type { IrrigationSettings, IrrigationState, Result } from "@/types/irrigation";
import { STATE_VERSION, STORAGE_KEY } from "./constants";
import { createSeedState } from "./seed";
import { advance, startIrrigation, stopIrrigation, type StartIrrigationInput } from "./irrigationService";
import { setPumpMode, updatePumpConfig } from "./pumpService";
import * as zones from "./zoneService";
import * as sched from "./scheduleService";
import * as notif from "./notificationService";
import * as water from "./waterService";
import { setSensorStatus } from "./sensorService";
import { buildSampleWeather } from "./weatherService";
import { createTransport, type DeviceTransport } from "./transport";
import { fmtArea, fmtFlow, fmtVolume } from "./utils";
import { useToast } from "@/components/irrigation/ui";

type Pending<T = unknown> = Result<T>;

export interface IrrigationActions {
  startIrrigation(input: StartIrrigationInput): Pending;
  stopIrrigation(): Pending;
  setPumpMode(mode: "automatic" | "manual"): Pending;
  updatePump(cfg: { name: string; flowRate: number }): Pending;
  saveZone(input: zones.ZoneInput): Pending;
  deleteZone(id: string): Pending;
  toggleZoneAuto(id: string): Pending;
  applyProfilesToZones(): Pending;
  saveCrop(input: zones.CropInput): Pending;
  deleteCrop(id: string): Pending;
  saveSchedule(input: sched.ScheduleInput): Pending;
  deleteSchedule(id: string): Pending;
  toggleSchedule(id: string): Pending;
  cancelOccurrence(id: string, date: string, restore?: boolean): Pending;
  markRead(id: string): void;
  markAllRead(): Pending;
  removeNotification(id: string): Pending;
  clearNotifications(): Pending;
  setSensorStatus(id: string, status: "online" | "offline" | "warning"): Pending;
  refillTank(mode: "full" | "half"): Pending;
  updateSettings(mutator: (s: IrrigationSettings, st: IrrigationState) => void, message?: string): Pending;
  dismissRecommendation(id: string): void;
  resetDemo(): void;
}

interface Ctx {
  state: IrrigationState;
  actions: IrrigationActions;
  transport: DeviceTransport;
  /** Wall-clock ms, refreshed every second (use for relative times) */
  now: number;
  fmt: { vol: (l: number) => string; area: (m2: number) => string; flow: (lpm: number) => string };
}
const IrrigationCtx = createContext<Ctx | null>(null);

export function useIrrigation(): Ctx {
  const c = useContext(IrrigationCtx);
  if (!c) throw new Error("useIrrigation must be used inside <IrrigationProvider>");
  return c;
}

function loadState(): IrrigationState {
  try {
    const raw = window.localStorage.getItem(STORAGE_KEY);
    if (raw) {
      const parsed = JSON.parse(raw) as IrrigationState;
      if (parsed?.version === STATE_VERSION && Array.isArray(parsed.zones) && parsed.tank && parsed.pump) return parsed;
    }
  } catch {
    /* corrupted or unavailable storage → fall back to the demo seed */
  }
  return createSeedState();
}

export function IrrigationProvider({ children, initialState, disableSimulation }: { children: ReactNode; initialState?: IrrigationState; disableSimulation?: boolean }) {
  const toast = useToast();
  const [state, setState] = useState<IrrigationState | null>(initialState ?? null);
  const ref = useRef<IrrigationState | null>(initialState ?? null);
  const [now, setNow] = useState(() => Date.now());
  const transportRef = useRef<DeviceTransport>(createTransport("simulation"));

  const commit = useCallback((next: IrrigationState) => {
    ref.current = next;
    setState(next);
  }, []);

  // load once on the client (avoids hydration mismatch: the server renders the loader only)
  useEffect(() => {
    if (ref.current) return;
    commit(loadState());
  }, [commit]);

  // simulation clock
  useEffect(() => {
    if (disableSimulation) return;
    let last = Date.now();
    const id = window.setInterval(() => {
      const cur = ref.current;
      if (!cur) return;
      const t = Date.now();
      const dt = Math.min(5, Math.max(0, (t - last) / 1000));
      last = t;
      const next = advance(cur, dt, t);
      const fresh = next.counters.notif - cur.counters.notif;
      next.notifications.slice(0, Math.min(fresh, 3)).forEach((n) => {
        if (n.severity === "critical") toast("error", `${n.title}: ${n.message}`);
        else if (n.severity === "warning") toast("warning", `${n.title}: ${n.message}`);
      });
      commit(next);
      setNow(t);
    }, 1000);
    return () => window.clearInterval(id);
  }, [commit, toast, disableSimulation]);

  // persistence (debounced)
  useEffect(() => {
    if (!state || initialState) return;
    const id = window.setTimeout(() => {
      try {
        window.localStorage.setItem(STORAGE_KEY, JSON.stringify(state));
      } catch {
        /* storage full / blocked: simulation keeps working in memory */
      }
    }, 600);
    return () => window.clearTimeout(id);
  }, [state, initialState]);

  const apply = useCallback(
    <T,>(fn: (s: IrrigationState) => Result<T>, opts?: { silent?: boolean }): Result<T> => {
      const cur = ref.current;
      if (!cur) return { ok: false, error: "The module is still loading." };
      const res = fn(cur);
      if (res.ok) {
        commit(res.state);
        if (!opts?.silent && res.message) toast("success", res.message);
        res.warnings?.forEach((w) => toast("warning", w));
      } else toast("error", res.error);
      return res;
    },
    [commit, toast],
  );

  const actions = useMemo<IrrigationActions>(
    () => ({
      startIrrigation: (input) => {
        const r = apply((s) => startIrrigation(s, input));
        if (r.ok) void transportRef.current.publishCommand({ kind: "pump", action: "start", deviceId: ref.current?.pump.id ?? "pump" });
        return r;
      },
      stopIrrigation: () => {
        const r = apply((s) => stopIrrigation(s));
        if (r.ok) void transportRef.current.publishCommand({ kind: "pump", action: "stop", deviceId: ref.current?.pump.id ?? "pump" });
        return r;
      },
      setPumpMode: (mode) => apply((s) => setPumpMode(s, mode)),
      updatePump: (cfg) => apply((s) => updatePumpConfig(s, cfg)),
      saveZone: (input) => apply((s) => zones.saveZone(s, input)),
      deleteZone: (id) => apply((s) => zones.deleteZone(s, id)),
      toggleZoneAuto: (id) => apply((s) => zones.toggleZoneAuto(s, id)),
      applyProfilesToZones: () => apply((s) => zones.applyProfileToAllZones(s)),
      saveCrop: (input) => apply((s) => zones.saveCrop(s, input)),
      deleteCrop: (id) => apply((s) => zones.deleteCrop(s, id)),
      saveSchedule: (input) => apply((s) => sched.saveSchedule(s, input)),
      deleteSchedule: (id) => apply((s) => sched.deleteSchedule(s, id)),
      toggleSchedule: (id) => apply((s) => sched.toggleSchedule(s, id)),
      cancelOccurrence: (id, date, restore) => apply((s) => sched.cancelOccurrence(s, id, date, restore)),
      markRead: (id) => void apply((s) => notif.markRead(s, id), { silent: true }),
      markAllRead: () => apply((s) => notif.markAllRead(s)),
      removeNotification: (id) => apply((s) => notif.removeNotification(s, id)),
      clearNotifications: () => apply((s) => notif.clearNotifications(s)),
      setSensorStatus: (id, status) => apply((s) => setSensorStatus(s, id, status)),
      refillTank: (mode) => apply((s) => water.refillTank(s, mode)),
      updateSettings: (mutator, message = "Settings saved") =>
        apply((s) => {
          const next = structuredClone(s);
          const prevScenario = next.settings.weatherScenario;
          mutator(next.settings, next);
          if (next.settings.weatherScenario !== prevScenario) next.weather = buildSampleWeather(next.settings.weatherScenario);
          return { ok: true, state: next, message };
        }),
      dismissRecommendation: (id) =>
        void apply((s) => ({ ok: true, state: { ...s, dismissedRecs: [...s.dismissedRecs, id] } }), { silent: true }),
      resetDemo: () => {
        try { window.localStorage.removeItem(STORAGE_KEY); } catch { /* ignore */ }
        commit(createSeedState());
        toast("info", "Demo data reset to the original simulation");
      },
    }),
    [apply, commit, toast],
  );

  const fmt = useMemo(() => {
    const u = state?.settings;
    return {
      vol: (l: number) => fmtVolume(l, u?.volumeUnit ?? "L"),
      area: (m2: number) => fmtArea(m2, u?.areaUnit ?? "m2"),
      flow: (lpm: number) => fmtFlow(lpm, u?.volumeUnit ?? "L"),
    };
  }, [state?.settings]);

  const value = useMemo(() => (state ? { state, actions, transport: transportRef.current, now, fmt } : null), [state, actions, now, fmt]);

  if (!value) {
    return (
      <div className="irr-boot" role="status" aria-live="polite">
        <span className="irr-spinner" />
        <p>Loading irrigation simulation…</p>
      </div>
    );
  }
  return <IrrigationCtx.Provider value={value}>{children}</IrrigationCtx.Provider>;
}
