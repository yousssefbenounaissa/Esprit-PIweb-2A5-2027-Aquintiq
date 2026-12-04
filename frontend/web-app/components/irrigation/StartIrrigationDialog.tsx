"use client";

import { useEffect, useMemo, useState } from "react";
import { Icon } from "./icons";
import { Button, Modal, SelectField, TextField, num } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { checkStart, effectiveMaxDuration, suggestedDuration } from "@/lib/irrigation/engine";

export function StartIrrigationDialog({ open, onClose, zoneId }: { open: boolean; onClose: () => void; zoneId?: string }) {
  const { state, actions, fmt } = useIrrigation();
  const [zone, setZone] = useState(zoneId ?? state.zones[0]?.id ?? "");
  const [duration, setDuration] = useState("15");
  const [liters, setLiters] = useState("");
  const [mode, setMode] = useState<"manual" | "automatic">("manual");
  const [stopAtTarget, setStopAtTarget] = useState(true);

  useEffect(() => {
    if (!open) return;
    const id = zoneId ?? state.zones[0]?.id ?? "";
    setZone(id);
    const z = state.zones.find((x) => x.id === id);
    if (z) setDuration(String(suggestedDuration(state, z)));
    setLiters("");
    setMode("manual");
    setStopAtTarget(true);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, zoneId]);

  const z = state.zones.find((x) => x.id === zone);
  const plannedMin = num(duration);
  const targetLiters = liters.trim() === "" ? null : num(liters);
  const check = useMemo(
    () => (z ? checkStart(state, { zoneId: z.id, plannedMin, targetLiters, mode }) : { errors: ["Select a zone."], warnings: [] }),
    [state, z, plannedMin, targetLiters, mode],
  );
  const switching = mode === "manual" && state.pump.mode === "automatic";

  function submit() {
    if (!z) return;
    const r = actions.startIrrigation({ zoneId: z.id, plannedMin, targetLiters, mode, stopAtTarget: mode === "automatic" ? true : stopAtTarget, switchToManual: switching });
    if (r.ok) onClose();
  }

  return (
    <Modal
      open={open}
      title="Start irrigation (simulated)"
      onClose={onClose}
      footer={
        <>
          <Button variant="secondary" onClick={onClose}>Cancel</Button>
          <Button icon="play" onClick={submit} disabled={check.errors.length > 0}>Start simulated irrigation</Button>
        </>
      }
    >
      <div className="irr-form">
        <SelectField label="Agricultural zone" value={zone} onChange={(v) => { setZone(v); const zz = state.zones.find((x) => x.id === v); if (zz) setDuration(String(suggestedDuration(state, zz))); }} options={state.zones.map((x) => ({ value: x.id, label: `${x.name} · ${x.cropType} · ${Math.round(x.soilMoisture)}%` }))} />
        <div className="irr-formRow">
          <TextField label="Duration (minutes)" type="number" min={1} max={z ? effectiveMaxDuration(state, z) : 240} value={duration} onChange={setDuration} hint={z ? `Suggested ${suggestedDuration(state, z)} min · max ${effectiveMaxDuration(state, z)} min` : undefined} />
          <TextField label={`Target water quantity (${state.settings.volumeUnit}, optional)`} type="number" min={1} value={liters} onChange={setLiters} hint="Stops when reached" placeholder="e.g. 500" />
        </div>
        <SelectField label="Irrigation mode" value={mode} onChange={(v) => setMode(v as "manual" | "automatic")} options={[{ value: "manual", label: "Manual — I control duration and quantity" }, { value: "automatic", label: "Assisted — stop at target soil moisture" }]} />
        {mode === "manual" && (
          <label className="irr-check">
            <input type="checkbox" checked={stopAtTarget} onChange={(e) => setStopAtTarget(e.target.checked)} /> Stop automatically when target moisture{z ? ` (${z.targetMoisture}%)` : ""} is reached
          </label>
        )}
        {switching && <p className="irr-note"><Icon name="info" size={14} />The pump is in automatic mode. Starting manually will switch it to <b>manual mode</b>.</p>}
        {check.errors.map((e) => <p key={e} className="irr-alertBox irr-alertBox-red" role="alert"><Icon name="alert" size={15} />{e}</p>)}
        {check.warnings.map((w) => <p key={w} className="irr-alertBox irr-alertBox-orange"><Icon name="alert" size={15} />{w}</p>)}
        <p className="irr-note"><Icon name="flask" size={14} />Simulation: no real pump or valve will be activated. Flow {fmt.flow(state.pump.flowRate)}.</p>
      </div>
    </Modal>
  );
}
