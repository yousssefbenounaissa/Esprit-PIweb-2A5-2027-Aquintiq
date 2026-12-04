import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "AQUINTIQ",
  description: "Smart, sustainable agriculture platform",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="en">
      <body>{children}</body>
    </html>
  );
}
