"use client";

import { useState } from "react";
import { Badge, Button, Card, CardHeader, ProgressBar, Segmented, SimTag, StatusDot, useConfirm } from "./ui";
import { Icon } from "./icons";
import { StartIrrigationDialog } from "./StartIrrigationDialog";
import { useIrrigation } from "@/lib/irrigation/store";
import { runningOperation } from "@/lib/irrigation/engine";
import { opProgress } from "@/lib/irrigation/status";
import { fmtClock, fmtDuration } from "@/lib/irrigation/utils";
import { STOP_REASON_LABEL } from "@/lib/irrigation/constants";

export function PumpControl() {
  const { state, actions, fmt } = useIrrigation();
  const [dialog, setDialog] = useState(false);
  const { confirm, dialog: confirmDialog } = useConfirm();
  const { pump } = state;
  const op = runningOperation(state);
  const zone = op && state.zones.find((z) => z.id === op.zoneId);
  const on = pump.status === "on";
  const progress = opProgress(state);
  const last = state.operations.find((o) => o.status !== "running" && o.status !== "cancelled");

  function changeMode(mode: "automatic" | "manual") {
    if (mode === pump.mode) return;
    if (mode === "manual" && op && op.mode !== "manual")
      confirm({ title: "Switch to manual mode?", message: `An ${op.mode} irrigation is running in ${zone?.name}. Switching to manual mode will stop it.`, confirmLabel: "Stop and switch", danger: true, onConfirm: () => actions.setPumpMode("manual") });
    else actions.setPumpMode(mode);
  }

  return (
    <Card className="irr-pump">
      <CardHeader title="Pump control" subtitle={pump.name} icon="power" action={<SimTag>Simulated pump</SimTag>} />
      <div className="irr-pumpBody">
        <div className={`irr-pumpRing ${on ? "irr-pumpRing-on" : ""} ${pump.status === "fault" ? "irr-pumpRing-fault" : ""}`}>
          <Icon name="power" size={38} />
          <strong>{pump.status === "fault" ? "FAULT" : on ? "ON" : "OFF"}</strong>
          <small>{on ? "Running (simulated)" : "Stopped"}</small>
        </div>
        <div className="irr-pumpInfo">
          <div className="irr-pumpMode">
            <span>Operating mode</span>
            <Segmented label="Operating mode" value={pump.mode} onChange={changeMode} options={[{ value: "automatic", label: "Automatic" }, { value: "manual", label: "Manual" }]} />
          </div>
          <p className="irr-modeHint">
            {pump.mode === "automatic" ? "The system irrigates by itself using soil moisture, tank level, schedules and weather." : "You decide when, where and how long to irrigate. Safety limits still apply."}
          </p>
          <dl className="irr-metrics">
            <div><dt>Flow rate</dt><dd>{on ? fmt.flow(pump.flowRate) : "0 " + state.settings.volumeUnit + "/min"}</dd></div>
            <div><dt>Operating time</dt><dd>{fmtClock(pump.operatingDuration)}</dd></div>
            <div><dt>Delivered (session)</dt><dd>{fmt.vol(pump.totalDelivered)}</dd></div>
            <div><dt>Activity</dt><dd><StatusDot tone={on ? "green" : "gray"} pulse={on} /> {on ? "Active" : "Idle"}</dd></div>
          </dl>
        </div>
      </div>

      {op && zone ? (
        <div className="irr-running" aria-live="polite">
          <div className="irr-runningHead">
            <span><Badge tone="blue" icon="droplet">Running</Badge> <b>{zone.name}</b> · {op.mode}</span>
            <span>{op.id}</span>
          </div>
          <ProgressBar value={progress} tone="blue" label="Irrigation progress" />
          <div className="irr-runningMeta">
            <span>{Math.round(progress)}% · {fmtDuration(op.duration)} / {fmtDuration(op.plannedDuration)}</span>
            <span>{fmt.vol(op.waterQuantity)}{op.targetLiters ? ` / ${fmt.vol(op.targetLiters)}` : ""}</span>
            <span>Soil {Math.round(zone.soilMoisture)}% → target {zone.targetMoisture}%</span>
          </div>
        </div>
      ) : (
        last && <p className="irr-lastOp"><Icon name="clock" size={14} />Last operation: {state.zones.find((z) => z.id === last.zoneId)?.name ?? last.zoneId} — {STOP_REASON_LABEL[last.stopReason ?? ""] ?? last.status}</p>
      )}

      <div className="irr-pumpActions">
        <Button icon="play" onClick={() => setDialog(true)} disabled={on || pump.status === "fault"}>Start pump</Button>
        <Button variant="danger" icon="stop" disabled={!on} onClick={() => confirm({ title: "Stop the pump?", message: `This will stop the current irrigation in ${zone?.name ?? "the active zone"} and save it to history. (Simulation — no hardware command is sent.)`, confirmLabel: "Stop pump", danger: true, onConfirm: () => actions.stopIrrigation() })}>Stop pump</Button>
      </div>
      <StartIrrigationDialog open={dialog} onClose={() => setDialog(false)} />
      {confirmDialog}
    </Card>
  );
}
