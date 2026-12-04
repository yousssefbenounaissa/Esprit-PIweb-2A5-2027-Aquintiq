# AQUINTIQ — Smart Irrigation Module

## Run
```bash
cd frontend/web-app
npm install
npm run dev        # http://localhost:3000  → redirects to /dashboard/irrigation
```
`/login` and `/signup` are unchanged. The login form still calls `POST {NEXT_PUBLIC_API_URL}/auth/login`
(NestJS backend, not part of this repo) and then `router.push("/")`, which now lands on the irrigation module.
Without a backend you can open `/dashboard/irrigation` directly.

## Routes
| Route | Page |
|---|---|
| /dashboard/irrigation | Overview |
| /dashboard/irrigation/control | Pump, modes, zones, safety |
| /dashboard/irrigation/planning | Schedules + day/week/month calendar |
| /dashboard/irrigation/zones | Zones, thresholds, crop profiles |
| /dashboard/irrigation/water | Tank, consumption, efficiency |
| /dashboard/irrigation/history | Filterable history, CSV export |
| /dashboard/irrigation/alerts | Notification center |
| /dashboard/irrigation/recommendations | Recommendations + demo assistant |
| /dashboard/irrigation/settings | Settings, sensors, valves |

## Architecture
- `types/irrigation.ts` — typed models (IrrigationZone, IrrigationOperation, IrrigationSchedule, Sensor, WaterTank, Pump, Notification …).
- `lib/irrigation/` — business logic, no React: `engine.ts` (simulation, safety checks, automatic decisions),
  services (`irrigationService`, `pumpService`, `zoneService`, `sensorService`, `scheduleService`, `waterService`,
  `notificationService`, `weatherService`, `historyService`, `recommendationService`, `assistantService`),
  `transport.ts` (IoT layer: Simulation now, REST/MQTT placeholders), `seed.ts` (demo data), `store.tsx` (React provider + localStorage).
- `components/irrigation/` — UI (`irrigation.css`, prefix `irr-`), `views/` one per page.

## Simulation (important)
No hardware is connected. Sensors, pump, tank and weather are simulated and labelled as such in the UI
(1 real second = 1 simulated minute). State persists in `localStorage` (key `aquintiq.irrigation.v1`);
Settings → "Reset demo data" restores the seed. Weather is clearly-labelled sample data behind a `WeatherProvider` interface.

## Going live
Replace `advance()` in `irrigationService.ts` with telemetry, implement `DeviceTransport` (REST/MQTT) in `transport.ts`,
and implement `WeatherProvider` / `AssistantProvider` against server-side endpoints (keep API keys on the server).
