# UNIVERSITY ROOM ALLOCATION & COURSE SCHEDULING SYSTEM
### With an AI Scheduling Assistant, a Constraint-Based Auto-Scheduler, and a Live Analytics Console

Project submitted in the context of the course **IN448**

**Prepared by:**
Hala Sabra
Shatha Fayad

**Under the supervision of:**
Professor Ali Chouman

**Lebanese University — Faculty of Sciences I**
Department of Computer Sciences
2025 – 2026

---

## Acknowledgements

We have really worked hard and put so many efforts into our "University Room Allocation & Course Scheduling System" project. We are highly indebted to our Professor Ali Chouman for his guidance and constant supervision as well as for providing necessary information regarding our project. Our thanks and appreciations also go to our parents and friends for their encouragement that helped us finish our project perfectly.

---

## Abstract

This report presents the design and implementation of a **University Room Allocation & Course Scheduling System** built specifically for The Lebanese University. The system intelligently allocates rooms to course sections while satisfying every hard scheduling constraint and optimising a set of prioritised objectives. Its two most distinctive features are: (1) a **constraint-based scheduling engine** that automatically generates a conflict-free semester timetable — enforcing room/professor time conflicts, capacity, and equipment requirements while minimising wasted seats — and (2) an **AI scheduling assistant** that recommends rooms, explains conflicts, and answers analytical questions about the timetable, powered by a *free* open-source large language model (Groq / Llama 3.1) with automatic fallback to a built-in deterministic rule engine, so the system never depends on a paid API key.

In addition, the system uses **session-based authentication with role-based access control** for three user roles — Super Admin, Professor, and Student — ensuring each user sees only the functionality relevant to their responsibilities. The interface follows the Lebanese University's red-and-white visual identity and is fully responsive. The report covers the full software-engineering lifecycle: requirements gathering and analysis, UML and database modelling, implementation, testing, and reflection on challenges overcome during development. A guiding principle throughout is that **all figures reported by the AI are computed from live data by the deterministic engine — the language model only phrases them, never invents them.**

---

## Table of Contents

- **Chapter I — Introduction**
  - I.1 The Business Domain
  - I.2 About the Modelled Application (Purpose, Users Persona, Product Perspective)
  - I.3 Analysis of Existing Similar Applications
  - I.4 Plan of the Document
- **Chapter II — Requirement Gathering, Analysis, and Specification**
  - II.1 Introduction
  - II.2 Overall Description
  - II.3 External Interface Requirements
  - II.4 Requirements Gathering
  - II.5 System Features (Features 1–8)
  - II.6 Other Non-Functional Requirements
  - II.7 Other Requirements
  - II.8 High-Level Design Specification
  - II.9 Conclusion
- **Chapter III — Application Conception**
  - III.1 Introduction
  - III.2 Database (Type, Entities, Relationships, ER Diagram)
  - III.3 UML Class Diagram
  - III.4 Conclusion
- **Chapter IV — Development**
  - IV.1 Development Approach
  - IV.2 Challenges and Problem-Solving
  - IV.3 Testing and Debugging
  - IV.4 Deployment and Version Control
  - IV.5 Collaboration
  - IV.6 Reflection and Future Improvements
- **Chapter V — Conclusion**
  - V.1 Future Considerations
- **Bibliography**

---

## Table of Figures

- Figure 1: System Login Page with Lebanese University Branding
- Figure 2: Super Admin Dashboard with KPIs and Analytics Charts
- Figure 3: Room Management Page with Equipment Assignment
- Figure 4: Professor "Request a Room" Page with AI Recommendation
- Figure 5: AI Explanation of a Room Recommendation
- Figure 6: Semester Schedule Generator — Preview and Commit
- Figure 7: Room Request Approval Workflow (Admin)
- Figure 8: AI Analytics Console (Groq / Rule-based toggle)
- Figure 9: Professor Weekly Schedule (FullCalendar)
- Figure 10: Student Schedule with PDF Export
- Figure 11: Reports Hub with Chart.js and CSV Export
- Figure 12: Entity-Relationship Diagram
- Figure 13: UML Class Diagram
- Figure 14: Hard-Constraint Audit Result (0 Violations)

> *Note: Figure placeholders below are marked `[FIGURE n]`. Capture a screenshot of the indicated page from the running application and insert it at each marker.*

---

# Chapter I — Introduction

This chapter introduces the application being modelled and the underlying business domain. It gives the motivation by showing both its importance and how existing solutions fell short of the specific needs of a university department.

## I.1 The Business Domain

Higher-education institutions must, every semester, assign hundreds of course sections to a limited pool of rooms across multiple buildings and campuses, subject to strict physical constraints. A single mistake — two classes booked into the same room, a lab scheduled in a room without computers, or 120 students assigned to a 40-seat classroom — disrupts teaching for an entire term.

At many faculties, including departments of the Lebanese University, this process is still done **manually in spreadsheets**. Key pain points identified during our analysis include:

- **Time-conflict errors** — a room or a professor accidentally double-booked, discovered only when classes collide.
- **Capacity and equipment mismatches** — sections placed in rooms that are too small or lack required equipment (laboratory, computers, projector, smart board).
- **Wasted capacity** — small classes occupying large lecture halls while large classes are squeezed into small rooms.
- **No guidance for professors** — a professor requesting a room has no easy way to know which rooms are free, large enough, and properly equipped at their preferred time.
- **No analytics** — administrators cannot easily answer questions such as "which rooms are underused?" or "how many empty seats are we wasting this semester?"

