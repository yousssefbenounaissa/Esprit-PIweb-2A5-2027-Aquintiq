"use client";

import { useEffect, useMemo, useState } from "react";
import type { IrrigationOperation } from "@/types/irrigation";
import { Badge, Button, Card, EmptyState, Modal, PageHeader, Pager, SelectField } from "../ui";
import { Icon } from "../icons";
import { HistoryTable, STOP_REASON_LABEL, statusTone } from "../HistoryTable";
import { SimulationBanner } from "../SimulationBanner";
import { useIrrigation } from "@/lib/irrigation/store";
import { EMPTY_FILTERS, downloadCsv, filterOperations, toCsv, zoneName, type HistoryFilters } from "@/lib/irrigation/historyService";
import { totals } from "@/lib/irrigation/waterService";
import { fmtDateTime, ymd } from "@/lib/irrigation/utils";

const PAGE = 12;

export function HistoryView() {
  const { state, fmt } = useIrrigation();
  const [f, setF] = useState<HistoryFilters>(EMPTY_FILTERS);
  const [page, setPage] = useState(1);
  const [sel, setSel] = useState<IrrigationOperation | null>(null);
  const rows = useMemo(() => filterOperations(state, f), [state, f]);
  const pages = Math.ceil(rows.length / PAGE);
  useEffect(() => setPage((p) => Math.min(p, Math.max(1, pages))), [pages]);
  const set = <K extends keyof HistoryFilters>(k: K, v: HistoryFilters[K]) => { setF((p) => ({ ...p, [k]: v })); setPage(1); };
  const t = totals(rows.filter((o) => o.status !== "cancelled"));
  const dateErr = f.from && f.to && f.from > f.to;
  const dirty = JSON.stringify(f) !== JSON.stringify(EMPTY_FILTERS);

  return (
    <>
      <PageHeader title="Irrigation history" subtitle="Every irrigation operation is recorded" actions={<Button icon="download" variant="secondary" disabled={!rows.length} onClick={() => downloadCsv(`aquintiq-irrigation-history-${ymd(new Date())}.csv`, toCsv(state, rows))}>Export CSV</Button>} />
      <SimulationBanner />
      <div className="irr-miniStats">
        <Card><span className="irr-sub">Operations</span><b>{t.count}</b></Card>
        <Card><span className="irr-sub">Total water</span><b>{fmt.vol(t.used)}</b></Card>
        <Card><span className="irr-sub">Average per operation</span><b>{fmt.vol(t.avgPerOp)}</b></Card>
        <Card><span className="irr-sub">Estimated saved</span><b className="irr-good">{fmt.vol(t.saved)}</b></Card>
      </div>
      <Card>
        <div className="irr-filterGrid">
          <label className="irr-search irr-searchWide"><Icon name="search" size={16} /><input aria-label="Search operations" placeholder="Search ID, zone, result…" value={f.query} onChange={(e) => set("query", e.target.value)} /></label>
          <label className="irr-fieldInline">From<input className="irr-input" type="date" value={f.from} max={f.to || undefined} onChange={(e) => set("from", e.target.value)} /></label>
          <label className="irr-fieldInline">To<input className="irr-input" type="date" value={f.to} min={f.from || undefined} onChange={(e) => set("to", e.target.value)} /></label>
          <SelectField label="Zone" value={f.zoneId} onChange={(v) => set("zoneId", v)} options={[{ value: "", label: "All zones" }, ...state.zones.map((z) => ({ value: z.id, label: z.name }))]} />
          <SelectField label="Mode" value={f.mode} onChange={(v) => set("mode", v as HistoryFilters["mode"])} options={[{ value: "", label: "All modes" }, { value: "automatic", label: "Automatic" }, { value: "manual", label: "Manual" }, { value: "scheduled", label: "Scheduled" }]} />
          <SelectField label="Status" value={f.status} onChange={(v) => set("status", v as HistoryFilters["status"])} options={[{ value: "", label: "All statuses" }, { value: "completed", label: "Completed" }, { value: "stopped", label: "Stopped" }, { value: "failed", label: "Failed" }, { value: "cancelled", label: "Cancelled" }, { value: "running", label: "Running" }]} />
          {dirty && <Button variant="ghost" size="sm" icon="x" onClick={() => { setF(EMPTY_FILTERS); setPage(1); }}>Clear filters</Button>}
        </div>
        {dateErr && <p className="irr-alertBox irr-alertBox-red" role="alert"><Icon name="alert" size={15} />The start date must be before the end date.</p>}
        {rows.length === 0 ? (
          <EmptyState icon="history" title="No operations found" text={dirty ? "No operation matches these filters." : "Irrigation operations will appear here."} />
        ) : (
          <>
            <HistoryTable rows={rows.slice((page - 1) * PAGE, page * PAGE)} onView={setSel} sortDir={f.sortDir} onSort={() => set("sortDir", f.sortDir === "desc" ? "asc" : "desc")} />
            <Pager page={page} pages={pages} total={rows.length} onPage={setPage} />
          </>
        )}
      </Card>
      <Modal open={!!sel} title={sel ? `Operation ${sel.id}` : ""} onClose={() => setSel(null)}>
        {sel && (
          <dl className="irr-kv">
            <div><dt>Status</dt><dd><Badge tone={statusTone(sel.status)}>{sel.status}</Badge></dd></div>
            <div><dt>Zone</dt><dd>{zoneName(state, sel.zoneId)}</dd></div>
            <div><dt>Mode</dt><dd className="irr-cap">{sel.mode}</dd></div>
            <div><dt>Started</dt><dd>{fmtDateTime(sel.startTime)}</dd></div>
            <div><dt>Ended</dt><dd>{fmtDateTime(sel.endTime)}</dd></div>
            <div><dt>Duration</dt><dd>{sel.duration} min (planned {sel.plannedDuration} min)</dd></div>
            <div><dt>Water delivered</dt><dd>{fmt.vol(sel.waterQuantity)}{sel.targetLiters ? ` (target ${fmt.vol(sel.targetLiters)})` : ""}</dd></div>
            <div><dt>Soil moisture</dt><dd>{sel.moistureBefore}% → {sel.moistureAfter ?? "—"}%</dd></div>
            <div><dt>Estimated saved</dt><dd>{fmt.vol(Math.max(0, sel.baselineLiters - sel.waterQuantity))}</dd></div>
            <div><dt>Pump</dt><dd>{sel.pumpStatus.toUpperCase()} (simulated)</dd></div>
            <div><dt>Result</dt><dd>{STOP_REASON_LABEL[sel.stopReason ?? ""] ?? "—"}</dd></div>
            {sel.scheduleId && <div><dt>Schedule</dt><dd>{state.schedules.find((s) => s.id === sel.scheduleId)?.name ?? sel.scheduleId}</dd></div>}
          </dl>
        )}
      </Modal>
    </>
  );
}
