-- =====================================================================
--  Lebanese University — Room Allocation & Course Scheduling System
--  Database schema (MySQL 8 / MariaDB, InnoDB, utf8mb4)
--
--  Normalized to 3NF. Import this FIRST, then seed.sql.
--  phpMyAdmin:  Import > choose schema.sql > Go
--  CLI:         mysql -u root < database/schema.sql
-- =====================================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS `lu_scheduler`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;
USE `lu_scheduler`;

-- Drop in dependency-safe order so re-import is idempotent.
-- (These three are obsolete from Phase 2 — dropped but no longer recreated.)
DROP TABLE IF EXISTS `ai_recommendation_history`;
DROP TABLE IF EXISTS `room_request_equipment`;
DROP TABLE IF EXISTS `room_requests`;
DROP TABLE IF EXISTS `course_enrollments`;
DROP TABLE IF EXISTS `course_professors`;
DROP TABLE IF EXISTS `registrations`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `course_requirements`;
DROP TABLE IF EXISTS `room_equipment`;
DROP TABLE IF EXISTS `course_sections`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `rooms`;
DROP TABLE IF EXISTS `equipment`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `departments`;

-- ---------------------------------------------------------------------
--  departments
-- ---------------------------------------------------------------------
CREATE TABLE `departments` (
    `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`      VARCHAR(120) NOT NULL,
    `building`  VARCHAR(120) NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_departments_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  users  (Admin / Professor / Student share one identity table)
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name`     VARCHAR(150) NOT NULL,
    `email`         VARCHAR(190) NOT NULL,
    `password`      VARCHAR(255) NOT NULL,                 -- bcrypt hash
    `role`          ENUM('Admin','CampusAdmin','Professor','Student') NOT NULL,
    `department_id` INT UNSIGNED NULL,
    `campus`        VARCHAR(120) NULL,                     -- campus a Campus Admin / user belongs to
    `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `ix_users_role` (`role`),
    KEY `ix_users_department` (`department_id`),
    KEY `ix_users_campus` (`campus`),
    CONSTRAINT `fk_users_department`
        FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  courses
-- ---------------------------------------------------------------------
CREATE TABLE `courses` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_code`   VARCHAR(20)  NOT NULL,
    `title`         VARCHAR(180) NOT NULL,
    `credit_hours`  TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `semester`      VARCHAR(20)  NOT NULL DEFAULT 'Fall',       -- term the course runs in
    `academic_year` VARCHAR(12)  NOT NULL DEFAULT '2025-2026',
    `expected_students` INT UNSIGNED NOT NULL DEFAULT 0,   -- drives automatic sectioning
    `is_lab`        TINYINT(1)   NOT NULL DEFAULT 0,
    `department_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_courses_code` (`course_code`),
    KEY `ix_courses_department` (`department_id`),
    CONSTRAINT `fk_courses_department`
        FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  rooms
-- ---------------------------------------------------------------------
CREATE TABLE `rooms` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `room_number` VARCHAR(20)  NOT NULL,
    `building`    VARCHAR(120) NOT NULL,
    `floor`       TINYINT      NOT NULL DEFAULT 0,
    `capacity`    SMALLINT UNSIGNED NOT NULL,
    `room_type`   VARCHAR(60)  NOT NULL DEFAULT 'Classroom',
    `campus`      VARCHAR(120) NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rooms_number_building` (`room_number`, `building`),
    KEY `ix_rooms_capacity` (`capacity`),
    KEY `ix_rooms_type` (`room_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  equipment
-- ---------------------------------------------------------------------
CREATE TABLE `equipment` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`            VARCHAR(80) NOT NULL,
    `quantity_total`  INT UNSIGNED NOT NULL DEFAULT 0,   -- inventory: total units
    `quantity_in_use` INT UNSIGNED NOT NULL DEFAULT 0,   -- units consumed by approvals
    `min_stock`       INT UNSIGNED NOT NULL DEFAULT 2,   -- low-stock alert threshold
    `purchase_date`   DATE NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_equipment_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  room_equipment  (M:N  rooms <-> equipment)
-- ---------------------------------------------------------------------
CREATE TABLE `room_equipment` (
    `room_id`      INT UNSIGNED NOT NULL,
    `equipment_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`room_id`, `equipment_id`),
    KEY `ix_re_equipment` (`equipment_id`),
    CONSTRAINT `fk_re_room`
        FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_re_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  course_requirements  (M:N  courses <-> equipment)
-- ---------------------------------------------------------------------
CREATE TABLE `course_requirements` (
    `course_id`    INT UNSIGNED NOT NULL,
    `equipment_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`course_id`, `equipment_id`),
    KEY `ix_cr_equipment` (`equipment_id`),
    CONSTRAINT `fk_cr_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cr_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  course_sections  (a course offered in a term by a professor)
-- ---------------------------------------------------------------------
CREATE TABLE `course_sections` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `course_id`           INT UNSIGNED NOT NULL,
    `professor_id`        INT UNSIGNED NULL,
    `section_name`        VARCHAR(20)  NOT NULL DEFAULT 'A',
    `semester`            VARCHAR(20)  NOT NULL DEFAULT 'Fall',
    `academic_year`       VARCHAR(12)  NOT NULL DEFAULT '2025-2026',
    `registered_students` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `preferred_time`      VARCHAR(40)  NOT NULL DEFAULT '',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_section` (`course_id`, `section_name`, `semester`, `academic_year`),
    KEY `ix_sections_professor` (`professor_id`),
    CONSTRAINT `fk_sections_course`
        FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sections_professor`
        FOREIGN KEY (`professor_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  sessions  (an actual scheduled meeting of a section in a room)
-- ---------------------------------------------------------------------
CREATE TABLE `sessions` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `section_id`  INT UNSIGNED NOT NULL,
    `room_id`     INT UNSIGNED NOT NULL,
    `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
    `start_time`  TIME NOT NULL,
    `end_time`    TIME NOT NULL,
    `status`      ENUM('Pending','Approved','Cancelled') NOT NULL DEFAULT 'Approved',
    PRIMARY KEY (`id`),
    KEY `ix_sessions_section` (`section_id`),
    -- Composite index that powers room-conflict detection in the scheduler.
    KEY `ix_sessions_room_slot` (`room_id`, `day_of_week`, `start_time`, `end_time`),
    CONSTRAINT `fk_sessions_section`
        FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sessions_room`
        FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  registrations  (M:N  students <-> sections)
-- ---------------------------------------------------------------------
CREATE TABLE `registrations` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` INT UNSIGNED NOT NULL,
    `section_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_registration` (`student_id`, `section_id`),
    KEY `ix_reg_section` (`section_id`),
    CONSTRAINT `fk_reg_student`
        FOREIGN KEY (`student_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reg_section`
        FOREIGN KEY (`section_id`) REFERENCES `course_sections` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  course_enrollments  (students belong to a COURSE before sections exist;
--  the AI scheduler later creates sections and assigns them)
-- ---------------------------------------------------------------------
CREATE TABLE `course_enrollments` (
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

-- ---------------------------------------------------------------------
--  course_professors  (M:N — the doctors assigned to teach a course)
-- ---------------------------------------------------------------------
CREATE TABLE `course_professors` (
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

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
--  End of schema. Import database/seed.sql next for sample data.
-- =====================================================================
