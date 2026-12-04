import type { IrrigationOperation, IrrigationSchedule, IrrigationState, IrrigationZone, Sensor } from "@/types/irrigation";
import { DEFAULT_CROPS, DEFAULT_NOTIFICATION_PREFS, STATE_VERSION, TIMER_BASELINE_FACTOR } from "./constants";
import { occursOn } from "./scheduleService";
import { buildSampleWeather } from "./weatherService";
import { addDays, pad, round1, startOfDay, toMinutes, ymd } from "./utils";

/** Deterministic PRNG so demo data is stable between resets. */
function mulberry32(seed: number) {
  let a = seed;
  return () => {
    a |= 0;
    a = (a + 0x6d2b79f5) | 0;
    let t = Math.imul(a ^ (a >>> 15), 1 | a);
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t;
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296;
  };
}

const crop = (name: string) => DEFAULT_CROPS.find((c) => c.name === name)!;

function zone(n: number, name: string, cropName: string, area: number, moisture: number): IrrigationZone {
  const c = crop(cropName);
  const id = `Z-${pad(n)}`;
  return {
    id,
    name,
    cropType: cropName,
    area,
    soilMoisture: moisture,
    minMoisture: c.minMoisture,
    targetMoisture: c.targetMoisture,
    maxMoisture: c.maxMoisture,
    maxDurationMin: c.maxDurationMin,
    sensorId: `S-${pad(n)}`,
    valveId: `V-${pad(n)}`,
    valveStatus: "closed",
    irrigationStatus: "idle",
    lastIrrigation: null,
    autoEnabled: true,
  };
}