Automating room allocation with a **constraint-aware scheduling engine** and an **AI assistant** addresses all of these pain points simultaneously, while remaining completely free to deploy.

## I.2 About the Modelled Application

### Purpose

The University Room Allocation & Course Scheduling System is a web-based platform (PHP / MySQL) that automates and secures the core scheduling operations of a university department: managing academic data (departments, courses, sections, professors, students), managing facilities (rooms, equipment), recommending and approving rooms for classes, automatically generating a conflict-free semester timetable, and providing AI-assisted analytics — all presented through role-specific dashboards.

### Users Persona

- **Super Admin** — full access: manages all academic and facility data, approves or rejects room requests, generates the semester schedule, and consults the AI analytics console.
- **Professor** — accesses only their own data: views assigned courses and weekly schedule, requests a room for a section (receiving an AI recommendation), and tracks the status of their requests.
- **Student** — read-only: views their weekly/monthly schedule, searches their classes, and exports the timetable to PDF.

### Product Perspective

This is a self-contained, standalone system intended to replace manual spreadsheet workflows. It runs locally on a department's server (XAMPP / Apache) with **no mandatory internet dependency** for core features — authentication, scheduling, CRUD, reporting, and even AI analytics all work offline through the built-in deterministic rule engine. The optional generative AI (Groq) requires internet and a *free* API key, but the system degrades gracefully to rule-based answers whenever it is unavailable, making the platform genuinely zero-cost.

## I.3 Analysis of Existing Similar Applications

Several timetabling and scheduling systems exist. The table below compares them against the key features of our system.

| Feature | **Our System** | CELCAT Timetabler | UniTime | Ad Astra | Google Calendar |
|---|---|---|---|---|---|
| Constraint-based auto-scheduler | ✅ Yes (5 priorities) | ✅ Yes | ✅ Yes | ✅ Yes | ❌ No |
| AI room recommendation | ✅ Yes | ❌ No | ❌ No | ⚠ Limited | ❌ No |
| AI analytics (natural language) | ✅ Groq + rule-based | ❌ No | ❌ No | ❌ No | ❌ No |
| Free open-source LLM (no paid key) | ✅ Yes (fallback offline) | ❌ No | ❌ No | ❌ No | ❌ No |
| Equipment-aware allocation | ✅ Yes | ✅ Yes | ✅ Yes | ✅ Yes | ❌ No |
| Role portals (Admin/Prof/Student) | ✅ Yes | ✅ Yes | ✅ Yes | ✅ Yes | ⚠ Partial |
| Interactive calendar (day/week/month) | ✅ FullCalendar | ✅ Yes | ✅ Yes | ✅ Yes | ✅ Yes |
| Reports + CSV / PDF export | ✅ Yes | ✅ Advanced | ✅ Advanced | ✅ Yes | ⚠ Basic |
| Deployment cost | ✅ Free (open-source) | 💲 Paid licence | ✅ Free (complex) | 💲 Paid | ✅ Free |
| Self-hosted / on-premise | ✅ Yes (XAMPP) | ⚠ Server licence | ✅ Yes (Java stack) | ❌ Cloud | ❌ Cloud |
| Works on local network offline | ✅ Yes (core) | ⚠ Depends | ✅ Yes | ❌ No | ❌ No |
| Setup effort | ✅ Copy + import SQL | ❌ High | ❌ Very high | ❌ Vendor | ✅ Low |

Our system is distinguished by combining a **genuinely free AI assistant** with a **simple XAMPP deployment** and a **constraint-guaranteed scheduler** — a combination none of the compared products offer.

## I.4 Plan of the Document

This document is organised as follows:

- **Chapter II** presents the requirement gathering process, functional and non-functional requirements, system features, and the high-level design specification.
- **Chapter III** details the application conception: the database schema (ER diagram) and the UML class diagram.
- **Chapter IV** describes the development process: methodology, challenges, testing strategy, version control, and team collaboration.
- **Chapter V** concludes the report and outlines future work.

---

# Chapter II — Requirement Gathering, Analysis, and Specification

## II.1 Introduction

### Purpose
This chapter specifies the software requirements for the University Room Allocation & Course Scheduling System (URACSS) version 1.0. It covers functional features (what the system must do) and non-functional constraints (how well it must do it).

### Document Conventions
Requirements are numbered **REQ-F-XX** (functional) and **REQ-NF-XX** (non-functional). Priority levels are: High (H), Medium (M), Low (L).

### Intended Audience and Reading Suggestions
This document is intended for the course supervisor, project evaluators, and the development team. Readers interested in the technical implementation should proceed to Chapters III and IV after reading Section II.5.

### Product Scope
The system automates academic and facility data management, room recommendation, room-request approval, semester schedule generation, analytics, and reporting. It is designed for university departments running on a local Apache / PHP / MySQL stack.

### References
- **Bootstrap 5** — CSS/JS framework for responsive UI.
- **FullCalendar.js v6.1** — open-source interactive calendar library.
- **Chart.js v4.4** — open-source charting library.
- **Bootstrap Icons** — open-source icon set.
- **Groq API** — free, OpenAI-compatible inference for open-source LLMs (Llama 3.1).
- **PHP 8.2 (PDO)** and **MySQL 8** — server stack.

