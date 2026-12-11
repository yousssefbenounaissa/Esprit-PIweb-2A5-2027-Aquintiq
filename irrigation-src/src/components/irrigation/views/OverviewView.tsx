"use client";

import { useState } from "react";
import { useRouter } from "@/shims/navigation";
import { Button, PageHeader, useConfirm } from "../ui";
import { SimulationBanner } from "../SimulationBanner";
import { OverviewCards } from "../OverviewCards";
import { IrrigationChart } from "../IrrigationChart";
import { SoilMoistureCard } from "../SoilMoistureCard";
import { SystemStatusCard } from "../SystemStatusCard";
import { ActivityFeed } from "../ActivityFeed";
import { WeatherCard } from "../WeatherCard";
import { StartIrrigationDialog } from "../StartIrrigationDialog";
import { BASE } from "../nav";
import { useIrrigation } from "@/lib/irrigation/store";

export function OverviewView() {
  const router = useRouter();
  const { state, actions } = useIrrigation();
  const [start, setStart] = useState(false);
  const { confirm, dialog } = useConfirm();
  const on = state.pump.status === "on";
  return (
    <>
      <PageHeader
        title="Irrigation overview"
        subtitle={`${state.settings.farmName} · live view of water, soil and pump status`}
        actions={
          <>
            <Button icon="play" onClick={() => setStart(true)} disabled={on}>Start irrigation</Button>
            <Button variant="danger" icon="stop" disabled={!on} onClick={() => confirm({ title: "Stop irrigation?", message: "The running simulated operation will be stopped and saved to history.", confirmLabel: "Stop irrigation", danger: true, onConfirm: () => actions.stopIrrigation() })}>Stop irrigation</Button>
            <Button variant="secondary" icon="calendar" onClick={() => router.push(`${BASE}/planning?new=1`)}>Create schedule</Button>
            <Button variant="secondary" icon="plus" onClick={() => router.push(`${BASE}/zones?new=1`)}>Add new zone</Button>
            <Button variant="ghost" icon="history" onClick={() => router.push(`${BASE}/history`)}>View history</Button>
          </>
        }
      />
      <SimulationBanner />
      <OverviewCards />
      <div className="irr-grid2">
        <IrrigationChart />
        <SoilMoistureCard />
      </div>
      <div className="irr-grid3">
        <SystemStatusCard />
        <ActivityFeed />
        <WeatherCard />
      </div>
      <StartIrrigationDialog open={start} onClose={() => setStart(false)} />
      {dialog}
    </>
  );
}
