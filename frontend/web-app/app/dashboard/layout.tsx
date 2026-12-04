import type { Metadata } from "next";
import "@/components/irrigation/irrigation.css";
import { Plus_Jakarta_Sans, Space_Grotesk } from "next/font/google";
import { IrrigationApp } from "@/components/irrigation/IrrigationApp";

// Same font pairing as the authentication screens
const heading = Space_Grotesk({ variable: "--font-heading", subsets: ["latin"], weight: ["500", "600", "700"] });
const body = Plus_Jakarta_Sans({ variable: "--font-body", subsets: ["latin"] });

export const metadata: Metadata = {
  title: "Irrigation · AQUINTIQ",
  description: "Smart irrigation management",
};

export default function DashboardLayout({ children }: { children: React.ReactNode }) {
  return (
    <div className={`irr-root ${heading.variable} ${body.variable}`}>
      <IrrigationApp>{children}</IrrigationApp>
    </div>
  );
}
