"use client";

import { useEffect, useRef, useState } from "react";

function useWidth<T extends HTMLElement>() {
  const ref = useRef<T>(null);
  const [w, setW] = useState(0);
  useEffect(() => {
    if (!ref.current) return;
    const ro = new ResizeObserver(([e]) => setW(Math.floor(e.contentRect.width)));
    ro.observe(ref.current);
    return () => ro.disconnect();
  }, []);
  return [ref, w] as const;
}

export interface ChartSeries { name: string; color: string; values: number[] }
interface ChartProps {
  labels: string[];
  series: ChartSeries[];
  height?: number;
  format?: (v: number) => string;
  ariaLabel: string;
}

function niceMax(v: number) {
  if (v <= 0) return 10;
  const p = Math.pow(10, Math.floor(Math.log10(v)));
  const n = v / p;
  return (n <= 1 ? 1 : n <= 2 ? 2 : n <= 5 ? 5 : 10) * p;
}

function Frame({ labels, series, height = 260, format = String, ariaLabel, kind }: ChartProps & { kind: "line" | "bar" }) {
  const [ref, width] = useWidth<HTMLDivElement>();
  const [hover, setHover] = useState<number | null>(null);
  const m = { l: 46, r: 12, t: 12, b: 28 };
  const iw = Math.max(10, width - m.l - m.r);
  const ih = height - m.t - m.b;
  const max = niceMax(Math.max(0, ...series.flatMap((s) => s.values)));
  const n = labels.length;
  const x = (i: number) => (kind === "bar" ? m.l + ((i + 0.5) / n) * iw : m.l + (n <= 1 ? iw / 2 : (i / (n - 1)) * iw));
  const y = (v: number) => m.t + ih - (v / max) * ih;
  const ticks = [0, 0.25, 0.5, 0.75, 1].map((t) => t * max);
  const every = Math.max(1, Math.ceil(n / Math.max(2, Math.floor(iw / 62))));
  const onMove = (e: React.PointerEvent<SVGSVGElement>) => {
    const r = e.currentTarget.getBoundingClientRect();
    const px = e.clientX - r.left - m.l;
    const i = kind === "bar" ? Math.floor((px / iw) * n) : Math.round((px / iw) * (n - 1));
    setHover(i >= 0 && i < n ? i : null);
  };
  const bw = Math.max(2, (iw / Math.max(1, n)) * 0.7 / series.length);
  return (
    <div ref={ref} className="irr-chart" style={{ height }}>
      {width > 0 && (
        <svg width={width} height={height} role="img" aria-label={ariaLabel} onPointerMove={onMove} onPointerLeave={() => setHover(null)}>
          {ticks.map((t) => (
            <g key={t}>
              <line x1={m.l} x2={width - m.r} y1={y(t)} y2={y(t)} className="irr-grid" />
              <text x={m.l - 8} y={y(t) + 4} textAnchor="end" className="irr-axis">{t >= 1000 ? `${Math.round(t / 100) / 10}k` : Math.round(t)}</text>
            </g>
          ))}
          {labels.map((l, i) => i % every === 0 && <text key={i} x={x(i)} y={height - 8} textAnchor="middle" className="irr-axis">{l}</text>)}
          {kind === "line" && series.map((s, si) => {
            const pts = s.values.map((v, i) => `${x(i)},${y(v)}`);
            const area = `M${x(0)},${y(0)} L${pts.join(" L")} L${x(n - 1)},${y(0)} Z`;
            return (
              <g key={s.name}>
                {si === 0 && <path d={area} fill={s.color} opacity={0.12} />}
                <polyline points={pts.join(" ")} fill="none" stroke={s.color} strokeWidth={2.4} strokeLinejoin="round" strokeLinecap="round" />
                {n <= 40 && s.values.map((v, i) => <circle key={i} cx={x(i)} cy={y(v)} r={hover === i ? 5 : 2.5} fill="#fff" stroke={s.color} strokeWidth={2} />)}
              </g>
            );
          })}
          {kind === "bar" && series.map((s, si) => s.values.map((v, i) => (
            <rect key={`${si}-${i}`} x={x(i) - (bw * series.length) / 2 + si * bw} y={y(v)} width={bw} height={Math.max(0, m.t + ih - y(v))} rx={Math.min(4, bw / 2)} fill={s.color} opacity={hover === null || hover === i ? 1 : 0.45} />
          )))}
          {hover !== null && kind === "line" && <line x1={x(hover)} x2={x(hover)} y1={m.t} y2={m.t + ih} className="irr-cursor" />}
        </svg>
      )}
      {hover !== null && width > 0 && (
        <div className="irr-tip" style={{ left: Math.min(Math.max(8, x(hover) - 70), width - 150), top: 6 }} role="tooltip">
          <strong>{labels[hover]}</strong>
          {series.map((s) => <div key={s.name}><i style={{ background: s.color }} />{s.name}: <b>{format(s.values[hover] ?? 0)}</b></div>)}
        </div>
      )}
    </div>
  );
}
export const LineChart = (p: ChartProps) => <Frame {...p} kind="line" />;
export const BarChart = (p: ChartProps) => <Frame {...p} kind="bar" />;

