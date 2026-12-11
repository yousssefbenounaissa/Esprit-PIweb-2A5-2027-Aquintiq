"use client";

import Link from "@/shims/link";
import { Card, CardHeader, EmptyState } from "./ui";
import { Icon, type IconName } from "./icons";
import { useIrrigation } from "@/lib/irrigation/store";
import { relTime } from "@/lib/irrigation/utils";
import { BASE } from "./nav";
import type { ActivityType } from "@/types/irrigation";

const META: Record<ActivityType, { icon: IconName; cls: string }> = {
  irrigation_started: { icon: "play", cls: "blue" },
  irrigation_completed: { icon: "checkCircle", cls: "green" },
  pump_stopped: { icon: "stop", cls: "gray" },
  low_water: { icon: "alert", cls: "orange" },
  auto_activated: { icon: "zap", cls: "green" },
  mode_changed: { icon: "control", cls: "gray" },
  schedule: { icon: "calendar", cls: "blue" },
  system: { icon: "info", cls: "gray" },
};

export function ActivityFeed({ limit = 7 }: { limit?: number }) {
  const { state, now } = useIrrigation();
  const items = state.events.slice(0, limit);
  return (
    <Card>
      <CardHeader title="Recent activity" icon="history" action={<Link className="irr-linkbtn" href={`${BASE}/history`}>View history</Link>} />
      {items.length === 0 ? <EmptyState title="No activity yet" /> : (
        <ul className="irr-feed">
          {items.map((e) => (
            <li key={e.id}>
              <span className={`irr-feedIcon irr-tone-${META[e.type].cls}`}><Icon name={META[e.type].icon} size={14} /></span>
              <span className="irr-feedText">{e.message}</span>
              <time className="irr-sub" dateTime={e.createdAt}>{relTime(e.createdAt, now)}</time>
            </li>
          ))}
        </ul>
      )}
    </Card>
  );
}
