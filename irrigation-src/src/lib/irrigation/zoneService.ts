import type { CropProfile, IrrigationState, IrrigationZone, Result } from "@/types/irrigation";
import { pad } from "./utils";

export interface ZoneInput {
  id?: string;
  name: string;
  cropType: string;
  area: number;
  minMoisture: number;
  targetMoisture: number;
  maxMoisture: number;
  maxDurationMin: number;
  sensorId: string;
  valveId: string;
  autoEnabled: boolean;
}
export type ZoneErrors = Partial<Record<keyof ZoneInput, string>>;

export function validateZone(input: ZoneInput, state: IrrigationState): ZoneErrors {
  const e: ZoneErrors = {};
  const others = state.zones.filter((z) => z.id !== input.id);
  if (!input.name.trim()) e.name = "Zone name is required.";
  else if (others.some((z) => z.name.toLowerCase() === input.name.trim().toLowerCase())) e.name = "Another zone already uses this name.";
  if (!input.cropType) e.cropType = "Select a crop.";
  if (!(input.area > 0)) e.area = "Area must be greater than 0.";
  const inRange = (n: number) => Number.isFinite(n) && n >= 0 && n <= 100;
  if (!inRange(input.minMoisture)) e.minMoisture = "Enter 0–100 %.";
  if (!inRange(input.targetMoisture)) e.targetMoisture = "Enter 0–100 %.";
  if (!inRange(input.maxMoisture)) e.maxMoisture = "Enter 0–100 %.";
  if (!e.minMoisture && !e.targetMoisture && input.minMoisture >= input.targetMoisture) e.targetMoisture = "Target must be above the minimum.";
  if (!e.targetMoisture && !e.maxMoisture && input.targetMoisture >= input.maxMoisture) e.maxMoisture = "Maximum must be above the target.";
  if (!(input.maxDurationMin >= 1 && input.maxDurationMin <= 240)) e.maxDurationMin = "Enter 1–240 minutes.";
  if (input.valveId.trim() && others.some((z) => z.valveId === input.valveId.trim())) e.valveId = "Valve already assigned to another zone.";
  if (input.sensorId && others.some((z) => z.sensorId === input.sensorId)) e.sensorId = "Sensor already assigned to another zone.";
  return e;
}

export function saveZone(state: IrrigationState, input: ZoneInput, now = Date.now()): Result<IrrigationZone> {
  const errors = validateZone(input, state);
  if (Object.keys(errors).length) return { ok: false, error: Object.values(errors)[0] as string };
  const s = structuredClone(state);
  if (input.id) {
    const z = s.zones.find((x) => x.id === input.id);
    if (!z) return { ok: false, error: "Zone not found." };
    const cropChanged = z.cropType !== input.cropType;
    Object.assign(z, { ...input, name: input.name.trim(), valveId: input.valveId.trim() || z.valveId, sensorId: input.sensorId || z.sensorId });
    s.schedules.filter((sc) => sc.zoneId === z.id && cropChanged).forEach((sc) => (sc.cropType = z.cropType));
    return { ok: true, state: s, message: `${z.name} updated`, data: z };
  }
  const n = ++s.counters.zone;
  const id = `Z-${pad(n)}`;
  let sensorId = input.sensorId;
  if (!sensorId) {
    sensorId = `S-${pad(s.sensors.length + 1)}`;
    while (s.sensors.some((x) => x.id === sensorId)) sensorId = `S-${pad(Number(sensorId.slice(2)) + 1)}`;
    s.sensors.push({ id: sensorId, name: `Soil moisture — ${input.name.trim()}`, type: "soil_moisture", value: input.targetMoisture - 8, unit: "%", status: "online", lastUpdate: new Date(now).toISOString(), zoneId: id });
  } else {
    const sn = s.sensors.find((x) => x.id === sensorId);
    if (sn) sn.zoneId = id;
  }
  const zone: IrrigationZone = {
    ...input,
    id,
    name: input.name.trim(),
    valveId: input.valveId.trim() || `V-${pad(n)}`,
    sensorId,
    soilMoisture: Math.max(10, input.targetMoisture - 8),
    valveStatus: "closed",
    irrigationStatus: "idle",
    lastIrrigation: null,
  };
  s.zones.push(zone);
  return { ok: true, state: s, message: `${zone.name} added`, data: zone };
}