export function Legend({ series }: { series: { name: string; color: string }[] }) {
  return <div className="irr-legend">{series.map((s) => <span key={s.name}><i style={{ background: s.color }} />{s.name}</span>)}</div>;
}

/** Horizontal comparison bars */
export function HBars({ rows, format = String, color = "#1E88E5" }: { rows: { name: string; value: number; sub?: string }[]; format?: (v: number) => string; color?: string }) {
  const max = Math.max(1, ...rows.map((r) => r.value));
  return (
    <ul className="irr-hbars">
      {rows.map((r) => (
        <li key={r.name}>
          <div className="irr-hbarHead"><span>{r.name}</span><b>{format(r.value)}</b></div>
          <div className="irr-hbarTrack"><div style={{ width: `${(r.value / max) * 100}%`, background: color }} /></div>
          {r.sub && <small>{r.sub}</small>}
        </li>
      ))}
    </ul>
  );
}

/** Semicircle moisture gauge with min/target markers */
export function Gauge({ value, min, target, max, tone, size = 150 }: { value: number; min: number; target: number; max: number; tone: string; size?: number }) {
  const r = 52, cx = 70, cy = 70;
  const pt = (pct: number, rad = r) => {
    const a = Math.PI * (1 - pct / 100);
    return [cx + rad * Math.cos(a), cy - rad * Math.sin(a)];
  };
  const arc = (from: number, to: number) => {
    const [x1, y1] = pt(from), [x2, y2] = pt(to);
    return `M${x1},${y1} A${r},${r} 0 ${to - from > 50 ? 1 : 0} 1 ${x2},${y2}`;
  };
  const mark = (pct: number, color: string) => {
    const [x1, y1] = pt(pct, r - 9), [x2, y2] = pt(pct, r + 9);
    return <line key={pct + color} x1={x1} y1={y1} x2={x2} y2={y2} stroke={color} strokeWidth={2.5} strokeLinecap="round" />;
  };
  return (
    <svg width={size} height={size * 0.62} viewBox="0 0 140 86" role="img" aria-label={`Soil moisture ${Math.round(value)}%, minimum ${min}%, target ${target}%`}>
      <path d={arc(0, 100)} fill="none" stroke="var(--irr-track)" strokeWidth={11} strokeLinecap="round" />
      <path d={arc(0, Math.max(1, Math.min(100, value)))} fill="none" stroke={tone} strokeWidth={11} strokeLinecap="round" />
      {mark(min, "#F9A825")}
      {mark(target, "#2E7D32")}
      {mark(max, "#E53935")}
      <text x={cx} y={66} textAnchor="middle" className="irr-gaugeVal">{Math.round(value)}%</text>
    </svg>
  );
}
