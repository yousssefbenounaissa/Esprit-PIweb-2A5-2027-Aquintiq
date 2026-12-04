"use client";

import { useState } from "react";
import type { IrrigationSettings, NotificationPrefs } from "@/types/irrigation";
import { Badge, Button, Card, CardHeader, PageHeader, SelectField, StatusDot, TextField, Toggle, num, useConfirm } from "../ui";
import { Icon } from "../icons";
import { SimulationBanner } from "../SimulationBanner";
import { useIrrigation } from "@/lib/irrigation/store";
import { relTime } from "@/lib/irrigation/utils";
import { formatReading } from "@/lib/irrigation/sensorService";

const NOTIF_LABELS: [keyof NotificationPrefs, string, string][] = [
  ["critical", "Critical alerts", "Tank empty, pump or sensor failure, flow anomaly"],
  ["tankLow", "Low water level", "Tank below the configured minimum"],
  ["soilDry", "Soil moisture too low", "A zone falls below its minimum"],
  ["soilWet", "Soil moisture too high", "A zone exceeds its maximum"],
  ["sensorOffline", "Sensor disconnected", "A sensor stops reporting"],
  ["longOperation", "Long irrigation", "An operation approaches its maximum duration"],
  ["irrigationCompleted", "Irrigation completed", "After each finished operation"],
  ["autoActivated", "Automatic irrigation activated", "When the system starts irrigating on its own"],
  ["schedule", "Schedules", "Created, skipped or due schedules"],
  ["savingGoal", "Water-saving goal", "When your weekly goal is reached"],
];

