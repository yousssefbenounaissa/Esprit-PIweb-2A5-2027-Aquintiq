import { redirect } from "next/navigation";

// The login form redirects to "/" after a successful sign-in → land on the irrigation module.
export default function Home() {
  redirect("/dashboard/irrigation");
}
