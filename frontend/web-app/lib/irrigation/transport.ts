/**
 * IoT communication layer (hardware-ready).
 * The UI never talks to devices directly: services emit `DeviceCommand`s through a
 * `DeviceTransport`. Today only `SimulationTransport` exists and it never touches hardware.
 * Later, implement RestTransport / MqttTransport (ESP32, Arduino gateways) against the same interface.
 */
export type DeviceCommand =
  | { kind: "pump"; action: "start" | "stop"; deviceId: string }
  | { kind: "valve"; action: "open" | "close"; valveId: string };

export interface CommandAck {
  accepted: boolean;
  simulated: boolean;
  message: string;
}
export interface TelemetryMessage {
  sensorId: string;
  value: number;
  unit: string;
  timestamp: string;
}
export type TransportStatus = "simulation" | "connected" | "disconnected";

export interface DeviceTransport {
  readonly kind: "simulation" | "rest" | "mqtt";
  status(): TransportStatus;
  connect(): Promise<void>;
  disconnect(): Promise<void>;
  publishCommand(cmd: DeviceCommand): Promise<CommandAck>;
  subscribe(handler: (msg: TelemetryMessage) => void): () => void;
}

export class SimulationTransport implements DeviceTransport {
  readonly kind = "simulation" as const;
  status(): TransportStatus {
    return "simulation";
  }
  async connect() {}
  async disconnect() {}
  async publishCommand(cmd: DeviceCommand): Promise<CommandAck> {
    return { accepted: true, simulated: true, message: `Simulated ${cmd.kind} ${cmd.action} — no hardware contacted` };
  }
  subscribe() {
    return () => {};
  }
}

class NotConfigured implements DeviceTransport {
  constructor(readonly kind: "rest" | "mqtt") {}
  status(): TransportStatus {
    return "disconnected";
  }
  async connect() {
    throw new Error(`${this.kind.toUpperCase()} transport is not configured yet.`);
  }
  async disconnect() {}
  async publishCommand(): Promise<CommandAck> {
    return { accepted: false, simulated: false, message: `${this.kind.toUpperCase()} transport is not configured.` };
  }
  subscribe() {
    return () => {};
  }
}

export function createTransport(kind: "simulation" | "rest" | "mqtt"): DeviceTransport {
  return kind === "simulation" ? new SimulationTransport() : new NotConfigured(kind);
}
