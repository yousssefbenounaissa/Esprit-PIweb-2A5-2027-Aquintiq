import type { CropProfile, NotificationPrefs } from "@/types/irrigation";

export const STORAGE_KEY = "aquintiq.irrigation.v1";
export const STATE_VERSION = 1;

/** 1 real second = 1 simulated minute, so a 20-minute irrigation takes ~20 s. */
export const SIM_MINUTES_PER_SECOND = 1;
/** Below this tank level the pump is never allowed to start. */
export const CRITICAL_TANK_PCT = 5;
/** Litres of water needed to raise soil moisture by 30 % over 1 m² (simulation model). */
export const LITRES_PER_M2_PER_30PCT = 1;
/** Soil moisture lost per simulated minute under mild weather. */
export const BASE_DRYING_RATE = 0.0005;
/** Assumed extra water a fixed-timer system would use (savings baseline). */
export const TIMER_BASELINE_FACTOR = 1.25;

export const DEFAULT_CROPS: CropProfile[] = [
  { id: "crop-tomato", name: "Tomato", minMoisture: 55, targetMoisture: 70, maxMoisture: 82, maxDurationMin: 40, custom: false },
  { id: "crop-potato", name: "Potato", minMoisture: 60, targetMoisture: 72, maxMoisture: 85, maxDurationMin: 45, custom: false },
  { id: "crop-lettuce", name: "Lettuce", minMoisture: 65, targetMoisture: 78, maxMoisture: 90, maxDurationMin: 25, custom: false },
  { id: "crop-olive", name: "Olive", minMoisture: 30, targetMoisture: 42, maxMoisture: 55, maxDurationMin: 60, custom: false },
  { id: "crop-pepper", name: "Pepper", minMoisture: 55, targetMoisture: 68, maxMoisture: 80, maxDurationMin: 35, custom: false },
  { id: "crop-strawberry", name: "Strawberry", minMoisture: 60, targetMoisture: 72, maxMoisture: 85, maxDurationMin: 30, custom: false },
  { id: "crop-wheat", name: "Wheat", minMoisture: 40, targetMoisture: 55, maxMoisture: 70, maxDurationMin: 50, custom: false },
];

export const DEFAULT_NOTIFICATION_PREFS: NotificationPrefs = {
  critical: true,
  tankLow: true,
  soilDry: true,
  soilWet: true,
  sensorOffline: true,
  longOperation: true,
  irrigationCompleted: true,
  autoActivated: true,
  schedule: true,
  savingGoal: true,
};

export const DAY_LABELS = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

export const STOP_REASON_LABEL: Record<string, string> = {
  duration_reached: "Planned duration reached",
  quantity_reached: "Target water quantity reached",
  target_moisture: "Target soil moisture reached",
  max_duration: "Maximum irrigation duration exceeded",
  manual_stop: "Stopped manually",
  tank_empty: "Water tank too low",
  sensor_offline: "Soil sensor went offline",
  max_moisture: "Maximum soil moisture reached",
  mode_changed: "Operating mode changed",
  zone_deleted: "Zone deleted",
};
