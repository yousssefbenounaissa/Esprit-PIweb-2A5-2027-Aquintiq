/**
 * Irrigation engine — pure simulation + decision logic.
 * Everything here works on a plain IrrigationState so the same rules can later run
 * against real sensor data coming from a backend / MQTT bridge.
 */
import type {
  AutoDecision,
  IrrigationMode,
  IrrigationOperation,
  IrrigationState,
  IrrigationZone,
  OperationStatus,
  Sensor,
  StopReason,
} from "@/types/irrigation";
import {
  BASE_DRYING_RATE,
  CRITICAL_TANK_PCT,
  LITRES_PER_M2_PER_30PCT,
  SIM_MINUTES_PER_SECOND,
  STOP_REASON_LABEL,
  TIMER_BASELINE_FACTOR,
} from "./constants";
import { clearAlert, pushEvent, pushNotification, raiseAlert } from "./notificationService";
import { rainPostponement } from "./weatherService";
import { occursOn } from "./scheduleService";
import { clamp, pad, round1, toMinutes, ymd } from "./utils";

export const sensorUsable = (s?: Sensor) => !!s && s.status !== "offline";
export const zoneSensor = (st: IrrigationState, z: IrrigationZone) => st.sensors.find((s) => s.id === z.sensorId);
export const runningOperation = (st: IrrigationState) => st.operations.find((o) => o.status === "running");
export const effectiveMaxDuration = (st: IrrigationState, z: IrrigationZone) =>
  Math.min(z.maxDurationMin, st.settings.automation.maxDurationMin);

/** Litres needed to bring a zone from its current moisture up to a target. */
export function litresToReach(zone: IrrigationZone, target = zone.targetMoisture) {
  return (Math.max(0, target - zone.soilMoisture) / 30) * zone.area * LITRES_PER_M2_PER_30PCT;
}
export function suggestedDuration(st: IrrigationState, zone: IrrigationZone): number {
  const factor = st.settings.preference === "water_saving" ? 0.9 : st.settings.preference === "max_yield" ? 1.1 : 1;
  const min = Math.ceil((litresToReach(zone) / st.pump.flowRate) * factor);
  return clamp(min, 3, effectiveMaxDuration(st, zone));
}

export interface StartParams {
  zoneId: string;
  plannedMin: number;
  targetLiters?: number | null;
  mode: IrrigationMode;
  stopAtTarget?: boolean;
  scheduleId?: string;
}

