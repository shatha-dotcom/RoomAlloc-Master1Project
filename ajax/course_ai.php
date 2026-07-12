<?php
/**
 * AJAX: AI actions for a single course (admin only).
 *
 * POST { course_id, action, topic?, provider?, csrf_token }.
 *   action = suggest_schedule | confirm_schedule | generate_sections | analyze
 *
 * Reuses the deterministic engines (scheduler + analytics) and narrates the
 * result with the chosen AI provider (Groq or rule-based).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_once BASE_PATH . '/includes/scheduler.php';
require_once BASE_PATH . '/includes/analytics.php';
require_once BASE_PATH . '/api/ai.php';

require_admin();
require_csrf();

$courseId = (int) ($_POST['course_id'] ?? 0);
$action   = (string) ($_POST['action'] ?? '');
$provider = (string) ($_POST['provider'] ?? ($_SESSION['ai_provider'] ?? AI_PROVIDER));

$course = db_one('SELECT id, course_code, title, expected_students FROM courses WHERE id = ?', [$courseId]);
if (!$course) {
    json_error('Course not found.', 404);
}
$label = $course['course_code'] . ' — ' . $course['title'];

try {
    switch ($action) {

        /* ---- Generate sections (fallback when not importing students) ---- */
        case 'generate_sections':
            if ((int) db_scalar('SELECT COUNT(*) FROM course_sections WHERE course_id = ?', [$courseId]) > 0) {
                json_error('This course already has sections.', 409);
            }
            $expected = (int) $course['expected_students'];
            if ($expected <= 0) {
                json_error('Set an expected student count (or import students) first.', 422);
            }
            $gen = auto_generate_sections($courseId, $expected);
            json_ok(['created' => $gen['created']], "{$gen['created']} section(s) generated for {$course['course_code']}.");

        /* ---- Suggest a schedule (sections + rooms + slots) ---- */
        case 'suggest_schedule':
            // Fresh course (enrolled students, no sessions yet) → plan sections
            // from the real rooms and their free slots.
            if (!course_has_sessions($courseId) && course_enrolled_count($courseId) > 0) {
                $plan = plan_course_sections($courseId);

                // Everything the admin needs to EDIT the suggestion.
                $rooms = array_map(static fn($r) => [
                    'id' => (int) $r['id'], 'room_number' => $r['room_number'],
                    'building' => $r['building'], 'capacity' => (int) $r['capacity'],
                ], course_suitable_rooms($courseId));

                $professors = array_map(static fn($p) => ['id' => (int) $p['id'], 'name' => $p['full_name']],
                    db_all('SELECT u.id, u.full_name FROM course_professors cp JOIN users u ON u.id=cp.professor_id WHERE cp.course_id=? ORDER BY u.full_name', [$courseId]));

                $students = db_all(
                    'SELECT u.id, u.full_name AS name, u.email FROM course_enrollments ce JOIN users u ON u.id=ce.student_id
                      WHERE ce.course_id=? ORDER BY u.full_name', [$courseId]);
                $studentIds = array_map(static fn($s) => (int) $s['id'], $students);

                $facts = "Course {$label}: {$plan['enrolled']} enrolled, {$plan['placed']} placed across " . count($plan['parts']) . " section(s).\n";
                foreach ($plan['parts'] as $p) {
                    $facts .= "- {$p['room_number']} {$p['day']} " . substr($p['start'], 0, 5) . " ({$p['students']}/{$p['capacity']}).\n";
                }
                $system = 'You are the Lebanese University scheduling assistant. In 2-4 sentences, summarise the '
                    . 'proposed sections/rooms for this course using ONLY the given facts.';
                $ai = ai_answer($system,
                    $plan['ok'] ? 'A conflict-free section plan was generated (no student, room or professor clashes).' : ($plan['reason'] ?? 'No plan possible.'),
                    $facts, '', $provider);

                json_ok([
                    'mode'        => 'plan',
                    'ok'          => $plan['ok'],
                    'reason'      => $plan['reason'],
                    'parts'       => $plan['parts'],
                    'rooms'       => $rooms,
                    'professors'  => $professors,
                    'students'    => $students,
                    'busy'        => student_busy_intervals($studentIds),
                    'slots'       => standard_slots(),
                    'days'        => ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'],
                    'summary'     => ['enrolled'=>$plan['enrolled'], 'placed'=>$plan['placed'], 'unplaced'=>$plan['unplaced'], 'sections'=>count($plan['parts'])],
                    'unassigned_ids' => $plan['unassigned_ids'],
                    'narration'   => $ai['text'],
                    'provider'    => $ai['provider'],
                ]);
            }

            // Otherwise: sections already exist → just schedule the unscheduled ones.
            $plan = build_schedule_plan(['course_id' => $courseId]);
            $facts = course_schedule_facts($label, $plan);
            $system = 'You are the Lebanese University scheduling assistant. In 2-4 sentences, summarise the '
                . 'proposed schedule for this course using ONLY the given facts. Be concrete and encouraging.';
            $ai = ai_answer($system, $plan['assignments'] ? 'A conflict-free schedule was generated.' : 'No sessions could be scheduled.', $facts, '', $provider);
            json_ok([
                'mode'        => 'sessions',
                'assignments' => $plan['assignments'],
                'unscheduled' => $plan['unscheduled'],
                'summary'     => $plan['summary'],
                'narration'   => $ai['text'],
                'provider'    => $ai['provider'],
            ]);

        /* ---- Confirm: create the sections + sessions and assign students ---- */
        case 'confirm_schedule':
            if (!course_has_sessions($courseId) && course_enrolled_count($courseId) > 0) {
                // The admin may have edited the suggestion — honour their version.
                $parts = $_POST['parts'] ?? null;
                if (is_array($parts) && $parts) {
                    $res = validate_and_commit_plan($courseId, $parts);
                    if ($res['errors']) {
                        json_error("Cannot apply the plan:\n• " . implode("\n• ", $res['errors']), 422);
                    }
                } else {
                    $res = commit_course_plan($courseId);
                }
                $msg = "{$res['sections']} section(s) created, {$res['assigned']} student(s) assigned, {$res['sessions']} session(s) scheduled.";
                if (!empty($res['installed'])) {
                    $msg .= ' Equipment taken from stock and fitted: ' . implode(', ', $res['installed']) . '.';
                }
                if ($res['unplaced'] > 0) { $msg .= " {$res['unplaced']} student(s) still unassigned."; }
                json_ok($res, $msg);
            }
            $res = commit_schedule_plan(['course_id' => $courseId]);
            json_ok($res, "Schedule confirmed — {$res['inserted']} session(s) added for {$course['course_code']}.");

        /* ---- Analytical AI actions ---- */
        case 'analyze':
            $topic = (string) ($_POST['topic'] ?? 'recommend');
            [$answer, $facts] = course_topic_answer($courseId, $label, $topic);
            $system = 'You are the Lebanese University scheduling assistant. Answer the administrator about this '
                . 'course concisely and professionally, using ONLY the verified data. Give concrete, actionable advice.';
            $ai = ai_answer($system, $answer, $facts, ucfirst($topic) . ' for ' . $label, $provider);
            json_ok(['answer' => $ai['text'], 'provider' => $ai['provider'], 'topic' => $topic]);

        default:
            json_error('Unknown action.', 400);
    }
} catch (Throwable $e) {
    if (db()->inTransaction()) { db()->rollBack(); }
    json_error(APP_DEBUG ? $e->getMessage() : 'The AI action failed. Please try again.', 500);
}