## II.2 Overall Description

### 2.1 Product Perspective
URACSS is a standalone intranet application. External dependencies are limited to a single optional service: the **Groq API** for generative AI phrasing (internet required, free API key in a git-ignored secrets file). Every other function — authentication, CRUD, scheduling, recommendations, analytics, and reporting — runs entirely on the local server. When Groq is not configured or unreachable, the system automatically uses its built-in deterministic engine.

### 2.2 Product Functions
- Session-based staff/student authentication with role-based access control.
- CRUD management of departments, courses, sections, professors, students, rooms, and equipment.
- AI-assisted room recommendation for professor requests.
- Room-request approval workflow that writes approved sessions onto the timetable.
- Constraint-based semester schedule auto-generation.
- Natural-language analytics console (utilization, workload, conflicts, optimisation).
- Interactive schedules (day/week/month) via FullCalendar.
- Reports with Chart.js visualisation, CSV export, and print-to-PDF.

### 2.3 User Classes and Characteristics
- **Super Admin** — high technical literacy; full CRUD access; approves requests; generates schedules; uses the AI console.
- **Professor** — moderate technical literacy; requests rooms and views their own schedule.
- **Student** — low technical literacy; read-only schedule access and PDF export.

### 2.4 Operating Environment
- **Server OS:** Windows 10/11 (XAMPP) or Linux (Apache 2.4+, PHP 8.0+, MySQL 8.0+).
- **Client Browser:** Chrome 90+ / Firefox 88+ / Edge.
- **Hardware:** any PC/laptop; development performed on Windows 11, PHP 8.2.12, MySQL (XAMPP).
- **Internet:** required only for the optional Groq AI phrasing and CDN-hosted front-end libraries.

### 2.5 Design and Implementation Constraints
- **Languages:** PHP 8, JavaScript ES6+, HTML5, CSS3, SQL.
- **Frameworks & Libraries:** Bootstrap 5, FullCalendar 6, Chart.js 4, vanilla JS + AJAX.
- **Database:** MySQL — single database `lu_scheduler`, normalised to 3NF.
- **No commercial/paid API key** may be required for any core feature.
- **API keys** stored in a git-ignored `config/secrets.php`, never committed.
- All data access uses **PDO prepared statements**; all output is escaped.

### 2.6 User Documentation
A `README.md` installation guide, a `docs/USER_MANUAL.md`, a `docs/AI_WORKFLOW.md`, and a `docs/API.md` endpoint reference are provided. Each role's dashboard is self-explanatory with contextual actions.

### 2.7 Assumptions and Dependencies
- The MySQL database has been created by importing `schema.sql` and `seed.sql`.
- For the optional generative AI, a free Groq key is placed in `config/secrets.php`; otherwise the rule-based engine is used.
- Front-end libraries load from CDN (internet) or can be vendored locally for a fully offline install.

## II.3 External Interface Requirements

### 3.1 User Interfaces
All pages share a common Bootstrap 5 layout with a fixed left sidebar and a top navigation bar, styled in the Lebanese University red (`#C8102E`). Key UI characteristics:
- **Sidebar:** role-aware navigation with active-page highlighting; collapses behind a hamburger on mobile.
- **Login:** branded, glassmorphic card on a red gradient with show/hide password and AJAX submit.
- **Dashboards:** statistics cards, Chart.js analytics, quick actions, and recent activity.
- **Calendar:** FullCalendar with day/week/month/list views and colour-coded events (lecture, lab, cancelled).
- **AI console:** chat-style panel with a Rule-based ⇄ Groq toggle and preset questions.

**[FIGURE 1 — System Login Page with Lebanese University Branding]**

### 3.2 Hardware Interfaces
No special hardware is required. The system runs on any machine capable of hosting XAMPP; clients need only a standard web browser.

### 3.3 Software Interfaces
- **MySQL 8** — accessed via PHP PDO; connection parameters in `config/database.php` (env-overridable).
- **Groq API (REST)** — `POST https://api.groq.com/openai/v1/chat/completions`; used by `api/ai.php` for natural-language phrasing (optional).
- **FullCalendar / Chart.js / Bootstrap** — loaded from CDN; render the calendar, charts, and UI.

### 3.4 Communications Interfaces
Internal AJAX calls use the `fetch` API with a JSON envelope and CSRF protection (`X-CSRF-Token` header). Key endpoints:
- `POST ajax/login.php` — authenticate; returns the role dashboard URL.
- `POST ajax/admin_crud.php` — unified CRUD router for every entity.
- `POST ajax/room_search.php` — returns ranked room recommendations for a section/slot.
- `POST ajax/save_request.php` — persists a professor's room request.
- `POST ajax/generate_schedule.php` — preview/commit the semester schedule.
- `POST ajax/ai_analytics.php` / `ajax/ai_request.php` — AI analytics and explanations.
- `GET ajax/calendar.php` — role-scoped FullCalendar event feed.
- `GET ajax/report_export.php` — streams a report as CSV.

## II.4 Requirements Gathering

Requirements were gathered using two methods:

1. **Domain analysis of manual timetabling** — we studied how departments currently allocate rooms in spreadsheets and catalogued the recurring failure modes (double-bookings, capacity/equipment mismatches, wasted seats) and the questions administrators ask but cannot easily answer.
2. **Iterative prototyping** — the system was built in ten incremental phases (architecture → database → authentication → admin → professor → student → scheduling engine → AI → reports → polish), each validated before the next began.

