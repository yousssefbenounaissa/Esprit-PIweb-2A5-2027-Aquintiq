import type { AnchorHTMLAttributes, ReactNode } from "react";
import { resolve } from "./site";

export default function Link({ href, children, ...rest }: { href: string; children: ReactNode } & AnchorHTMLAttributes<HTMLAnchorElement>) {
  return <a href={resolve(href)} {...rest}>{children}</a>;
}
