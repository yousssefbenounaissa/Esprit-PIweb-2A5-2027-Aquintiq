import { createRoot } from "react-dom/client";
import { ToastProvider } from "@/components/irrigation/ui";
import { IrrigationProvider } from "@/lib/irrigation/store";
import { SubNav } from "@/components/irrigation/SubNav";
import { OverviewView } from "@/components/irrigation/views/OverviewView";
import { ControlView } from "@/components/irrigation/views/ControlView";
import { PlanningView } from "@/components/irrigation/views/PlanningView";
import { ZonesView } from "@/components/irrigation/views/ZonesView";
import { WaterView } from "@/components/irrigation/views/WaterView";
import { HistoryView } from "@/components/irrigation/views/HistoryView";
import { AlertsView } from "@/components/irrigation/views/AlertsView";
import { RecommendationsView } from "@/components/irrigation/views/RecommendationsView";
import { SettingsView } from "@/components/irrigation/views/SettingsView";
import { configureSite, type ViewKey } from "@/shims/site";

const VIEWS: Record<ViewKey, () => JSX.Element> = {
  overview: OverviewView, control: ControlView, planning: PlanningView, zones: ZonesView, water: WaterView,
  history: HistoryView, alerts: AlertsView, recommendations: RecommendationsView, settings: SettingsView,
};

function boot() {
  const el = document.getElementById("irrigation-root");
  if (!el) return;
  const view = (el.dataset.view as ViewKey) in VIEWS ? (el.dataset.view as ViewKey) : "overview";
  let links: Record<string, string> = {};
  try { links = JSON.parse(el.dataset.links ?? "{}"); } catch { /* liens absents : les onglets pointent vers # */ }
  configureSite(links, view);
  const View = VIEWS[view];
  createRoot(el).render(
    <div className={`irr-root irr-embedded ${el.dataset.area === "back" ? "irr-area-back" : ""}`}>
      <ToastProvider>
        <IrrigationProvider>
          <SubNav />
          <div className="irr-main"><View /></div>
        </IrrigationProvider>
      </ToastProvider>
    </div>,
  );
}

if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", boot);
else boot();
