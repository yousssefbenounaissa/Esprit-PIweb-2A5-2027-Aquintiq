"use client";

import { useEffect, useState } from "react";
import { usePathname, useRouter } from "@/shims/navigation";
import { Badge, Button, Card, CardHeader, EmptyState, IconButton, PageHeader, Toggle, useConfirm } from "../ui";
import { ScheduleCalendar } from "../ScheduleCalendar";
import { ScheduleForm } from "../ScheduleForm";
import { SimulationBanner } from "../SimulationBanner";
import { useIrrigation } from "@/lib/irrigation/store";
import { describeRecurrence, upcoming } from "@/lib/irrigation/scheduleService";
import { fromMinutes, parseYmd, toMinutes } from "@/lib/irrigation/utils";

export function PlanningView() {
  const { state, actions, now } = useIrrigation();
  const router = useRouter();
  const pathname = usePathname();
  const [open, setOpen] = useState(false);
  const [editId, setEditId] = useState<string | null>(null);
  const [preset, setPreset] = useState<string | undefined>();
  const { confirm, dialog } = useConfirm();

  useEffect(() => {
    if (new URLSearchParams(window.location.search).get("new") === "1") {
      setOpen(true);
      router.replace(pathname);
    }
  }, [router, pathname]);

  const editing = state.schedules.find((s) => s.id === editId) ?? null;
  const next = upcoming(state, 6, now);
  const create = (date?: string) => { setEditId(null); setPreset(date); setOpen(true); };

  return (
    <>
      <PageHeader title="Irrigation planning" subtitle="Plan irrigation ahead. The pump serves one zone at a time, so overlapping schedules are blocked." actions={<Button icon="plus" onClick={() => create()}>Create schedule</Button>} />
      <SimulationBanner />
      <div className="irr-grid2 irr-grid2-plan">
        <ScheduleCalendar onEdit={(id) => { setEditId(id); setOpen(true); }} onCreate={create} />
        <div className="irr-stack">
          <Card>
            <CardHeader title="Upcoming operations" icon="clock" />
            {next.length === 0 ? <EmptyState icon="calendar" title="Nothing scheduled" text="Create a schedule to plan irrigation." /> : (
              <ul className="irr-upcoming">{next.map((o) => (
                <li key={o.schedule.id + o.date}>
                  <div className="irr-upDate"><b>{parseYmd(o.date).getDate()}</b><small>{parseYmd(o.date).toLocaleDateString([], { month: "short" })}</small></div>
                  <div><b>{o.schedule.name}</b><span className="irr-sub">{fromMinutes(toMinutes(o.schedule.startTime))} · {o.schedule.duration} min · {state.zones.find((z) => z.id === o.schedule.zoneId)?.name.split(" — ")[0]}</span></div>
                  <Badge tone={o.schedule.execution === "automatic" ? "green" : "orange"}>{o.schedule.execution === "automatic" ? "Auto" : "Manual"}</Badge>
                </li>
              ))}</ul>
            )}
          </Card>
          <Card>
            <CardHeader title="Schedules" subtitle={`${state.schedules.length} total`} icon="calendar" />
            {state.schedules.length === 0 ? <EmptyState icon="calendar" title="No schedules yet" action={<Button size="sm" icon="plus" onClick={() => create()}>Create schedule</Button>} /> : (
              <ul className="irr-schedList">
                {state.schedules.map((s) => (
                  <li key={s.id} className={s.enabled ? "" : "irr-off"}>
                    <div>
                      <b>{s.name}</b>
                      <span className="irr-sub">{state.zones.find((z) => z.id === s.zoneId)?.name ?? "Deleted zone"} · {s.cropType}</span>
                      <span className="irr-sub">{s.startTime} · {s.duration} min · {describeRecurrence(s)}</span>
                    </div>
                    <div className="irr-rowActions">
                      <Toggle label={`${s.enabled ? "Deactivate" : "Activate"} ${s.name}`} checked={s.enabled} onChange={() => actions.toggleSchedule(s.id)} />
                      <IconButton icon="edit" label={`Edit ${s.name}`} onClick={() => { setEditId(s.id); setOpen(true); }} />
                      <IconButton icon="trash" label={`Delete ${s.name}`} onClick={() => confirm({ title: "Delete schedule?", message: `“${s.name}” will be removed. Past history is kept.`, confirmLabel: "Delete", danger: true, onConfirm: () => actions.deleteSchedule(s.id) })} />
                    </div>
                  </li>
                ))}
              </ul>
            )}
          </Card>
        </div>
      </div>
      <ScheduleForm open={open} onClose={() => setOpen(false)} editing={editing} presetDate={preset} />
      {dialog}
    </>
  );
}
