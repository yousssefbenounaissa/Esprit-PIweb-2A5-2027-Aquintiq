/**
 * AQUINTIQ — Irrigation module data models.
 * All entities are plain JSON-serialisable objects so they can be persisted
 * (localStorage today, REST/MQTT backend later) without transformation.
 */

export type ValveStatus = "open" | "closed" | "fault";
export type ZoneIrrigationStatus = "idle" | "irrigating" | "blocked";
export type IrrigationMode = "automatic" | "manual" | "scheduled";
export type PumpMode = "automatic" | "manual";
export type PumpStatus = "on" | "off" | "fault";
export type OperationStatus = "running" | "completed" | "stopped" | "failed" | "cancelled";
export type StopReason =
  | "duration_reached"
  | "quantity_reached"
  | "target_moisture"
  | "max_duration"
  | "manual_stop"
  | "tank_empty"
  | "sensor_offline"
  | "max_moisture"
  | "mode_changed"
  | "zone_deleted";

export type SensorType = "soil_moisture" | "water_level" | "flow" | "temperature" | "humidity";
export type SensorStatus = "online" | "offline" | "warning";
export type Severity = "critical" | "warning" | "info";
export type Priority = "high" | "medium" | "low";
export type Recurrence = "once" | "daily" | "weekly" | "biweekly";
export type ScheduleExecution = "automatic" | "manual";

/** Per-crop irrigation requirements. Zones copy these as their own thresholds. */
export interface CropProfile {
  id: string;
  name: string;
  minMoisture: number;
  targetMoisture: number;
  maxMoisture: number;
  maxDurationMin: number;
  custom: boolean;
}

export interface IrrigationZone {
  id: string;
  name: string;
  cropType: string;
  /** Cultivated area in m² */
  area: number;
  soilMoisture: number;
  minMoisture: number;
  targetMoisture: number;
  maxMoisture: number;
  maxDurationMin: number;
  sensorId: string;
  valveId: string;
  valveStatus: ValveStatus;
  irrigationStatus: ZoneIrrigationStatus;
  /** ISO timestamp of the last irrigation start */
  lastIrrigation: string | null;
  autoEnabled: boolean;
}

export interface IrrigationOperation {
  id: string;
  zoneId: string;
  scheduleId?: string;
  startTime: string;
  endTime: string | null;
  /** Actual duration in minutes (running: elapsed so far) */
  duration: number;
  plannedDuration: number;
  targetLiters: number | null;
  stopAtTarget: boolean;
  /** Litres delivered (simulated) */
  waterQuantity: number;
  /** Estimated litres a fixed-timer irrigation would have used (for savings) */
  baselineLiters: number;
  mode: IrrigationMode;
  status: OperationStatus;
  stopReason?: StopReason;
  moistureBefore: number;
  moistureAfter: number | null;
  pumpStatus: PumpStatus;
}

export interface IrrigationSchedule {
  id: string;
  name: string;
  zoneId: string;
  cropType: string;
  /** "HH:mm" local time */
  startTime: string;
  duration: number;
  /** 0 = Sunday … 6 = Saturday */
  selectedDays: number[];
  recurrence: Recurrence;
  /** YYYY-MM-DD — first day / the single day for "once" */
  startDate: string;
  execution: ScheduleExecution;
  enabled: boolean;
  /** YYYY-MM-DD dates explicitly cancelled by the farmer */
  skipDates: string[];
  /** YYYY-MM-DDTHH:mm key of the last automatic trigger */
  lastTriggered?: string;
}

export interface Sensor {
  id: string;
  name: string;
  type: SensorType;
  value: number;
  unit: string;
  status: SensorStatus;
  lastUpdate: string;
  zoneId?: string;
}

export interface WaterTank {
  id: string;
  /** Litres */
  capacity: number;
  currentLevel: number;
  percentage: number;
  /** Simulated supply in litres per simulated minute (0 = disabled) */
  inflowRate: number;
}

export interface Pump {
  id: string;
  name: string;
  status: PumpStatus;
  mode: PumpMode;
  /** Litres per minute while running (nominal when idle) */
  flowRate: number;
  /** Seconds the pump has run in the current operation */
  operatingDuration: number;
  totalDelivered: number;
  activeOperationId: string | null;
}

export interface Notification {
  id: string;
  title: string;
  message: string;
  severity: Severity;
  createdAt: string;
  isRead: boolean;
  zoneId?: string;
}

export type ActivityType =
  | "irrigation_started"
  | "irrigation_completed"
  | "pump_stopped"
  | "low_water"
  | "auto_activated"
  | "mode_changed"
  | "schedule"
  | "system";

export interface ActivityEvent {
  id: string;
  type: ActivityType;
  message: string;
  createdAt: string;
  zoneId?: string;
}

export interface WeatherDay {
  date: string;
  condition: string;
  tempMax: number;
  tempMin: number;
  rainProbability: number;
  rainMm: number;
}

export interface WeatherSnapshot {
  /** Always true until a real provider is configured */
  isSample: boolean;
  source: string;
  temperature: number;
  humidity: number;
  rainProbability: number;
  condition: string;
  forecast: WeatherDay[];
}

export interface Recommendation {
  id: string;
  title: string;
  explanation: string;
  zoneId?: string;
  priority: Priority;
  suggestedAction: string;
  actionHref?: string;
  createdAt: string;
}

export interface AutoDecision {
  allowed: boolean;
  code: string;
  reason: string;
  at: string;
}

export interface NotificationPrefs {
  critical: boolean;
  tankLow: boolean;
  soilDry: boolean;
  soilWet: boolean;
  sensorOffline: boolean;
  longOperation: boolean;
  irrigationCompleted: boolean;
  autoActivated: boolean;
  schedule: boolean;
  savingGoal: boolean;
}

export interface IrrigationSettings {
  farmName: string;
  volumeUnit: "L" | "gal";
  areaUnit: "m2" | "ha";
  defaultMode: PumpMode;
  preference: "water_saving" | "balanced" | "max_yield";
  automation: {
    enabled: boolean;
    maxDurationMin: number;
    minTankLevel: number;
    rainRuleEnabled: boolean;
    rainThreshold: number;
  };
  notifications: NotificationPrefs;
  system: { deviceId: string; transport: "simulation" | "rest" | "mqtt"; simulateRefill: boolean };
  weatherScenario: "clear" | "rain";
  weeklySavingGoalPct: number;
}

export interface IrrigationState {
  version: number;
  zones: IrrigationZone[];
  cropProfiles: CropProfile[];
  sensors: Sensor[];
  tank: WaterTank;
  pump: Pump;
  operations: IrrigationOperation[];
  schedules: IrrigationSchedule[];
  notifications: Notification[];
  events: ActivityEvent[];
  settings: IrrigationSettings;
  weather: WeatherSnapshot;
  autoDecisions: Record<string, AutoDecision>;
  activeAlerts: string[];
  dismissedRecs: string[];
  counters: { op: number; zone: number; schedule: number; notif: number; event: number; crop: number };
  tickCount: number;
}

export type Result<T = undefined> =
  | { ok: true; state: IrrigationState; message?: string; warnings?: string[]; data?: T }
  | { ok: false; error: string; warnings?: string[] };