A key decision made during development was the **choice of AI backend**. The initial design assumed a paid provider; to keep the project genuinely zero-cost, we designed a provider abstraction that defaults to a **free open-source LLM via Groq** and falls back to a **deterministic rule engine** — guaranteeing the assistant works with or without a key, online or offline.

## II.5 System Features

### Feature 1 — Authentication and Role-Based Access Control
**Priority: HIGH.** Users sign in with email and password; a PHP session records their identity and role, and every page and endpoint is guarded so users only reach functionality for their role.

**Stimulus / Response Sequences**
- User submits credentials on the login page.
- `ajax/login.php` validates the CSRF token, verifies the bcrypt password hash, regenerates the session id, and returns the role dashboard URL.
- The browser redirects; subsequent pages call `require_role()` and redirect unauthorised users.

**Functional Requirements**
- **REQ-F-01 (H):** The system shall authenticate users via email + bcrypt-hashed password.
- **REQ-F-02 (H):** The system shall maintain three roles — Admin, Professor, Student — and restrict pages and AJAX endpoints accordingly.
- **REQ-F-03 (H):** The system shall protect all state-changing requests with CSRF tokens and regenerate the session id on login.
- **REQ-F-04 (M):** The sidebar shall display only the navigation items relevant to the authenticated role.

### Feature 2 — Academic and Facility Data Management (CRUD)
**Priority: HIGH.** The admin manages departments, courses, course sections, professors, students, rooms, and equipment through searchable, sortable, paginated tables with AJAX modal forms.

**[FIGURE 3 — Room Management Page with Equipment Assignment]**

**Functional Requirements**
- **REQ-F-05 (H):** The system shall provide create/edit/delete for all core entities via a single validated AJAX router.
- **REQ-F-06 (H):** Rooms and courses shall support many-to-many equipment assignment (installed equipment / required equipment).
- **REQ-F-07 (M):** Data tables shall support client-side search, sorting, and pagination.
- **REQ-F-08 (M):** The system shall reject duplicates (e.g. course code, email) with a clear conflict message.

### Feature 3 — AI Room Recommendation
**Priority: HIGH.** A professor selects one of their sections and a preferred day/time; the system returns the best-fitting room, alternatives, and a reason, and can explain the choice in natural language.

**[FIGURE 4 — "Request a Room" Page with AI Recommendation]**
**[FIGURE 5 — AI Explanation of a Room Recommendation]**

**Stimulus / Response Sequences**
- Professor chooses a section (its student count and required equipment are shown) and a day/start/end time.
- `ajax/room_search.php` runs the deterministic recommender: it hard-filters rooms by capacity, equipment, and time availability, then ranks survivors by fewest empty seats.
- The best room, up to three alternatives, capacity, empty seats, penalty, and a reason are returned and displayed.
- The professor may click **Explain with AI** (`ajax/ai_request.php`) for a fluent explanation, then submit the request.

**Functional Requirements**
- **REQ-F-09 (H):** The recommender shall return only rooms satisfying capacity ≥ registered students, all required equipment, and no time conflict.
- **REQ-F-10 (H):** Recommendations shall be ranked to minimise empty seats (lowest penalty first) and include alternatives.
- **REQ-F-11 (H):** When no room is available, the system shall explain why (capacity, equipment, or time conflict) and suggest what to change.
- **REQ-F-12 (M):** Professors shall be able to query rooms only for their own sections.

### Feature 4 — Constraint-Based Semester Scheduler
**Priority: HIGH.** The admin auto-generates a timetable for every unscheduled section, honouring all hard constraints and optimising five priorities, with a preview before committing.

**[FIGURE 6 — Semester Schedule Generator: Preview and Commit]**

**Hard constraints (never violated):** no room double-booking; no professor double-booking; room capacity ≥ registered students; the room contains every required equipment.

**Optimisation priorities (in order):** (1) minimise empty seats; (2) respect the section's preferred time; (3) reduce a professor's building movement per day; (4) balance room utilisation; (5) keep large halls free for large classes.

**Functional Requirements**
- **REQ-F-13 (H):** The scheduler shall place sections hardest-first and produce a conflict-free plan.
- **REQ-F-14 (H):** Every placement shall satisfy all four hard constraints.
- **REQ-F-15 (H):** Placement shall be scored by the five optimisation priorities via a weighted cost function.
- **REQ-F-16 (H):** A preview shall change nothing; a commit shall write approved sessions transactionally.
- **REQ-F-17 (M):** Sections that cannot be placed shall be listed with a human-readable reason.

### Feature 5 — Room Request Approval Workflow
**Priority: HIGH.** Pending professor requests appear in the admin queue; approving assigns a room (defaulting to the AI recommendation) and writes an approved session; rejecting records a reason.

**[FIGURE 7 — Room Request Approval Workflow (Admin)]**

**Functional Requirements**
- **REQ-F-18 (H):** Approval shall re-validate all hard constraints before writing a session.
- **REQ-F-19 (H):** Approval and session creation shall occur atomically (transaction).
- **REQ-F-20 (M):** Rejection shall require a reason, shown to the professor on their tracking page.

