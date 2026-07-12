-- =====================================================================
--  Migration v4 — Course-level enrollment (students belong to a COURSE
--  before any section exists). Sections are created later by the AI
--  scheduler, sized to real rooms and their free time slots.
--
--  NON-DESTRUCTIVE. Run ONCE:
--     mysql -u root lu_scheduler < database/migration_v4.sql
-- =====================================================================

USE `lu_scheduler`;

CREATE TABLE IF NOT EXISTS `course_enrollments` (
    `course_id`  INT UNSIGNED NOT NULL,
    `student_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`course_id`, `student_id`),
    KEY `ix_ce_student` (`student_id`),
    CONSTRAINT `fk_ce_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_ce_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill: anyone already registered in a section is enrolled in its course.
INSERT IGNORE INTO `course_enrollments` (`course_id`, `student_id`)
SELECT cs.course_id, r.student_id
  FROM `registrations` r
  JOIN `course_sections` cs ON cs.id = r.section_id;

-- =====================================================================
--  Migration v4 complete.
-- =====================================================================
