import type { IrrigationState, Priority, Recommendation } from "@/types/irrigation";
import { sensorUsable, suggestedDuration, zoneSensor } from "./engine";
import { upcoming } from "./scheduleService";
import { opsBetween, totals } from "./waterService";
import { addDays, round1, ymd } from "./utils";

const ORDER: Record<Priority, number> = { high: 0, medium: 1, low: 2 };
const CONTROL = "/dashboard/irrigation/control";

/** Rule-based recommendations derived from the current state (no external AI). */
export function buildRecommendations(st: IrrigationState, now = Date.now()): Recommendation[] {
  const out: Recommendation[] = [];
  const createdAt = new Date(now).toISOString();
  const add = (r: Omit<Recommendation, "createdAt">) => out.push({ ...r, createdAt });
  const rainRisk = st.settings.automation.rainRuleEnabled && st.weather.rainProbability >= st.settings.automation.rainThreshold;
  const sample = st.weather.isSample ? " (sample weather data)" : "";

  for (const z of st.zones) {
    const sensor = zoneSensor(st, z);
    if (!sensorUsable(sensor)) {
      add({ id: `sensor:${z.id}`, title: `Sensor offline in ${z.name}`, explanation: `Sensor ${z.sensorId} is not reporting. The last known moisture (${round1(z.soilMoisture)}%) may be outdated and automatic irrigation is paused for this zone.`, zoneId: z.id, priority: "high", suggestedAction: "Check the sensor power and connection.", actionHref: "/dashboard/irrigation/settings" });
    } else if (z.soilMoisture < z.minMoisture) {
      if (rainRisk) add({ id: `postpone:${z.id}`, title: `Consider postponing irrigation in ${z.name}`, explanation: `Moisture is ${round1(z.soilMoisture)}% (minimum ${z.minMoisture}%) but rain probability is ${st.weather.rainProbability}%${sample}. Waiting may save water.`, zoneId: z.id, priority: "medium", suggestedAction: "Wait for the rain, then re-check moisture.", actionHref: "/dashboard/irrigation/settings" });
      else add({ id: `dry:${z.id}`, title: `Soil moisture is below the recommended level in ${z.name}`, explanation: `${z.cropType} needs at least ${z.minMoisture}% but the zone is at ${round1(z.soilMoisture)}%.`, zoneId: z.id, priority: "high", suggestedAction: `Irrigate for about ${suggestedDuration(st, z)} min to reach ${z.targetMoisture}%.`, actionHref: CONTROL });
    } else if (z.soilMoisture >= z.targetMoisture && out.filter((r) => r.id.startsWith("noneed:")).length < 3) {
      add({ id: `noneed:${z.id}`, title: `Irrigation is not necessary in ${z.name}`, explanation: `Soil moisture (${round1(z.soilMoisture)}%) already meets the ${z.targetMoisture}% target for ${z.cropType}.`, zoneId: z.id, priority: "low", suggestedAction: "Keep irrigation off for now.", actionHref: CONTROL });
    }
  }

  const next = upcoming(st, 1, now)[0];
  if (next) {
    const need = next.schedule.duration * st.pump.flowRate;
    if (st.tank.currentLevel < need * 1.1) add({ id: "tank-next", title: "Water tank level is insufficient for the next scheduled operation", explanation: `“${next.schedule.name}” needs about ${Math.round(need)} L, but the tank holds ${Math.round(st.tank.currentLevel)} L.`, zoneId: next.schedule.zoneId, priority: "high", suggestedAction: "Refill the tank before the operation.", actionHref: "/dashboard/irrigation/water" });
  }

  if (rainRisk) add({ id: "rain", title: "Consider postponing irrigation because rain is forecast", explanation: `Rain probability is ${st.weather.rainProbability}% (${st.weather.condition})${sample}. Automatic irrigation is postponed while this stays above ${st.settings.automation.rainThreshold}%.`, priority: "medium", suggestedAction: "Review the rain rule in Settings.", actionHref: "/dashboard/irrigation/settings" });

  // consumption per m² in the last 7 days vs. fleet average
  const from = ymd(addDays(new Date(now), -6));
  const to = ymd(new Date(now));
  const per = st.zones.map((z) => {
    const l = opsBetween(st, from, to).filter((o) => o.zoneId === z.id).reduce((a, o) => a + o.waterQuantity, 0);
    return { z, perM2: l / z.area };
  });
  const avg = per.reduce((a, p) => a + p.perM2, 0) / Math.max(1, per.length);
  for (const p of per) if (avg > 0 && p.perM2 > avg * 1.4) add({ id: `usage:${p.z.id}`, title: `${p.z.name} has consumed more water than usual`, explanation: `${round1(p.perM2)} L/m² in the last 7 days vs. ${round1(avg)} L/m² average across zones.`, zoneId: p.z.id, priority: "medium", suggestedAction: "Check for leaks and review duration settings.", actionHref: "/dashboard/irrigation/water" });

  // overshoot → shorten duration
  const cut = ymd(addDays(new Date(now), -14));
  for (const z of st.zones) {
    const over = st.operations.filter((o) => o.zoneId === z.id && o.status === "completed" && ymd(new Date(o.startTime)) >= cut && (o.moistureAfter ?? 0) > z.targetMoisture + 4);
    if (over.length >= 3) add({ id: `duration:${z.id}`, title: `Adjust irrigation duration in ${z.name} to avoid water waste`, explanation: `${over.length} recent operations ended above the ${z.targetMoisture}% target.`, zoneId: z.id, priority: "medium", suggestedAction: "Shorten planned duration or keep “stop at target” enabled.", actionHref: "/dashboard/irrigation/planning" });
  }

  const week = totals(opsBetween(st, from, to));
  if (week.count > 0 && week.savedPct >= st.settings.weeklySavingGoalPct) add({ id: "goal", title: "You are on track with your water-saving goal", explanation: `Estimated savings of ${Math.round(week.savedPct)}% this week versus timer-based irrigation.`, priority: "low", suggestedAction: "Keep automatic mode enabled.", actionHref: "/dashboard/irrigation/water" });

  return out.filter((r) => !st.dismissedRecs.includes(r.id)).sort((a, b) => ORDER[a.priority] - ORDER[b.priority]);
}