### Feature 6 — AI Analytics Console
**Priority: HIGH.** The admin asks natural-language questions about the timetable and receives grounded answers, choosing between the free Groq LLM and the offline rule engine.

**[FIGURE 8 — AI Analytics Console with Groq / Rule-based toggle]**

**Functional Requirements**
- **REQ-F-21 (H):** All figures shall be computed deterministically from live data; the LLM shall only phrase them.
- **REQ-F-22 (H):** The console shall answer utilization, underused-rooms, busiest-professor, empty-seat, conflict, and optimisation questions.
- **REQ-F-23 (H):** If Groq is unconfigured or fails, the system shall fall back to the rule-based answer without error.
- **REQ-F-24 (M):** The user shall be able to switch backend per request.

### Feature 7 — Schedules and Calendar
**Priority: MEDIUM.** Professors and students view their timetable in an interactive FullCalendar with colour-coded events.

**[FIGURE 9 — Professor Weekly Schedule (FullCalendar)]**

**Functional Requirements**
- **REQ-F-25 (M):** The calendar feed shall be scoped to the user (professor → taught sessions; student → registered sessions).
- **REQ-F-26 (M):** Events shall be colour-coded (lecture, lab, cancelled) and clickable for details.

### Feature 8 — Reports and Export
**Priority: MEDIUM.** Six reports with charts, CSV export, and print-to-PDF.

**[FIGURE 10 — Student Schedule with PDF Export]**
**[FIGURE 11 — Reports Hub with Chart.js and CSV Export]**

**Functional Requirements**
- **REQ-F-27 (M):** The system shall provide reports for room utilization, professor workload, empty-seat analysis, room occupancy, the semester schedule, and AI recommendations.
- **REQ-F-28 (M):** Each report shall be exportable to CSV (UTF-8 BOM) and printable to PDF.
- **REQ-F-29 (L):** Students shall be able to export their weekly timetable to PDF.

## II.6 Other Non-Functional Requirements

### 6.1 Performance Requirements
- **REQ-NF-01:** Any dashboard or management page shall render within 2 seconds on the local stack.
- **REQ-NF-02:** A room recommendation shall return within 2 seconds.
- **REQ-NF-03:** A full semester schedule preview shall compute within 3 seconds for the seeded dataset.
- **REQ-NF-04:** A generative AI answer shall return within ~10 seconds (network-dependent) and fall back instantly if unavailable.

### 6.2 Safety / Integrity Requirements
- **REQ-NF-05:** The system shall never persist a session that violates a hard constraint.
- **REQ-NF-06:** Schedule commits shall be transactional and roll back on any error.

### 6.3 Security Requirements
- **REQ-NF-07:** All database access shall use prepared statements; all output shall be HTML-escaped.
- **REQ-NF-08:** Passwords shall be bcrypt-hashed; API keys shall live only in a git-ignored secrets file.
- **REQ-NF-09:** `config/`, `includes/`, `database/`, and `api/` shall deny direct web access via `.htaccess`.

### 6.4 Software Quality Attributes
- **Usability:** consistent LU-branded UI, toasts, modals, and loading states.
- **Maintainability:** clear separation of concerns — config, data layer, business logic, and presentation are distinct; a single CRUD router and a shared datatable engine keep code DRY.
- **Portability:** runs on any XAMPP/Apache stack; `BASE_URL` is derived at runtime so the app works under any folder name.
- **Availability:** all core features (including rule-based AI) operate without internet.

### 6.5 Business Rules
- Only authenticated users may access management, scheduling, and reporting pages.
- A room may be assigned to a section only if it satisfies capacity and equipment and is free at that time.
- Approving a request adds exactly one approved session to the timetable.

## II.7 Other Requirements
The system uses a single source of truth for all analytics numbers (the deterministic engine). The generative AI is explicitly instructed to answer using only those verified figures, eliminating hallucinated statistics.

## II.8 High-Level Design Specification

### Architecture
The system follows a **three-tier architecture**:
- **Presentation Layer:** HTML5 / CSS3 / Bootstrap 5 pages rendered server-side by PHP; dynamic updates via `fetch`-based AJAX; FullCalendar and Chart.js for calendar and charts.
- **Application Layer:** PHP 8 modules — `auth.php` (authentication/RBAC), `crud.php` + `admin_crud.php` (validated CRUD), `scheduler.php` (recommendation + auto-scheduler), `analytics.php` (facts), `reports.php` (datasets), and `api/ai.php` (provider abstraction).
- **Data Layer:** MySQL 8 database with 11 tables in 3NF, accessed through a single PDO connection.

One optional external integration sits outside the three tiers: the **Groq API** for AI phrasing.

### Security
Session-based authentication with bcrypt hashing, CSRF tokens on all writes, session-id regeneration on login, `HttpOnly`+`SameSite` cookies, prepared statements, output escaping, `.htaccess`-protected sensitive directories, and secrets kept out of version control.

### User Interface
A shared shell (`includes/header.php`, `sidebar.php`, `navbar.php`, `footer.php`) provides consistent, responsive navigation and styling across all roles.

### Database
Eleven normalised tables: `departments`, `users`, `courses`, `course_sections`, `rooms`, `equipment`, `room_equipment`, `course_requirements`, `sessions`, `registrations`, `room_requests`.

