import type { IrrigationState, PumpMode, Result } from "@/types/irrigation";
import { endOperation, runningOperation } from "./engine";
import { pushEvent } from "./notificationService";

export function setPumpMode(state: IrrigationState, mode: PumpMode, now = Date.now()): Result {
  if (state.pump.mode === mode) return { ok: true, state, message: `Already in ${mode} mode` };
  const s = structuredClone(state);
  s.pump.mode = mode;
  const op = runningOperation(s);
  if (mode === "manual" && op && op.mode !== "manual") endOperation(s, op, "stopped", "mode_changed", now);
  pushEvent(s, "mode_changed", `Operating mode set to ${mode}`, now);
  return { ok: true, state: s, message: mode === "automatic" ? "Automatic mode enabled — the system decides when to irrigate" : "Manual mode enabled — you control the pump" };
}

export function updatePumpConfig(state: IrrigationState, cfg: { name: string; flowRate: number }): Result {
  if (!cfg.name.trim()) return { ok: false, error: "Pump name is required." };
  if (!Number.isFinite(cfg.flowRate) || cfg.flowRate < 5 || cfg.flowRate > 200) return { ok: false, error: "Nominal flow rate must be between 5 and 200 L/min." };
  if (runningOperation(state)) return { ok: false, error: "Stop the running operation before changing pump settings." };
  const s = structuredClone(state);
  s.pump.name = cfg.name.trim();
  s.pump.flowRate = cfg.flowRate;
  return { ok: true, state: s, message: "Pump configuration saved" };
}