export function createSeedState(now = Date.now()): IrrigationState {
  const rnd = mulberry32(20240611);
  const zones: IrrigationZone[] = [
    zone(1, "Zone A — North Field", "Tomato", 1200, 52),
    zone(2, "Zone B — East Plot", "Potato", 1800, 67),
    zone(3, "Zone C — Greenhouse", "Lettuce", 450, 74),
    zone(4, "Zone D — Olive Grove", "Olive", 5000, 37),
    zone(5, "Zone E — Pepper Rows", "Pepper", 800, 62),
    zone(6, "Zone F — Strawberry Tunnel", "Strawberry", 600, 70),
  ];
  const nowIso = new Date(now).toISOString();
  const sensors: Sensor[] = [
    ...zones.map<Sensor>((z, i) => ({
      id: z.sensorId,
      name: `Soil moisture — ${z.name.split(" — ")[0]}`,
      type: "soil_moisture",
      value: z.soilMoisture,
      unit: "%",
      status: i === 4 ? "warning" : "online",
      lastUpdate: nowIso,
      zoneId: z.id,
    })),
    { id: "S-07", name: "Tank water level", type: "water_level", value: 72, unit: "%", status: "online", lastUpdate: nowIso },
    { id: "S-08", name: "Main flow meter", type: "flow", value: 0, unit: "L/min", status: "online", lastUpdate: nowIso },
    { id: "S-09", name: "Air temperature", type: "temperature", value: 27, unit: "°C", status: "online", lastUpdate: nowIso },
    { id: "S-10", name: "Air humidity", type: "humidity", value: 48, unit: "%", status: "online", lastUpdate: nowIso },
  ];

  const schedules: IrrigationSchedule[] = [
    { id: "SCH-001", name: "Morning tomato drip", zoneId: "Z-01", cropType: "Tomato", startTime: "06:30", duration: 20, selectedDays: [0, 1, 2, 3, 4, 5, 6], recurrence: "daily", startDate: ymd(addDays(new Date(now), -80)), execution: "automatic", enabled: true, skipDates: [] },
    { id: "SCH-002", name: "Evening lettuce misting", zoneId: "Z-03", cropType: "Lettuce", startTime: "18:00", duration: 12, selectedDays: [1, 3, 5], recurrence: "weekly", startDate: ymd(addDays(new Date(now), -80)), execution: "automatic", enabled: true, skipDates: [] },
    { id: "SCH-003", name: "Olive deep soak", zoneId: "Z-04", cropType: "Olive", startTime: "05:00", duration: 45, selectedDays: [0], recurrence: "weekly", startDate: ymd(addDays(new Date(now), -80)), execution: "automatic", enabled: true, skipDates: [] },
    { id: "SCH-004", name: "Strawberry check-in", zoneId: "Z-06", cropType: "Strawberry", startTime: "07:15", duration: 15, selectedDays: [2, 4, 6], recurrence: "weekly", startDate: ymd(addDays(new Date(now), -80)), execution: "manual", enabled: true, skipDates: [] },
  ];

  // ---- history (90 days) ----
  const operations: IrrigationOperation[] = [];
  const flow = 40;
  let opN = 0;
  const midnight = startOfDay(new Date(now));
  const mk = (z: IrrigationZone, start: Date, planned: number, mode: IrrigationOperation["mode"], scheduleId?: string) => {
    const roll = rnd();
    const status: IrrigationOperation["status"] = roll < 0.05 ? "cancelled" : roll < 0.09 ? "failed" : roll < 0.16 ? "stopped" : "completed";
    const frac = status === "completed" ? 0.9 + rnd() * 0.1 : status === "stopped" ? 0.4 + rnd() * 0.4 : status === "failed" ? 0.1 : 0;
    const duration = round1(planned * frac);
    const qty = Math.round(duration * flow * (0.93 + rnd() * 0.1));
    const before = round1(z.minMoisture - 4 + rnd() * 10);
    const manual = mode === "manual";
    operations.push({
      id: `OP-${pad(++opN, 4)}`,
      zoneId: z.id,
      scheduleId,
      startTime: start.toISOString(),
      endTime: status === "cancelled" ? null : new Date(start.getTime() + duration * 60000).toISOString(),
      duration,
      plannedDuration: planned,
      targetLiters: null,
      stopAtTarget: true,
      waterQuantity: qty,
      baselineLiters: manual ? qty : Math.round(qty * (TIMER_BASELINE_FACTOR + (rnd() - 0.5) * 0.1)),
      mode,
      status,
      stopReason: status === "completed" ? "duration_reached" : status === "stopped" ? (rnd() < 0.5 ? "manual_stop" : "target_moisture") : status === "failed" ? "tank_empty" : "manual_stop",
      moistureBefore: before,
      moistureAfter: status === "cancelled" ? null : round1(Math.min(z.maxMoisture, before + (qty / z.area) * 30)),
      pumpStatus: "off",
    });
  };
  for (let d = 89; d >= 0; d--) {
    const day = addDays(midnight, -d);
    const date = ymd(day);
    for (const sch of schedules) {
      if (sch.execution !== "automatic" || !occursOn(sch, date)) continue;
      const start = new Date(day.getTime() + toMinutes(sch.startTime) * 60000);
      if (start.getTime() + sch.duration * 60000 > now) continue;
      mk(zones.find((z) => z.id === sch.zoneId)!, start, sch.duration, "scheduled", sch.id);
    }
    const extra = rnd() < 0.55 ? 1 : rnd() < 0.3 ? 2 : 0;
    for (let k = 0; k < extra; k++) {
      const z = zones[Math.floor(rnd() * zones.length)];
      const mins = 480 + Math.floor(rnd() * 600); // 08:00–18:00 – avoids schedule slots
      const start = new Date(day.getTime() + (mins - (mins % 5)) * 60000);
      if (start.getTime() + 30 * 60000 > now) continue;
      const planned = 10 + Math.floor(rnd() * 16);
      mk(z, start, planned, rnd() < 0.7 ? "automatic" : "manual");
    }
  }
  operations.sort((a, b) => b.startTime.localeCompare(a.startTime));
  operations.forEach((o, i) => (o.id = `OP-${pad(operations.length - i, 4)}`));
  for (const z of zones) z.lastIrrigation = operations.find((o) => o.zoneId === z.id && o.status !== "cancelled")?.startTime ?? null;

  const ago = (min: number) => new Date(now - min * 60000).toISOString();
  const state: IrrigationState = {
    version: STATE_VERSION,
    zones,
    cropProfiles: DEFAULT_CROPS.map((c) => ({ ...c })),
    sensors,
    tank: { id: "TANK-01", capacity: 5000, currentLevel: 3600, percentage: 72, inflowRate: 3 },
    pump: { id: "PUMP-01", name: "Main irrigation pump", status: "off", mode: "automatic", flowRate: flow, operatingDuration: 0, totalDelivered: 0, activeOperationId: null },
    operations,
    schedules,
    notifications: [
      { id: "N-0007", title: "Water-saving goal achieved", message: "You saved about 22% water compared with timer-based irrigation this week.", severity: "info", createdAt: ago(180), isRead: false },
      { id: "N-0006", title: "Sensor reconnected", message: "Soil moisture — Zone E is reporting again (weak signal).", severity: "warning", createdAt: ago(60 * 9), isRead: false, zoneId: "Z-05" },
      { id: "N-0005", title: "Low water level", message: "Tank dropped to 28% yesterday evening and was refilled.", severity: "warning", createdAt: ago(60 * 26), isRead: true },
      { id: "N-0004", title: "Irrigation completed", message: "Zone C — Greenhouse: 470 L delivered in 12 min.", severity: "info", createdAt: ago(60 * 30), isRead: true, zoneId: "Z-03" },
      { id: "N-0003", title: "Schedule created", message: "“Olive deep soak” for Zone D at 05:00.", severity: "info", createdAt: ago(60 * 72), isRead: true, zoneId: "Z-04" },
      { id: "N-0002", title: "Water flow anomaly", message: "Flow meter reported 12% above expected for Zone B. Inspect for leaks.", severity: "critical", createdAt: ago(60 * 96), isRead: true, zoneId: "Z-02" },
      { id: "N-0001", title: "Welcome to AQUINTIQ Irrigation", message: "The module is running in simulation mode until real devices are connected.", severity: "info", createdAt: ago(60 * 120), isRead: true },
    ],
    events: [],
    settings: {
      farmName: "Green Valley Farm",
      volumeUnit: "L",
      areaUnit: "m2",
      defaultMode: "automatic",
      preference: "balanced",
      automation: { enabled: true, maxDurationMin: 60, minTankLevel: 20, rainRuleEnabled: true, rainThreshold: 60 },
      notifications: { ...DEFAULT_NOTIFICATION_PREFS },
      system: { deviceId: "AQ-ESP32-DEMO-01", transport: "simulation", simulateRefill: true },
      weatherScenario: "clear",
      weeklySavingGoalPct: 20,
    },
    weather: buildSampleWeather("clear", now),
    autoDecisions: {},
    activeAlerts: [],
    dismissedRecs: [],
    counters: { op: operations.length, zone: zones.length, schedule: schedules.length, notif: 7, event: 0, crop: 0 },
    tickCount: 0,
  };
  // activity feed from the latest operations
  const recent = operations.filter((o) => o.status !== "cancelled").slice(0, 5).reverse();
  for (const o of recent) {
    const zn = zones.find((z) => z.id === o.zoneId)!.name;
    state.events.unshift({ id: `E-${pad(++state.counters.event, 4)}`, type: "irrigation_started", message: `${o.mode === "automatic" ? "Automatic irrigation" : "Irrigation"} started — ${zn}`, createdAt: o.startTime, zoneId: o.zoneId });
    state.events.unshift({ id: `E-${pad(++state.counters.event, 4)}`, type: o.status === "completed" ? "irrigation_completed" : "pump_stopped", message: o.status === "completed" ? `Irrigation completed — ${zn}: ${o.waterQuantity} L` : `Pump stopped — ${zn}`, createdAt: o.endTime ?? o.startTime, zoneId: o.zoneId });
  }
  state.events.sort((a, b) => b.createdAt.localeCompare(a.createdAt));
  return state;
}
