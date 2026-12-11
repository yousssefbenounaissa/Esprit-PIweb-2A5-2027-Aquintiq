"use client";

import Link from "@/shims/link";
import { Badge, Card, CardHeader, ProgressBar, SimTag } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { moistureStatus } from "@/lib/irrigation/status";
import { BASE } from "./nav";

export function SoilMoistureCard() {
  const { state } = useIrrigation();
  return (
    <Card>
      <CardHeader title="Soil moisture by zone" subtitle="Current vs recommended range" icon="leaf" action={<SimTag />} />
      <ul className="irr-moistList">
        {state.zones.map((z) => {
          const s = moistureStatus(state, z);
          return (
            <li key={z.id}>
              <div className="irr-moistHead">
                <Link href={`${BASE}/zones`}><b>{z.name}</b></Link>
                <span className="irr-moistVal">{Math.round(z.soilMoisture)}%</span>
              </div>
              <ProgressBar value={z.soilMoisture} tone={s.tone === "gray" ? "gray" : s.tone} label={`${z.name} soil moisture`} markers={[{ at: z.minMoisture, label: "Minimum" }, { at: z.targetMoisture, label: "Target" }]} />
              <div className="irr-moistFoot">
                <span>Recommended {z.minMoisture}–{z.targetMoisture}%</span>
                <span className="irr-inline"><Badge tone={s.tone}>{s.label}</Badge>{s.needsWater ? <Badge tone="orange" icon="droplet">Irrigation needed</Badge> : <Badge tone="gray">No irrigation needed</Badge>}</span>
              </div>
            </li>
          );
        })}
      </ul>
    </Card>
  );
}
