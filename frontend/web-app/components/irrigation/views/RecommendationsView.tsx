"use client";

import { useMemo, useState } from "react";
import { Card, EmptyState, PageHeader, Segmented } from "../ui";
import { RecommendationCard } from "../RecommendationCard";
import { AssistantPanel } from "../AssistantPanel";
import { SimulationBanner } from "../SimulationBanner";
import { useIrrigation } from "@/lib/irrigation/store";
import { buildRecommendations } from "@/lib/irrigation/recommendationService";
import type { Priority } from "@/types/irrigation";

export function RecommendationsView() {
  const { state, now } = useIrrigation();
  const [p, setP] = useState<"all" | Priority>("all");
  const recs = useMemo(() => buildRecommendations(state, now), [state, now]);
  const shown = recs.filter((r) => p === "all" || r.priority === p);
  return (
    <>
      <PageHeader title="Smart recommendations" subtitle="Rule-based advice computed from your zones, tank, schedules and (sample) weather" />
      <SimulationBanner />
      <div className="irr-grid2 irr-grid2-rec">
        <div className="irr-stack">
          <Segmented label="Priority" value={p} onChange={setP} options={[{ value: "all", label: `All (${recs.length})` }, { value: "high", label: "High" }, { value: "medium", label: "Medium" }, { value: "low", label: "Low" }]} />
          {shown.length === 0 ? <Card><EmptyState icon="sparkles" title="No recommendations" text="Everything looks good — or you dismissed them all." /></Card> : shown.map((r) => <RecommendationCard key={r.id} rec={r} />)}
        </div>
        <AssistantPanel />
      </div>
    </>
  );
}
