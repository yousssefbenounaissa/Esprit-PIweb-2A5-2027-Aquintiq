"use client";

import { useMemo, useState } from "react";
import { Badge, Button, Card, IconButton, Modal, Segmented } from "./ui";
import { Icon } from "./icons";
import { useIrrigation } from "@/lib/irrigation/store";
import { occurrencesBetween, describeRecurrence, type Occurrence } from "@/lib/irrigation/scheduleService";
import { addDays, fromMinutes, parseYmd, startOfWeek, ymd } from "@/lib/irrigation/utils";

type View = "day" | "week" | "month";
const LABEL: Record<Occurrence["status"], string> = { scheduled: "Scheduled", completed: "Completed", cancelled: "Cancelled / not run" };

export function ScheduleCalendar({ onEdit, onCreate }: { onEdit: (id: string) => void; onCreate: (date: string) => void }) {
  const { state, actions, now } = useIrrigation();
  const [view, setView] = useState<View>("week");
  const [anchor, setAnchor] = useState(() => ymd(new Date(now)));
  const [sel, setSel] = useState<Occurrence | null>(null);
  const a = parseYmd(anchor);
  const today = ymd(new Date(now));

  const range = useMemo(() => {
    if (view === "day") return { from: anchor, to: anchor };
    if (view === "week") { const s = startOfWeek(a); return { from: ymd(s), to: ymd(addDays(s, 6)) }; }
    const first = new Date(a.getFullYear(), a.getMonth(), 1);
    const s = startOfWeek(first);
    return { from: ymd(s), to: ymd(addDays(s, 41)) };
  }, [view, anchor]); // eslint-disable-line react-hooks/exhaustive-deps
  const occ = useMemo(() => occurrencesBetween(state, range.from, range.to, now), [state, range, now]);
  const byDate = useMemo(() => { const m = new Map<string, Occurrence[]>(); occ.forEach((o) => m.set(o.date, [...(m.get(o.date) ?? []), o])); return m; }, [occ]);

  const move = (dir: -1 | 1) => setAnchor(ymd(view === "day" ? addDays(a, dir) : view === "week" ? addDays(a, 7 * dir) : new Date(a.getFullYear(), a.getMonth() + dir, 1)));
  const title = view === "month" ? a.toLocaleDateString([], { month: "long", year: "numeric" }) : view === "day" ? a.toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" }) : `${parseYmd(range.from).toLocaleDateString([], { day: "numeric", month: "short" })} – ${parseYmd(range.to).toLocaleDateString([], { day: "numeric", month: "short", year: "numeric" })}`;
  const zoneName = (id: string) => state.zones.find((z) => z.id === id)?.name.split(" — ")[0] ?? id;

  const chip = (o: Occurrence) => (
    <button key={`${o.schedule.id}${o.date}`} type="button" className={`irr-evt irr-evt-${o.status}`} onClick={() => setSel(o)} title={`${o.schedule.name} · ${LABEL[o.status]}`}>
      <b>{fromMinutes(o.startMin)}</b> {o.schedule.name}<small>{zoneName(o.schedule.zoneId)}</small>
    </button>
  );

  const days = view === "day" ? [anchor] : Array.from({ length: view === "week" ? 7 : 42 }, (_, i) => ymd(addDays(parseYmd(range.from), i)));

  return (
    <Card className="irr-cal">
      <div className="irr-calHead">
        <div className="irr-calNav">
          <IconButton icon="chevronLeft" label="Previous" onClick={() => move(-1)} />
          <h2>{title}</h2>
          <IconButton icon="chevronRight" label="Next" onClick={() => move(1)} />
          <Button size="sm" variant="secondary" onClick={() => setAnchor(today)}>Today</Button>
        </div>
        <Segmented label="Calendar view" value={view} onChange={setView} options={[{ value: "day", label: "Day" }, { value: "week", label: "Week" }, { value: "month", label: "Month" }]} />
      </div>
      <div className="irr-legend irr-calLegend"><span><i className="irr-lg-scheduled" />Scheduled</span><span><i className="irr-lg-completed" />Completed</span><span><i className="irr-lg-cancelled" />Cancelled / not run</span></div>

      {view === "day" ? (
        <div className="irr-calDay">
          {(byDate.get(anchor) ?? []).length === 0 ? <p className="irr-sub irr-calEmpty">No irrigation planned for this day.</p> : (byDate.get(anchor) ?? []).map((o) => <div key={o.schedule.id}>{chip(o)}</div>)}
          <Button size="sm" variant="ghost" icon="plus" onClick={() => onCreate(anchor)}>Add schedule on this day</Button>
        </div>
      ) : (
        <div className={`irr-calGrid irr-calGrid-${view}`} role="grid">
          {["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"].map((d) => <div key={d} className="irr-calDow" role="columnheader">{d}</div>)}
          {days.map((d) => {
            const items = byDate.get(d) ?? [];
            const dim = view === "month" && parseYmd(d).getMonth() !== a.getMonth();
            const max = view === "month" ? 2 : 10;
            return (
              <div key={d} role="gridcell" className={`irr-calCell ${d === today ? "irr-calCell-today" : ""} ${dim ? "irr-calCell-dim" : ""}`}>
                <button type="button" className="irr-calDate" onClick={() => { setAnchor(d); setView("day"); }} aria-label={`Open ${d}`}>{parseYmd(d).getDate()}</button>
                {items.slice(0, max).map(chip)}
                {items.length > max && <button type="button" className="irr-more" onClick={() => { setAnchor(d); setView("day"); }}>+{items.length - max} more</button>}
              </div>
            );
          })}
        </div>
      )}

      <Modal open={!!sel} title={sel?.schedule.name ?? ""} onClose={() => setSel(null)} footer={sel && (
        <>
          {sel.status === "scheduled" && <Button variant="danger" icon="x" onClick={() => { actions.cancelOccurrence(sel.schedule.id, sel.date); setSel(null); }}>Cancel this occurrence</Button>}
          {sel.status === "cancelled" && sel.schedule.skipDates.includes(sel.date) && sel.date >= today && <Button variant="secondary" icon="refresh" onClick={() => { actions.cancelOccurrence(sel.schedule.id, sel.date, true); setSel(null); }}>Restore occurrence</Button>}
          <Button variant="secondary" icon="edit" onClick={() => { onEdit(sel.schedule.id); setSel(null); }}>Edit schedule</Button>
        </>
      )}>
        {sel && (
          <dl className="irr-kv">
            <div><dt>Status</dt><dd><Badge tone={sel.status === "completed" ? "green" : sel.status === "scheduled" ? "blue" : "gray"}>{LABEL[sel.status]}</Badge></dd></div>
            <div><dt>Zone</dt><dd>{state.zones.find((z) => z.id === sel.schedule.zoneId)?.name}</dd></div>
            <div><dt>Date</dt><dd>{parseYmd(sel.date).toLocaleDateString([], { weekday: "long", day: "numeric", month: "long" })}</dd></div>
            <div><dt>Time</dt><dd>{fromMinutes(sel.startMin)} – {fromMinutes(sel.endMin)} ({sel.schedule.duration} min)</dd></div>
            <div><dt>Repeat</dt><dd>{describeRecurrence(sel.schedule)}</dd></div>
            <div><dt>Execution</dt><dd>{sel.schedule.execution === "automatic" ? "Automatic" : "Manual reminder"}</dd></div>
          </dl>
        )}
      </Modal>
      <p className="irr-sub irr-calNote"><Icon name="info" size={13} /> Past occurrences without a recorded operation show as “not run”.</p>
    </Card>
  );
}
