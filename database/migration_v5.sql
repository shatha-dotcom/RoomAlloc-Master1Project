-- =====================================================================
--  Migration v5
--   1) Courses carry a TERM (semester + academic year); sections inherit it.
--   2) Repair equipment.quantity_in_use — it is now DERIVED from how many
--      rooms actually have the item installed (room_equipment).
--
--  NON-DESTRUCTIVE. Run ONCE:
--     mysql -u root lu_scheduler < database/migration_v5.sql
-- =====================================================================

USE `lu_scheduler`;

-- ---------------------------------------------------------------------
-- 1) Term on the course
-- ---------------------------------------------------------------------
ALTER TABLE `courses`
    ADD COLUMN `semester`      VARCHAR(20) NOT NULL DEFAULT 'Fall'      AFTER `credit_hours`,
    ADD COLUMN `academic_year` VARCHAR(12) NOT NULL DEFAULT '2025-2026' AFTER `semester`;

-- Inherit the term from an existing section, when there is one.
UPDATE `courses` c
   SET c.semester      = COALESCE((SELECT cs.semester      FROM `course_sections` cs WHERE cs.course_id = c.id LIMIT 1), 'Fall'),
       c.academic_year = COALESCE((SELECT cs.academic_year FROM `course_sections` cs WHERE cs.course_id = c.id LIMIT 1), '2025-2026');

-- ---------------------------------------------------------------------
-- 2) Equipment usage = number of rooms the item is installed in
-- ---------------------------------------------------------------------
UPDATE `equipment` e
   SET e.quantity_in_use = (SELECT COUNT(*) FROM `room_equipment` re WHERE re.equipment_id = e.id);

-- Make sure no item reports more in use than it owns.
UPDATE `equipment` SET `quantity_total` = `quantity_in_use` WHERE `quantity_total` < `quantity_in_use`;

-- =====================================================================
--  Migration v5 complete.
-- =====================================================================
