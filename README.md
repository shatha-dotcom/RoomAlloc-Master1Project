# 🎓 Lebanese University — Room Allocation & Course Scheduling System

A complete, production-quality PHP web application that intelligently allocates rooms
for university courses while satisfying every scheduling constraint. Built for
**The Lebanese University** with its red-and-white visual identity.

Classic **PHP 8 + MySQL** stack — runs on stock **XAMPP** with no build step, no Node,
no framework. Just copy, import, and open.

---

## ✨ Features

| Area | Highlights |
|------|-----------|
| **Roles** | Super Admin, Professor, Student — fully isolated, role-based access control |
| **Admin** | Manage departments, courses, sections, professors, students, rooms, equipment, sessions; approve/reject room requests; analytics; reports |
| **Professor** | Personal dashboard, courses, weekly calendar, **AI room requests**, request tracking |
| **Student** | Read-only dashboard, weekly/monthly calendar, class search, **PDF schedule export** |
| **Scheduling engine** | Auto-generates a semester timetable honoring all hard constraints + 5 optimization priorities |
| **AI assistant** | Room recommendations, conflict explanations, and an analytics console — powered by **Groq (free)** or a built-in **rule-based** engine, switchable per request |
| **Analytics** | Chart.js dashboards: utilization, workload, empty-seat analysis, campus usage |
| **Reports** | 6 reports with charts, **CSV export**, and print-to-PDF |
| **UX** | Bootstrap 5, FullCalendar, responsive design, toasts, modals, skeleton/loading states |

---

## 🧰 Technology Stack

- **Backend:** PHP 8+ (PDO, prepared statements), MySQL, Apache (XAMPP)
- **Frontend:** HTML5, CSS3, vanilla JS, AJAX, Bootstrap 5, Bootstrap Icons, FullCalendar.js, Chart.js
- **Auth:** PHP sessions (CSRF-protected, session-fixation-safe, bcrypt password hashing)
- **AI:** Groq API (free, OpenAI-compatible) with automatic fallback to a deterministic rule engine

> No React/Vue/Angular/Node/Laravel/Tailwind — by design. Front-end libraries load from CDN.

---

## 🚀 Installation (XAMPP)

1. **Copy** this folder into your XAMPP `htdocs` directory
   (e.g. `D:\Xampp\htdocs\Isd-Project-Master-Hala-Shatha`).

2. **Start** Apache and MySQL from the XAMPP Control Panel.

3. **Create the database** — open **phpMyAdmin** (`http://localhost/phpmyadmin`) and:
   - Import `database/schema.sql` (creates the `lu_scheduler` database + all tables)
   - Import `database/seed.sql` (loads realistic sample data)

   *CLI alternative:*
   ```bash
   mysql -u root < database/schema.sql
   mysql -u root < database/seed.sql
   ```

4. **Open the app:** `http://localhost/Isd-Project-Master-Hala-Shatha/`

   > The app auto-detects its URL base, so it works under any folder name.

That's it — the app runs immediately with the offline rule-based AI. See below to enable Groq.

### Database connection
Defaults match a stock XAMPP install (`localhost`, user `root`, no password), configured in
[config/database.php](config/database.php). Override via environment variables
(`DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`) if needed.

---

## 🔑 Test Accounts

> Passwords are stored in **plain text** (academic project). Full list in [docs/CREDENTIALS.md](docs/CREDENTIALS.md).

| Role | Email | Password |
|------|-------|----------|
| **Super Admin** | `admin@ul.edu.lb` | `admin123` |
| **Campus Admin (Hadath)** | `hadath.admin@ul.edu.lb` | `hadath123` |
| **Campus Admin (Nabatieh)** | `nabatieh.admin@ul.edu.lb` | `nabatieh123` |
| **Professor** | any `*@ul.edu.lb` | `prof123` |
| **Student** | `student1@st.ul.edu.lb` … `student120@…` | `student123` |

---

## 🤖 Enabling the Groq AI (optional, free)

The app works fully **without any AI setup** (rule-based mode). To enable fluent,
generative answers:

1. Get a **free** API key (no credit card) at **https://console.groq.com/keys**
2. Copy `config/secrets.example.php` → `config/secrets.php`
3. Paste your key:
   ```php
   define('GROQ_API_KEY', 'gsk_your_key_here');
   define('AI_PROVIDER', 'groq'); // make it the default
   ```
