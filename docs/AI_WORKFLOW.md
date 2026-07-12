# AI Workflow

The AI layer is an **intelligent assistant that recommends and explains** — it never
silently changes the official timetable. It has two interchangeable backends and always
degrades gracefully.

---

## Two backends

| Backend | What it is | Setup | When it's used |
|---------|-----------|-------|----------------|
| **`rule`** | Deterministic engine built from SQL + PHP logic | None (always available, offline) | Default; fallback whenever Groq is unavailable |
| **`groq`** | Free cloud LLM (OpenAI-compatible, e.g. Llama 3.1) | Paste a free key in `config/secrets.php` | When selected and a key is configured |

Users pick per request via a toggle (admin Analytics console) or the "Explain with AI"
button. The provider resolves like this:

```
requested provider ─► if 'groq' but no key ─► downgrade to 'rule'
                     └► if 'groq' and call fails ─► fall back to 'rule' (with the correct answer)
```

Implemented in [api/ai.php](../api/ai.php): `ai_provider()`, `ai_answer()`, `ai_groq_chat()`.

---

## The golden rule: facts first, phrasing second

**All numbers come from the deterministic engine. The LLM only rewrites them into fluent
language.** This eliminates hallucinated statistics.

Flow for every AI answer:
1. The deterministic engine computes the **verified answer** and a **data snapshot** from
   live SQL ([includes/analytics.php](../includes/analytics.php),
   [includes/scheduler.php](../includes/scheduler.php)).
2. In `rule` mode, that verified answer is returned as-is.
3. In `groq` mode, the verified answer + snapshot are sent to the LLM as context, with a
   system prompt instructing it to answer **using only those facts**. The result is
   returned; if anything fails, the verified answer is returned instead.

---

## Feature 1 — Room Recommendation

Endpoint: [ajax/room_search.php](../ajax/room_search.php) → `recommend_rooms()`.

Given a section + day + time, the engine:
1. **Hard-filters** rooms: capacity ≥ registered students **and** all required equipment
   present **and** no room clash at that time.
2. **Ranks** survivors by fewest empty seats (lowest penalty).
3. Returns the **best room**, up to 3 **alternatives**, capacity, empty seats, penalty,
   and a reason.

The "Explain with AI" button ([ajax/ai_request.php](../ajax/ai_request.php)) narrates this
in friendly prose.

Example: *"Recommended Lab B205 — capacity 60, 58 students, 2 empty seats. Equipment
satisfied, room available, lowest penalty, no conflicts."*

---

## Feature 2 — Conflict Explanation

When no room satisfies the constraints, the engine diagnoses **why** and returns it:
- No room large enough for the class, or
- No large-enough room also has the required equipment, or
- Every suitable room is already booked at that time,
- plus a note if the professor already teaches then.

The AI rephrases this and suggests what to change (a different time, fewer requirements).

---

## Feature 3 — Analytics Console

Endpoint: [ajax/ai_analytics.php](../ajax/ai_analytics.php). The admin asks questions like:
- "Show room utilization." / "Which rooms are underused?"
- "Which professor has the busiest schedule?"
- "How many empty seats are wasted this semester?"
- "Show scheduling conflicts." / "Suggest better allocations." / "Optimize the schedule."

A keyword router (`an_rule_answer()`) computes the exact figures; the LLM (if selected)
phrases them. Preset buttons make common questions one click away.

---

## Semester Auto-Scheduler (deterministic, not LLM)

[includes/scheduler.php](../includes/scheduler.php) `build_schedule_plan()` places every
unscheduled section hardest-first, scoring each candidate room/slot by the five
optimization priorities. It is deterministic (preview == commit) and provably respects all
hard constraints. This is the "AI optimization" engine; the LLM can *explain* its output
but does not drive placement, guaranteeing correctness.

---

## Configuration reference

`config/secrets.php` (git-ignored) or environment variables:

| Constant | Default | Meaning |
|----------|---------|---------|
| `AI_PROVIDER` | `rule` | Default backend: `rule` or `groq` |
| `GROQ_API_KEY` | *(empty)* | Free Groq key from console.groq.com/keys |
| `GROQ_MODEL` | `llama-3.1-8b-instant` | Groq model id |
| `AI_SSL_VERIFY` | `true` | Verify TLS on outbound AI calls |