export function deleteZone(state: IrrigationState, id: string): Result {
  const zone = state.zones.find((z) => z.id === id);
  if (!zone) return { ok: false, error: "Zone not found." };
  if (zone.irrigationStatus === "irrigating") return { ok: false, error: "Stop the running irrigation before deleting this zone." };
  const s = structuredClone(state);
  s.zones = s.zones.filter((z) => z.id !== id);
  s.schedules = s.schedules.filter((x) => x.zoneId !== id);
  s.sensors = s.sensors.filter((x) => x.zoneId !== id);
  s.activeAlerts = s.activeAlerts.filter((k) => !k.includes(id));
  delete s.autoDecisions[id];
  return { ok: true, state: s, message: `${zone.name} deleted (history kept)` };
}

export function toggleZoneAuto(state: IrrigationState, id: string): Result {
  const s = structuredClone(state);
  const z = s.zones.find((x) => x.id === id);
  if (!z) return { ok: false, error: "Zone not found." };
  z.autoEnabled = !z.autoEnabled;
  return { ok: true, state: s, message: `Automatic irrigation ${z.autoEnabled ? "enabled" : "disabled"} for ${z.name}` };
}

export function applyProfileToAllZones(state: IrrigationState): Result {
  const s = structuredClone(state);
  let n = 0;
  for (const z of s.zones) {
    const p = s.cropProfiles.find((c) => c.name === z.cropType);
    if (!p) continue;
    Object.assign(z, { minMoisture: p.minMoisture, targetMoisture: p.targetMoisture, maxMoisture: p.maxMoisture, maxDurationMin: p.maxDurationMin });
    n++;
  }
  return { ok: true, state: s, message: `Crop-profile thresholds applied to ${n} zones` };
}

export type CropInput = Omit<CropProfile, "id" | "custom"> & { id?: string };

export function saveCrop(state: IrrigationState, input: CropInput): Result {
  const name = input.name.trim();
  if (!name) return { ok: false, error: "Crop name is required." };
  if (state.cropProfiles.some((c) => c.id !== input.id && c.name.toLowerCase() === name.toLowerCase())) return { ok: false, error: "A crop profile with this name already exists." };
  if (!(input.minMoisture < input.targetMoisture && input.targetMoisture < input.maxMoisture && input.minMoisture >= 0 && input.maxMoisture <= 100))
    return { ok: false, error: "Thresholds must satisfy 0 ≤ min < target < max ≤ 100." };
  if (!(input.maxDurationMin >= 1)) return { ok: false, error: "Maximum duration must be at least 1 minute." };
  const s = structuredClone(state);
  if (input.id) {
    const c = s.cropProfiles.find((x) => x.id === input.id);
    if (!c) return { ok: false, error: "Crop profile not found." };
    Object.assign(c, { ...input, name });
  } else s.cropProfiles.push({ ...input, name, id: `crop-custom-${++s.counters.crop}`, custom: true });
  return { ok: true, state: s, message: `Crop profile “${name}” saved` };
}

export function deleteCrop(state: IrrigationState, id: string): Result {
  const c = state.cropProfiles.find((x) => x.id === id);
  if (!c) return { ok: false, error: "Crop profile not found." };
  if (!c.custom) return { ok: false, error: "Built-in crop profiles cannot be deleted." };
  if (state.zones.some((z) => z.cropType === c.name)) return { ok: false, error: "This crop is used by a zone. Change the zone's crop first." };
  const s = structuredClone(state);
  s.cropProfiles = s.cropProfiles.filter((x) => x.id !== id);
  return { ok: true, state: s, message: `Crop profile “${c.name}” deleted` };
}
