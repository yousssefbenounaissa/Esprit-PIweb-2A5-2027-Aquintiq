"use client";

import { useEffect, useMemo, useState } from "react";
import type { IrrigationSchedule, Recurrence } from "@/types/irrigation";
import { Button, Modal, SelectField, TextField, Toggle, num } from "./ui";
import { Icon } from "./icons";
import { useIrrigation } from "@/lib/irrigation/store";
import { findConflicts, validateSchedule, type ScheduleInput } from "@/lib/irrigation/scheduleService";
import { DAY_LABELS } from "@/lib/irrigation/constants";
import { ymd } from "@/lib/irrigation/utils";

const blank = (zoneId: string, now: number): ScheduleInput => ({
  name: "", zoneId, startTime: "06:00", duration: 15, selectedDays: [1, 3, 5], recurrence: "weekly", startDate: ymd(new Date(now)), execution: "automatic", enabled: true,
});

export function ScheduleForm({ open, onClose, editing, presetDate }: { open: boolean; onClose: () => void; editing?: IrrigationSchedule | null; presetDate?: string }) {
  const { state, actions, now } = useIrrigation();
  const [f, setF] = useState<ScheduleInput>(() => blank(state.zones[0]?.id ?? "", now));
  const [touched, setTouched] = useState(false);

  useEffect(() => {
    if (!open) return;
    setTouched(false);
    setF(editing ? { ...editing } : { ...blank(state.zones[0]?.id ?? "", now), startDate: presetDate ?? ymd(new Date(now)) });
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [open, editing, presetDate]);

  const errors = useMemo(() => validateSchedule(f, state), [f, state]);
  const conflicts = useMemo(() => (Object.keys(errors).length ? [] : findConflicts(f, state.schedules, now)), [f, state.schedules, errors, now]);
  const set = <K extends keyof ScheduleInput>(k: K, v: ScheduleInput[K]) => setF((p) => ({ ...p, [k]: v }));
  const needsDays = f.recurrence === "weekly" || f.recurrence === "biweekly";
  const zone = state.zones.find((z) => z.id === f.zoneId);

  function submit() {
    setTouched(true);
    if (Object.keys(errors).length || conflicts.length) return;
    const r = actions.saveSchedule(f);
    if (r.ok) onClose();
  }
  const e = (k: keyof typeof errors) => (touched ? errors[k] : undefined);

  return (
    <Modal open={open} title={editing ? "Edit schedule" : "Create irrigation schedule"} onClose={onClose} wide footer={<><Button variant="secondary" onClick={onClose}>Cancel</Button><Button icon="check" onClick={submit}>{editing ? "Save changes" : "Create schedule"}</Button></>}>
      <div className="irr-form">
        <TextField label="Schedule name" value={f.name} onChange={(v) => set("name", v)} error={e("name")} placeholder="e.g. Morning drip — tomatoes" />
        <div className="irr-formRow">
          <SelectField label="Agricultural zone" value={f.zoneId} onChange={(v) => set("zoneId", v)} error={e("zoneId")} options={state.zones.map((z) => ({ value: z.id, label: `${z.name} (${z.cropType})` }))} hint={zone ? `Crop: ${zone.cropType} · max ${zone.maxDurationMin} min` : undefined} />
          <SelectField label="Execution" value={f.execution} onChange={(v) => set("execution", v as IrrigationSchedule["execution"])} options={[{ value: "automatic", label: "Automatic — runs by itself" }, { value: "manual", label: "Manual — reminds me to start" }]} />
        </div>
        <div className="irr-formRow">
          <TextField label="Start time" type="time" value={f.startTime} onChange={(v) => set("startTime", v)} error={e("startTime")} />
          <TextField label="Duration (minutes)" type="number" min={1} value={Number.isNaN(f.duration) ? "" : f.duration} onChange={(v) => set("duration", num(v))} error={e("duration")} />
        </div>
        <div className="irr-formRow">
          <SelectField label="Repeat" value={f.recurrence} onChange={(v) => set("recurrence", v as Recurrence)} options={[{ value: "once", label: "Once" }, { value: "daily", label: "Every day" }, { value: "weekly", label: "Weekly (selected days)" }, { value: "biweekly", label: "Every 2 weeks (selected days)" }]} />
          <TextField label={f.recurrence === "once" ? "Date" : "Starting from"} type="date" value={f.startDate} onChange={(v) => set("startDate", v)} error={e("startDate")} />
        </div>
        {needsDays && (
          <fieldset className="irr-days">
            <legend>Days of the week</legend>
            <div>
              {DAY_LABELS.map((d, i) => {
                const on = f.selectedDays.includes(i);
                return <button key={d} type="button" aria-pressed={on} className={on ? "irr-day irr-day-on" : "irr-day"} onClick={() => set("selectedDays", on ? f.selectedDays.filter((x) => x !== i) : [...f.selectedDays, i])}>{d}</button>;
              })}
            </div>
            {e("selectedDays") && <small className="irr-fieldError" role="alert">{errors.selectedDays}</small>}
          </fieldset>
        )}
        <label className="irr-switchRow"><span>Schedule active</span><Toggle label="Schedule active" checked={f.enabled} onChange={(v) => set("enabled", v)} /></label>
        {conflicts.map((c) => <p key={c} className="irr-alertBox irr-alertBox-red" role="alert"><Icon name="alert" size={15} />{c}</p>)}
      </div>
    </Modal>
  );
}