/** Shared safety gate for every irrigation start (manual, automatic, scheduled). */
export function checkStart(st: IrrigationState, p: StartParams): { errors: string[]; warnings: string[] } {
  const errors: string[] = [];
  const warnings: string[] = [];
  const zone = st.zones.find((z) => z.id === p.zoneId);
  if (!zone) return { errors: ["Zone not found."], warnings };
  const sensor = zoneSensor(st, zone);
  const automatic = p.mode !== "manual";

  if (st.pump.status === "fault") errors.push("Pump reports a fault. Resolve it before irrigating.");
  const running = runningOperation(st);
  if (running) {
    const rz = st.zones.find((z) => z.id === running.zoneId);
    errors.push(`The pump is already serving ${rz?.name ?? "another zone"}. A single-pump system can irrigate one zone at a time.`);
  }
  if (st.tank.percentage <= CRITICAL_TANK_PCT) errors.push(`Water tank is critically low (${round1(st.tank.percentage)}%). Irrigation is blocked.`);
  else if (automatic && st.tank.percentage < st.settings.automation.minTankLevel)
    errors.push(`Tank level (${round1(st.tank.percentage)}%) is below the configured minimum (${st.settings.automation.minTankLevel}%).`);
  if (zone.valveStatus === "fault") errors.push(`Valve ${zone.valveId} of ${zone.name} reports a fault.`);
  if (!Number.isFinite(p.plannedMin) || p.plannedMin < 1) errors.push("Duration must be at least 1 minute.");
  const maxD = effectiveMaxDuration(st, zone);
  if (p.plannedMin > maxD) errors.push(`Duration exceeds the maximum allowed for ${zone.name} (${maxD} min).`);
  if (p.targetLiters != null && p.targetLiters <= 0) errors.push("Target water quantity must be greater than 0.");

  if (!sensorUsable(sensor)) {
    if (automatic) errors.push(`Soil sensor ${zone.sensorId} is offline — automatic irrigation needs a working sensor.`);
    else warnings.push(`Soil sensor ${zone.sensorId} is offline. Moisture cannot be monitored; the operation will only stop on duration or quantity.`);
  } else if (zone.soilMoisture >= zone.maxMoisture) {
    if (automatic) errors.push(`Soil moisture (${round1(zone.soilMoisture)}%) is already above the maximum (${zone.maxMoisture}%).`);
    else warnings.push(`Soil moisture (${round1(zone.soilMoisture)}%) is above the maximum (${zone.maxMoisture}%). Irrigation may waterlog the crop.`);
  } else if (zone.soilMoisture >= zone.targetMoisture) {
    warnings.push(`Soil moisture (${round1(zone.soilMoisture)}%) already meets the target (${zone.targetMoisture}%). The operation will stop immediately if “stop at target” is on.`);
  }
  const needed = p.targetLiters ?? p.plannedMin * st.pump.flowRate;
  if (st.tank.currentLevel < needed) warnings.push(`Tank holds ${Math.round(st.tank.currentLevel)} L but this operation may need ~${Math.round(needed)} L.`);
  if (st.weather.rainProbability >= st.settings.automation.rainThreshold && p.mode === "manual")
    warnings.push(`Rain probability is ${st.weather.rainProbability}% (${st.weather.isSample ? "sample data" : "forecast"}). Consider postponing.`);
  return { errors, warnings };
}

/** Mutates `s`. Caller must have run `checkStart`. */
export function beginOperation(s: IrrigationState, p: StartParams, now: number): IrrigationOperation {
  const zone = s.zones.find((z) => z.id === p.zoneId)!;
  const op: IrrigationOperation = {
    id: `OP-${pad(++s.counters.op, 4)}`,
    zoneId: zone.id,
    scheduleId: p.scheduleId,
    startTime: new Date(now).toISOString(),
    endTime: null,
    duration: 0,
    plannedDuration: p.plannedMin,
    targetLiters: p.targetLiters ?? null,
    stopAtTarget: p.stopAtTarget ?? true,
    waterQuantity: 0,
    baselineLiters: 0,
    mode: p.mode,
    status: "running",
    moistureBefore: round1(zone.soilMoisture),
    moistureAfter: null,
    pumpStatus: "on",
  };
  s.operations.unshift(op);
  zone.irrigationStatus = "irrigating";
  zone.valveStatus = "open";
  s.pump.status = "on";
  s.pump.activeOperationId = op.id;
  s.pump.operatingDuration = 0;
  const label = p.mode === "automatic" ? "Automatic irrigation started" : p.mode === "scheduled" ? "Scheduled irrigation started" : "Irrigation started";
  pushEvent(s, p.mode === "automatic" ? "auto_activated" : "irrigation_started", `${label} — ${zone.name} (simulated)`, now, zone.id);
  return op;
}

