<?php
/**
 * Admin CRUD support layer.
 *
 * Reusable helpers shared by the admin management pages and the AJAX router:
 *  - request-field validation
 *  - <option> / checkbox builders for related-entity pickers
 *  - a time-overlap conflict checker used by sessions + request approval
 *
 * Keeps the per-entity pages and ajax/admin_crud.php thin and consistent.
 */

declare(strict_types=1);

/**
 * Pull required string fields from POST, trimmed. Aborts (JSON 422) if any
 * required field is empty. Returns an associative array of all requested keys.
 *
 * @param array<int,string> $required
 * @param array<int,string> $optional
 * @return array<string,string>
 */
function fields(array $required, array $optional = []): array
{
    $out = [];
    foreach ($required as $key) {
        $val = trim((string) ($_POST[$key] ?? ''));
        if ($val === '') {
            json_error('Please fill in all required fields.', 422, ['field' => $key]);
        }
        $out[$key] = $val;
    }
    foreach ($optional as $key) {
        $out[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    return $out;
}

/** Read a positive integer id from POST (0 if absent/invalid). */
function post_id(string $key = 'id'): int
{
    return max(0, (int) ($_POST[$key] ?? 0));
}

/**
 * Build <option> tags from rows.
 *
 * @param array<int,array<string,mixed>> $rows
 */
function options(array $rows, string $valueKey, string $labelKey, int|string|null $selected = null, string $placeholder = ''): string
{
    $html = $placeholder !== '' ? '<option value="">' . e($placeholder) . '</option>' : '';
    foreach ($rows as $r) {
        $val = $r[$valueKey];
        $sel = ((string) $val === (string) $selected) ? ' selected' : '';
        $html .= '<option value="' . e($val) . '"' . $sel . '>' . e($r[$labelKey]) . '</option>';
    }
    return $html;
}

/* ---- Common option sources ----------------------------------------- */

function dept_options(int|string|null $selected = null, string $placeholder = 'Select department'): string
{
    return options(db_all('SELECT id, name FROM departments ORDER BY name'), 'id', 'name', $selected, $placeholder);
}

function professor_options(int|string|null $selected = null, string $placeholder = 'Select professor'): string
{
    return options(
        db_all("SELECT id, full_name FROM users WHERE role = 'Professor' ORDER BY full_name"),
        'id', 'full_name', $selected, $placeholder
    );
}

function course_options(int|string|null $selected = null, string $placeholder = 'Select course'): string
{
    $rows = db_all('SELECT id, CONCAT(course_code, " — ", title) AS label FROM courses ORDER BY course_code');
    return options($rows, 'id', 'label', $selected, $placeholder);
}

function section_options(int|string|null $selected = null, string $placeholder = 'Select section'): string
{
    $rows = db_all(
        'SELECT cs.id, CONCAT(c.course_code, " ", cs.section_name, " (", cs.semester, ")") AS label
           FROM course_sections cs JOIN courses c ON c.id = cs.course_id
          ORDER BY c.course_code, cs.section_name'
    );
    return options($rows, 'id', 'label', $selected, $placeholder);
}

function room_options(int|string|null $selected = null, string $placeholder = 'Select room'): string
{
    $rows = db_all('SELECT id, CONCAT(room_number, " · ", building, " (cap ", capacity, ")") AS label FROM rooms ORDER BY building, room_number');
    return options($rows, 'id', 'label', $selected, $placeholder);
}

/**
 * Render equipment checkboxes (used by rooms + course requirements forms).
 *
 * @param array<int,int> $checkedIds
 */
function equipment_checkboxes(string $name, array $checkedIds = []): string
{
    $checked = array_flip($checkedIds);
    $html = '<div class="row g-2">';
    foreach (db_all('SELECT id, name FROM equipment ORDER BY name') as $eq) {
        $id  = (int) $eq['id'];
        $chk = isset($checked[$id]) ? ' checked' : '';
        $html .= '<div class="col-6 col-md-4"><div class="form-check">'
            . '<input class="form-check-input" type="checkbox" name="' . e($name) . '[]" value="' . $id . '" id="' . e($name) . '_' . $id . '"' . $chk . '>'
            . '<label class="form-check-label small" for="' . e($name) . '_' . $id . '">' . e($eq['name']) . '</label>'
            . '</div></div>';
    }
    return $html . '</div>';
}

/**
 * Standard edit + delete action buttons for a table row.
 * Assumes the page has a single modal #crudModal wrapping form #crudForm.
 *
 * @param array<string,mixed> $data  values pre-loaded into the edit form
 */
function row_actions(string $entity, int $id, array $data, string $name, string $editTitle = 'Edit'): string
{
    $json = e(json_encode($data, JSON_UNESCAPED_UNICODE));
    return '<div class="d-flex gap-1 justify-content-end">'
        . '<button class="btn btn-sm btn-lu-outline" data-bs-toggle="modal" data-bs-target="#crudModal"'
        . ' data-target="#crudForm" data-edit=\'' . $json . '\' data-edit-title="' . e($editTitle) . '" title="Edit">'
        . '<i class="bi bi-pencil"></i></button>'
        . '<button class="btn btn-sm btn-outline-danger" data-delete data-entity="' . e($entity) . '"'
        . ' data-id="' . $id . '" data-name="' . e($name) . '" title="Delete"><i class="bi bi-trash"></i></button>'
        . '</div>';
}

/**
 * Recompute equipment usage. `quantity_in_use` is DERIVED: it equals the number
 * of rooms the item is currently installed in (room_equipment). Call this after
 * anything that changes room_equipment.
 */
function recalc_equipment_usage(?int $equipmentId = null): void
{
    if ($equipmentId) {
        db_run('UPDATE equipment SET quantity_in_use = (SELECT COUNT(*) FROM room_equipment WHERE equipment_id = ?) WHERE id = ?',
            [$equipmentId, $equipmentId]);
        return;
    }
    db_run('UPDATE equipment e SET e.quantity_in_use = (SELECT COUNT(*) FROM room_equipment re WHERE re.equipment_id = e.id)');
}

/** Units of an equipment item still free to install in another room. */
function equipment_remaining(int $equipmentId): int
{
    return (int) db_scalar('SELECT GREATEST(quantity_total - quantity_in_use, 0) FROM equipment WHERE id = ?', [$equipmentId]);
}

/**
 * Inventory status for an equipment item.
 *
 * @return array{0:string,1:string} [label, badge-css-class]
 */
function equipment_status(int $remaining, int $minStock): array
{
    if ($remaining <= 0)          { return ['Out of Stock', 'badge-rejected']; }
    if ($remaining <= $minStock)  { return ['Low Stock', 'badge-pending']; }
    return ['Available', 'badge-approved'];
}

/**
 * Render a searchable checkbox list of professors (used to assign 1+ doctors
 * to a course). Add an <input> with oninput filtering on `.prof-item`.
 *
 * @param array<int,int> $checkedIds
 */
function professor_checkboxes(string $name, array $checkedIds = []): string
{
    $checked = array_flip($checkedIds);
    $rows = db_all(
        "SELECT u.id, u.full_name, d.name AS dept
           FROM users u LEFT JOIN departments d ON d.id = u.department_id
          WHERE u.role = 'Professor' ORDER BY u.full_name"
    );
    $html = '';
    foreach ($rows as $p) {
        $id  = (int) $p['id'];
        $chk = isset($checked[$id]) ? ' checked' : '';
        $meta = strtolower($p['full_name'] . ' ' . ($p['dept'] ?? ''));
        $html .= '<div class="col-md-6 prof-item" data-name="' . e($meta) . '"><div class="form-check">'
            . '<input class="form-check-input" type="checkbox" name="' . e($name) . '[]" value="' . $id . '" id="' . e($name) . '_' . $id . '"' . $chk . '>'
            . '<label class="form-check-label small" for="' . e($name) . '_' . $id . '">' . e($p['full_name'])
            . ' <span class="text-muted">' . e($p['dept'] ?? '') . '</span></label>'
            . '</div></div>';
    }
    return '<div class="row g-2">' . $html . '</div>';
}

/* ---- Scheduling conflict helpers ----------------------------------- */

/**
 * Does an [start,end) interval on a given day overlap an existing APPROVED/
 * PENDING session in the same room? Optionally ignore one session id (edit).
 */
function room_has_conflict(int $roomId, string $day, string $start, string $end, int $ignoreSessionId = 0): bool
{
    $sql = "SELECT COUNT(*) FROM sessions
             WHERE room_id = ? AND day_of_week = ? AND status <> 'Cancelled'
               AND start_time < ? AND end_time > ? AND id <> ?";
    return (int) db_scalar($sql, [$roomId, $day, $end, $start, $ignoreSessionId]) > 0;
}

/**
 * Is a specific professor already teaching a session at that time?
 */
function professor_busy(int $professorId, string $day, string $start, string $end): bool
{
    if (!$professorId) { return false; }
    $sql = "SELECT COUNT(*) FROM sessions s
              JOIN course_sections cs ON cs.id = s.section_id
             WHERE cs.professor_id = ? AND s.day_of_week = ? AND s.status <> 'Cancelled'
               AND s.start_time < ? AND s.end_time > ?";
    return (int) db_scalar($sql, [$professorId, $day, $end, $start]) > 0;
}

/**
 * Is the section's professor already teaching another session at that time?
 */
function professor_has_conflict(int $sectionId, string $day, string $start, string $end, int $ignoreSessionId = 0): bool
{
    $sql = "SELECT COUNT(*)
              FROM sessions s
              JOIN course_sections a ON a.id = s.section_id
              JOIN course_sections b ON b.id = ?
             WHERE a.professor_id IS NOT NULL
               AND a.professor_id = b.professor_id
               AND s.day_of_week = ? AND s.status <> 'Cancelled'
               AND s.start_time < ? AND s.end_time > ? AND s.id <> ?";
    return (int) db_scalar($sql, [$sectionId, $day, $end, $start, $ignoreSessionId]) > 0;
}

/**
 * Does a room physically satisfy a section? Returns list of human-readable
 * problems (empty array = room is valid for that section).
 *
 * @return array<int,string>
 */
function room_section_problems(int $roomId, int $sectionId): array
{
    $problems = [];
    $room = db_one('SELECT capacity FROM rooms WHERE id = ?', [$roomId]);
    $sec  = db_one('SELECT registered_students, course_id FROM course_sections WHERE id = ?', [$sectionId]);
    if (!$room || !$sec) {
        return ['Room or section not found.'];
    }
    if ((int) $room['capacity'] < (int) $sec['registered_students']) {
        $problems[] = "Capacity {$room['capacity']} is below {$sec['registered_students']} registered students.";
    }
    // Required equipment the room is missing.
    $missing = db_all(
        "SELECT eq.name FROM course_requirements cr
           JOIN equipment eq ON eq.id = cr.equipment_id
          WHERE cr.course_id = ?
            AND cr.equipment_id NOT IN (SELECT equipment_id FROM room_equipment WHERE room_id = ?)",
        [(int) $sec['course_id'], $roomId]
    );
    foreach ($missing as $m) {
        $problems[] = "Missing required equipment: {$m['name']}.";
    }
    return $problems;
}
