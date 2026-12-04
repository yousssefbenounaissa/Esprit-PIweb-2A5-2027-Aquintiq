import type { IrrigationState } from "@/types/irrigation";
import { STOP_REASON_LABEL } from "./constants";
import { sensorUsable, suggestedDuration, zoneSensor } from "./engine";
import { fmtVolume, round1, ymd } from "./utils";
import { opsBetween, todayStats, totals } from "./waterService";
import { upcoming } from "./scheduleService";
import { addDays } from "./utils";

export interface AssistantAnswer {
  text: string;
  source: "rule-based-demo" | "ai";
}
/** Swap `RuleBasedAssistant` for an implementation that calls a real LLM through your backend. */
export interface AssistantProvider {
  readonly label: string;
  ask(question: string, state: IrrigationState): Promise<AssistantAnswer>;
}

export const SUGGESTED_QUESTIONS = [
  "When should I irrigate my tomato field?",
  "Which zone needs water?",
  "How much water did I consume today?",
  "Why did automatic irrigation stop?",
  "How can I reduce water consumption?",
];

export function answerQuestion(q: string, st: IrrigationState, now = Date.now()): string {
  const text = q.toLowerCase();
  const unit = st.settings.volumeUnit;
  const needy = st.zones.filter((z) => sensorUsable(zoneSensor(st, z)) && z.soilMoisture < z.minMoisture);

  if (/(why).*(stop|halt|end)|stop(ped)?.*(why|automatic)/.test(text)) {
    const op = st.operations.find((o) => o.status !== "running" && o.status !== "cancelled" && (o.mode !== "manual"));
    const decisions = Object.entries(st.autoDecisions).filter(([, d]) => !d.allowed && d.code !== "ok");
    if (!op) return "I can't find a recent automatic operation in the history.";
    const z = st.zones.find((x) => x.id === op.zoneId)?.name ?? op.zoneId;
    let a = `The last automatic/scheduled operation (${op.id}) in ${z} ended with status “${op.status}”: ${STOP_REASON_LABEL[op.stopReason ?? ""] ?? "no reason recorded"}. It delivered ${fmtVolume(op.waterQuantity, unit)} in ${op.duration} min.`;
    if (decisions.length) a += ` Currently blocked: ${decisions.map(([id, d]) => `${st.zones.find((x) => x.id === id)?.name ?? id} — ${d.reason}`).join(" ")}`;
    return a;
  }
  if (/(how much|consum|used|usage).*(today|water)|today.*(water|consum)/.test(text) || /water.*today/.test(text)) {
    const t = todayStats(st, now);
    const delta = t.comparable ? ` That is ${Math.abs(Math.round(t.deltaPct))}% ${t.deltaPct >= 0 ? "more" : "less"} than yesterday.` : "";
    return `Today (simulated data) the system has delivered ${fmtVolume(t.today.used, unit)} across ${t.today.count} operation(s), saving an estimated ${fmtVolume(t.today.saved, unit)} versus timer-based irrigation.${delta}`;
  }
  const crop = st.cropProfiles.map((c) => c.name).find((n) => text.includes(n.toLowerCase()));
  if (/when|time|schedule/.test(text) && (crop || /my (field|crop)/.test(text))) {
    const zs = st.zones.filter((z) => !crop || z.cropType.toLowerCase() === crop.toLowerCase());
    if (!zs.length) return `You have no zone growing ${crop}. Add one in Field & Zone Management.`;
    return zs.map((z) => {
      const nextS = upcoming({ ...st, schedules: st.schedules.filter((s) => s.zoneId === z.id) }, 1, now)[0];
      const when = z.soilMoisture < z.minMoisture ? `Irrigate now: moisture ${round1(z.soilMoisture)}% is under the ${z.minMoisture}% minimum (about ${suggestedDuration(st, z)} min).` : `No irrigation needed yet: ${round1(z.soilMoisture)}% vs minimum ${z.minMoisture}%.`;
      return `${z.name} (${z.cropType}): ${when} Best windows are early morning (05:30–07:30) or evening to limit evaporation.${nextS ? ` Next schedule: “${nextS.schedule.name}” on ${nextS.date} at ${nextS.schedule.startTime}.` : ""}`;
    }).join("\n");
  }
  if (/which|what|any/.test(text) && /(zone|field).*(water|irrigat|dry|need)|need.*water|dry/.test(text)) {
    if (!needy.length) return `No zone is below its minimum moisture right now. Closest to the limit: ${[...st.zones].sort((a, b) => a.soilMoisture - a.minMoisture - (b.soilMoisture - b.minMoisture))[0]?.name ?? "—"}.`;
    return `${needy.length} zone(s) need water: ${needy.map((z) => `${z.name} (${round1(z.soilMoisture)}% < ${z.minMoisture}%)`).join("; ")}.${st.weather.rainProbability >= st.settings.automation.rainThreshold ? ` Note: rain probability is ${st.weather.rainProbability}% (sample weather) so automatic irrigation is postponed.` : ""}`;
  }
  if (/reduce|save|saving|less water|waste/.test(text)) {
    const w = totals(opsBetween(st, ymd(addDays(new Date(now), -6)), ymd(new Date(now))));
    const tips = [
      `Keep automatic mode and “stop at target” on — estimated savings this week: ${Math.round(w.savedPct)}% (${fmtVolume(w.saved, unit)}).`,
      "Irrigate in the early morning to reduce evaporation.",
      st.settings.automation.rainRuleEnabled ? "Your rain rule is on — it skips irrigation when rain is likely." : "Enable the rain rule in Settings to skip irrigation before rain.",
      "Use the “water saving” preference in Settings to shorten automatic runs by ~10%.",
    ];
    return tips.map((t, i) => `${i + 1}. ${t}`).join("\n");
  }
  if (/tank|reservoir|water level/.test(text)) return `The tank is at ${Math.round(st.tank.percentage)}% (${fmtVolume(st.tank.currentLevel, unit)} of ${fmtVolume(st.tank.capacity, unit)}). Minimum for automatic irrigation: ${st.settings.automation.minTankLevel}%.`;
  if (/weather|rain|forecast/.test(text)) return `Weather is ${st.weather.isSample ? "SAMPLE data (no weather API connected)" : "from your weather provider"}: ${st.weather.condition}, ${st.weather.temperature}°C, humidity ${st.weather.humidity}%, rain probability ${st.weather.rainProbability}%.`;
  return `I can answer questions about your irrigation data. Try: ${SUGGESTED_QUESTIONS.map((s) => `“${s}”`).join(", ")}.`;
}

export class RuleBasedAssistant implements AssistantProvider {
  readonly label = "Rule-based demo assistant";
  async ask(question: string, state: IrrigationState): Promise<AssistantAnswer> {
    return { text: answerQuestion(question, state), source: "rule-based-demo" };
  }
}
