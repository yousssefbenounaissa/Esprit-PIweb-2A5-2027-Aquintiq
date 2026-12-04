import { Icon } from "./icons";

export function SimulationBanner({ extra }: { extra?: string }) {
  return (
    <div className="irr-banner" role="note">
      <Icon name="flask" size={16} />
      <span>
        <b>Simulation mode.</b> All sensor readings, pump activity and weather are demo data — no physical device is being controlled.
        {extra ? ` ${extra}` : ""}
      </span>
    </div>
  );
}
