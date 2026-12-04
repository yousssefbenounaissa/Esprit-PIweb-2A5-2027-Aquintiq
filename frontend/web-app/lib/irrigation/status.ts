import type { IrrigationState, IrrigationZone } from "@/types/irrigation";
import type { Tone } from "@/components/irrigation/ui";
import { sensorUsable, zoneSensor } from "./engine";

export interface MoistureStatus { tone: Tone; label: string; needsWater: boolean; color: string }

export function moistureStatus(st: IrrigationState, z: IrrigationZone): MoistureStatus {
  if (!sensorUsable(zoneSensor(st, z))) return { tone: "gray", label: "Sensor offline", needsWater: false, color: "#90A4AE" };
  if (z.soilMoisture > z.maxMoisture) return { tone: "red", label: "Too wet", needsWater: false, color: "#E53935" };
  if (z.soilMoisture < z.minMoisture) return { tone: "orange", label: "Too dry", needsWater: true, color: "#F9A825" };
  if (z.soilMoisture < z.targetMoisture) return { tone: "blue", label: "Acceptable", needsWater: false, color: "#1E88E5" };
  return { tone: "green", label: "Optimal", needsWater: false, color: "#2E7D32" };
}

export const zoneStatusLabel = (z: IrrigationZone) =>
  z.irrigationStatus === "irrigating" ? "Irrigating" : z.irrigationStatus === "blocked" ? "Blocked" : "Idle";

export function opProgress(st: IrrigationState): number {
  const op = st.operations.find((o) => o.status === "running");
  if (!op) return 0;
  const byTime = op.duration / Math.max(1, op.plannedDuration);
  const byQty = op.targetLiters ? op.waterQuantity / op.targetLiters : 0;
  return Math.min(100, Math.max(byTime, byQty) * 100);
}
