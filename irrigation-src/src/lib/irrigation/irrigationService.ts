import type { IrrigationMode, IrrigationOperation, IrrigationState, Result } from "@/types/irrigation";
import { beginOperation, checkStart, endOperation, runningOperation, tick } from "./engine";

export interface StartIrrigationInput {
  zoneId: string;
  plannedMin: number;
  targetLiters?: number | null;
  mode: IrrigationMode;
  stopAtTarget?: boolean;
  /** Confirms that the pump should leave automatic mode to run a manual operation. */
  switchToManual?: boolean;
}

export function startIrrigation(state: IrrigationState, input: StartIrrigationInput, now = Date.now()): Result<IrrigationOperation> {
  if (input.mode === "manual" && state.pump.mode === "automatic" && !input.switchToManual)
    return { ok: false, error: "The pump is in automatic mode. Switch to manual mode to start irrigation yourself." };
  const check = checkStart(state, input);
  if (check.errors.length) return { ok: false, error: check.errors[0], warnings: check.warnings };
  const s = structuredClone(state);
  if (input.switchToManual) s.pump.mode = "manual";
  const op = beginOperation(s, input, now);
  const zone = s.zones.find((z) => z.id === input.zoneId)!;
  return { ok: true, state: s, data: op, warnings: check.warnings, message: `Simulated irrigation started in ${zone.name}. No physical pump was activated.` };
}

export function stopIrrigation(state: IrrigationState, now = Date.now()): Result<IrrigationOperation> {
  if (!runningOperation(state)) return { ok: false, error: "No irrigation operation is currently running." };
  const s = structuredClone(state);
  const op = runningOperation(s)!;
  endOperation(s, op, "stopped", "manual_stop", now);
  return { ok: true, state: s, data: op, message: "Simulated pump stopped. Operation saved to history." };
}

/** Advance the simulated world. In production this is replaced by device telemetry. */
export const advance = (state: IrrigationState, dtSec: number, now = Date.now()) => tick(state, dtSec, now);