/* =====================================================================
 |  Local helpers
 | ===================================================================== */

/** Does the course already have at least one active session? */
function course_has_sessions(int $courseId): bool
{
    return (int) db_scalar(
        "SELECT COUNT(*) FROM sessions s JOIN course_sections cs ON cs.id=s.section_id
          WHERE cs.course_id = ? AND s.status <> 'Cancelled'", [$courseId]) > 0;
}

/** How many students are enrolled in the course (course-level, pre-sectioning)? */
function course_enrolled_count(int $courseId): int
{
    return (int) db_scalar('SELECT COUNT(*) FROM course_enrollments WHERE course_id = ?', [$courseId]);
}

/** Textual facts about a proposed schedule plan for the LLM. */
function course_schedule_facts(string $label, array $plan): string
{
    $lines = ["Course: {$label}."];
    $s = $plan['summary'];
    $lines[] = "Sections to schedule: {$s['scheduled']} scheduled, {$s['unscheduled']} unscheduled; avg empty seats {$s['avg_empty']}.";
    foreach ($plan['assignments'] as $a) {
        $lines[] = "- {$a['course']} → {$a['room']} on {$a['day']} {$a['start_time']}-{$a['end_time']} ({$a['registered']}/{$a['capacity']}, {$a['empty_seats']} empty).";
    }
    foreach ($plan['unscheduled'] as $u) {
        $lines[] = "- COULD NOT SCHEDULE {$u['course']}: {$u['reason']}";
    }
    return implode("\n", $lines);
}

/**
 * Deterministic answer + grounding facts for a course-scoped AI topic.
 *
 * @return array{0:string,1:string} [answer, facts]
 */
function course_topic_answer(int $courseId, string $label, string $topic): array
{
    $sections = db_all(
        "SELECT cs.id, cs.section_name, cs.registered_students, u.full_name AS professor,
                (SELECT COUNT(*) FROM sessions s WHERE s.section_id=cs.id AND s.status<>'Cancelled') AS sessions,
                r.room_number, r.capacity
           FROM course_sections cs
           LEFT JOIN users u ON u.id = cs.professor_id
           LEFT JOIN sessions s2 ON s2.section_id = cs.id AND s2.status<>'Cancelled'
           LEFT JOIN rooms r ON r.id = s2.room_id
          WHERE cs.course_id = ? GROUP BY cs.id ORDER BY cs.section_name", [$courseId]
    );
    $totalStudents = array_sum(array_column($sections, 'registered_students'));
    $factLines = ["Course {$label}: " . count($sections) . " section(s), {$totalStudents} students total."];
    foreach ($sections as $s) {
        $factLines[] = "- Section {$s['section_name']}: {$s['registered_students']} students, professor "
            . ($s['professor'] ?? 'unassigned') . ', ' . ($s['sessions'] ? "room {$s['room_number']} (cap {$s['capacity']})" : 'not scheduled') . '.';
    }
    $facts = implode("\n", $factLines);

    $sizes = array_map(static fn($s) => (int) $s['registered_students'], $sections);
    $unscheduled = array_filter($sections, static fn($s) => (int) $s['sessions'] === 0);

    switch ($topic) {
        case 'conflicts':
            $c = course_conflicts($courseId);
            $answer = $c === 0
                ? "No scheduling conflicts detected for {$label}: no room or professor clashes among its sessions."
                : "{$c} scheduling conflict(s) detected for {$label} — review the sessions to resolve overlaps.";
            break;
        case 'capacity':
            $wasted = array_sum(array_map(static fn($s) => $s['room_number'] ? (int) $s['capacity'] - (int) $s['registered_students'] : 0, $sections));
            $answer = "{$label} has {$totalStudents} students across " . count($sections) . " section(s). Scheduled rooms leave {$wasted} empty seats in total.";
            break;
        case 'balance':
            $min = $sizes ? min($sizes) : 0; $max = $sizes ? max($sizes) : 0;
            $answer = ($max - $min <= 5)
                ? "Sections are well balanced (sizes " . implode('/', $sizes) . ")."
                : "Sections are uneven (sizes " . implode('/', $sizes) . "). Consider rebalancing toward the middle to even out class sizes.";
            break;
        case 'rooms':
            $answer = $unscheduled
                ? 'Some sections are not yet scheduled. Use "AI Suggest Schedule & Rooms" to assign the smallest fitting rooms and minimise empty seats.'
                : "All sections have rooms. To reduce waste, prefer the smallest room that still fits each section.";
            break;
        case 'optimize':
        case 'recommend':
        default:
            $bits = [];
            if ($unscheduled) { $bits[] = count($unscheduled) . ' section(s) still need scheduling — run "AI Suggest Schedule & Rooms".'; }
            if (in_array(null, array_column($sections, 'professor'), true) || in_array(null, array_map(fn($s)=>$s['professor'], $sections), true)) {
                $bits[] = 'Some sections have no professor assigned — set course professors so sections are distributed.';
            }
            $bits[] = 'Prefer smallest fitting rooms to cut empty seats, and spread sections across days to ease professor load.';
            $answer = "Recommendations for {$label}: " . implode(' ', $bits);
            break;
    }
    return [$answer, $facts];
}

/** Count room/professor conflicts among a single course's sessions. */
function course_conflicts(int $courseId): int
{
    return (int) db_scalar(
        "SELECT COUNT(*) FROM sessions a
           JOIN course_sections ca ON ca.id = a.section_id AND ca.course_id = ?
           JOIN sessions b ON a.id < b.id AND a.day_of_week = b.day_of_week
                AND a.start_time < b.end_time AND b.start_time < a.end_time
           JOIN course_sections cb ON cb.id = b.section_id
          WHERE a.status<>'Cancelled' AND b.status<>'Cancelled'
            AND (a.room_id = b.room_id OR (ca.professor_id IS NOT NULL AND ca.professor_id = cb.professor_id))",
        [$courseId]
    );
}
