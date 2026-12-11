"use client";

import { useState } from "react";
import type { CropProfile } from "@/types/irrigation";
import { Badge, Button, Card, CardHeader, IconButton, Modal, TextField, num, useConfirm } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";

export function CropProfilesCard() {
  const { state, actions } = useIrrigation();
  const [edit, setEdit] = useState<Partial<CropProfile> | null>(null);
  const { confirm, dialog } = useConfirm();
  const [form, setForm] = useState({ name: "", min: 50, target: 65, max: 80, dur: 30 });

  const open = (c?: CropProfile) => {
    setEdit(c ?? {});
    setForm(c ? { name: c.name, min: c.minMoisture, target: c.targetMoisture, max: c.maxMoisture, dur: c.maxDurationMin } : { name: "", min: 50, target: 65, max: 80, dur: 30 });
  };
  const save = () => {
    const r = actions.saveCrop({ id: edit?.id, name: form.name, minMoisture: form.min, targetMoisture: form.target, maxMoisture: form.max, maxDurationMin: form.dur });
    if (r.ok) setEdit(null);
  };
  return (
    <Card>
      <CardHeader title="Crop profiles" subtitle="Each crop has its own water requirements" icon="wheat" action={<Button size="sm" icon="plus" onClick={() => open()}>Custom crop</Button>} />
      <div className="irr-tableWrap">
        <table className="irr-table">
          <thead><tr><th>Crop</th><th>Min</th><th>Target</th><th>Max</th><th>Max duration</th><th><span className="irr-srOnly">Actions</span></th></tr></thead>
          <tbody>
            {state.cropProfiles.map((c) => (
              <tr key={c.id}>
                <td data-label="Crop"><b>{c.name}</b> {c.custom && <Badge tone="blue">Custom</Badge>}</td>
                <td data-label="Min">{c.minMoisture}%</td><td data-label="Target">{c.targetMoisture}%</td><td data-label="Max">{c.maxMoisture}%</td><td data-label="Max duration">{c.maxDurationMin} min</td>
                <td className="irr-actionsCell"><IconButton icon="edit" label={`Edit ${c.name}`} onClick={() => open(c)} />{c.custom && <IconButton icon="trash" label={`Delete ${c.name}`} onClick={() => confirm({ title: `Delete ${c.name}?`, message: "This custom crop profile will be removed.", confirmLabel: "Delete", danger: true, onConfirm: () => actions.deleteCrop(c.id) })} />}</td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>
      <p className="irr-sub irr-chartNote">Editing a profile affects new zones. Use “Apply to all zones” in Settings to push thresholds to existing zones.</p>
      <Modal open={!!edit} title={edit?.id ? `Edit ${edit.name}` : "New crop profile"} onClose={() => setEdit(null)} footer={<><Button variant="secondary" onClick={() => setEdit(null)}>Cancel</Button><Button icon="check" onClick={save}>Save profile</Button></>}>
        <div className="irr-form">
          <TextField label="Crop name" value={form.name} onChange={(v) => setForm({ ...form, name: v })} />
          <div className="irr-formRow irr-formRow3">
            <TextField label="Min (%)" type="number" value={form.min} onChange={(v) => setForm({ ...form, min: num(v) })} />
            <TextField label="Target (%)" type="number" value={form.target} onChange={(v) => setForm({ ...form, target: num(v) })} />
            <TextField label="Max (%)" type="number" value={form.max} onChange={(v) => setForm({ ...form, max: num(v) })} />
          </div>
          <TextField label="Maximum irrigation duration (min)" type="number" value={form.dur} onChange={(v) => setForm({ ...form, dur: num(v) })} />
        </div>
      </Modal>
      {dialog}
    </Card>
  );
}
