import type { IrrigationMode, IrrigationOperation, IrrigationState, OperationStatus } from "@/types/irrigation";
import { STOP_REASON_LABEL } from "./constants";
import { csvCell, fmtDate, fmtTime, ymd } from "./utils";

export interface HistoryFilters {
  from: string;
  to: string;
  zoneId: string;
  mode: IrrigationMode | "";
  status: OperationStatus | "";
  query: string;
  sortDir: "asc" | "desc";
}
export const EMPTY_FILTERS: HistoryFilters = { from: "", to: "", zoneId: "", mode: "", status: "", query: "", sortDir: "desc" };

export const zoneName = (st: IrrigationState, id: string) => st.zones.find((z) => z.id === id)?.name ?? `${id} (deleted)`;

export function filterOperations(st: IrrigationState, f: HistoryFilters): IrrigationOperation[] {
  const q = f.query.trim().toLowerCase();
  const out = st.operations.filter((o) => {
    const day = ymd(new Date(o.startTime));
    if (f.from && day < f.from) return false;
    if (f.to && day > f.to) return false;
    if (f.zoneId && o.zoneId !== f.zoneId) return false;
    if (f.mode && o.mode !== f.mode) return false;
    if (f.status && o.status !== f.status) return false;
    if (q) {
      const hay = `${o.id} ${zoneName(st, o.zoneId)} ${o.mode} ${o.status} ${STOP_REASON_LABEL[o.stopReason ?? ""] ?? ""} ${fmtDate(o.startTime)}`.toLowerCase();
      if (!hay.includes(q)) return false;
    }
    return true;
  });
  out.sort((a, b) => (f.sortDir === "asc" ? a.startTime.localeCompare(b.startTime) : b.startTime.localeCompare(a.startTime)));
  return out;
}

export function toCsv(st: IrrigationState, ops: IrrigationOperation[]): string {
  const head = ["Operation ID", "Date", "Start", "End", "Zone", "Mode", "Water (L)", "Duration (min)", "Pump", "Status", "Result"];
  const rows = ops.map((o) => [o.id, ymd(new Date(o.startTime)), fmtTime(o.startTime), fmtTime(o.endTime), zoneName(st, o.zoneId), o.mode, o.waterQuantity, o.duration, o.pumpStatus, o.status, STOP_REASON_LABEL[o.stopReason ?? ""] ?? ""]);
  return [head, ...rows].map((r) => r.map(csvCell).join(",")).join("\r\n");
}

export function downloadCsv(filename: string, csv: string) {
  const blob = new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = filename;
  document.body.appendChild(a);
  a.click();
  a.remove();
  URL.revokeObjectURL(url);
}
