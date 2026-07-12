<?php
/**
 * Central admin CRUD router (AJAX, JSON).
 *
 * POST { entity, action, ...fields, csrf_token }.
 *   entity  = department|equipment|room|course|section|professor|student|session|request
 *   action  = save | delete | approve | reject
 *
 * All actions are admin-only, CSRF-protected, and validated server-side.
 * Related-table syncing (room_equipment, course_requirements) and hard
 * scheduling constraints are enforced here.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_once BASE_PATH . '/includes/scheduler.php';  // equipment_out_of_stock(), auto-sections

require_admin();
require_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

$entity = input('entity');
$action = input('action');
$id     = post_id();

// --- كود الحماية المضاف للمعدات ---
if ($action === 'save' && $entity === 'equipment' && $id > 0) {
    $quantity_total = (int) input('quantity_total');
    
    // جلب الكمية المحجوزة حالياً في القاعات من قاعدة البيانات
    $quantity_in_use = (int) db_scalar("SELECT quantity_in_use FROM equipment WHERE id = ?", [$id]);
    
    // إذا كانت الكمية الإجمالية الجديدة أقل من المستعملة حالياً، نوقف العملية فوراً
    if ($quantity_total < $quantity_in_use) {
        json_error("Alert message: the left quantity is not enough");
        exit;
    }
}
// ----------------------------------

// ---- Campus Admin authorization ----
// Campus Admins may only touch campus-scoped entities, only within their campus.
$actorCampus = current_campus(); // null for the global Super Admin
if ($actorCampus !== null) {
    if (in_array($entity, ['department', 'course', 'equipment', 'section'], true)) {
        json_error('Campus Admins cannot modify global settings.', 403);
    }
    campus_guard($entity, $id, $actorCampus); // ownership check for existing rows
}

try {
    switch ($entity) {

        /* ---------------- departments ---------------- */
        case 'department':
            if ($action === 'delete') { generic_delete('departments', $id); }
            $f = fields(['name'], ['building']);
            if ($id) {
                db_run('UPDATE departments SET name=?, building=? WHERE id=?', [$f['name'], $f['building'], $id]);
            } else {
                db_run('INSERT INTO departments (name, building) VALUES (?,?)', [$f['name'], $f['building']]);
            }
            json_ok([], 'Department saved.');
            break;

        /* ---------------- equipment (inventory) ---------------- */
        case 'equipment':
            if ($action === 'delete') { generic_delete('equipment', $id); }
            $f = fields(['name'], ['quantity_total', 'min_stock', 'purchase_date']);
            $qty = max(0, (int) $f['quantity_total']);
            $min = max(0, (int) $f['min_stock']);
            $pd  = $f['purchase_date'] !== '' ? $f['purchase_date'] : null;
            if ($id) {
                // quantity_in_use is system-managed (updated on approvals), never edited here.
                db_run('UPDATE equipment SET name=?, quantity_total=?, min_stock=?, purchase_date=? WHERE id=?',
                    [$f['name'], $qty, $min, $pd, $id]);
            } else {
                db_run('INSERT INTO equipment (name, quantity_total, quantity_in_use, min_stock, purchase_date) VALUES (?,?,0,?,?)',
                    [$f['name'], $qty, $min, $pd]);
            }
            json_ok([], 'Equipment saved.');
            break;

        /* ---------------- rooms ---------------- */
        case 'room':
            if ($action === 'delete') { generic_delete('rooms', $id); }
            $f = fields(['room_number', 'building', 'capacity', 'room_type', 'campus'], ['floor']);
            $cap   = max(1, (int) $f['capacity']);
            $floor = (int) $f['floor'];
            // Campus Admins can only create/edit rooms in their own campus.
            $roomCampus = $actorCampus ?? $f['campus'];
            if ($id) {
                db_run('UPDATE rooms SET room_number=?, building=?, floor=?, capacity=?, room_type=?, campus=? WHERE id=?',
                    [$f['room_number'], $f['building'], $floor, $cap, $f['room_type'], $roomCampus, $id]);
            } else {
                db_run('INSERT INTO rooms (room_number, building, floor, capacity, room_type, campus) VALUES (?,?,?,?,?,?)',
                    [$f['room_number'], $f['building'], $floor, $cap, $f['room_type'], $roomCampus]);
                $id = db_last_id();
            }
            sync_join('room_equipment', 'room_id', $id, 'equipment_id', array_map('intval', (array) ($_POST['equipment'] ?? [])));
            recalc_equipment_usage();   // usage = rooms the item is installed in
            json_ok([], 'Room saved.');
            break;

        /* ---------------- courses ---------------- */
        case 'course':
            if ($action === 'delete') { generic_delete('courses', $id); }
            $f = fields(['course_code', 'title', 'department_id'], ['credit_hours', 'expected_students', 'semester', 'academic_year']);
            $credit   = max(1, (int) ($f['credit_hours'] ?: 3));
            $expected = max(0, (int) $f['expected_students']);
            $isLab    = !empty($_POST['is_lab']) ? 1 : 0;
            $dept     = (int) $f['department_id'];
            $isNew    = !$id;
            $semester = in_array($f['semester'], ['Fall', 'Spring', 'Summer'], true) ? $f['semester'] : 'Fall';
            $year     = $f['academic_year'] !== '' ? $f['academic_year'] : '2025-2026';
            if ($id) {
                db_run('UPDATE courses SET course_code=?, title=?, credit_hours=?, semester=?, academic_year=?, expected_students=?, is_lab=?, department_id=? WHERE id=?',
                    [$f['course_code'], $f['title'], $credit, $semester, $year, $expected, $isLab, $dept, $id]);
                // Keep the course's sections in step with the term.
                db_run('UPDATE course_sections SET semester=?, academic_year=? WHERE course_id=?', [$semester, $year, $id]);
            } else {
                db_run('INSERT INTO courses (course_code, title, credit_hours, semester, academic_year, expected_students, is_lab, department_id) VALUES (?,?,?,?,?,?,?,?)',
                    [$f['course_code'], $f['title'], $credit, $semester, $year, $expected, $isLab, $dept]);
                $id = db_last_id();
            }
            // Sync equipment requirements + assigned professors.
            sync_join('course_requirements', 'course_id', $id, 'equipment_id', array_map('intval', (array) ($_POST['requirements'] ?? [])));
            $profIds = array_map('intval', (array) ($_POST['professors'] ?? []));
            sync_join('course_professors', 'course_id', $id, 'professor_id', $profIds);

            // New workflow: after creating a course, go to its page to import
            // students (which generates sections) and run AI scheduling.
            if ($isNew) {
                json_ok(['redirect' => BASE_URL . '/admin/course.php?id=' . $id . '&created=1'], 'Course created.');
            }

            // On edit, hand any still-unassigned sections to the assigned professors.
            if ($profIds) {
                assign_pool_sections($id, $profIds);
            }
            json_ok([], 'Course saved.');
            break;

        /* ---------------- sections ---------------- */
        case 'section':
            if ($action === 'delete') { generic_delete('course_sections', $id); }
            $f = fields(['course_id', 'section_name', 'semester', 'academic_year'], ['professor_id', 'registered_students', 'preferred_time']);
            $prof = (int) $f['professor_id'] ?: null;
            $reg  = max(0, (int) $f['registered_students']);
            if ($id) {
                db_run('UPDATE course_sections SET course_id=?, professor_id=?, section_name=?, semester=?, academic_year=?, registered_students=?, preferred_time=? WHERE id=?',
                    [(int) $f['course_id'], $prof, $f['section_name'], $f['semester'], $f['academic_year'], $reg, $f['preferred_time'], $id]);
            } else {
                db_run('INSERT INTO course_sections (course_id, professor_id, section_name, semester, academic_year, registered_students, preferred_time) VALUES (?,?,?,?,?,?,?)',
                    [(int) $f['course_id'], $prof, $f['section_name'], $f['semester'], $f['academic_year'], $reg, $f['preferred_time']]);
            }
            json_ok([], 'Section saved.');
            break;

        /* ---------------- professors / students (users) ---------------- */
        case 'professor':
        case 'student':
            $role = $entity === 'professor' ? ROLE_PROFESSOR : ROLE_STUDENT;
            if ($action === 'delete') { generic_delete('users', $id); }
            $f = fields(['full_name', 'email', 'department_id'], ['password']);
            $email = strtolower($f['email']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                json_error('Please enter a valid email address.', 422);
            }
            // Unique email (excluding self on edit).
            $dupe = db_scalar('SELECT id FROM users WHERE email=? AND id<>? LIMIT 1', [$email, $id]);
            if ($dupe) {
                json_error('That email address is already in use.', 409);
            }
            $dept = (int) $f['department_id'];
            // Campus is forced to the Campus Admin's campus; the Super Admin derives it
            // from the chosen department's building.
            $userCampus = $actorCampus ?? (db_scalar(
                "SELECT CASE WHEN building LIKE '%Fanar%' THEN 'Fanar Campus' ELSE 'Hadath Campus' END
                   FROM departments WHERE id = ?", [$dept]) ?: 'Hadath Campus');
            // Plain-text passwords (academic project only — no hashing anywhere).
            if ($id) {
                if ($f['password'] !== '') {
                    db_run('UPDATE users SET full_name=?, email=?, department_id=?, campus=?, password=? WHERE id=? AND role=?',
                        [$f['full_name'], $email, $dept, $userCampus, $f['password'], $id, $role]);
                } else {
                    db_run('UPDATE users SET full_name=?, email=?, department_id=?, campus=? WHERE id=? AND role=?',
                        [$f['full_name'], $email, $dept, $userCampus, $id, $role]);
                }
            } else {
                if ($f['password'] === '') {
                    json_error('A password is required for a new account.', 422);
                }
                db_run('INSERT INTO users (full_name, email, password, role, department_id, campus) VALUES (?,?,?,?,?,?)',
                    [$f['full_name'], $email, $f['password'], $role, $dept, $userCampus]);
            }
            json_ok([], ucfirst($entity) . ' saved.');
            break;

        /* ---------------- sessions ---------------- */
        case 'session':
            if ($action === 'delete') { generic_delete('sessions', $id); }
            $f = fields(['section_id', 'room_id', 'day_of_week', 'start_time', 'end_time'], ['status']);
            $sectionId = (int) $f['section_id'];
            $roomId    = (int) $f['room_id'];
            $start     = $f['start_time'];
            $end       = $f['end_time'];
            $status    = in_array($f['status'], ['Pending', 'Approved', 'Cancelled'], true) ? $f['status'] : 'Approved';
            if ($end <= $start) {
                json_error('End time must be after the start time.', 422);
            }
            foreach (room_section_problems($roomId, $sectionId) as $p) {
                json_error('Hard constraint violated — ' . $p, 422);
            }
            if (room_has_conflict($roomId, $f['day_of_week'], $start, $end, $id)) {
                json_error('That room is already booked at this time.', 409);
            }
            if (professor_has_conflict($sectionId, $f['day_of_week'], $start, $end, $id)) {
                json_error('The professor is already teaching another class at this time.', 409);
            }
            if ($id) {
                db_run('UPDATE sessions SET section_id=?, room_id=?, day_of_week=?, start_time=?, end_time=?, status=? WHERE id=?',
                    [$sectionId, $roomId, $f['day_of_week'], $start, $end, $status, $id]);
            } else {
                db_run('INSERT INTO sessions (section_id, room_id, day_of_week, start_time, end_time, status) VALUES (?,?,?,?,?,?)',
                    [$sectionId, $roomId, $f['day_of_week'], $start, $end, $status]);
            }
            json_ok([], 'Session saved.');
            break;

        default:
            json_error('Unknown entity.', 400);
    }
} catch (PDOException $e) {
    if (db()->inTransaction()) { db()->rollBack(); }
    // Friendly messages for the common integrity errors.
    $code = $e->errorInfo[1] ?? 0;
    if ($code === 1062) {
        json_error('A record with the same unique value already exists.', 409);
    }
    if ($code === 1451) {
        json_error('This record is still referenced by other data and cannot be deleted.', 409);
    }
    json_error(APP_DEBUG ? $e->getMessage() : 'A database error occurred.', 500);
}

