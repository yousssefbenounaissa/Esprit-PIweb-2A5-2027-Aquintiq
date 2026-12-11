/**
 * Pont entre le module React et le site PHP.
 * Le module écrit ses liens comme /dashboard/irrigation/<vue> ; PHP fournit la vraie URL de chaque vue
 * (Front Office : index.php?page=irrigation-<vue> — Back Office : index.php?page=admin-irrigation&view=<vue>).
 */
export type ViewKey = "overview" | "control" | "planning" | "zones" | "water" | "history" | "alerts" | "recommendations" | "settings";

let links: Record<string, string> = {};
let current: ViewKey = "overview";

export function configureSite(l: Record<string, string>, view: ViewKey) {
  links = l;
  current = view;
}
export const currentView = () => current;
export const currentPath = () => (current === "overview" ? "/dashboard/irrigation" : `/dashboard/irrigation/${current}`);

/** "/dashboard/irrigation/planning?new=1" → "index.php?page=irrigation-planning&new=1" */
export function resolve(href: string): string {
  const m = /^\/dashboard\/irrigation(?:\/([a-z]+))?(?:\?(.*))?$/.exec(href);
  if (!m) return href;
  const base = links[m[1] ?? "overview"] ?? "#";
  return m[2] ? `${base}${base.includes("?") ? "&" : "?"}${m[2]}` : base;
}
export const viewHref = (v: string) => links[v] ?? "#";