export function SettingsView() {
  const { state, actions, now, transport } = useIrrigation();
  const [d, setD] = useState<IrrigationSettings>(() => structuredClone(state.settings));
  const [pump, setPump] = useState({ name: state.pump.name, flow: state.pump.flowRate });
  const [err, setErr] = useState<Record<string, string>>({});
  const { confirm, dialog } = useConfirm();
  const dirty = JSON.stringify(d) !== JSON.stringify(state.settings);

  function save() {
    const e: Record<string, string> = {};
    if (!d.farmName.trim()) e.farmName = "Farm name is required.";
    const a = d.automation;
    if (!(a.maxDurationMin >= 1 && a.maxDurationMin <= 240)) e.maxDuration = "Enter 1–240 minutes.";
    if (!(a.minTankLevel >= 6 && a.minTankLevel <= 90)) e.minTank = "Enter 6–90 % (5 % is the hard safety limit).";
    if (!(a.rainThreshold >= 1 && a.rainThreshold <= 100)) e.rain = "Enter 1–100 %.";
    if (!(d.weeklySavingGoalPct >= 1 && d.weeklySavingGoalPct <= 90)) e.goal = "Enter 1–90 %.";
    if (!d.system.deviceId.trim()) e.device = "Device ID is required.";
    setErr(e);
    if (Object.keys(e).length) return;
    actions.updateSettings((s) => { Object.assign(s, structuredClone(d), { farmName: d.farmName.trim() }); });
  }
  const set = <K extends keyof IrrigationSettings>(k: K, v: IrrigationSettings[K]) => setD((p) => ({ ...p, [k]: v }));
  const setAuto = <K extends keyof IrrigationSettings["automation"]>(k: K, v: IrrigationSettings["automation"][K]) => setD((p) => ({ ...p, automation: { ...p.automation, [k]: v } }));
  const row = (label: string, hint: string, el: React.ReactNode) => <div className="irr-switchRow"><div><b>{label}</b><small className="irr-sub">{hint}</small></div>{el}</div>;

  return (
    <>
      <PageHeader title="Settings" subtitle="Irrigation configuration" actions={<Button icon="check" disabled={!dirty} onClick={save}>Save changes</Button>} />
      <SimulationBanner />
      {dirty && <p className="irr-alertBox irr-alertBox-orange"><Icon name="info" size={15} />You have unsaved changes.</p>}
      <div className="irr-grid2">
        <Card>
          <CardHeader title="General" icon="settings" />
          <div className="irr-form">
            <TextField label="Farm name" value={d.farmName} onChange={(v) => set("farmName", v)} error={err.farmName} />
            <div className="irr-formRow">
              <SelectField label="Water unit" value={d.volumeUnit} onChange={(v) => set("volumeUnit", v as "L" | "gal")} options={[{ value: "L", label: "Litres (L)" }, { value: "gal", label: "US gallons (gal)" }]} />
              <SelectField label="Area unit" value={d.areaUnit} onChange={(v) => set("areaUnit", v as "m2" | "ha")} options={[{ value: "m2", label: "Square metres (m²)" }, { value: "ha", label: "Hectares (ha)" }]} />
            </div>
            <SelectField label="Default irrigation mode" value={d.defaultMode} onChange={(v) => set("defaultMode", v as "automatic" | "manual")} options={[{ value: "automatic", label: "Automatic" }, { value: "manual", label: "Manual" }]} hint="Use the pump control on the Irrigation Control page to switch the live mode." />
            <SelectField label="Irrigation preference" value={d.preference} onChange={(v) => set("preference", v as IrrigationSettings["preference"])} options={[{ value: "water_saving", label: "Water saving (−10 % duration)" }, { value: "balanced", label: "Balanced" }, { value: "max_yield", label: "Maximum yield (+10 % duration)" }]} />
            <TextField label="Weekly water-saving goal (%)" type="number" value={d.weeklySavingGoalPct} onChange={(v) => set("weeklySavingGoalPct", num(v))} error={err.goal} />
          </div>
        </Card>
        <Card>
          <CardHeader title="Automatic irrigation" icon="zap" />
          <div className="irr-form">
            {row("Enable automation", "Allow the system to start irrigation by itself", <Toggle label="Enable automation" checked={d.automation.enabled} onChange={(v) => setAuto("enabled", v)} />)}
            <div className="irr-formRow">
              <TextField label="Max irrigation duration (min)" type="number" value={d.automation.maxDurationMin} onChange={(v) => setAuto("maxDurationMin", num(v))} error={err.maxDuration} hint="Global cap (zones may be stricter)" />
              <TextField label="Minimum tank level (%)" type="number" value={d.automation.minTankLevel} onChange={(v) => setAuto("minTankLevel", num(v))} error={err.minTank} />
            </div>
            {row("Rain rule", "Postpone automatic irrigation when rain is likely", <Toggle label="Rain rule" checked={d.automation.rainRuleEnabled} onChange={(v) => setAuto("rainRuleEnabled", v)} />)}
            <TextField label="Postpone when rain probability ≥ (%)" type="number" value={d.automation.rainThreshold} onChange={(v) => setAuto("rainThreshold", num(v))} error={err.rain} />
            <SelectField label="Weather scenario (sample data)" value={d.weatherScenario} onChange={(v) => set("weatherScenario", v as "clear" | "rain")} options={[{ value: "clear", label: "Clear weather (sample)" }, { value: "rain", label: "Rain expected (sample)" }]} hint="No weather API is connected. Use this to test the rain rule." />
            <Button variant="secondary" icon="leaf" onClick={() => confirm({ title: "Apply crop-profile thresholds?", message: "Minimum, target, maximum and duration of every zone will be reset to its crop profile values.", confirmLabel: "Apply to all zones", onConfirm: () => actions.applyProfilesToZones() })}>Apply crop thresholds to all zones</Button>
          </div>
        </Card>
        <Card>
          <CardHeader title="Notifications" icon="bell" />
          <div className="irr-form">
            {NOTIF_LABELS.map(([k, label, hint]) => <div key={k}>{row(label, hint, <Toggle label={label} checked={d.notifications[k]} onChange={(v) => setD((p) => ({ ...p, notifications: { ...p.notifications, [k]: v } }))} />)}</div>)}
          </div>
        </Card>
        <div className="irr-stack">
          <Card>
            <CardHeader title="Pump & device" icon="power" />
            <div className="irr-form">
              <TextField label="Pump name" value={pump.name} onChange={(v) => setPump({ ...pump, name: v })} />
              <TextField label="Nominal flow rate (L/min)" type="number" value={pump.flow} onChange={(v) => setPump({ ...pump, flow: num(v) })} />
              <Button variant="secondary" size="sm" icon="check" onClick={() => actions.updatePump({ name: pump.name, flowRate: pump.flow })}>Save pump</Button>
              <TextField label="Controller device ID" value={d.system.deviceId} onChange={(v) => setD((p) => ({ ...p, system: { ...p.system, deviceId: v } }))} error={err.device} hint="ESP32 / Arduino controller identifier (placeholder)" />
              <SelectField label="Communication layer" value={d.system.transport} onChange={(v) => setD((p) => ({ ...p, system: { ...p.system, transport: v as "simulation" | "rest" | "mqtt" } }))} options={[{ value: "simulation", label: "Simulation (active)" }, { value: "rest", label: "REST API (not configured)" }, { value: "mqtt", label: "MQTT (not configured)" }]} />
              <p className="irr-note"><Icon name="info" size={14} />Active transport: <b>{transport.kind}</b>. Only simulation is implemented; REST/MQTT adapters plug into <code>lib/irrigation/transport.ts</code>. API keys must live on the server, never in the browser.</p>
              {row("Simulate tank supply", "Adds water to the tank over time in the demo", <Toggle label="Simulate tank supply" checked={d.system.simulateRefill} onChange={(v) => setD((p) => ({ ...p, system: { ...p.system, simulateRefill: v } }))} />)}
            </div>
          </Card>
        </div>
      </div>
      <Card>
        <CardHeader title="Sensors" subtitle={`${state.sensors.filter((s) => s.status !== "offline").length}/${state.sensors.length} online · simulated devices`} icon="wifi" />
        <div className="irr-tableWrap">
          <table className="irr-table">
            <thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Reading</th><th>Status</th><th>Last update</th><th><span className="irr-srOnly">Test</span></th></tr></thead>
            <tbody>
              {state.sensors.map((s) => (
                <tr key={s.id}>
                  <td data-label="ID"><b>{s.id}</b></td><td data-label="Name">{s.name}</td><td data-label="Type">{s.type.replace("_", " ")}</td>
                  <td data-label="Reading">{formatReading(s)} <Badge tone="orange" icon="flask">sim</Badge></td>
                  <td data-label="Status"><span className="irr-inline"><StatusDot tone={s.status === "online" ? "green" : s.status === "warning" ? "orange" : "red"} />{s.status}</span></td>
                  <td data-label="Last update">{relTime(s.lastUpdate, now)}</td>
                  <td className="irr-actionsCell"><Button size="sm" variant="ghost" icon={s.status === "offline" ? "wifi" : "wifiOff"} onClick={() => actions.setSensorStatus(s.id, s.status === "offline" ? "online" : "offline")}>{s.status === "offline" ? "Reconnect" : "Simulate failure"}</Button></td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>
      <Card>
        <CardHeader title="Valves" subtitle="One valve per zone" icon="valve" />
        <div className="irr-tableWrap">
          <table className="irr-table">
            <thead><tr><th>Valve</th><th>Zone</th><th>Status</th></tr></thead>
            <tbody>{state.zones.map((z) => <tr key={z.id}><td data-label="Valve"><b>{z.valveId}</b></td><td data-label="Zone">{z.name}</td><td data-label="Status"><span className="irr-inline"><StatusDot tone={z.valveStatus === "open" ? "blue" : z.valveStatus === "fault" ? "red" : "gray"} />{z.valveStatus}</span></td></tr>)}</tbody>
          </table>
        </div>
      </Card>
      <Card>
        <CardHeader title="Demo data" icon="flask" />
        <p className="irr-sub">Everything is stored in this browser only. Resetting restores the original simulated farm, history and notifications.</p>
        <Button variant="danger" icon="refresh" onClick={() => confirm({ title: "Reset demo data?", message: "All changes you made (zones, schedules, history) will be lost.", confirmLabel: "Reset", danger: true, onConfirm: () => { actions.resetDemo(); setD(structuredClone(state.settings)); } })}>Reset demo data</Button>
      </Card>
      {dialog}
    </>
  );
}