/* =====================================================================
 |  Local helpers
 | ===================================================================== */

/** Resolve the campus a given entity row belongs to (null if unknown/global). */
function row_campus(string $entity, int $id): ?string
{
    return match ($entity) {
        'professor', 'student' => db_scalar('SELECT campus FROM users WHERE id = ?', [$id]),
        'room'                 => db_scalar('SELECT campus FROM rooms WHERE id = ?', [$id]),
        'session'              => db_scalar('SELECT r.campus FROM sessions s JOIN rooms r ON r.id = s.room_id WHERE s.id = ?', [$id]),
        default                => null,
    };
}

/**
 * For a Campus Admin, ensure an existing row belongs to their campus.
 * No-op for the Super Admin ($actorCampus === null) and for new rows ($id === 0).
 */
function campus_guard(string $entity, int $id, ?string $actorCampus): void
{
    if ($actorCampus === null || $id === 0) {
        return;
    }
    $rowCampus = row_campus($entity, $id);
    if ($rowCampus !== null && $rowCampus !== $actorCampus) {
        json_error('This record belongs to another campus.', 403);
    }
}

/** Delete a row by id from a whitelisted table, then respond. */
function generic_delete(string $table, int $id): never
{
    $allowed = ['departments', 'equipment', 'rooms', 'courses', 'course_sections', 'users', 'sessions'];
    if (!in_array($table, $allowed, true)) {
        json_error('Invalid delete target.', 400);
    }
    if (!$id) { json_error('Missing record id.', 422); }
    db_run("DELETE FROM {$table} WHERE id = ?", [$id]);
    json_ok([], 'Deleted.');
}

/**
 * Replace the child rows of a two-column join table for one parent id.
 *
 * @param array<int,int> $childIds
 */
function sync_join(string $table, string $parentCol, int $parentId, string $childCol, array $childIds): void
{
    db_run("DELETE FROM {$table} WHERE {$parentCol} = ?", [$parentId]);
    $childIds = array_values(array_unique(array_filter($childIds)));
    if (!$childIds) { return; }
    $values = implode(',', array_fill(0, count($childIds), '(?,?)'));
    $params = [];
    foreach ($childIds as $cid) { $params[] = $parentId; $params[] = $cid; }
    db_run("INSERT INTO {$table} ({$parentCol}, {$childCol}) VALUES {$values}", $params);
}
