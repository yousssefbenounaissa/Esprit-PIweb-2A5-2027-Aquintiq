"use client";

import type { IrrigationOperation } from "@/types/irrigation";
import { Badge, IconButton, type Tone } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { zoneName } from "@/lib/irrigation/historyService";
import { fmtDate, fmtDuration, fmtTime } from "@/lib/irrigation/utils";
import { STOP_REASON_LABEL } from "@/lib/irrigation/constants";

export const statusTone = (s: IrrigationOperation["status"]): Tone => (s === "completed" ? "green" : s === "running" ? "blue" : s === "stopped" ? "orange" : s === "failed" ? "red" : "gray");

export function HistoryTable({ rows, onView, sortDir, onSort }: { rows: IrrigationOperation[]; onView: (o: IrrigationOperation) => void; sortDir: "asc" | "desc"; onSort: () => void }) {
  const { state, fmt } = useIrrigation();
  return (
    <div className="irr-tableWrap">
      <table className="irr-table">
        <thead>
          <tr>
            <th>ID</th>
            <th aria-sort={sortDir === "asc" ? "ascending" : "descending"}><button className="irr-sortbtn" onClick={onSort}>Date {sortDir === "asc" ? "▲" : "▼"}</button></th>
            <th>Start–End</th><th>Zone</th><th>Mode</th><th>Water</th><th>Duration</th><th>Pump</th><th>Result</th><th><span className="irr-srOnly">Details</span></th>
          </tr>
        </thead>
        <tbody>
          {rows.map((o) => (
            <tr key={o.id}>
              <td data-label="ID"><b>{o.id}</b></td>
              <td data-label="Date">{fmtDate(o.startTime)}</td>
              <td data-label="Start–End">{fmtTime(o.startTime)} – {fmtTime(o.endTime)}</td>
              <td data-label="Zone">{zoneName(state, o.zoneId)}</td>
              <td data-label="Mode"><span className="irr-cap">{o.mode}</span></td>
              <td data-label="Water">{fmt.vol(o.waterQuantity)}</td>
              <td data-label="Duration">{fmtDuration(o.duration)}</td>
              <td data-label="Pump">{o.pumpStatus.toUpperCase()}</td>
              <td data-label="Result"><Badge tone={statusTone(o.status)}>{o.status}</Badge></td>
              <td className="irr-actionsCell"><IconButton icon="eye" label={`View ${o.id} details`} onClick={() => onView(o)} /></td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
export { STOP_REASON_LABEL };
