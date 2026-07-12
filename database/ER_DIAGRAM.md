# Entity–Relationship Diagram

Lebanese University — Room Allocation & Course Scheduling System.
Normalized to **3NF**. Rendered with [Mermaid](https://mermaid.live) (GitHub renders it natively).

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

    DEPARTMENTS {
        int id PK
        varchar name
        varchar building
    }
    USERS {
        int id PK
        varchar full_name
        varchar email UK
        varchar password
        enum role "Admin|Professor|Student"
        int department_id FK
        timestamp created_at
    }
    COURSES {
        int id PK
        varchar course_code UK
        varchar title
        tinyint credit_hours
        bool is_lab
        int department_id FK
    }
    COURSE_SECTIONS {
        int id PK
        int course_id FK
        int professor_id FK
        varchar section_name
        varchar semester
        varchar academic_year
        smallint registered_students
        varchar preferred_time
    }
    ROOMS {
        int id PK
        varchar room_number
        varchar building
        tinyint floor
        smallint capacity
        varchar room_type
        varchar campus
    }
    EQUIPMENT {
        int id PK
        varchar name UK
    }
    ROOM_EQUIPMENT {
        int room_id FK
        int equipment_id FK
    }
    COURSE_REQUIREMENTS {
        int course_id FK
        int equipment_id FK
    }
    SESSIONS {
        int id PK
        int section_id FK
        int room_id FK
        enum day_of_week
        time start_time
        time end_time
        enum status "Pending|Approved|Cancelled"
    }
    REGISTRATIONS {
        int id PK
        int student_id FK
        int section_id FK
    }
    ROOM_REQUESTS {
        int id PK
        int professor_id FK
        int section_id FK
        enum requested_day
        time preferred_start_time
        time preferred_end_time
        int ai_recommended_room FK
        int admin_selected_room FK
        enum status "Pending|Approved|Rejected"
        text ai_reason
        text rejection_reason
        timestamp created_at
    }
```

## Relationship notes
- **users** is a single identity table; `role` distinguishes Admin / Professor / Student (avoids three near-identical tables).
- **room_equipment** and **course_requirements** are the two many-to-many join tables that drive the equipment hard-constraint: a room can satisfy a course only if `room_equipment ⊇ course_requirements`.
- **sessions** is the authoritative timetable. Conflict detection uses the composite index `(room_id, day_of_week, start_time, end_time)`.
- **room_requests** captures the professor→admin approval workflow, including the AI's recommendation and the admin's final choice separately.
- Cascade rules: join tables and dependent rows (`sessions`, `registrations`) cascade on parent delete; a room in active use cannot be deleted (`sessions.room_id` = `RESTRICT`); dropping a professor nulls their sections rather than destroying the timetable.