### External Interfaces
- **AI:** `api/ai.php` POSTs chat completions to Groq (OpenAI-compatible) and falls back to rule-based text.
- **Front-end libraries:** Bootstrap, FullCalendar, Chart.js, Bootstrap Icons loaded from CDN.

## II.9 Conclusion
This chapter defined all functional and non-functional requirements, organised them by system feature, and prioritised them. The two most critical features — the **constraint-based scheduler** and the **AI assistant** — received the highest priority. The high-level design confirms the architecture is achievable with the chosen open-source stack, with **zero mandatory commercial dependencies**.

---

# Chapter III — Application Conception

## III.1 Introduction
This chapter presents the conceptual model of the system. Building on Chapter II's requirements, we identify the core entities, their attributes, and their relationships, expressed through an Entity-Relationship (ER) diagram and a UML Class Diagram.

## III.2 Database

### Database Type and Structure
The system uses a relational **MySQL 8** database named `lu_scheduler`, normalised to **3NF**, using the InnoDB engine and `utf8mb4` charset. The relational model was chosen for its ACID guarantees (critical for a conflict-free timetable) and native PHP support via PDO.

### Main Entities and Attributes
- **departments** — `id (PK)`, `name`, `building`.
- **users** — `id (PK)`, `full_name`, `email (UNIQUE)`, `password (bcrypt)`, `role (Admin|Professor|Student)`, `department_id (FK)`, `created_at`.
- **courses** — `id (PK)`, `course_code (UNIQUE)`, `title`, `credit_hours`, `is_lab`, `department_id (FK)`.
- **course_sections** — `id (PK)`, `course_id (FK)`, `professor_id (FK)`, `section_name`, `semester`, `academic_year`, `registered_students`, `preferred_time`.
- **rooms** — `id (PK)`, `room_number`, `building`, `floor`, `capacity`, `room_type`, `campus`.
- **equipment** — `id (PK)`, `name (UNIQUE)`.
- **room_equipment** — `room_id (FK)`, `equipment_id (FK)` — M:N join.
- **course_requirements** — `course_id (FK)`, `equipment_id (FK)` — M:N join.
- **sessions** — `id (PK)`, `section_id (FK)`, `room_id (FK)`, `day_of_week`, `start_time`, `end_time`, `status (Pending|Approved|Cancelled)`.
- **registrations** — `id (PK)`, `student_id (FK)`, `section_id (FK)` — M:N join.
- **room_requests** — `id (PK)`, `professor_id (FK)`, `section_id (FK)`, `requested_day`, `preferred_start_time`, `preferred_end_time`, `ai_recommended_room (FK)`, `admin_selected_room (FK)`, `status`, `ai_reason`, `rejection_reason`, `created_at`.

### Key Relationships
- **departments 1-to-many users / courses** — a department employs professors, enrols students, and offers courses.
- **courses 1-to-many course_sections** — a course is offered as one or more sections per term.
- **users (Professor) 1-to-many course_sections** — a professor teaches many sections.
- **course_sections 1-to-many sessions** — a section meets in one or more scheduled sessions.
- **rooms 1-to-many sessions** — a room hosts many sessions (never overlapping in time).
- **rooms M-to-N equipment** and **courses M-to-N equipment** — the equipment hard-constraint holds when a room's equipment set contains a course's required set.
- **users (Student) M-to-N course_sections** via **registrations**.
- **room_requests** links a professor, a section, the AI-recommended room, and the admin-selected room.

### ER Diagram
**[FIGURE 12 — Entity-Relationship Diagram]** *(also available as `database/ER_DIAGRAM.md`)*

```mermaid
erDiagram
    DEPARTMENTS ||--o{ USERS            : "employs / enrolls"
    DEPARTMENTS ||--o{ COURSES          : "offers"
    USERS       ||--o{ COURSE_SECTIONS  : "professor teaches"
    USERS       ||--o{ REGISTRATIONS    : "student registers"
    USERS       ||--o{ ROOM_REQUESTS    : "professor requests"
    COURSES     ||--o{ COURSE_SECTIONS  : "has sections"
    COURSES     ||--o{ COURSE_REQUIREMENTS : "requires"
    EQUIPMENT   ||--o{ COURSE_REQUIREMENTS : "required by"
    EQUIPMENT   ||--o{ ROOM_EQUIPMENT    : "installed in"
    ROOMS       ||--o{ ROOM_EQUIPMENT    : "contains"
    ROOMS       ||--o{ SESSIONS          : "hosts"
    ROOMS       ||--o{ ROOM_REQUESTS     : "recommended/selected"
    COURSE_SECTIONS ||--o{ SESSIONS      : "scheduled as"
    COURSE_SECTIONS ||--o{ REGISTRATIONS : "enrolls"
    COURSE_SECTIONS ||--o{ ROOM_REQUESTS : "for"
```

## III.3 UML Class Diagram

**[FIGURE 13 — UML Class Diagram]**

Key classes / modules and responsibilities:

