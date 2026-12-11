"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { Badge, Button, Card, CardHeader } from "./ui";
import { Icon } from "./icons";
import { useIrrigation } from "@/lib/irrigation/store";
import { RuleBasedAssistant, SUGGESTED_QUESTIONS, type AssistantProvider } from "@/lib/irrigation/assistantService";

interface Msg { role: "user" | "bot"; text: string }

export function AssistantPanel({ provider }: { provider?: AssistantProvider }) {
  const { state } = useIrrigation();
  const assistant = useMemo(() => provider ?? new RuleBasedAssistant(), [provider]);
  const [msgs, setMsgs] = useState<Msg[]>([{ role: "bot", text: "Hi! I can answer questions about your zones, tank, water use and schedules. Pick a suggestion or type your own." }]);
  const [q, setQ] = useState("");
  const [busy, setBusy] = useState(false);
  const end = useRef<HTMLDivElement>(null);
  useEffect(() => { end.current?.scrollIntoView?.({ block: "nearest" }); }, [msgs]);

  async function ask(text: string) {
    const t = text.trim();
    if (!t || busy) return;
    setMsgs((m) => [...m, { role: "user", text: t }]);
    setQ("");
    setBusy(true);
    try {
      const a = await assistant.ask(t, state);
      setMsgs((m) => [...m, { role: "bot", text: a.text }]);
    } catch {
      setMsgs((m) => [...m, { role: "bot", text: "Sorry, I could not answer that. Please try again." }]);
    } finally { setBusy(false); }
  }

  return (
    <Card className="irr-assistant">
      <CardHeader title="Irrigation assistant" icon="bot" action={<Badge tone="orange" icon="flask">{assistant.label}</Badge>} />
      <p className="irr-sub">Demo assistant: answers come from fixed rules applied to your simulated data. It is ready to be replaced by a real AI service.</p>
      <div className="irr-chat" role="log" aria-live="polite">
        {msgs.map((m, i) => <div key={i} className={`irr-msg irr-msg-${m.role}`}>{m.text.split("\n").map((l, j) => <p key={j}>{l}</p>)}</div>)}
        {busy && <div className="irr-msg irr-msg-bot"><span className="irr-typing"><i /><i /><i /></span></div>}
        <div ref={end} />
      </div>
      <div className="irr-chips">{SUGGESTED_QUESTIONS.map((s) => <button key={s} type="button" className="irr-chip" onClick={() => ask(s)}>{s}</button>)}</div>
      <form className="irr-chatForm" onSubmit={(e) => { e.preventDefault(); void ask(q); }}>
        <input className="irr-input" aria-label="Ask the irrigation assistant" placeholder="Ask about your irrigation…" value={q} onChange={(e) => setQ(e.target.value)} maxLength={300} />
        <Button type="submit" icon="send" disabled={!q.trim() || busy}>Ask</Button>
      </form>
    </Card>
  );
}
