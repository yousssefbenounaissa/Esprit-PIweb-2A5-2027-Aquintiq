"use client";

import Link from "@/shims/link";
import type { Recommendation } from "@/types/irrigation";
import { Badge, Button, Card } from "./ui";
import { Icon } from "./icons";
import { useIrrigation } from "@/lib/irrigation/store";
import { fmtDate } from "@/lib/irrigation/utils";

const TONE = { high: "red", medium: "orange", low: "green" } as const;

export function RecommendationCard({ rec }: { rec: Recommendation }) {
  const { state, actions } = useIrrigation();
  const zone = rec.zoneId ? state.zones.find((z) => z.id === rec.zoneId) : undefined;
  return (
    <Card className={`irr-rec irr-rec-${rec.priority}`}>
      <div className="irr-recTop"><Badge tone={TONE[rec.priority]}>{rec.priority} priority</Badge>{zone && <Badge tone="gray">{zone.name}</Badge>}<span className="irr-sub">{fmtDate(rec.createdAt)}</span></div>
      <h3>{rec.title}</h3>
      <p>{rec.explanation}</p>
      <p className="irr-recAction"><Icon name="sparkles" size={14} /><b>Suggested:</b> {rec.suggestedAction}</p>
      <div className="irr-btnRow">
        {rec.actionHref && <Link href={rec.actionHref} className="irr-btn irr-btn-secondary irr-btn-sm">Take action</Link>}
        <Button size="sm" variant="ghost" onClick={() => actions.dismissRecommendation(rec.id)}>Dismiss</Button>
      </div>
    </Card>
  );
}
