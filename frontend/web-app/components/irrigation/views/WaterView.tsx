"use client";

import { useMemo, useState } from "react";
import { Badge, Button, Card, CardHeader, PageHeader, Segmented, useConfirm } from "../ui";
import { BarChart, HBars, Legend } from "../charts";
import { IrrigationChart } from "../IrrigationChart";
import { WaterTankIndicator } from "../WaterTankIndicator";
import { SimulationBanner } from "../SimulationBanner";
import { useIrrigation } from "@/lib/irrigation/store";
import { groupBy, opsBetween, tankCapacityInfo, todayStats, totals } from "@/lib/irrigation/waterService";
import { addDays, ymd } from "@/lib/irrigation/utils";

export function WaterView() {
  const { state, actions, now, fmt } = useIrrigation();
  const [days, setDays] = useState<"7" | "30" | "90">("30");
  const [by, setBy] = useState<"zone" | "crop">("zone");
  const { confirm, dialog } = useConfirm();
  const to = ymd(new Date(now));
  const from = ymd(addDays(new Date(now), -(Number(days) - 1)));
  const ops = useMemo(() => opsBetween(state, from, to), [state, from, to]);
  const tot = totals(ops);
  const prevOps = useMemo(() => opsBetween(state, ymd(addDays(new Date(now), -2 * Number(days) + 1)), ymd(addDays(new Date(now), -Number(days)))), [state, now, days]);
  const prev = totals(prevOps);
  const change = prev.used > 0 ? ((tot.used - prev.used) / prev.used) * 100 : 0;
  const t = todayStats(state, now);
  const cap = tankCapacityInfo(state, now);
  const grouped = groupBy(state, from, to, by);
  const week = totals(opsBetween(state, ymd(addDays(new Date(now), -6)), to));
  const month = totals(opsBetween(state, ymd(addDays(new Date(now), -29)), to));
  const k = state.settings.volumeUnit === "gal" ? 1 / 3.78541 : 1;
  const low = state.tank.percentage < state.settings.automation.minTankLevel;

  return (
    <>
      <PageHeader title="Water management" subtitle="Tank monitoring, consumption and efficiency" actions={<Segmented label="Analysis period" value={days} onChange={setDays} options={[{ value: "7", label: "7 days" }, { value: "30", label: "30 days" }, { value: "90", label: "90 days" }]} />} />
      <SimulationBanner />
      <div className="irr-grid2 irr-grid2-water">
        <Card>
          <CardHeader title="Water tank" subtitle={state.tank.id} icon="tank" />
          <div className="irr-tankBig">
            <WaterTankIndicator percentage={state.tank.percentage} minPct={state.settings.automation.minTankLevel} height={210} />
            <dl className="irr-kv">
              <div><dt>Current level</dt><dd>{state.tank.percentage.toFixed(1)}% <Badge tone={state.tank.percentage <= 5 ? "red" : low ? "orange" : "green"}>{state.tank.percentage <= 5 ? "Critical" : low ? "Low" : "OK"}</Badge></dd></div>
              <div><dt>Available water</dt><dd>{fmt.vol(cap.available)}</dd></div>
              <div><dt>Maximum capacity</dt><dd>{fmt.vol(state.tank.capacity)}</dd></div>
              <div><dt>Remaining capacity</dt><dd>≈ {cap.opsRemaining} operations · {cap.pumpMinutes} pump-min</dd></div>
              <div><dt>Avg per operation</dt><dd>{fmt.vol(cap.avgPerOp)}</dd></div>
              <div><dt>Simulated supply</dt><dd>{state.settings.system.simulateRefill ? `${state.tank.inflowRate} ${state.settings.volumeUnit === "L" ? "L" : "gal"}/min` : "Off"}</dd></div>
            </dl>
          </div>
          <div className="irr-btnRow">
            <Button variant="water" icon="refresh" onClick={() => confirm({ title: "Refill the tank (simulation)?", message: "This sets the simulated tank to 100%. It does not control any real valve or pump.", confirmLabel: "Refill to 100%", onConfirm: () => actions.refillTank("full") })}>Simulate full refill</Button>
            <Button variant="secondary" onClick={() => actions.refillTank("half")}>Add 50%</Button>
          </div>
        </Card>
        <div className="irr-stack">
          <div className="irr-miniStats">
            <Card><span className="irr-sub">Today</span><b>{fmt.vol(t.today.used)}</b></Card>
            <Card><span className="irr-sub">Last 7 days</span><b>{fmt.vol(week.used)}</b></Card>
            <Card><span className="irr-sub">Last 30 days</span><b>{fmt.vol(month.used)}</b></Card>
            <Card><span className="irr-sub">Selected period</span><b>{fmt.vol(tot.used)}</b><small className={change <= 0 ? "irr-good" : "irr-bad"}>{prev.used > 0 ? `${change >= 0 ? "▲" : "▼"} ${Math.abs(change).toFixed(0)}% vs previous` : "—"}</small></Card>
          </div>
          <Card>
            <CardHeader title="Water efficiency" subtitle="Estimated vs timer-based irrigation" icon="leaf" />
            <dl className="irr-kv">
              <div><dt>Water saved</dt><dd><b className="irr-good">{fmt.vol(tot.saved)}</b> ({tot.savedPct.toFixed(0)}%)</dd></div>
              <div><dt>Consumption reduction</dt><dd>{tot.savedPct.toFixed(1)}%</dd></div>
              <div><dt>Average per operation</dt><dd>{fmt.vol(tot.avgPerOp)}</dd></div>
              <div><dt>Operations</dt><dd>{tot.count}</dd></div>
              <div><dt>Weekly saving goal</dt><dd>{state.settings.weeklySavingGoalPct}% — {week.savedPct >= state.settings.weeklySavingGoalPct ? "achieved" : `${week.savedPct.toFixed(0)}% so far`}</dd></div>
            </dl>
          </Card>
        </div>
      </div>
      <IrrigationChart title="Consumption over time" defaultGranularity="day" defaultRange="30" />
      <div className="irr-grid2">
        <Card>
          <CardHeader title={`Consumption per ${by}`} icon="chart" action={<Segmented label="Group by" value={by} onChange={setBy} options={[{ value: "zone", label: "Zone" }, { value: "crop", label: "Crop" }]} />} />
          <HBars rows={grouped.map((g) => ({ name: g.name, value: Math.round(g.liters * k), sub: `${g.ops} ops · ${(g.liters / Math.max(1, g.area)).toFixed(1)} L/m²` }))} format={(v) => `${v.toLocaleString("en-US")} ${state.settings.volumeUnit}`} />
        </Card>
        <Card>
          <CardHeader title="Zone comparison" subtitle="Used vs saved" icon="zones" />
          {(() => {
            const g = groupBy(state, from, to, "zone");
            const s = [{ name: "Used", color: "#1E88E5", values: g.map((x) => Math.round(x.liters * k)) }, { name: "Saved", color: "#4CAF50", values: g.map((x) => Math.round(x.saved * k)) }];
            return <><BarChart labels={g.map((x) => x.name.split(" — ")[0])} series={s} format={(v) => `${v.toLocaleString("en-US")} ${state.settings.volumeUnit}`} ariaLabel="Zone comparison chart" /><Legend series={s} /></>;
          })()}
        </Card>
      </div>
      {dialog}
    </>
  );
}
