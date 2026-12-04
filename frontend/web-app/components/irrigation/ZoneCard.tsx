"use client";

import { useState } from "react";
import type { IrrigationZone } from "@/types/irrigation";
import { Badge, Button, Card, ProgressBar, StatusDot, Toggle, useConfirm } from "./ui";
import { Icon } from "./icons";
import { Gauge } from "./charts";
import { StartIrrigationDialog } from "./StartIrrigationDialog";
import { useIrrigation } from "@/lib/irrigation/store";
import { moistureStatus, zoneStatusLabel } from "@/lib/irrigation/status";
import { relTime } from "@/lib/irrigation/utils";

export function ZoneCard({ zone }: { zone: IrrigationZone }) {
  const { state, actions, now } = useIrrigation();
  const [dialog, setDialog] = useState(false);
  const { confirm, dialog: confirmDialog } = useConfirm();
  const st = moistureStatus(state, zone);
  const irrigating = zone.irrigationStatus === "irrigating";
  const decision = state.autoDecisions[zone.id];
  const op = irrigating ? state.operations.find((o) => o.status === "running" && o.zoneId === zone.id) : undefined;
  const manualMode = state.pump.mode === "manual";

  return (
    <Card className={`irr-zoneCard ${irrigating ? "irr-zoneCard-on" : ""}`}>
      <div className="irr-zoneTop">
        <div>
          <h3>{zone.name}</h3>
          <span className="irr-sub">{zone.cropType} · {zone.id}</span>
        </div>
        <Badge tone={irrigating ? "blue" : zone.irrigationStatus === "blocked" ? "orange" : "gray"} icon={irrigating ? "droplet" : undefined}>{zoneStatusLabel(zone)}</Badge>
      </div>
      <div className="irr-zoneGauge">
        <Gauge value={zone.soilMoisture} min={zone.minMoisture} target={zone.targetMoisture} max={zone.maxMoisture} tone={st.color} />
        <div>
          <Badge tone={st.tone}>{st.label}</Badge>
          <p className="irr-sub">Min {zone.minMoisture}% · Target {zone.targetMoisture}% · Max {zone.maxMoisture}%</p>
        </div>
      </div>
      <dl className="irr-zoneMeta">
        <div><dt>Valve {zone.valveId}</dt><dd><StatusDot tone={zone.valveStatus === "open" ? "blue" : zone.valveStatus === "fault" ? "red" : "gray"} pulse={zone.valveStatus === "open"} />{zone.valveStatus}</dd></div>
        <div><dt>Last irrigation</dt><dd>{relTime(zone.lastIrrigation, now)}</dd></div>
      </dl>
      {op && <ProgressBar value={Math.min(100, (op.duration / op.plannedDuration) * 100)} tone="blue" label={`${zone.name} progress`} />}
      {!irrigating && decision && state.pump.mode === "automatic" && zone.autoEnabled && (
        <p className={`irr-decision ${decision.allowed ? "irr-decision-go" : ""}`}><Icon name={decision.allowed ? "check" : "info"} size={13} />{decision.reason}</p>
      )}
      <div className="irr-zoneActions">
        {irrigating ? (
          <Button variant="danger" size="sm" icon="stop" onClick={() => confirm({ title: `Stop irrigation in ${zone.name}?`, message: "The operation will be saved to history as stopped. (Simulation)", confirmLabel: "Stop", danger: true, onConfirm: () => actions.stopIrrigation() })}>Stop</Button>
        ) : (
          <Button size="sm" icon="play" onClick={() => setDialog(true)} disabled={state.pump.status === "on"} title={state.pump.status === "on" ? "The pump is busy with another zone" : undefined}>Start</Button>
        )}
        <label className="irr-autoToggle">
          <Toggle label={`Automatic irrigation for ${zone.name}`} checked={zone.autoEnabled} onChange={() => actions.toggleZoneAuto(zone.id)} />
          <span>Auto</span>
        </label>
      </div>
      {!manualMode && !irrigating && <p className="irr-sub irr-hint">Starting manually switches the pump to manual mode.</p>}
      <StartIrrigationDialog open={dialog} onClose={() => setDialog(false)} zoneId={zone.id} />
      {confirmDialog}
    </Card>
  );
}
