"use client";

import { Icon } from "./icons";
import { NAV } from "./nav";
import { useIrrigation } from "@/lib/irrigation/store";
import { unreadCount } from "@/lib/irrigation/notificationService";
import { currentPath, resolve } from "@/shims/site";

/** Barre d'onglets du module (remplace la sidebar : le menu du site PHP reste celui de l'AQUINTIQ). */
export function SubNav() {
  const { state } = useIrrigation();
  const unread = unreadCount(state);
  const path = currentPath();
  return (
    <nav className="irr-subnav" aria-label="Sections de l'irrigation">
      {NAV.map((n) => {
        const active = n.href === path;
        return (
          <a key={n.href} href={resolve(n.href)} className={`irr-tab ${active ? "irr-tab-on" : ""}`} aria-current={active ? "page" : undefined}>
            <Icon name={n.icon} size={16} />
            <span>{n.label}</span>
            {n.href.endsWith("/alerts") && unread > 0 && <b className="irr-navBadge">{unread}</b>}
          </a>
        );
      })}
    </nav>
  );
}
