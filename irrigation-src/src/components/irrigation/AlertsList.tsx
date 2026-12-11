"use client";

import type { Notification } from "@/types/irrigation";
import { Icon } from "./icons";
import { IconButton } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { fmtDateTime, relTime } from "@/lib/irrigation/utils";

const ICON = { critical: "alert", warning: "alert", info: "info" } as const;

export function AlertsList({ items }: { items: Notification[] }) {
  const { actions, now, state } = useIrrigation();
  return (
    <ul className="irr-alerts">
      {items.map((n) => (
        <li key={n.id} className={`irr-alert irr-alert-${n.severity} ${n.isRead ? "" : "irr-alert-unread"}`}>
          <span className={`irr-alertIcon irr-sevbg-${n.severity}`}><Icon name={ICON[n.severity]} size={18} /></span>
          <div className="irr-alertBody">
            <div className="irr-alertTitle"><b>{n.title}</b><span className={`irr-sevtag irr-sevtag-${n.severity}`}>{n.severity}</span>{!n.isRead && <span className="irr-newtag">New</span>}</div>
            <p>{n.message}</p>
            <small className="irr-sub" title={fmtDateTime(n.createdAt)}>{relTime(n.createdAt, now)} · {fmtDateTime(n.createdAt)}{n.zoneId ? ` · ${state.zones.find((z) => z.id === n.zoneId)?.name ?? n.zoneId}` : ""}</small>
          </div>
          <div className="irr-rowActions">
            {!n.isRead && <IconButton icon="check" label="Mark as read" onClick={() => actions.markRead(n.id)} />}
            <IconButton icon="trash" label="Remove notification" onClick={() => actions.removeNotification(n.id)} />
          </div>
        </li>
      ))}
    </ul>
  );
}
