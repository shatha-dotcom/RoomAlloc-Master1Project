<?php
/**
 * AJAX: create split sessions for an over-capacity section.
 *
 * POST { section_id, day, start_time, end_time, parts:[{room_id, students}], csrf_token }.
 *
 * Splits the section into room-sized sub-sections (moving the students), assigns
 * professors round-robin from the course, and creates a conflict-free session for
 * each sub-section in its room. Sub-sections that would collide with the same
 * professor are shifted to the next free slot automatically.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_once BASE_PATH . '/includes/scheduler.php';

require_admin();
require_csrf();

$sectionId = (int) ($_POST['section_id'] ?? 0);
$day       = trim((string) ($_POST['day'] ?? ''));
$start     = trim((string) ($_POST['start_time'] ?? ''));
$end       = trim((string) ($_POST['end_time'] ?? ''));
$parts     = $_POST['parts'] ?? [];   // [ [room_id=>, students=>], ... ]

$validDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
if (!$sectionId || !in_array($day, $validDays, true) || $start === '' || $end === '' || !is_array($parts) || count($parts) < 2) {
    json_error('Invalid split request.', 422);
}

$section = db_one(
    'SELECT cs.*, c.id AS course_id, c.course_code FROM course_sections cs JOIN courses c ON c.id=cs.course_id WHERE cs.id=?',
    [$sectionId]
);
if (!$section) { json_error('Section not found.', 404); }
$courseId = (int) $section['course_id'];

// Normalise parts.
$plan = [];
foreach ($parts as $p) {
    $rid = (int) ($p['room_id'] ?? 0);
    $cnt = (int) ($p['students'] ?? 0);
    if ($rid && $cnt > 0) { $plan[] = ['room_id' => $rid, 'students' => $cnt]; }
}
if (count($plan) < 2) { json_error('A split needs at least two rooms.', 422); }

// Professors available to teach the sub-sections.
$profs = course_professor_ids($courseId);
$origProf = $section['professor_id'] !== null ? (int) $section['professor_id'] : ($profs[0] ?? null);
if (!$profs && $origProf) { $profs = [$origProf]; }

// Existing section letters (to pick fresh names).
$used = array_map(static fn($x) => $x['section_name'], db_all('SELECT section_name FROM course_sections WHERE course_id=?', [$courseId]));
$nextLetter = function () use (&$used) {
    foreach (range('A', 'Z') as $L) { if (!in_array($L, $used, true)) { $used[] = $L; return $L; } }
    return 'S' . count($used);
};

// Students currently in the section (to redistribute).
$studentIds = array_map(static fn($x) => (int) $x['student_id'],
    db_all('SELECT student_id FROM registrations WHERE section_id=? ORDER BY id', [$sectionId]));

$created = [];
db()->beginTransaction();
try {
    $offset = 0;
    foreach ($plan as $i => $part) {
        // Section for this part: reuse the original for part 0, else create a new one.
        if ($i === 0) {
            $secId = $sectionId;
            $prof  = $origProf;
            db_run('UPDATE course_sections SET registered_students=?, professor_id=? WHERE id=?', [$part['students'], $prof, $secId]);
        } else {
            $prof = $profs ? $profs[$i % count($profs)] : $origProf;
            $name = $section['course_code'] . '-' . $nextLetter();
            db_run('INSERT INTO course_sections (course_id, professor_id, section_name, semester, academic_year, registered_students, preferred_time)
                    VALUES (?,?,?,?,?,?,?)',
                [$courseId, $prof, substr($name, 0, 20), $section['semester'], $section['academic_year'], $part['students'], '']);
            $secId = db_last_id();
            // Move this part's students into the new sub-section.
            $batch = array_slice($studentIds, $offset, $part['students']);
            foreach ($batch as $sid) {
                db_run('UPDATE registrations SET section_id=? WHERE section_id=? AND student_id=?', [$secId, $sectionId, $sid]);
            }
        }
        $offset += $part['students'];

        // Find a conflict-free slot for this room + professor.
        $slot = first_free_slot($part['room_id'], $prof ? (int) $prof : null, $day, $start, $end);
        if ($slot === null) {
            throw new RuntimeException('No free slot found for one of the split rooms.');
        }
        [$sDay, $sStart, $sEnd] = $slot;
        db_run('INSERT INTO sessions (section_id, room_id, day_of_week, start_time, end_time, status) VALUES (?,?,?,?,?,?)',
            [$secId, $part['room_id'], $sDay, $sStart, $sEnd, 'Approved']);

        $room = db_one('SELECT room_number FROM rooms WHERE id=?', [$part['room_id']]);
        $created[] = ['room' => $room['room_number'] ?? '?', 'students' => $part['students'], 'day' => $sDay, 'start' => $sStart];
    }
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_error(APP_DEBUG ? $e->getMessage() : 'Could not create the split sessions.', 500);
}

json_ok(['created' => $created], count($created) . ' split session(s) created for ' . $section['course_code'] . '.');
