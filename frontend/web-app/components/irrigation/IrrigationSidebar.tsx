"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { Icon } from "./icons";
import { Logo } from "./Logo";
import { NAV, isActive } from "./nav";
import { useIrrigation } from "@/lib/irrigation/store";
import { unreadCount } from "@/lib/irrigation/notificationService";

export function IrrigationSidebar({ open, onClose }: { open: boolean; onClose: () => void }) {
  const pathname = usePathname();
  const { state } = useIrrigation();
  const unread = unreadCount(state);
  return (
    <>
      <div className={`irr-scrim ${open ? "irr-scrim-on" : ""}`} onClick={onClose} aria-hidden />
      <aside className={`irr-sidebar ${open ? "irr-sidebar-open" : ""}`} aria-label="Irrigation navigation">
        <div className="irr-sidebarTop">
          <Logo />
          <button className="irr-iconbtn irr-onlyMobile" aria-label="Close menu" onClick={onClose}><Icon name="x" size={18} /></button>
        </div>
        <nav>
          <ul>
            {NAV.map((n) => {
              const active = isActive(pathname, n.href);
              return (
                <li key={n.href}>
                  <Link href={n.href} className={`irr-navlink ${active ? "irr-navlink-on" : ""}`} aria-current={active ? "page" : undefined} onClick={onClose}>
                    <Icon name={n.icon} size={18} />
                    <span>{n.label}</span>
                    {n.href.endsWith("/alerts") && unread > 0 && <b className="irr-navBadge">{unread}</b>}
                  </Link>
                </li>
              );
            })}
          </ul>
        </nav>
        <div className="irr-sidebarFoot">
          <div className="irr-simCard">
            <Icon name="flask" size={16} />
            <div>
              <strong>Simulation mode</strong>
              <p>Sensors, pump and weather are simulated. No real hardware is connected.</p>
            </div>
          </div>
        </div>
      </aside>
    </>
  );
}
