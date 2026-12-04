"use client";

import type { ReactNode } from "react";
import { Icon, type IconName } from "./icons";
import { Badge, ProgressBar, SimTag, type Tone } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { todayStats } from "@/lib/irrigation/waterService";

function Stat({ icon, tone, label, value, sub, extra, delta }: { icon: IconName; tone: Tone; label: string; value: ReactNode; sub?: ReactNode; extra?: ReactNode; delta?: { text: string; good: boolean } }) {
  return (
    <article className="irr-card irr-stat">
      <div className="irr-statTop">
        <span className={`irr-statIcon irr-tone-${tone}`}><Icon name={icon} size={20} /></span>
        {delta && <span className={`irr-delta ${delta.good ? "irr-delta-good" : "irr-delta-bad"}`}>{delta.text}</span>}
      </div>
      <div className="irr-statValue">{value}</div>
      <div className="irr-statLabel">{label}</div>
      {sub && <div className="irr-statSub">{sub}</div>}
      {extra}
    </article>
  );
}

export function OverviewCards() {
  const { state, now, fmt } = useIrrigation();
  const t = todayStats(state, now);
  const active = state.zones.filter((z) => z.irrigationStatus === "irrigating").length;
  const readable = state.zones.filter((z) => z.sensorId && state.sensors.find((s) => s.id === z.sensorId)?.status !== "offline");
  const avg = readable.length ? readable.reduce((a, z) => a + z.soilMoisture, 0) / readable.length : 0;
  const avgTarget = state.zones.length ? state.zones.reduce((a, z) => a + z.targetMoisture, 0) / state.zones.length : 0;
  const tank = state.tank;
  const on = state.pump.status === "on";
  const dPct = Math.round(t.deltaPct);
  return (
    <div className="irr-statGrid">
      <Stat icon="droplet" tone="blue" label="Water used today" value={fmt.vol(t.today.used)} sub={`${t.today.count} operation(s) · yesterday ${fmt.vol(t.yesterday.used)}`} delta={t.comparable ? { text: `${dPct >= 0 ? "▲" : "▼"} ${Math.abs(dPct)}%`, good: dPct <= 0 } : undefined} extra={<SimTag />} />
      <Stat icon="leaf" tone="green" label="Water saved today" value={fmt.vol(t.today.saved)} sub={`${t.today.savedPct.toFixed(0)}% vs timer-based irrigation (estimate)`} delta={{ text: `${t.today.savedPct.toFixed(0)}%`, good: true }} extra={<ProgressBar value={t.today.savedPct * 3} tone="green" label="Savings" />} />
      <Stat icon="zones" tone="green" label="Active irrigation zones" value={<>{active}<small> / {state.zones.length}</small></>} sub={active ? `${state.zones.find((z) => z.irrigationStatus === "irrigating")?.name} irrigating` : "No zone irrigating"} extra={<ProgressBar value={state.zones.length ? (active / state.zones.length) * 100 : 0} tone="blue" label="Active zones" />} />
      <Stat icon="gauge" tone="green" label="Soil moisture average" value={`${avg.toFixed(0)}%`} sub={`Target average ${avgTarget.toFixed(0)}%`} delta={{ text: `${avg - avgTarget >= 0 ? "▲" : "▼"} ${Math.abs(avg - avgTarget).toFixed(0)} pts`, good: avg >= avgTarget - 8 }} extra={<ProgressBar value={avg} tone={avg < avgTarget - 10 ? "orange" : "green"} label="Average moisture" />} />
      <Stat icon="tank" tone={tank.percentage < state.settings.automation.minTankLevel ? "orange" : "blue"} label="Water tank level" value={`${tank.percentage.toFixed(0)}%`} sub={`${fmt.vol(tank.currentLevel)} of ${fmt.vol(tank.capacity)}`} delta={{ text: tank.percentage >= state.settings.automation.minTankLevel ? "Above minimum" : "Below minimum", good: tank.percentage >= state.settings.automation.minTankLevel }} extra={<ProgressBar value={tank.percentage} tone={tank.percentage <= 5 ? "red" : tank.percentage < state.settings.automation.minTankLevel ? "orange" : "blue"} label="Tank level" markers={[{ at: state.settings.automation.minTankLevel, label: "Minimum" }]} />} />
      <Stat icon="power" tone={on ? "blue" : "gray"} label="Pump status" value={<Badge tone={state.pump.status === "fault" ? "red" : on ? "blue" : "gray"}>{state.pump.status === "fault" ? "FAULT" : on ? "ON" : "OFF"}</Badge>} sub={`${state.pump.mode === "automatic" ? "Automatic" : "Manual"} mode · simulated`} extra={<ProgressBar value={on ? 100 : 0} tone="blue" label="Pump activity" />} />
    </div>
  );
}
