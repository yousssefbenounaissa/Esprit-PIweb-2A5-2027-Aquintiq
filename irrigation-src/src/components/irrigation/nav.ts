import type { IconName } from "./icons";

export const BASE = "/dashboard/irrigation";
export const NAV: { href: string; label: string; icon: IconName; title: string }[] = [
  { href: BASE, label: "Overview", icon: "overview", title: "Irrigation Overview" },
  { href: `${BASE}/control`, label: "Irrigation Control", icon: "control", title: "Irrigation Control" },
  { href: `${BASE}/planning`, label: "Irrigation Planning", icon: "calendar", title: "Irrigation Planning" },
  { href: `${BASE}/zones`, label: "Field & Zone Management", icon: "zones", title: "Field & Zone Management" },
  { href: `${BASE}/water`, label: "Water Consumption", icon: "droplet", title: "Water Consumption" },
  { href: `${BASE}/history`, label: "Irrigation History", icon: "history", title: "Irrigation History" },
  { href: `${BASE}/alerts`, label: "Alerts & Notifications", icon: "bell", title: "Alerts & Notifications" },
  { href: `${BASE}/recommendations`, label: "Smart Recommendations", icon: "sparkles", title: "Smart Recommendations" },
  { href: `${BASE}/settings`, label: "Settings", icon: "settings", title: "Settings" },
];

export const isActive = (pathname: string, href: string) => (href === BASE ? pathname === BASE : pathname === href || pathname.startsWith(`${href}/`));
export const titleFor = (pathname: string) => NAV.find((n) => isActive(pathname, n.href))?.title ?? "Irrigation";