export function endOperation(s: IrrigationState, op: IrrigationOperation, status: OperationStatus, reason: StopReason, now: number) {
  const zone = s.zones.find((z) => z.id === op.zoneId);
  op.status = status;
  op.stopReason = reason;
  op.endTime = new Date(Date.parse(op.startTime) + op.duration * 60000).toISOString();
  op.waterQuantity = Math.round(op.waterQuantity);
  op.duration = round1(op.duration);
  op.baselineLiters = op.mode === "manual" ? op.waterQuantity : Math.round(op.waterQuantity * TIMER_BASELINE_FACTOR);
  op.pumpStatus = "off";
  if (zone) {
    op.moistureAfter = round1(zone.soilMoisture);
    zone.irrigationStatus = "idle";
    zone.valveStatus = zone.valveStatus === "fault" ? "fault" : "closed";
    zone.lastIrrigation = op.startTime;
  }
  if (s.pump.activeOperationId === op.id) {
    s.pump.activeOperationId = null;
    s.pump.status = s.pump.status === "fault" ? "fault" : "off";
    s.pump.operatingDuration = 0;
  }
  clearAlert(s, `long_op:${op.id}`);
  const name = zone?.name ?? op.zoneId;
  const why = STOP_REASON_LABEL[reason];
  if (status === "completed") {
    pushEvent(s, "irrigation_completed", `Irrigation completed — ${name}: ${op.waterQuantity} L in ${op.duration} min`, now, op.zoneId);
    pushNotification(s, { title: "Irrigation completed", message: `${name}: ${op.waterQuantity} L delivered in ${op.duration} min. ${why}.`, severity: "info", zoneId: op.zoneId }, now, "irrigationCompleted");
    checkSavingGoal(s, now);
  } else {
    pushEvent(s, reason === "tank_empty" ? "low_water" : "pump_stopped", `Pump stopped — ${name}. ${why}.`, now, op.zoneId);
    if (reason !== "manual_stop" && reason !== "mode_changed")
      pushNotification(s, { title: "Irrigation stopped automatically", message: `${name}: ${why}. ${op.waterQuantity} L delivered.`, severity: reason === "tank_empty" ? "critical" : "warning", zoneId: op.zoneId }, now);
  }
}

function checkSavingGoal(s: IrrigationState, now: number) {
  const since = now - 7 * 86400000;
  let used = 0;
  let base = 0;
  for (const o of s.operations) {
    if (o.status === "running" || Date.parse(o.startTime) < since) continue;
    used += o.waterQuantity;
    base += o.baselineLiters;
  }
  const savedPct = base > 0 ? ((base - used) / base) * 100 : 0;
  const key = `saving_goal:${ymd(new Date(now - ((new Date(now).getDay() + 6) % 7) * 86400000))}`;
  if (savedPct >= s.settings.weeklySavingGoalPct && !s.activeAlerts.includes(key)) {
    s.activeAlerts = s.activeAlerts.filter((k) => !k.startsWith("saving_goal:"));
    raiseAlert(s, key, { title: "Water-saving goal achieved", message: `You saved about ${Math.round(savedPct)}% water this week (goal ${s.settings.weeklySavingGoalPct}%).`, severity: "info" }, now, "savingGoal");
  }
}

export function evaluateAuto(st: IrrigationState, zone: IrrigationZone, now: number): AutoDecision {
  const at = new Date(now).toISOString();
  const d = (allowed: boolean, code: string, reason: string): AutoDecision => ({ allowed, code, reason, at });
  const sensor = zoneSensor(st, zone);
  const auto = st.settings.automation;
  if (!auto.enabled) return d(false, "disabled", "Automation is switched off in settings.");
  if (st.pump.mode !== "automatic") return d(false, "manual_mode", "Pump is in manual mode.");
  if (!zone.autoEnabled) return d(false, "zone_disabled", "Automatic irrigation is disabled for this zone.");
  if (!sensorUsable(sensor)) return d(false, "sensor", `Soil sensor ${zone.sensorId} is offline — moisture cannot be monitored.`);
  if (zone.valveStatus === "fault") return d(false, "valve", `Valve ${zone.valveId} reports a fault.`);
  if (zone.soilMoisture >= zone.minMoisture)
    return d(false, "ok", `Soil moisture ${round1(zone.soilMoisture)}% is above the minimum ${zone.minMoisture}% — irrigation not needed.`);
  if (st.pump.status === "fault") return d(false, "pump", "Pump reports a fault.");
  const minTank = Math.max(auto.minTankLevel, CRITICAL_TANK_PCT + 1);
  if (st.tank.percentage < minTank) return d(false, "tank", `Tank level ${round1(st.tank.percentage)}% is below the minimum ${auto.minTankLevel}%.`);
  const rain = rainPostponement(st.weather, st.settings);
  if (rain.postpone) return d(false, "rain", `${rain.reason}${st.weather.isSample ? " (sample weather)" : ""}.`);
  if (runningOperation(st)) return d(false, "busy", "Waiting — the pump is serving another zone.");
  return d(true, "start", `Soil moisture ${round1(zone.soilMoisture)}% < minimum ${zone.minMoisture}%, tank ${Math.round(st.tank.percentage)}%, sensor online, no rain postponement.`);
}

