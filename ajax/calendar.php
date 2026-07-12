<?php
/**
 * AJAX: FullCalendar event feed, scoped to the current user's role.
 *   Professor -> sessions of sections they teach.
 *   Student   -> sessions of sections they are registered in.
 *   Admin     -> all sessions (optionally ?professor_id / ?room_id filters).
 *
 * The timetable is weekly-recurring (day_of_week + times), so events are
 * emitted using FullCalendar's daysOfWeek recurrence.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/scheduler.php';

require_login(true);

$role = current_role();
$me   = (int) current_user()['id'];

$base =
    "SELECT s.id, s.day_of_week, s.start_time, s.end_time, s.status,
            c.course_code, c.title, c.is_lab, cs.section_name,
            cs.semester, cs.academic_year,
            r.room_number, r.building, u.full_name AS professor
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN courses c          ON c.id  = cs.course_id
       JOIN rooms r            ON r.id  = s.room_id
       LEFT JOIN users u       ON u.id  = cs.professor_id ";

$params = [];
switch ($role) {
    case ROLE_PROFESSOR:
        $base .= 'WHERE cs.professor_id = ?';
        $params[] = $me;
        break;
    case ROLE_STUDENT:
        $base .= 'WHERE s.section_id IN (SELECT section_id FROM registrations WHERE student_id = ?)';
        $params[] = $me;
        break;
    case ROLE_ADMIN:
        $base .= 'WHERE 1=1';
        if (!empty($_GET['professor_id'])) { $base .= ' AND cs.professor_id = ?'; $params[] = (int) $_GET['professor_id']; }
        if (!empty($_GET['room_id']))      { $base .= ' AND s.room_id = ?';       $params[] = (int) $_GET['room_id']; }
        break;
    default:
        json_response([]);
}

// Optional term filter (a Spring course must not show up in the Fall view).
if (!empty($_GET['semester'])) {
    $base .= ' AND cs.semester = ?';
    $params[] = (string) $_GET['semester'];
}
if (!empty($_GET['academic_year'])) {
    $base .= ' AND cs.academic_year = ?';
    $params[] = (string) $_GET['academic_year'];
}

$rows = db_all($base, $params);

$events = [];
foreach ($rows as $r) {
    // Colour: cancelled = grey, lab = amber, lecture = LU red.
    $color = $r['status'] === 'Cancelled' ? '#94a3b8' : ($r['is_lab'] ? '#e0a500' : '#C8102E');

    // A class only repeats for the length of its own semester, so an event
    // stops recurring on the term's last day (endRecur is exclusive).
    $range = term_date_range((string) $r['semester'], (string) $r['academic_year']);

    $events[] = [
        'title'      => $r['course_code'] . ' (' . $r['section_name'] . ') · ' . $r['room_number'],
        'daysOfWeek' => [day_number($r['day_of_week'])],
        'startTime'  => $r['start_time'],
        'endTime'    => $r['end_time'],
        'startRecur' => $range['start'],
        'endRecur'   => $range['end'],
        'color'      => $color,
        'extendedProps' => [
            'course'    => $r['course_code'] . ' — ' . $r['title'],
            'room'      => $r['room_number'] . ', ' . $r['building'],
            'professor' => $r['professor'],
            'status'    => $r['status'],
            'type'      => $r['is_lab'] ? 'Lab' : 'Lecture',
            'day'       => $r['day_of_week'],
            'term'      => $r['semester'] . ' ' . $r['academic_year'],
            'runs'      => term_range_label((string) $r['semester'], (string) $r['academic_year']),
        ],
    ];
}

json_response($events);
