-- =====================================================================
--  Migration v3 — Multiple professors per course + room-capacity-based
--  section sizing (sizing needs no schema change; this adds the M:N table).
--
--  NON-DESTRUCTIVE. Run ONCE:
--     mysql -u root lu_scheduler < database/migration_v3.sql
-- =====================================================================

USE `lu_scheduler`;

CREATE TABLE IF NOT EXISTS `course_professors` (
    `course_id`    INT UNSIGNED NOT NULL,
    `professor_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`course_id`, `professor_id`),
    KEY `ix_cp_professor` (`professor_id`),
    CONSTRAINT `fk_cp_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cp_professor`
        FOREIGN KEY (`professor_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill: whoever already teaches a section of a course is a course professor.
INSERT IGNORE INTO `course_professors` (`course_id`, `professor_id`)
SELECT DISTINCT cs.course_id, cs.professor_id
  FROM `course_sections` cs
 WHERE cs.professor_id IS NOT NULL;

-- =====================================================================
--  Migration v3 complete.
-- =====================================================================