const nowKey = (now: number) => {
  const d = new Date(now);
  return `${ymd(d)}T${pad(d.getHours())}:${pad(d.getMinutes())}`;
};

/** Advance the simulation by `dtSec` real seconds. */
export function tick(prev: IrrigationState, dtSec: number, now: number): IrrigationState {
  const s = structuredClone(prev);
  s.tickCount += 1;
  const simMin = dtSec * SIM_MINUTES_PER_SECOND;
  const iso = new Date(now).toISOString();
  const w = s.weather;

  // 1 — soil drying
  const dryFactor = Math.max(0.4, 1 + (w.temperature - 22) / 30) * (w.rainProbability >= 70 ? 0.5 : 1);
  for (const z of s.zones) {
    if (z.irrigationStatus === "irrigating" || !sensorUsable(zoneSensor(s, z))) continue;
    z.soilMoisture = Math.max(8, z.soilMoisture - BASE_DRYING_RATE * dryFactor * simMin * (z.cropType === "Olive" ? 0.5 : 1));
  }

  // 2 — tank supply (simulated)
  if (s.settings.system.simulateRefill && s.tank.inflowRate > 0)
    s.tank.currentLevel = Math.min(s.tank.capacity, s.tank.currentLevel + s.tank.inflowRate * simMin);

  // 3 — running operation
  const op = runningOperation(s);
  if (op) {
    const zone = s.zones.find((z) => z.id === op.zoneId);
    if (!zone) {
      endOperation(s, op, "stopped", "zone_deleted", now);
    } else if (s.pump.status === "fault") {
      endOperation(s, op, "failed", "manual_stop", now);
    } else {
      const liters = Math.min(s.pump.flowRate * simMin, s.tank.currentLevel);
      s.tank.currentLevel -= liters;
      op.waterQuantity += liters;
      op.duration += simMin;
      s.pump.operatingDuration += simMin * 60;
      s.pump.totalDelivered += liters;
      s.tank.percentage = (s.tank.currentLevel / s.tank.capacity) * 100;
      const sensorOk = sensorUsable(zoneSensor(s, zone));
      if (sensorOk) zone.soilMoisture = Math.min(100, zone.soilMoisture + (liters / zone.area) * 30);
      const maxD = effectiveMaxDuration(s, zone);

      if (s.tank.percentage <= CRITICAL_TANK_PCT) endOperation(s, op, "stopped", "tank_empty", now);
      else if (!sensorOk && op.mode !== "manual") endOperation(s, op, "stopped", "sensor_offline", now);
      else if (sensorOk && zone.soilMoisture >= zone.maxMoisture) endOperation(s, op, "stopped", "max_moisture", now);
      else if (sensorOk && op.stopAtTarget && zone.soilMoisture >= zone.targetMoisture) endOperation(s, op, "completed", "target_moisture", now);
      else if (op.targetLiters != null && op.waterQuantity >= op.targetLiters) endOperation(s, op, "completed", "quantity_reached", now);
      else if (op.duration >= op.plannedDuration) endOperation(s, op, "completed", "duration_reached", now);
      else if (op.duration >= maxD) endOperation(s, op, "stopped", "max_duration", now);
      else if (op.duration >= maxD * 0.85)
        raiseAlert(s, `long_op:${op.id}`, { title: "Irrigation taking longer than expected", message: `${zone.name} has been irrigating for ${Math.round(op.duration)} min (limit ${maxD} min).`, severity: "warning", zoneId: zone.id }, now, "longOperation");
    }
  }
  s.tank.percentage = clamp((s.tank.currentLevel / s.tank.capacity) * 100, 0, 100);
  if (s.pump.status !== "fault") s.pump.status = runningOperation(s) ? "on" : "off";

  // 4 — schedules
  const key = nowKey(now);
  const today = ymd(new Date(now));
  for (const sch of s.schedules) {
    if (!sch.enabled || !occursOn(sch, today) || sch.skipDates.includes(today)) continue;
    const startKey = `${today}T${sch.startTime}`;
    const lateLimit = `${today}T${pad(Math.floor((toMinutes(sch.startTime) + 2) / 60) % 24)}:${pad((toMinutes(sch.startTime) + 2) % 60)}`;
    if (key < startKey || key > lateLimit || sch.lastTriggered === startKey) continue;
    sch.lastTriggered = startKey;
    const zone = s.zones.find((z) => z.id === sch.zoneId);
    if (!zone) continue;
    if (sch.execution === "manual") {
      pushNotification(s, { title: "Scheduled irrigation is due", message: `“${sch.name}” (${zone.name}) is due now. Start it from Irrigation Control.`, severity: "info", zoneId: zone.id }, now, "schedule");
      continue;
    }
    const check = checkStart(s, { zoneId: zone.id, plannedMin: sch.duration, mode: "scheduled" });
    if (check.errors.length) {
      pushNotification(s, { title: "Scheduled irrigation skipped", message: `“${sch.name}”: ${check.errors[0]}`, severity: "warning", zoneId: zone.id }, now, "schedule");
    } else {
      beginOperation(s, { zoneId: zone.id, plannedMin: sch.duration, mode: "scheduled", scheduleId: sch.id, stopAtTarget: true }, now);
    }
  }

  // 5 — automatic decisions
  let best: { zone: IrrigationZone; deficit: number } | null = null;
  for (const z of s.zones) {
    const dec = evaluateAuto(s, z, now);
    s.autoDecisions[z.id] = dec;
    const prefix = `blocked:${z.id}:`;
    const alertKey = `${prefix}${dec.code}`;
    s.activeAlerts = s.activeAlerts.filter((k) => !k.startsWith(prefix) || k === alertKey);
    if (z.irrigationStatus !== "irrigating") z.irrigationStatus = !dec.allowed && ["tank", "rain", "sensor", "valve", "pump"].includes(dec.code) && z.soilMoisture < z.minMoisture ? "blocked" : "idle";
    if (z.soilMoisture < z.minMoisture && ["tank", "rain"].includes(dec.code))
      raiseAlert(s, alertKey, { title: "Automatic irrigation postponed", message: `${z.name}: ${dec.reason}`, severity: "warning", zoneId: z.id }, now, dec.code === "tank" ? "tankLow" : "soilDry");
    if (dec.allowed) {
      const deficit = (z.minMoisture - z.soilMoisture) / z.minMoisture;
      if (!best || deficit > best.deficit) best = { zone: z, deficit };
    }
  }
  if (best && !runningOperation(s)) {
    const planned = suggestedDuration(s, best.zone);
    const check = checkStart(s, { zoneId: best.zone.id, plannedMin: planned, mode: "automatic" });
    if (!check.errors.length) {
      beginOperation(s, { zoneId: best.zone.id, plannedMin: planned, mode: "automatic", stopAtTarget: true }, now);
      pushNotification(s, { title: "Automatic irrigation activated", message: `${best.zone.name}: moisture ${round1(best.zone.soilMoisture)}% is below ${best.zone.minMoisture}%. Planned ${planned} min (simulated).`, severity: "info", zoneId: best.zone.id }, now, "autoActivated");
      s.pump.status = "on";
      best.zone.irrigationStatus = "irrigating";
    }
  }

  // 6 — sensors mirror the simulated world
  for (const sn of s.sensors) {
    if (sn.status === "offline") continue;
    sn.lastUpdate = iso;
    const wobble = Math.sin(s.tickCount / 7 + sn.id.length) * 0.4;
    if (sn.type === "soil_moisture") sn.value = round1(s.zones.find((z) => z.id === sn.zoneId)?.soilMoisture ?? sn.value);
    else if (sn.type === "water_level") sn.value = round1(s.tank.percentage);
    else if (sn.type === "flow") sn.value = s.pump.status === "on" ? round1(s.pump.flowRate + wobble) : 0;
    else if (sn.type === "temperature") sn.value = round1(w.temperature + wobble);
    else if (sn.type === "humidity") sn.value = round1(w.humidity + wobble);
  }

  // 7 — alerts
  const tank = s.tank;
  if (tank.percentage <= CRITICAL_TANK_PCT) {
    raiseAlert(s, "tank_empty", { title: "Water tank empty", message: `Tank is at ${round1(tank.percentage)}%. All irrigation is blocked until it is refilled.`, severity: "critical" }, now);
  } else if (tank.percentage > CRITICAL_TANK_PCT + 3) clearAlert(s, "tank_empty");
  if (tank.percentage < s.settings.automation.minTankLevel && tank.percentage > CRITICAL_TANK_PCT) {
    raiseAlert(s, "tank_low", { title: "Low water level", message: `Tank is at ${Math.round(tank.percentage)}% (minimum ${s.settings.automation.minTankLevel}%).`, severity: "warning" }, now, "tankLow");
    if (!s.events.some((e) => e.type === "low_water" && now - Date.parse(e.createdAt) < 600000)) pushEvent(s, "low_water", `Low water level detected (${Math.round(tank.percentage)}%)`, now);
  } else if (tank.percentage >= s.settings.automation.minTankLevel + 3) clearAlert(s, "tank_low");
  for (const z of s.zones) {
    const ok = sensorUsable(zoneSensor(s, z));
    if (ok && z.soilMoisture < z.minMoisture - 3) raiseAlert(s, `zone_dry:${z.id}`, { title: "Soil moisture too low", message: `${z.name} (${z.cropType}) is at ${round1(z.soilMoisture)}% — minimum is ${z.minMoisture}%.`, severity: "warning", zoneId: z.id }, now, "soilDry");
    else if (z.soilMoisture >= z.minMoisture) clearAlert(s, `zone_dry:${z.id}`);
    if (ok && z.soilMoisture > z.maxMoisture) raiseAlert(s, `zone_wet:${z.id}`, { title: "Soil moisture too high", message: `${z.name} is at ${round1(z.soilMoisture)}% — maximum is ${z.maxMoisture}%.`, severity: "warning", zoneId: z.id }, now, "soilWet");
    else if (z.soilMoisture <= z.maxMoisture - 2) clearAlert(s, `zone_wet:${z.id}`);
  }
  for (const sn of s.sensors) {
    const k = `sensor_offline:${sn.id}`;
    if (sn.status === "offline") {
      const critical = sn.type === "water_level" || sn.type === "flow";
      raiseAlert(s, k, { title: critical ? "Critical sensor failure" : "Sensor disconnected", message: `${sn.name} (${sn.id}) is not reporting.${critical ? " Safety checks that depend on it are degraded." : ""}`, severity: critical ? "critical" : "warning", zoneId: sn.zoneId }, now, critical ? undefined : "sensorOffline");
    } else clearAlert(s, k);
  }
  return s;
}
