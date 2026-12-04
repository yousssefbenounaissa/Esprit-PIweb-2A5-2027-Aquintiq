"use client";

import { Card, CardHeader, PageHeader, Badge } from "../ui";
import { Icon } from "../icons";
import { SimulationBanner } from "../SimulationBanner";
import { PumpControl } from "../PumpControl";
import { ZoneCard } from "../ZoneCard";
import { WaterTankIndicator } from "../WaterTankIndicator";
import { useIrrigation } from "@/lib/irrigation/store";
import { sensorUsable, zoneSensor } from "@/lib/irrigation/engine";
import { CRITICAL_TANK_PCT } from "@/lib/irrigation/constants";

export function ControlView() {
  const { state, fmt } = useIrrigation();
  const offline = state.zones.filter((z) => !sensorUsable(zoneSensor(state, z)));
  const lowTank = state.tank.percentage < state.settings.automation.minTankLevel;
  const rules = [
    { ok: state.tank.percentage > CRITICAL_TANK_PCT, text: `Block irrigation when tank ≤ ${CRITICAL_TANK_PCT}% (now ${state.tank.percentage.toFixed(0)}%)` },
    { ok: true, text: "Stop when soil reaches its target moisture" },
    { ok: true, text: "Stop when the maximum irrigation duration is exceeded" },
    { ok: offline.length === 0, text: offline.length ? `Sensor offline: ${offline.map((z) => z.name.split(" — ")[0]).join(", ")}` : "All zone sensors are online" },
    { ok: true, text: "One zone at a time on the single pump" },
  ];
  return (
    <>
      <PageHeader title="Irrigation control" subtitle="Run the pump manually, or let the system decide automatically." />
      <SimulationBanner extra="Starting or stopping the pump here never sends a command to real hardware." />
      {(lowTank || offline.length > 0) && (
        <div className="irr-alertBox irr-alertBox-orange" role="alert">
          <Icon name="alert" size={16} />
          <span>{lowTank && `Water tank is at ${state.tank.percentage.toFixed(0)}% — below the ${state.settings.automation.minTankLevel}% minimum for automatic irrigation. `}{offline.length > 0 && `${offline.length} zone sensor(s) offline — their moisture cannot be monitored.`}</span>
        </div>
      )}
      <div className="irr-grid2 irr-grid2-control">
        <PumpControl />
        <div className="irr-stack">
          <Card>
            <CardHeader title="Water tank" icon="tank" />
            <div className="irr-tankRow">
              <WaterTankIndicator percentage={state.tank.percentage} minPct={state.settings.automation.minTankLevel} height={150} />
              <div>
                <strong className="irr-big">{fmt.vol(state.tank.currentLevel)}</strong>
                <p className="irr-sub">of {fmt.vol(state.tank.capacity)}</p>
                <Badge tone={state.tank.percentage <= CRITICAL_TANK_PCT ? "red" : lowTank ? "orange" : "green"}>{state.tank.percentage <= CRITICAL_TANK_PCT ? "Critical" : lowTank ? "Low" : "Sufficient"}</Badge>
              </div>
            </div>
          </Card>
          <Card>
            <CardHeader title="Safety rules" icon="alert" />
            <ul className="irr-rules">{rules.map((r) => <li key={r.text} className={r.ok ? "" : "irr-rule-bad"}><Icon name={r.ok ? "checkCircle" : "alert"} size={15} />{r.text}</li>)}</ul>
          </Card>
        </div>
      </div>
      <h2 className="irr-sectionTitle">Irrigation zones</h2>
      <div className="irr-zoneGrid">{state.zones.map((z) => <ZoneCard key={z.id} zone={z} />)}</div>
    </>
  );
}