- **AuthController** (`includes/auth.php`) — `attemptLogin(email, password)`, `loginUser(user)`, `logoutUser()`, `requireRole(...roles)`. Manages sessions and RBAC.
- **CrudController** (`ajax/admin_crud.php`) — `save(entity, data)`, `delete(entity, id)`, `approve(requestId, roomId)`, `reject(requestId, reason)`. Validated create/update/delete for every entity and the request workflow.
- **SchedulerEngine** (`includes/scheduler.php`) — `recommendRooms(section, day, start, end)`, `availableRoomsFor(...)`, `buildSchedulePlan(opts)`, `commitSchedulePlan(opts)`. The deterministic heart of the system.
- **ConstraintChecker** (`includes/crud.php`) — `roomHasConflict(...)`, `professorHasConflict(...)`, `roomSectionProblems(...)`. Enforces the four hard constraints.
- **AIProvider** (`api/ai.php`) — `aiProvider(requested)`, `aiAnswer(system, answer, context, question, provider)`, `aiGroqChat(messages)`. Abstracts Groq vs rule-based with graceful fallback.
- **AnalyticsEngine** (`includes/analytics.php`) — `anOverview()`, `anRoomUtilization()`, `anBusiestProfessors()`, `anConflicts()`, `anRuleAnswer(question)`, `anSnapshotText()`.
- **ReportsBuilder** (`includes/reports.php`) — `reportDataset(key)`, `reportStreamCsv(key)`.
- **CalendarFeed** (`ajax/calendar.php`) — returns role-scoped recurring events for FullCalendar.

## III.4 Conclusion
This chapter presented the data model and class design underpinning the system. The relational schema accommodates all entities identified during requirements analysis, and the class diagram demonstrates a clean separation of concerns between authentication, CRUD, the scheduling engine, the AI provider, analytics, and reporting — each operating through a well-defined module.

---

# Chapter IV — Development

## IV.1 Development Approach

We followed an **Agile, incremental methodology**, delivering the system in **ten phases**, validating each before moving to the next:

- **Phase 1:** Project architecture — configuration, PDO layer, shared helpers, folder skeleton.
- **Phase 2:** Database — 3NF schema, ER diagram, and a deterministic seed generator (331 users, 150 conflict-free sessions).
- **Phase 3:** Authentication — branded login, RBAC guards, CSRF, bcrypt.
- **Phase 4:** Admin — layout shell, dashboard (Chart.js), and CRUD for every entity plus the approval workflow.
- **Phase 5:** Professor — dashboard, courses, calendar, and the AI room-request flow.
- **Phase 6:** Student — read-only dashboard, calendar, and PDF export.
- **Phase 7:** Scheduling engine — the five-priority constraint-based auto-scheduler.
- **Phase 8:** AI integration — Groq + rule-based provider abstraction with grounding and fallback.
- **Phase 9:** Reports — six reports with charts, CSV export, and print.
- **Phase 10:** Testing, polishing, and documentation.

Agile was chosen because requirements were refined during development — most notably the **AI backend decision**, where the design shifted from an assumed paid provider to a **free Groq + offline rule-based** model to satisfy a zero-cost constraint. Short phases allowed validation at each stage.

**Technology stack:** PHP 8.2, MySQL 8, JavaScript ES6+, Bootstrap 5, FullCalendar 6, Chart.js 4, Groq API (Llama 3.1), XAMPP (Apache 2.4).

## IV.2 Challenges and Problem-Solving

### Challenge 1 — Bootstrap Modal Trapped by a Transformed Ancestor
Modals authored inside the main content area (which runs a CSS `transform` fade-in animation) were rendered *below* Bootstrap's backdrop, because a transformed ancestor becomes the containing block for a `position: fixed` child. The visible symptom was a modal that opened but "froze" the page — every click hit the backdrop. The fix was a single global handler that relocates each modal to be a direct child of `<body>` on `show.bs.modal`, escaping the transformed ancestor and fixing every modal across the application at once.

### Challenge 2 — Heredoc Function-Call Interpolation
The admin dashboard embedded Chart.js data by calling `json_encode()` directly inside a PHP heredoc (`${\json_encode(...)}`), which is invalid syntax. The fix was to pre-compute each JSON string into a plain variable and interpolate the variables inside the heredoc, keeping the chart-generation code clean and valid.

### Challenge 3 — Unique-Key Collision in the Seed Generator
The seed generator initially assigned section names and semesters randomly, occasionally producing duplicate `(course, section, semester, year)` tuples that violated the section unique key on import. The fix made section identity deterministic: for each course it selects the first free section letter, flipping the semester if all letters are taken, guaranteeing uniqueness while preserving realistic data.

### Challenge 4 — Grounding the AI to Prevent Hallucinated Numbers
A general-purpose LLM will happily invent plausible-but-wrong statistics. We solved this by making the **deterministic engine the single source of truth**: it computes the exact answer and a data snapshot, which are passed to the LLM as context with an instruction to answer using only those facts. The LLM therefore only rewrites verified numbers into fluent language.

### Challenge 5 — Graceful AI Fallback
When Groq is misconfigured or the network fails, the assistant must still work. An early version of the fallback returned an empty string because it referenced a renamed variable. After fixing it, a request with an invalid key correctly triggers a real HTTP 401, which is caught and transparently replaced by the correct rule-based answer — verified end-to-end.

### Challenge 6 — Portable Deployment Under Any Folder Name
Because the app lives inside `htdocs/<folder>`, hard-coded URLs would break on rename. We derive `BASE_URL` at runtime from the script location, so all links and AJAX calls remain correct regardless of the deployment folder name.

## IV.3 Testing and Debugging

Testing was conducted across several levels:

