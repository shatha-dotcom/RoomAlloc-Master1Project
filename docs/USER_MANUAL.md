# User Manual

Lebanese University — Room Allocation & Course Scheduling System.

Sign in at the app root with your email and password. You are taken to the
dashboard for your role. Use the left sidebar to navigate; the top bar has search,
an AI shortcut, notifications, and sign-out.

---

## 🛡️ Super Admin

The admin controls the entire system.

### Dashboard
Live KPIs (professors, students, courses, sections, rooms, sessions), seat-utilization
bar, four analytics charts, quick actions, and the latest room requests.

### Managing data
Each management page (Departments, Courses, Course Sections, Professors, Students,
Rooms, Equipment, Sessions) works the same way:
- **Search** instantly filters the table; click a column header to **sort**; use the pager to page.
- **Add** opens a modal form. **Edit** (pencil) pre-fills it. **Delete** (trash) asks to confirm.
- Rooms and Courses let you tick **equipment** (installed / required).

### Sessions
The official timetable. Adding or editing a session **validates all hard constraints**
(capacity, equipment, room clash, professor clash) and refuses invalid entries with a
clear message.

### Generate Schedule
Auto-builds the timetable for any sections that don't yet have a session:
1. Click **Generate Preview** — see proposed assignments, a summary, and any sections
   that couldn't be placed (with the reason). Nothing is saved yet.
2. Click **Commit to Timetable** — writes the plan as approved sessions.

### Room Requests
Professor requests awaiting a decision:
- **Approve** — pick a room (defaults to the AI's recommendation); the system re-checks
  constraints and, on success, adds an approved session to the timetable.
- **Reject** — provide a reason (shown to the professor).

### Analytics (AI)
Ask natural-language questions ("Which rooms are underused?", "Who's the busiest
professor?", "Suggest better allocations"). Toggle between **Rule-based** (offline) and
**Groq AI** (generative). Answers are always grounded in live data.

### Reports
Six reports (Room Utilization, Professor Workload, Empty Seat Analysis, Room Occupancy,
Semester Schedule, AI Recommendations), each with a chart, a searchable table,
**Export CSV**, and **Print** (save as PDF).

---

## 👨‍🏫 Professor

### Dashboard
Your teaching snapshot: sections, students, weekly sessions, pending requests, today's
classes, and recent requests.

### My Courses
Cards for each section you teach — enrollment, sessions, preferred time.

### My Schedule
Your weekly timetable in FullCalendar (day/week/month/list views). Click a class for details.

### Request a Room
1. Choose one of your sections (its student count and required equipment appear).
2. Pick a preferred day, start and end time.
3. **Get Recommendation** — the assistant returns the best-fitting room (fewest empty
   seats), alternatives, and a reason. Optionally click **Explain with AI**.
4. **Submit This Request** — it goes to the admin's approval queue.

If no room fits, you get a clear explanation of why (capacity, equipment, or a time clash).

### My Requests
Track every request's status (Pending / Approved / Rejected), the AI-recommended room,
the admin-assigned room, and any rejection reason.

---

## 🎓 Student (read-only)

### Dashboard
Enrolled courses, weekly sessions, hours per week, professors, and today's classes.

### My Schedule
- Interactive FullCalendar of all your classes.
- **Search My Classes** table (by course, professor, or room).
- **Export PDF** — prints a clean, LU-branded weekly timetable (use your browser's
  "Save as PDF").

---

## Tips
- The interface is fully responsive; on phones the sidebar collapses behind the ☰ button.
- Notifications (bell) show pending room requests relevant to you.
- All actions that change data are confirmed with a toast; errors explain what went wrong.
