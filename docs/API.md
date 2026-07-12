# API / AJAX Endpoint Reference

All endpoints live under `ajax/` (plus the AI library under `api/`). They return a JSON
envelope and require an authenticated session; state-changing calls require a CSRF token.

## Conventions

**Response envelope**
```json
{ "success": true,  "message": "…", "data": { … } }
{ "success": false, "message": "…", "data": [] }
```

**CSRF** — send the token (from the `<meta name="csrf-token">` tag) as the
`csrf_token` POST field and/or the `X-CSRF-Token` header. The shared `LU.post()` helper
([assets/js/app.js](../assets/js/app.js)) does this automatically.

**Auth** — endpoints call `require_role(...)`; unauthorized requests get `401`/`403` JSON.

**Status codes** — `200` ok · `401` not signed in · `403` wrong role/ownership ·
`404` not found · `409` conflict (duplicate / constraint) · `419` bad CSRF · `422`
validation · `500` server error.

---

## Authentication

### `POST ajax/login.php`
Authenticate. Body: `email`, `password`, `csrf_token`.
Returns `data.redirect` (role dashboard URL) on success.

---

## Admin CRUD — `POST ajax/admin_crud.php`  *(Admin)*
One router for every entity. Body: `entity`, `action`, `csrf_token`, + fields.

- **entity**: `department | equipment | room | course | section | professor | student | session | request`
- **action**: `save` (insert if no `id`, else update) · `delete` · `approve` · `reject` (requests only)

Notes:
- `room` accepts `equipment[]`; `course` accepts `requirements[]` (synced to join tables).
- `session` save validates capacity, equipment, and room/professor time conflicts.
- `request` + `approve` re-checks constraints and writes an approved session (transactional).
- `request` + `reject` requires `rejection_reason`.

---

## Scheduling & Requests

### `POST ajax/room_search.php`  *(Professor / Admin)*
Recommend rooms. Body: `section_id`, `day`, `start_time`, `end_time`.
Returns `{ ok, best, alternatives[], reason, conflicts[], registered }`. Professors are
restricted to their own sections.

### `POST ajax/save_request.php`  *(Professor)*
Submit a room request (Pending). Body: `section_id`, `day`, `start_time`, `end_time`,
`ai_recommended_room?`, `ai_reason?`. Ownership-enforced.

### `POST ajax/generate_schedule.php`  *(Admin)*
Body: `mode` = `preview` | `commit`, `include_saturday?`.
- `preview` returns `{ assignments[], unscheduled[], summary }` (writes nothing).
- `commit` writes the plan as approved sessions and returns `{ inserted, summary }`.

### `GET ajax/calendar.php`  *(any role)*
FullCalendar event feed, scoped to the caller (professor → their sessions, student →
registered sessions, admin → all, with optional `professor_id` / `room_id` filters).
Returns an array of recurring events.

---

## AI

### `POST ajax/ai_analytics.php`  *(Admin)*
Body: `question`, `provider?` (`rule` | `groq`).
Returns `{ answer, provider_used, rule_answer, note }`.

### `POST ajax/ai_request.php`  *(Professor / Admin)*
Narrate a recommendation/conflict. Body: `section_id`, `day`, `start_time`, `end_time`,
`provider?`. Returns `{ ok, explanation, provider_used }`.

### `api/ai.php` *(library, not an endpoint)*
Provider abstraction: `ai_provider()`, `ai_answer()`, `ai_groq_chat()`, `ai_status()`.

---

## Reports

### `GET ajax/report_export.php?type=<key>`  *(Admin)*
Streams a CSV download. `type` ∈ `utilization | workload | empty_seats | occupancy |
schedule | ai_requests`. Unknown types → `400`.