4. In the app, use the **Rule-based ⇄ Groq AI** toggle (admin Analytics console) or the
   "Explain with AI" button on room recommendations.

`config/secrets.php` is git-ignored and protected by `.htaccess`. If Groq is unreachable
or the key is missing/invalid, the system **transparently falls back** to the rule-based
engine — it never breaks. See [docs/AI_WORKFLOW.md](docs/AI_WORKFLOW.md).

---

## 📁 Folder Structure

```
Isd-Project-Master-Hala-Shatha/
├── index.php  login.php  logout.php      # entry points
├── config/       config.php · database.php · secrets.php (git-ignored)
├── includes/     auth · functions · crud · scheduler · analytics · reports
│                 header · sidebar · navbar · footer (layout shell)
├── assets/       css/ (theme, auth) · js/ (app, admin, calendar)
├── admin/        13 management + analytics + reports pages
├── professor/    dashboard · courses · schedule · request_room · requests
├── student/      dashboard · my_schedule
├── ajax/         login · admin_crud · room_search · save_request · calendar
│                 generate_schedule · ai_analytics · ai_request · report_export
├── api/          ai.php (Groq/rule provider abstraction)
├── database/     schema.sql · seed.sql · ER_DIAGRAM.md
├── docs/         USER_MANUAL.md · AI_WORKFLOW.md · API.md
└── uploads/
```

---

## 🗄️ Database

- **11 tables**, normalized to **3NF**, InnoDB + `utf8mb4`, foreign keys with sensible cascades.
- Full schema: [database/schema.sql](database/schema.sql)
- ER diagram: [database/ER_DIAGRAM.md](database/ER_DIAGRAM.md)
- Sample data: 5 departments · 30 professors · 300 students · 50 courses · 70 sections ·
  40 rooms · 15 equipment types · 500 registrations · 150 sessions · 30 room requests.

---

## 🧠 Scheduling Constraints & Optimization

**Hard constraints (never violated):**
- No two sessions share a room at overlapping times
- A professor can't teach two sessions at once
- Room capacity ≥ registered students
- The room has every piece of equipment the course requires

**Optimization priorities (in order):**
1. Minimize empty seats (smallest fitting room)
2. Respect the section's preferred time
3. Reduce a professor's building movement per day
4. Balance utilization across rooms
5. Keep large halls free for large classes

The engine ([includes/scheduler.php](includes/scheduler.php)) enforces all four hard
constraints on every write (manual session edits, request approvals, and the semester
auto-generator alike).

---

## 🔒 Security

- **Prepared statements** everywhere (no string-built SQL)
- **CSRF tokens** on all state-changing requests
- **Output escaping** (`htmlspecialchars`) on all rendered data
- **bcrypt** password hashing with transparent rehash
- Session-ID regeneration on login; `HttpOnly` + `SameSite` cookies
- Role guards (`require_role`) on every page and AJAX endpoint
- `.htaccess` denies direct web access to `config/`, `includes/`, `database/`, `api/`
- API keys kept in git-ignored `config/secrets.php`

---

## 📚 Documentation

- [docs/USER_MANUAL.md](docs/USER_MANUAL.md) — how to use each role
- [docs/AI_WORKFLOW.md](docs/AI_WORKFLOW.md) — how the AI layer works
- [docs/API.md](docs/API.md) — AJAX endpoint reference
- [database/ER_DIAGRAM.md](database/ER_DIAGRAM.md) — entity relationships

---

## ✅ Quick smoke test

1. Sign in as `admin@ul.edu.lb` / `admin123` → dashboard shows live KPIs and charts
2. Admin → **Generate Schedule** → *Generate Preview* → *Commit*
3. Admin → **Analytics** → ask *"Which rooms are underused?"*
4. Sign in as a professor → **Request a Room** → get a recommendation → *Explain with AI*
5. Admin → **Room Requests** → approve it (adds a session to the timetable)
6. Sign in as a student → **My Schedule** → *Export PDF*

---

*Built as a full-stack academic project. All figures in analytics/AI answers are computed
from live data — the AI only phrases them, never invents them.*
