-- =====================================================================
--  Migration v2 — Modification Request (Campus Admin, Auto-Sections,
--  Equipment Inventory, Interactive Room Requests, AI history).
--
--  NON-DESTRUCTIVE: only ADDs columns/tables and backfills. Existing data
--  is preserved. Run ONCE against an already-seeded `lu_scheduler` DB:
--
--     mysql -u root lu_scheduler < database/migration_v2.sql
-- =====================================================================

USE `lu_scheduler`;

-- ---------------------------------------------------------------------
-- 1) USERS: campus assignment (single global Admin role; no Campus Admin tier)
-- ---------------------------------------------------------------------
ALTER TABLE `users`
    MODIFY `role` ENUM('Admin','Professor','Student') NOT NULL;

ALTER TABLE `users`
    ADD COLUMN `campus` VARCHAR(120) NULL AFTER `department_id`,
    ADD KEY `ix_users_campus` (`campus`);

-- Backfill campus for existing professors/students from their department building.
UPDATE `users` u
   JOIN `departments` d ON d.id = u.department_id
   SET u.campus = CASE WHEN d.building LIKE '%Fanar%' THEN 'Fanar Campus' ELSE 'Hadath Campus' END
 WHERE u.role IN ('Professor','Student');

-- ---------------------------------------------------------------------
-- 2) COURSES: expected students (drives automatic section generation)
-- ---------------------------------------------------------------------
ALTER TABLE `courses`
    ADD COLUMN `expected_students` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `credit_hours`;

-- Backfill from the sum of existing section enrolments so numbers stay consistent.
UPDATE `courses` c
   SET c.expected_students = COALESCE(
        (SELECT SUM(cs.registered_students) FROM `course_sections` cs WHERE cs.course_id = c.id), 0);

-- ---------------------------------------------------------------------
-- 3) EQUIPMENT: convert into an inventory (stock) model
-- ---------------------------------------------------------------------
ALTER TABLE `equipment`
    ADD COLUMN `quantity_total`  INT UNSIGNED NOT NULL DEFAULT 0 AFTER `name`,
    ADD COLUMN `quantity_in_use` INT UNSIGNED NOT NULL DEFAULT 0 AFTER `quantity_total`,
    ADD COLUMN `min_stock`       INT UNSIGNED NOT NULL DEFAULT 2 AFTER `quantity_in_use`,
    ADD COLUMN `purchase_date`   DATE NULL AFTER `min_stock`;

-- Backfill in-use = number of rooms already fitted with the equipment.
UPDATE `equipment` e
   SET e.quantity_in_use = (SELECT COUNT(*) FROM `room_equipment` re WHERE re.equipment_id = e.id);

-- Give each item a realistic total (some low / out of stock for demo variety).
UPDATE `equipment`
   SET `quantity_total` = `quantity_in_use` + (`id` % 6),
       `min_stock` = 3,
       `purchase_date` = DATE_SUB(CURRENT_DATE, INTERVAL (30 + `id` * 7) DAY);

-- ---------------------------------------------------------------------
-- 4) ROOM_REQUESTS: preserve the professor's chosen room
-- ---------------------------------------------------------------------
ALTER TABLE `room_requests`
    ADD COLUMN `professor_selected_room` INT UNSIGNED NULL AFTER `ai_recommended_room`,
    ADD CONSTRAINT `fk_req_prof_room`
        FOREIGN KEY (`professor_selected_room`) REFERENCES `rooms` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE;

-- Existing pending requests: default the professor choice to the AI recommendation.
UPDATE `room_requests`
   SET `professor_selected_room` = `ai_recommended_room`
 WHERE `professor_selected_room` IS NULL AND `ai_recommended_room` IS NOT NULL;

-- ---------------------------------------------------------------------
-- 5) ROOM_REQUEST_EQUIPMENT: equipment the professor selected per request
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `room_request_equipment` (
    `request_id`   INT UNSIGNED NOT NULL,
    `equipment_id` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`request_id`, `equipment_id`),
    KEY `ix_rre_equipment` (`equipment_id`),
    CONSTRAINT `fk_rre_request`
        FOREIGN KEY (`request_id`) REFERENCES `room_requests` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_rre_equipment`
        FOREIGN KEY (`equipment_id`) REFERENCES `equipment` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed existing requests' equipment from their course's requirements (best-effort).
INSERT IGNORE INTO `room_request_equipment` (`request_id`, `equipment_id`)
SELECT rr.id, cr.equipment_id
  FROM `room_requests` rr
  JOIN `course_sections` cs ON cs.id = rr.section_id
  JOIN `course_requirements` cr ON cr.course_id = cs.course_id;

-- ---------------------------------------------------------------------
-- 6) AI_RECOMMENDATION_HISTORY: audit of every recommendation produced
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_recommendation_history` (
    `id`                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `professor_id`        INT UNSIGNED NULL,
    `section_id`          INT UNSIGNED NULL,
    `request_id`          INT UNSIGNED NULL,
    `recommended_room_id` INT UNSIGNED NULL,
    `provider`            VARCHAR(20)  NOT NULL DEFAULT 'rule',
    `requested_day`       VARCHAR(12)  NULL,
    `requested_start`     TIME NULL,
    `requested_end`       TIME NULL,
    `reason`              TEXT NULL,
    `created_at`          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `ix_airh_professor` (`professor_id`),
    KEY `ix_airh_section` (`section_id`),
    CONSTRAINT `fk_airh_professor` FOREIGN KEY (`professor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_airh_section`   FOREIGN KEY (`section_id`)   REFERENCES `course_sections` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_airh_room`      FOREIGN KEY (`recommended_room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
--  Migration v2 complete.
-- =====================================================================
