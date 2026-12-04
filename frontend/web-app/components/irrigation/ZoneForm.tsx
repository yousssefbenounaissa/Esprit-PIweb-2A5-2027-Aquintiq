"use client";

import { useEffect, useMemo, useState } from "react";
import type { IrrigationZone } from "@/types/irrigation";
import { Button, Modal, SelectField, TextField, Toggle, num } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { validateZone, type ZoneInput } from "@/lib/irrigation/zoneService";

export function ZoneForm({ open, onClose, editing }: { open: boolean; onClose: () => void; editing?: IrrigationZone | null }) {
  const { state, actions } = useIrrigation();
  const first = state.cropProfiles[0];
  const fromCrop = (name: string): Partial<ZoneInput> => {
    const c = state.cropProfiles.find((x) => x.name === name);
    return c ? { minMoisture: c.minMoisture, targetMoisture: c.targetMoisture, maxMoisture: c.maxMoisture, maxDurationMin: c.maxDurationMin } : {};
  };
  const blank = (): ZoneInput => ({ name: "", cropType: first.name, area: 500, minMoisture: first.minMoisture, targetMoisture: first.targetMoisture, maxMoisture: first.maxMoisture, maxDurationMin: first.maxDurationMin, sensorId: "", valveId: "", autoEnabled: true });
  const [f, setF] = useState<ZoneInput>(blank);
  const [touched, setTouched] = useState(false);

  useEffect(() => {
    if (!open) return;
    setTouched(false);
    setF(editing ? { id: editing.id, name: editing.name, cropType: editing.cropType, area: editing.area, minMoisture: editing.minMoisture, targetMoisture: editing.targetMoisture, maxMoisture: editing.maxMoisture, maxDurationMin: editing.maxDurationMin, sensorId: editing.sensorId, valveId: editing.valveId, autoEnabled: editing.autoEnabled } : blank());
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, editing]);

  const errors = useMemo(() => validateZone(f, state), [f, state]);
  const set = <K extends keyof ZoneInput>(k: K, v: ZoneInput[K]) => setF((p) => ({ ...p, [k]: v }));
  const e = (k: keyof ZoneInput) => (touched ? errors[k] : undefined);
  const freeSensors = state.sensors.filter((s) => s.type === "soil_moisture" && (!state.zones.some((z) => z.sensorId === s.id && z.id !== f.id)));

  function submit() {
    setTouched(true);
    if (Object.keys(errors).length) return;
    if (actions.saveZone(f).ok) onClose();
  }
  const pctField = (label: string, k: "minMoisture" | "targetMoisture" | "maxMoisture") => (
    <TextField label={label} type="number" min={0} max={100} value={Number.isNaN(f[k]) ? "" : f[k]} onChange={(v) => set(k, num(v))} error={e(k)} />
  );

  return (
    <Modal open={open} wide title={editing ? `Edit ${editing.name}` : "Add new zone"} onClose={onClose} footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button icon="check" onClick={submit}>{editing ? "Save zone" : "Add zone"}</Button></>}>
      <div className="irr-form">
        <TextField label="Zone name" value={f.name} onChange={(v) => set("name", v)} error={e("name")} placeholder="e.g. Zone G — South Terrace" />
        <div className="irr-formRow">
          <SelectField label="Crop type" value={f.cropType} onChange={(v) => setF((p) => ({ ...p, cropType: v, ...(editing ? {} : fromCrop(v)) }))} options={state.cropProfiles.map((c) => ({ value: c.name, label: c.name }))} error={e("cropType")} hint={editing ? undefined : "Thresholds are pre-filled from the crop profile"} />
          <TextField label="Cultivated area (m²)" type="number" min={1} value={Number.isNaN(f.area) ? "" : f.area} onChange={(v) => set("area", num(v))} error={e("area")} />
        </div>
        <div className="irr-formRow irr-formRow3">{pctField("Minimum moisture (%)", "minMoisture")}{pctField("Target moisture (%)", "targetMoisture")}{pctField("Maximum moisture (%)", "maxMoisture")}</div>
        <div className="irr-formRow">
          <TextField label="Max irrigation duration (min)" type="number" min={1} value={Number.isNaN(f.maxDurationMin) ? "" : f.maxDurationMin} onChange={(v) => set("maxDurationMin", num(v))} error={e("maxDurationMin")} />
          <SelectField label="Assigned sensor" value={f.sensorId} onChange={(v) => set("sensorId", v)} error={e("sensorId")} options={[{ value: "", label: editing ? "Keep current" : "Create a new (simulated) sensor" }, ...freeSensors.map((s) => ({ value: s.id, label: `${s.id} — ${s.name}` }))]} />
        </div>
        <TextField label="Assigned irrigation valve ID" value={f.valveId} onChange={(v) => set("valveId", v)} error={e("valveId")} placeholder="Auto-assigned if empty" />
        <label className="irr-switchRow"><span>Automatic irrigation for this zone</span><Toggle label="Automatic irrigation" checked={f.autoEnabled} onChange={(v) => set("autoEnabled", v)} /></label>
      </div>
    </Modal>
  );
}
