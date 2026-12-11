import type { IrrigationSettings, WeatherSnapshot } from "@/types/irrigation";
import { addDays, ymd } from "./utils";

/**
 * Weather integration point.
 * No external weather API is configured, so the app uses clearly-labelled SAMPLE data.
 * To go live, implement `WeatherProvider` (see RestWeatherProvider) and pass it to the store.
 */
export interface WeatherProvider {
  readonly id: string;
  getWeather(): Promise<WeatherSnapshot>;
}

const CLEAR = { temp: 27, hum: 48, rain: 15, cond: "Mostly sunny", days: [10, 15, 20, 55, 30], mm: [0, 0, 0.5, 4, 1] };
const RAIN = { temp: 19, hum: 82, rain: 78, cond: "Rain expected", days: [80, 60, 35, 20, 10], mm: [9, 5, 1, 0, 0] };
const CONDITIONS = ["Sunny", "Partly cloudy", "Cloudy", "Light rain", "Showers"];

/** Deterministic sample weather. Never presented as a live measurement. */
export function buildSampleWeather(scenario: IrrigationSettings["weatherScenario"], now = Date.now()): WeatherSnapshot {
  const s = scenario === "rain" ? RAIN : CLEAR;
  const today = new Date(now);
  return {
    isSample: true,
    source: "Sample data (no weather API configured)",
    temperature: s.temp,
    humidity: s.hum,
    rainProbability: s.rain,
    condition: s.cond,
    forecast: s.days.map((p, i) => ({
      date: ymd(addDays(today, i)),
      condition: p >= 60 ? "Rain" : p >= 40 ? CONDITIONS[3] : p >= 25 ? CONDITIONS[1] : CONDITIONS[0],
      tempMax: s.temp + 2 - i,
      tempMin: s.temp - 9 + (i % 2),
      rainProbability: p,
      rainMm: s.mm[i],
    })),
  };
}

export class SampleWeatherProvider implements WeatherProvider {
  readonly id = "sample";
  constructor(private scenario: IrrigationSettings["weatherScenario"] = "clear") {}
  async getWeather() {
    return buildSampleWeather(this.scenario);
  }
}

/** Skeleton for a future backend proxy (keeps API keys server-side). */
export class RestWeatherProvider implements WeatherProvider {
  readonly id = "rest";
  constructor(private baseUrl: string) {}
  async getWeather(): Promise<WeatherSnapshot> {
    const res = await fetch(`${this.baseUrl}/weather`, { credentials: "include" });
    if (!res.ok) throw new Error(`Weather service responded ${res.status}`);
    return { ...(await res.json()), isSample: false } as WeatherSnapshot;
  }
}

export function rainPostponement(weather: WeatherSnapshot, settings: IrrigationSettings) {
  const { rainRuleEnabled, rainThreshold } = settings.automation;
  const postpone = rainRuleEnabled && weather.rainProbability >= rainThreshold;
  return {
    postpone,
    reason: postpone
      ? `Rain probability ${weather.rainProbability}% ≥ ${rainThreshold}% threshold — irrigation postponed`
      : "",
  };
}
