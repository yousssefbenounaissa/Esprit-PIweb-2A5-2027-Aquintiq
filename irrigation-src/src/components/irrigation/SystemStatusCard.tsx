"use client";

import { Badge, Card, CardHeader, SimTag, StatusDot } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { sensorSummary } from "@/lib/irrigation/sensorService";
import { relTime } from "@/lib/irrigation/utils";

export function SystemStatusCard() {
  const { state, now, fmt } = useIrrigation();
  const sum = sensorSummary(state);
  const openValves = state.zones.filter((z) => z.valveStatus === "open").length;
  const last = state.operations.find((o) => o.status !== "running" && o.status !== "cancelled");
  const rows: [string, React.ReactNode][] = [
    ["Water pump", <span key="p" className="irr-inline"><StatusDot tone={state.pump.status === "on" ? "blue" : state.pump.status === "fault" ? "red" : "gray"} pulse={state.pump.status === "on"} />{state.pump.status.toUpperCase()} · {state.pump.mode}</span>],
    ["Connected sensors", <span key="s" className="irr-inline"><StatusDot tone={sum.offline ? "orange" : "green"} />{sum.online} / {sum.total} online</span>],
    ["Tank capacity", `${fmt.vol(state.tank.capacity)} (${fmt.vol(state.tank.currentLevel)} available)`],
    ["Active valves", `${openValves} open / ${state.zones.length}`],
    ["Last irrigation", last ? `${state.zones.find((z) => z.id === last.zoneId)?.name ?? last.zoneId} · ${relTime(last.startTime, now)}` : "—"],
    ["Data source", <Badge key="d" tone="orange" icon="flask">Simulation</Badge>],
  ];
  return (
    <Card>
      <CardHeader title="Irrigation system status" icon="gauge" action={<SimTag />} />
      <dl className="irr-kv">{rows.map(([k, v]) => <div key={k}><dt>{k}</dt><dd>{v}</dd></div>)}</dl>
    </Card>
  );
}
