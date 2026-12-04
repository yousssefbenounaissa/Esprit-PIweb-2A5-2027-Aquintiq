import type { IrrigationState, Result, Sensor, SensorStatus } from "@/types/irrigation";

export function setSensorStatus(state: IrrigationState, id: string, status: SensorStatus): Result {
  const s = structuredClone(state);
  const sensor = s.sensors.find((x) => x.id === id);
  if (!sensor) return { ok: false, error: "Sensor not found." };
  sensor.status = status;
  return { ok: true, state: s, message: status === "offline" ? `${sensor.name}: simulated disconnection` : `${sensor.name}: back online (simulated)` };
}

export function sensorSummary(state: IrrigationState) {
  const total = state.sensors.length;
  const online = state.sensors.filter((s) => s.status !== "offline").length;
  return { total, online, offline: total - online, warning: state.sensors.filter((s) => s.status === "warning").length };
}

export const formatReading = (s: Sensor) => (s.status === "offline" ? "No signal" : `${s.value}${s.unit === "%" || s.unit === "°C" ? "" : " "}${s.unit}`);
