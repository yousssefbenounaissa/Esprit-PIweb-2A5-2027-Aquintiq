export function Logo({ compact }: { compact?: boolean }) {
  return (
    <span className="irr-logo">
      <svg width="30" height="30" viewBox="0 0 32 32" aria-hidden>
        <defs>
          <linearGradient id="irr-logo-g" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stopColor="#38BDF8" />
            <stop offset="1" stopColor="#2E7D32" />
          </linearGradient>
        </defs>
        <path d="M16 2.5s9.5 9.4 9.5 16A9.5 9.5 0 0 1 6.5 18.5C6.5 11.9 16 2.5 16 2.5z" fill="url(#irr-logo-g)" />
        <path d="M11.5 21.5c2-1 4.5-4 8.5-8.5M14 22c1.6.4 3.2.2 4.5-.5" stroke="#fff" strokeWidth="1.8" strokeLinecap="round" fill="none" />
      </svg>
      {!compact && <span className="irr-logoText">AQUINTIQ</span>}
    </span>
  );
}