- **Manual functional testing:** every feature was exercised end-to-end on the local XAMPP stack. All **20 role pages** (13 admin, 5 professor, 2 student) returned HTTP 200 with **zero PHP errors**.
- **Hard-constraint SQL audits:** direct queries confirmed **0 room double-bookings, 0 professor double-bookings, 0 undersized rooms, and 0 missing-equipment sessions** on both the seed data and after committing an auto-generated schedule.

  **[FIGURE 14 — Hard-Constraint Audit Result (0 Violations)]**
- **Access-control testing:** a student attempting to reach an admin page received a 302 redirect to their own dashboard; a student POST to an admin endpoint received a 403 JSON error. Ownership was enforced so a professor could not request a room for another professor's section (403).
- **AI testing:** all six analytics questions returned correct, data-grounded answers; a live Groq call produced fluent output matching the deterministic figures; requests with a missing or invalid key correctly fell back to the rule-based answer.
- **Export testing:** all six CSV reports returned HTTP 200 with correct headers and row counts (e.g. the semester schedule exported 150 rows), and invalid report types were rejected with HTTP 400.
- **Security testing:** forged CSRF tokens were rejected with HTTP 419; duplicate unique values were rejected with HTTP 409.

Bugs fixed during testing included: the heredoc interpolation error, the seed unique-key collision, the empty AI-fallback string, and the modal/backdrop click-blocking issue described above.

## IV.4 Deployment and Version Control

The project is deployed on a local **XAMPP** stack (Apache 2.4, PHP 8.2, MySQL 8) on Windows 11. Deployment is a four-step process: copy the folder into `htdocs`, import `schema.sql` and `seed.sql` via phpMyAdmin, start Apache and MySQL, and open the app in a browser.

Version control is managed with **Git**. A `.gitignore` excludes `config/secrets.php` (the Groq API key), the `uploads/` directory, and editor/OS cruft. Sensitive credentials are never committed. Sensitive directories are additionally protected at the web-server level with `.htaccess` deny rules.

## IV.5 Collaboration
The two team members divided the work along the phase boundaries and reviewed each other's modules, resolving conflicts through discussion and re-testing before integrating. The shared design system (`theme.css`) and the DRY backend helpers (`crud.php`, `admin.js`) kept the two members' pages visually and behaviourally consistent.

## IV.6 Reflection and Future Improvements

The final product meets all High-priority requirements. The two headline features — the **constraint-based scheduler** and the **AI assistant** — both function as specified and were verified against a live server and database. The decision to build a **free, dual-backend AI** (Groq + rule-based) produced a system with **no mandatory paid dependency** while still offering genuine generative intelligence.

Areas for improvement with more time:
- Vendor the CDN front-end libraries locally for a fully offline install.
- Add drag-and-drop manual editing of sessions directly on the calendar.
- Cache AI analytics answers to reduce repeated latency.
- Support multi-term optimisation across a full academic year in a single run.
- Add configurable optimisation weights so administrators can tune the five priorities.

---

# Chapter V — Conclusion

This project designed and implemented a **University Room Allocation & Course Scheduling System** that addresses the major operational pain points of manual timetabling: time-conflict errors, capacity and equipment mismatches, wasted room capacity, lack of guidance for professors, and lack of analytics.

The system's two most innovative features are:

- **Constraint-Based Semester Scheduler:** automatically generates a conflict-free timetable, placing sections hardest-first and scoring every candidate room and slot by five optimisation priorities, with a preview-before-commit workflow. All four hard constraints were verified to hold with zero violations.
- **Free AI Scheduling Assistant:** recommends rooms, explains conflicts, and answers analytical questions in natural language using a free open-source LLM (Groq / Llama 3.1), with automatic fallback to a deterministic rule engine — so the assistant works online or offline and never requires a paid key. Crucially, all figures are computed from live data; the LLM only phrases them.

Supporting these features, a session-based authentication system with role-based access control ensures each of the three user roles — Super Admin, Professor, and Student — sees only the functionality relevant to their responsibilities, presented through a modern, responsive interface in the Lebanese University's visual identity.

## V.1 Future Considerations

- **Fully offline install:** vendor Bootstrap, FullCalendar, and Chart.js locally to remove the CDN internet requirement.
- **Interactive timetable editing:** drag-and-drop rescheduling on the calendar with live constraint checking.
- **Exam scheduling module:** extend the engine to allocate rooms for exams with seating-gap constraints.
- **Student registration workflow:** allow students to self-register into sections subject to capacity.
- **Notifications:** email or in-app alerts to professors when a request is approved or rejected.
- **Multi-department optimisation:** schedule across an entire faculty in one coordinated run.

---

## Bibliography

1. Sommerville, I. (2016). *Software Engineering* (10th ed.). Pearson.
2. Stephens, R. (2015). *Beginning Software Engineering*. John Wiley & Sons.
3. The PHP Group (2024). *PHP: Hypertext Preprocessor — Core Manual*.
4. Oracle Corporation (2024). *MySQL 8.0 Reference Manual*.
5. Bootstrap Team (2024). *Bootstrap 5 Documentation*.
6. FullCalendar (2024). *FullCalendar v6 Documentation*.
7. Chart.js (2024). *Chart.js v4 Documentation*.
8. Groq (2024). *Groq API Documentation (OpenAI-compatible endpoints)*.
9. Meta AI (2024). *Llama 3.1 Model Card*.
10. Mozilla Developer Network (2024). *Using the Fetch API and Web Storage*.
