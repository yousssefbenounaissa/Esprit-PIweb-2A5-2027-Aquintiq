"use client";

import { useEffect, useMemo, useState } from "react";
import { usePathname, useRouter } from "@/shims/navigation";
import { Badge, Button, Card, EmptyState, IconButton, Modal, PageHeader, ProgressBar, Toggle, useConfirm } from "../ui";
import { Icon } from "../icons";
import { ZoneForm } from "../ZoneForm";
import { CropProfilesCard } from "../CropProfilesCard";
import { SimulationBanner } from "../SimulationBanner";
import { useIrrigation } from "@/lib/irrigation/store";
import { moistureStatus, zoneStatusLabel } from "@/lib/irrigation/status";
import { relTime } from "@/lib/irrigation/utils";
import { opsBetween, totals } from "@/lib/irrigation/waterService";
import { addDays, ymd } from "@/lib/irrigation/utils";

export function ZonesView() {
  const { state, actions, now, fmt } = useIrrigation();
  const router = useRouter();
  const pathname = usePathname();
  const [form, setForm] = useState<{ open: boolean; id: string | null }>({ open: false, id: null });
  const [detail, setDetail] = useState<string | null>(null);
  const [q, setQ] = useState("");
  const { confirm, dialog } = useConfirm();

  useEffect(() => {
    if (new URLSearchParams(window.location.search).get("new") === "1") {
      setForm({ open: true, id: null });
      router.replace(pathname);
    }
  }, [router, pathname]);

  const list = useMemo(() => state.zones.filter((z) => `${z.name} ${z.cropType} ${z.id}`.toLowerCase().includes(q.trim().toLowerCase())), [state.zones, q]);
  const d = state.zones.find((z) => z.id === detail);
  const dStats = d ? totals(opsBetween(state, ymd(addDays(new Date(now), -29)), ymd(new Date(now))).filter((o) => o.zoneId === d.id)) : null;
  const totalArea = state.zones.reduce((a, z) => a + z.area, 0);

  return (
    <>
      <PageHeader title="Fields & zones" subtitle={`${state.zones.length} zones · ${fmt.area(totalArea)} cultivated`} actions={<Button icon="plus" onClick={() => setForm({ open: true, id: null })}>Add zone</Button>} />
      <SimulationBanner />
      <div className="irr-toolbar">
        <label className="irr-search"><Icon name="search" size={16} /><input aria-label="Search zones" placeholder="Search zones or crops…" value={q} onChange={(e) => setQ(e.target.value)} /></label>
      </div>
      {list.length === 0 ? (
        <Card><EmptyState icon="zones" title={q ? "No zone matches your search" : "No zones yet"} text={q ? undefined : "Add your first agricultural zone to start irrigating."} action={!q ? <Button icon="plus" onClick={() => setForm({ open: true, id: null })}>Add zone</Button> : undefined} /></Card>
      ) : (
        <Card className="irr-flush">
          <div className="irr-tableWrap">
            <table className="irr-table irr-table-zones">
              <thead><tr><th>Zone</th><th>Crop</th><th>Area</th><th>Soil moisture</th><th>Thresholds</th><th>Sensor / valve</th><th>Status</th><th>Auto</th><th><span className="irr-srOnly">Actions</span></th></tr></thead>
              <tbody>
                {list.map((z) => {
                  const s = moistureStatus(state, z);
                  return (
                    <tr key={z.id}>
                      <td data-label="Zone"><b>{z.name}</b><span className="irr-sub">{z.id}</span></td>
                      <td data-label="Crop">{z.cropType}</td>
                      <td data-label="Area">{fmt.area(z.area)}</td>
                      <td data-label="Soil moisture" className="irr-moistCell"><b>{Math.round(z.soilMoisture)}%</b> <Badge tone={s.tone}>{s.label}</Badge><ProgressBar value={z.soilMoisture} tone={s.tone} label={`${z.name} moisture`} markers={[{ at: z.minMoisture, label: "Min" }, { at: z.targetMoisture, label: "Target" }]} /></td>
                      <td data-label="Thresholds">{z.minMoisture} / {z.targetMoisture} / {z.maxMoisture}%</td>
                      <td data-label="Sensor / valve">{z.sensorId} / {z.valveId}</td>
                      <td data-label="Status"><Badge tone={z.irrigationStatus === "irrigating" ? "blue" : z.irrigationStatus === "blocked" ? "orange" : "gray"}>{zoneStatusLabel(z)}</Badge><span className="irr-sub">Last: {relTime(z.lastIrrigation, now)}</span></td>
                      <td data-label="Auto"><Toggle label={`Automatic irrigation for ${z.name}`} checked={z.autoEnabled} onChange={() => actions.toggleZoneAuto(z.id)} /></td>
                      <td className="irr-actionsCell">
                        <IconButton icon="eye" label={`View ${z.name}`} onClick={() => setDetail(z.id)} />
                        <IconButton icon="edit" label={`Edit ${z.name}`} onClick={() => setForm({ open: true, id: z.id })} />
                        <IconButton icon="trash" label={`Delete ${z.name}`} onClick={() => confirm({ title: `Delete ${z.name}?`, message: "The zone, its schedules and its sensor assignment will be removed. Irrigation history is kept.", confirmLabel: "Delete zone", danger: true, onConfirm: () => actions.deleteZone(z.id) })} />
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
        </Card>
      )}
      <CropProfilesCard />
      <ZoneForm open={form.open} onClose={() => setForm({ open: false, id: null })} editing={state.zones.find((z) => z.id === form.id) ?? null} />
      <Modal open={!!d} title={d?.name ?? ""} onClose={() => setDetail(null)} footer={d && <><Button variant="secondary" icon="edit" onClick={() => { setForm({ open: true, id: d.id }); setDetail(null); }}>Configure thresholds</Button></>}>
        {d && dStats && (
          <dl className="irr-kv">
            <div><dt>Zone ID</dt><dd>{d.id}</dd></div>
            <div><dt>Crop</dt><dd>{d.cropType}</dd></div>
            <div><dt>Cultivated area</dt><dd>{fmt.area(d.area)}</dd></div>
            <div><dt>Soil moisture</dt><dd>{d.soilMoisture.toFixed(1)}% <Badge tone="orange" icon="flask">Simulated</Badge></dd></div>
            <div><dt>Min / target / max</dt><dd>{d.minMoisture}% / {d.targetMoisture}% / {d.maxMoisture}%</dd></div>
            <div><dt>Max duration</dt><dd>{d.maxDurationMin} min</dd></div>
            <div><dt>Sensor · valve</dt><dd>{d.sensorId} · {d.valveId} ({d.valveStatus})</dd></div>
            <div><dt>Automatic irrigation</dt><dd>{d.autoEnabled ? "Enabled" : "Disabled"}</dd></div>
            <div><dt>Last irrigation</dt><dd>{relTime(d.lastIrrigation, now)}</dd></div>
            <div><dt>Last 30 days</dt><dd>{fmt.vol(dStats.used)} in {dStats.count} operations</dd></div>
          </dl>
        )}
      </Modal>
      {dialog}
    </>
  );
}
