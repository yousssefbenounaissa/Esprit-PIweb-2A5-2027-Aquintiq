"use client";

import { useEffect, useState, type ReactNode } from "react";
import { usePathname } from "next/navigation";
import { IrrigationProvider } from "@/lib/irrigation/store";
import { IrrigationHeader } from "./IrrigationHeader";
import { IrrigationSidebar } from "./IrrigationSidebar";
import { ToastProvider } from "./ui";

function Shell({ children }: { children: ReactNode }) {
  const [open, setOpen] = useState(false);
  const pathname = usePathname();
  useEffect(() => setOpen(false), [pathname]);
  useEffect(() => {
    const onKey = (e: KeyboardEvent) => e.key === "Escape" && setOpen(false);
    document.addEventListener("keydown", onKey);
    return () => document.removeEventListener("keydown", onKey);
  }, []);
  return (
    <div className="irr-shell">
      <a href="#irr-main" className="irr-skip">Skip to content</a>
      <IrrigationSidebar open={open} onClose={() => setOpen(false)} />
      <div className="irr-content">
        <IrrigationHeader onMenu={() => setOpen(true)} />
        <main id="irr-main" className="irr-main">{children}</main>
      </div>
    </div>
  );
}

export function IrrigationApp({ children }: { children: ReactNode }) {
  return (
    <ToastProvider>
      <IrrigationProvider>
        <Shell>{children}</Shell>
      </IrrigationProvider>
    </ToastProvider>
  );
}
