import { useId } from "react";

export function WaterTankIndicator({ percentage, label, minPct, height = 190 }: { percentage: number; label?: string; minPct?: number; height?: number }) {
  const uid = useId().replace(/:/g, "");
  const p = Math.max(0, Math.min(100, percentage));
  const top = 14, bottom = 166, inner = bottom - top;
  const y = bottom - (p / 100) * inner;
  const color = p <= 5 ? "#E53935" : minPct !== undefined && p < minPct ? "#F9A825" : "#1E88E5";
  return (
    <svg className="irr-tank" viewBox="0 0 120 180" height={height} role="img" aria-label={label ?? `Water tank ${Math.round(p)}% full`}>
      <defs>
        <clipPath id={`clip-${uid}`}><rect x="14" y={top} width="92" height={inner} rx="14" /></clipPath>
        <linearGradient id={`g-${uid}`} x1="0" y1="0" x2="0" y2="1">
          <stop offset="0" stopColor={color} stopOpacity=".85" /><stop offset="1" stopColor={color} />
        </linearGradient>
      </defs>
      <rect x="14" y={top} width="92" height={inner} rx="14" fill="var(--irr-track)" />
      <g clipPath={`url(#clip-${uid})`}>
        <rect x="14" y={y} width="92" height={bottom - y + 2} fill={`url(#g-${uid})`} className="irr-tankFill" />
        <path className="irr-wave" d={`M-20 ${y} q 20 -7 40 0 t 40 0 t 40 0 t 40 0 t 40 0 V ${y + 12} H-20 Z`} fill={color} opacity=".35" />
      </g>
      {[25, 50, 75].map((t) => (<g key={t}><line x1="14" x2="24" y1={bottom - (t / 100) * inner} y2={bottom - (t / 100) * inner} stroke="#fff" strokeOpacity=".8" strokeWidth="1.5" /></g>))}
      {minPct !== undefined && <line x1="8" x2="112" y1={bottom - (minPct / 100) * inner} y2={bottom - (minPct / 100) * inner} stroke="#F9A825" strokeDasharray="4 3" strokeWidth="1.5" />}
      <rect x="14" y={top} width="92" height={inner} rx="14" fill="none" stroke="#90A4AE" strokeWidth="2" />
      <text x="60" y={top + inner / 2 + 6} textAnchor="middle" className="irr-tankText">{Math.round(p)}%</text>
    </svg>
  );
}
