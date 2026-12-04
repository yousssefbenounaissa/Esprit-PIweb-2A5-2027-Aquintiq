"use client";

import { useState } from "react";
import { Button, Card, EmptyState, PageHeader, Segmented, useConfirm } from "../ui";
import { AlertsList } from "../AlertsList";
import { useIrrigation } from "@/lib/irrigation/store";

type Filter = "all" | "unread" | "critical" | "warning" | "info";

export function AlertsView() {
  const { state, actions } = useIrrigation();
  const [filter, setFilter] = useState<Filter>("all");
  const { confirm, dialog } = useConfirm();
  const all = state.notifications;
  const unread = all.filter((n) => !n.isRead).length;
  const count = (s: string) => all.filter((n) => n.severity === s).length;
  const items = all.filter((n) => (filter === "all" ? true : filter === "unread" ? !n.isRead : n.severity === filter));
  return (
    <>
      <PageHeader title="Alerts & notifications" subtitle={unread ? `${unread} unread` : "Everything is read"} actions={<>
        <Button variant="secondary" icon="checkCircle" disabled={!unread} onClick={() => actions.markAllRead()}>Mark all as read</Button>
        <Button variant="ghost" icon="trash" disabled={!all.length} onClick={() => confirm({ title: "Clear notification history?", message: "All notifications will be permanently removed.", confirmLabel: "Clear all", danger: true, onConfirm: () => actions.clearNotifications() })}>Clear history</Button>
      </>} />
      <Card>
        <div className="irr-filters">
          <Segmented label="Filter notifications" value={filter} onChange={setFilter} options={[
            { value: "all", label: `All (${all.length})` }, { value: "unread", label: `Unread (${unread})` }, { value: "critical", label: `Critical (${count("critical")})` }, { value: "warning", label: `Warnings (${count("warning")})` }, { value: "info", label: `Info (${count("info")})` },
          ]} />
        </div>
        {items.length === 0 ? <EmptyState icon="bell" title="No notifications" text={filter === "all" ? "You will be notified about tank levels, sensors and irrigation events." : "Nothing matches this filter."} /> : <AlertsList items={items} />}
      </Card>
      {dialog}
    </>
  );
}
