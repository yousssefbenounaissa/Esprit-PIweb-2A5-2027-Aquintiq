"use client";

import { useMemo, useState } from "react";
import { Card, CardHeader, EmptyState, Segmented, SimTag } from "./ui";
import { BarChart, Legend, LineChart } from "./charts";
import { useIrrigation } from "@/lib/irrigation/store";
import { series, type Granularity } from "@/lib/irrigation/waterService";
import { addDays, ymd } from "@/lib/irrigation/utils";

type Range = "7" | "30" | "90" | "custom";

export function IrrigationChart({ title = "Irrigation activity", defaultGranularity = "day", defaultRange = "7" }: { title?: string; defaultGranularity?: Granularity; defaultRange?: Range }) {
  const { state, now, fmt } = useIrrigation();
  const [g, setG] = useState<Granularity>(defaultGranularity);
  const [range, setRange] = useState<Range>(defaultRange);
  const [kind, setKind] = useState<"line" | "bar">("line");
  const today = ymd(new Date(now));
  const [from, setFrom] = useState(ymd(addDays(new Date(now), -13)));
  const [to, setTo] = useState(today);

  const bounds = range === "custom" ? { from, to } : { from: ymd(addDays(new Date(now), -(Number(range) - 1))), to: today };
  const invalid = bounds.from > bounds.to;
  const data = useMemo(() => (invalid ? [] : series(state, bounds.from, bounds.to, g)), [state, bounds.from, bounds.to, g, invalid]);
  const hasData = data.some((d) => d.liters > 0);
  const unitFactor = state.settings.volumeUnit === "gal" ? 1 / 3.78541 : 1;
  const sers = [
    { name: "Water used", color: "#1E88E5", values: data.map((d) => Math.round(d.liters * unitFactor)) },
    { name: "Water saved", color: "#4CAF50", values: data.map((d) => Math.round(d.saved * unitFactor)) },
  ];
  const f = (v: number) => `${Math.round(v).toLocaleString("en-US")} ${state.settings.volumeUnit}`;

  return (
    <Card>
      <CardHeader title={title} subtitle={`Water ${kind === "line" ? "consumption" : "volume"} per ${g}`} icon="chart" action={<SimTag />} />
      <div className="irr-filters">
        <Segmented label="Granularity" value={g} onChange={setG} options={[{ value: "day", label: "Daily" }, { value: "week", label: "Weekly" }, { value: "month", label: "Monthly" }]} />
        <Segmented label="Date range" value={range} onChange={setRange} options={[{ value: "7", label: "7 d" }, { value: "30", label: "30 d" }, { value: "90", label: "90 d" }, { value: "custom", label: "Custom" }]} />
        <Segmented label="Chart type" value={kind} onChange={setKind} options={[{ value: "line", label: "Line" }, { value: "bar", label: "Bars" }]} />
      </div>
      {range === "custom" && (
        <div className="irr-dateRow">
          <label>From <input className="irr-input" type="date" value={from} max={to} onChange={(e) => setFrom(e.target.value)} /></label>
          <label>To <input className="irr-input" type="date" value={to} min={from} max={today} onChange={(e) => setTo(e.target.value)} /></label>
        </div>
      )}
      {invalid ? (
        <EmptyState icon="alert" title="Invalid date range" text="The start date must be before the end date." />
      ) : !hasData ? (
        <EmptyState icon="chart" title="No irrigation in this period" text="Try a wider date range." />
      ) : (
        <>
          {kind === "line" ? <LineChart labels={data.map((d) => d.label)} series={sers} format={f} ariaLabel={`${title} line chart`} /> : <BarChart labels={data.map((d) => d.label)} series={sers} format={f} ariaLabel={`${title} bar chart`} />}
          <Legend series={sers} />
          <p className="irr-sub irr-chartNote">Total in range: <b>{fmt.vol(data.reduce((a, d) => a + d.liters, 0))}</b> · Simulated demo data</p>
        </>
      )}
    </Card>
  );
}
