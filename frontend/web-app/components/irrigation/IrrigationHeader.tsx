"use client";

import Link from "next/link";
import { usePathname } from "next/navigation";
import { useEffect, useRef, useState, type ReactNode } from "react";
import { Icon } from "./icons";
import { Logo } from "./Logo";
import { BASE, titleFor } from "./nav";
import { Badge } from "./ui";
import { useIrrigation } from "@/lib/irrigation/store";
import { relTime } from "@/lib/irrigation/utils";
import { unreadCount } from "@/lib/irrigation/notificationService";

function Popover({ label, button, children, align = "right" }: { label: string; button: ReactNode; children: (close: () => void) => ReactNode; align?: "left" | "right" }) {
  const [open, setOpen] = useState(false);
  const ref = useRef<HTMLDivElement>(null);
  const pathname = usePathname();
  useEffect(() => setOpen(false), [pathname]);
  useEffect(() => {
    if (!open) return;
    const down = (e: MouseEvent) => !ref.current?.contains(e.target as Node) && setOpen(false);
    const key = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    document.addEventListener("mousedown", down);
    document.addEventListener("keydown", key);
    return () => { document.removeEventListener("mousedown", down); document.removeEventListener("keydown", key); };
  }, [open]);
  return (
    <div className="irr-pop" ref={ref}>
      <button type="button" className="irr-popBtn" aria-haspopup="true" aria-expanded={open} aria-label={label} onClick={() => setOpen((o) => !o)}>{button}</button>
      {open && <div className={`irr-popMenu irr-popMenu-${align}`}>{children(() => setOpen(false))}</div>}
    </div>
  );
}

export function IrrigationHeader({ onMenu }: { onMenu: () => void }) {
  const pathname = usePathname();
  const { state, actions, now } = useIrrigation();
  const unread = unreadCount(state);
  const latest = state.notifications.slice(0, 5);
  return (
    <header className="irr-header">
      <button className="irr-iconbtn irr-menuBtn" aria-label="Open menu" onClick={onMenu}><Icon name="menu" size={20} /></button>
      <span className="irr-headLogo"><Logo /></span>
      <span className="irr-headTitle">{titleFor(pathname)}</span>
      <div className="irr-headRight">
        <Popover label="Select farm" align="left" button={<><Icon name="leaf" size={16} /><span className="irr-hideSm">{state.settings.farmName}</span><Icon name="chevronDown" size={14} /></>}>
          {(close) => (
            <div className="irr-menuList" role="menu">
              <p className="irr-menuLabel">Farms</p>
              <button role="menuitemradio" aria-checked className="irr-menuItem irr-menuItem-on" onClick={close}><Icon name="check" size={14} />{state.settings.farmName}</button>
              <p className="irr-menuNote">Multi-farm management arrives with the backend. Rename this farm in Settings.</p>
              <Link href={`${BASE}/settings`} className="irr-menuItem" onClick={close}><Icon name="settings" size={14} />Farm settings</Link>
            </div>
          )}
        </Popover>

        <Popover label={`Notifications${unread ? `, ${unread} unread` : ""}`} button={<><Icon name="bell" size={19} />{unread > 0 && <b className="irr-bellBadge">{unread > 9 ? "9+" : unread}</b>}</>}>
          {(close) => (
            <div className="irr-notifMenu">
              <div className="irr-notifHead"><strong>Notifications</strong>{unread > 0 && <button className="irr-linkbtn" onClick={() => actions.markAllRead()}>Mark all read</button>}</div>
              {latest.length === 0 && <p className="irr-menuNote">You&apos;re all caught up.</p>}
              {latest.map((n) => (
                <Link key={n.id} href={`${BASE}/alerts`} className={`irr-notifItem ${n.isRead ? "" : "irr-notifItem-unread"}`} onClick={() => { actions.markRead(n.id); close(); }}>
                  <span className={`irr-sev irr-sev-${n.severity}`} />
                  <span><b>{n.title}</b><small>{relTime(n.createdAt, now)}</small></span>
                </Link>
              ))}
              <Link href={`${BASE}/alerts`} className="irr-menuItem irr-menuFoot" onClick={close}>View all notifications</Link>
            </div>
          )}
        </Popover>

        <Popover label="User menu" button={<><span className="irr-avatar" aria-hidden>FM</span><span className="irr-hideSm irr-userName">Farm Manager</span><Icon name="chevronDown" size={14} /></>}>
          {(close) => (
            <div className="irr-menuList" role="menu">
              <div className="irr-profile"><span className="irr-avatar irr-avatar-lg">FM</span><div><b>Farm Manager</b><small>{state.settings.farmName}</small></div></div>
              <Badge tone="blue" icon="flask">Demo session</Badge>
              <Link href={`${BASE}/settings`} className="irr-menuItem" onClick={close}><Icon name="settings" size={14} />User settings</Link>
              <Link href="/login" className="irr-menuItem" onClick={close}><Icon name="logout" size={14} />Sign out</Link>
            </div>
          )}
        </Popover>
      </div>
    </header>
  );
}
