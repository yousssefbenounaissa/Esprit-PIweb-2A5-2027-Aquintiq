import { currentPath, resolve } from "./site";

export const usePathname = () => currentPath();
export const useRouter = () => ({
  push: (href: string) => { window.location.href = resolve(href); },
  // utilisé pour effacer « ?new=1 » de l'adresse sans recharger la page
  replace: (href: string) => { window.history.replaceState(null, "", resolve(href)); },
});
