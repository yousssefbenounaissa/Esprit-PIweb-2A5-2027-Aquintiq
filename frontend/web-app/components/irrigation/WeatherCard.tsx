"use client";

import { Badge, Card, CardHeader } from "./ui";
import { Icon } from "./icons";
import { useIrrigation } from "@/lib/irrigation/store";
import { rainPostponement } from "@/lib/irrigation/weatherService";

export function WeatherCard() {
  const { state } = useIrrigation();
  const w = state.weather;
  const rain = rainPostponement(w, state.settings);
  return (
    <Card>
      <CardHeader title="Weather-aware irrigation" subtitle={w.source} icon="sun" action={<Badge tone="orange" icon="flask">{w.isSample ? "Sample data" : "Live"}</Badge>} />
      <div className="irr-weatherNow">
        <Icon name={w.rainProbability >= 50 ? "rain" : "sun"} size={34} />
        <div><strong>{w.temperature}°C</strong><span>{w.condition}</span></div>
        <dl>
          <div><dt>Humidity</dt><dd>{w.humidity}%</dd></div>
          <div><dt>Rain chance</dt><dd>{w.rainProbability}%</dd></div>
        </dl>
      </div>
      <div className="irr-forecast">
        {w.forecast.map((d) => (
          <div key={d.date} title={`${d.condition}, ${d.rainMm} mm`}>
            <small>{new Date(d.date + "T12:00").toLocaleDateString([], { weekday: "short" })}</small>
            <Icon name={d.rainProbability >= 50 ? "rain" : "sun"} size={18} />
            <b>{d.tempMax}°</b>
            <span>{d.rainProbability}%</span>
          </div>
        ))}
      </div>
      <p className={`irr-alertBox ${rain.postpone ? "irr-alertBox-orange" : "irr-alertBox-green"}`}>
        <Icon name={rain.postpone ? "alert" : "checkCircle"} size={15} />
        {rain.postpone ? rain.reason : state.settings.automation.rainRuleEnabled ? `No rain-based postponement (threshold ${state.settings.automation.rainThreshold}%).` : "Rain rule is disabled in Settings."}
      </p>
    </Card>
  );
}
