<?php
/**
 * Analytics engine — live, factual computations over the timetable.
 *
 * These deterministic functions are the single source of truth for every
 * number the system reports. The AI layer (api/ai.php) only *phrases* their
 * output; it never invents figures. Also reused by the Reports phase.
 */

declare(strict_types=1);

/** Headline utilization + counts. */
function an_overview(): array
{
    $u = db_one(
        "SELECT COALESCE(SUM(cs.registered_students),0) seated, COALESCE(SUM(r.capacity),0) capacity, COUNT(*) sessions
           FROM sessions s JOIN course_sections cs ON cs.id=s.section_id JOIN rooms r ON r.id=s.room_id
          WHERE s.status='Approved'"
    );
    $cap = (int) $u['capacity'];
    $seat = (int) $u['seated'];
    return [
        'sessions'    => (int) $u['sessions'],
        'seated'      => $seat,
        'capacity'    => $cap,
        'empty_seats' => max(0, $cap - $seat),
        'utilization' => $cap > 0 ? round($seat / $cap * 100, 1) : 0.0,
        'rooms'       => (int) db_scalar('SELECT COUNT(*) FROM rooms'),
        'professors'  => (int) db_scalar("SELECT COUNT(*) FROM users WHERE role='Professor'"),
    ];
}

/** Per-room usage (session count + average fill %), busiest first. */
function an_room_utilization(int $limit = 100): array
{
    return db_all(
        "SELECT r.id, r.room_number, r.building, r.capacity, r.room_type,
                COUNT(s.id) AS sessions,
                COALESCE(ROUND(AVG(cs.registered_students / r.capacity * 100)),0) AS avg_fill
           FROM rooms r
           LEFT JOIN sessions s ON s.room_id = r.id AND s.status='Approved'
           LEFT JOIN course_sections cs ON cs.id = s.section_id
          GROUP BY r.id
          ORDER BY sessions DESC, avg_fill DESC
          LIMIT {$limit}"
    );
}

/** Least-used rooms (candidates to consolidate or free up). */
function an_underused_rooms(int $limit = 8): array
{
    return db_all(
        "SELECT r.room_number, r.building, r.capacity, r.room_type, COUNT(s.id) AS sessions
           FROM rooms r
           LEFT JOIN sessions s ON s.room_id = r.id AND s.status='Approved'
          GROUP BY r.id
          ORDER BY sessions ASC, r.capacity DESC
          LIMIT {$limit}"
    );
}

/** Busiest professors by session count + weekly teaching hours. */
function an_busiest_professors(int $limit = 8): array
{
    return db_all(
        "SELECT u.full_name, COUNT(s.id) AS sessions,
                ROUND(COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(s.end_time,s.start_time)))/3600,0),1) AS hours
           FROM users u
           JOIN course_sections cs ON cs.professor_id = u.id
           JOIN sessions s ON s.section_id = cs.id AND s.status <> 'Cancelled'
          WHERE u.role='Professor'
          GROUP BY u.id
          ORDER BY sessions DESC, hours DESC
          LIMIT {$limit}"
    );
}

/** Empty-seat waste grouped by room type. */
function an_empty_by_type(): array
{
    return db_all(
        "SELECT r.room_type,
                COALESCE(SUM(r.capacity - cs.registered_students),0) AS empty,
                COUNT(s.id) AS sessions
           FROM sessions s JOIN rooms r ON r.id=s.room_id JOIN course_sections cs ON cs.id=s.section_id
          WHERE s.status='Approved'
          GROUP BY r.room_type ORDER BY empty DESC"
    );
}

/** Worst-fit sessions: big room, small class (optimization candidates). */
function an_oversized_sessions(int $limit = 8): array
{
    return db_all(
        "SELECT c.course_code, cs.section_name, cs.registered_students, r.room_number, r.capacity,
                (r.capacity - cs.registered_students) AS wasted
           FROM sessions s
           JOIN course_sections cs ON cs.id=s.section_id
           JOIN courses c ON c.id=cs.course_id
           JOIN rooms r ON r.id=s.room_id
          WHERE s.status='Approved'
          ORDER BY wasted DESC
          LIMIT {$limit}"
    );
}

/** Hard-constraint conflict scan (should all be zero on a clean timetable). */
function an_conflicts(): array
{
    $room = (int) db_scalar(
        "SELECT COUNT(*) FROM sessions a JOIN sessions b ON a.id<b.id AND a.room_id=b.room_id
          AND a.day_of_week=b.day_of_week AND a.start_time<b.end_time AND b.start_time<a.end_time
          AND a.status<>'Cancelled' AND b.status<>'Cancelled'"
    );
    $prof = (int) db_scalar(
        "SELECT COUNT(*) FROM sessions a JOIN course_sections ca ON ca.id=a.section_id
           JOIN sessions b ON a.id<b.id AND a.day_of_week=b.day_of_week AND a.start_time<b.end_time AND b.start_time<a.end_time
           JOIN course_sections cb ON cb.id=b.section_id AND cb.professor_id=ca.professor_id
          WHERE a.status<>'Cancelled' AND b.status<>'Cancelled'"
    );
    $cap = (int) db_scalar(
        "SELECT COUNT(*) FROM sessions s JOIN course_sections cs ON cs.id=s.section_id JOIN rooms r ON r.id=s.room_id
          WHERE r.capacity < cs.registered_students"
    );
    $equip = (int) db_scalar(
        "SELECT COUNT(*) FROM sessions s JOIN course_sections cs ON cs.id=s.section_id
           JOIN course_requirements cr ON cr.course_id=cs.course_id
           LEFT JOIN room_equipment re ON re.room_id=s.room_id AND re.equipment_id=cr.equipment_id
          WHERE re.room_id IS NULL"
    );
    return ['room' => $room, 'professor' => $prof, 'capacity' => $cap, 'equipment' => $equip,
            'total' => $room + $prof + $cap + $equip];
}

/** Per-room occupancy against the weekly grid (6 days × 6 slots = 36 cells). */
function an_room_occupancy(int $limit = 200): array
{
    return db_all(
        "SELECT r.room_number, r.building, r.capacity, COUNT(s.id) AS sessions,
                ROUND(COUNT(s.id) / 36 * 100) AS occupancy
           FROM rooms r
           LEFT JOIN sessions s ON s.room_id = r.id AND s.status='Approved'
          GROUP BY r.id ORDER BY sessions DESC, r.room_number
          LIMIT {$limit}"
    );
}

/** The full approved semester timetable. */
function an_semester_schedule(): array
{
    return db_all(
        "SELECT c.course_code, cs.section_name, u.full_name AS professor,
                s.day_of_week, s.start_time, s.end_time, r.room_number, r.building, s.status
           FROM sessions s
           JOIN course_sections cs ON cs.id=s.section_id
           JOIN courses c ON c.id=cs.course_id
           LEFT JOIN users u ON u.id=cs.professor_id
           JOIN rooms r ON r.id=s.room_id
          ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.start_time"
    );
}

/**
 * Compact textual snapshot of the whole system — fed to the LLM as trusted
 * context so its answers stay grounded in real numbers.
 */
function an_snapshot_text(): string
{
    $o = an_overview();
    $lines = [];
    $lines[] = "SYSTEM OVERVIEW:";
    $lines[] = "- Approved sessions: {$o['sessions']}; rooms: {$o['rooms']}; professors: {$o['professors']}.";
    $lines[] = "- Seat utilization: {$o['utilization']}% ({$o['seated']} of {$o['capacity']} seats used).";
    $lines[] = "- Empty seats across approved sessions: {$o['empty_seats']}.";

    $lines[] = "\nBUSIEST PROFESSORS (name: sessions, hours/week):";
    foreach (an_busiest_professors(5) as $p) { $lines[] = "- {$p['full_name']}: {$p['sessions']} sessions, {$p['hours']}h."; }

    $lines[] = "\nLEAST-USED ROOMS (room, building, capacity: sessions):";
    foreach (an_underused_rooms(6) as $r) { $lines[] = "- {$r['room_number']} ({$r['building']}, cap {$r['capacity']}): {$r['sessions']} sessions."; }

    $lines[] = "\nEMPTY SEATS BY ROOM TYPE:";
    foreach (an_empty_by_type() as $t) { $lines[] = "- {$t['room_type']}: {$t['empty']} empty seats over {$t['sessions']} sessions."; }

    $lines[] = "\nWORST-FIT SESSIONS (large room, small class):";
    foreach (an_oversized_sessions(5) as $s) { $lines[] = "- {$s['course_code']} {$s['section_name']}: {$s['registered_students']} students in {$s['room_number']} (cap {$s['capacity']}, {$s['wasted']} wasted)."; }

    $c = an_conflicts();
    $lines[] = "\nCONFLICTS: room={$c['room']}, professor={$c['professor']}, capacity={$c['capacity']}, equipment={$c['equipment']} (total {$c['total']}).";

    return implode("\n", $lines);
}

/**
 * Deterministic answer to an analytics question (keyword-routed). Always
 * returns something useful, and serves as the fallback when the LLM is off.
 */
function an_rule_answer(string $q): string
{
    $q = strtolower($q);
    $has = static fn(string ...$w) => (bool) array_filter($w, static fn($x) => str_contains($q, $x));

    if ($has('underused', 'under-used', 'underutil', 'least used', 'empty room', 'free room')) {
        $rows = an_underused_rooms(6);
        $out = "Least-used rooms this semester:\n";
        foreach ($rows as $r) { $out .= "• {$r['room_number']} ({$r['building']}, {$r['room_type']}, cap {$r['capacity']}) — {$r['sessions']} session(s)\n"; }
        return $out . "Consider consolidating classes into these to balance utilization.";
    }
    if ($has('busiest', 'workload', 'most classes', 'heaviest', 'teaches the most')) {
        $rows = an_busiest_professors(6);
        $out = "Busiest professors:\n";
        foreach ($rows as $r) { $out .= "• {$r['full_name']} — {$r['sessions']} sessions, {$r['hours']}h/week\n"; }
        return trim($out);
    }
    if ($has('conflict', 'clash', 'overlap', 'double book', 'double-book')) {
        $c = an_conflicts();
        if ($c['total'] === 0) { return "No scheduling conflicts detected: 0 room clashes, 0 professor clashes, 0 capacity violations, 0 equipment mismatches. The timetable is clean."; }
        return "Conflicts found — room: {$c['room']}, professor: {$c['professor']}, capacity: {$c['capacity']}, equipment: {$c['equipment']} (total {$c['total']}). Review the Sessions page to resolve them.";
    }
    if ($has('empty seat', 'wasted', 'waste', 'empty seats')) {
        $o = an_overview();
        $out = "There are {$o['empty_seats']} empty seats across approved sessions ({$o['utilization']}% utilization).\nBy room type:\n";
        foreach (an_empty_by_type() as $t) { $out .= "• {$t['room_type']}: {$t['empty']} empty over {$t['sessions']} sessions\n"; }
        return trim($out);
    }
    if ($has('optimize', 'optimise', 'suggest', 'improve', 'better alloc', 'recommend')) {
        $rows = an_oversized_sessions(6);
        $out = "Optimization opportunities — these classes sit in oversized rooms and could move to smaller ones:\n";
        foreach ($rows as $s) { $out .= "• {$s['course_code']} {$s['section_name']}: {$s['registered_students']} students in {$s['room_number']} (cap {$s['capacity']}) → {$s['wasted']} wasted seats\n"; }
        return $out . "Reassigning these to right-sized rooms would cut wasted capacity and free large halls for large classes.";
    }
    if ($has('utilization', 'usage', 'occupancy', 'how full')) {
        $o = an_overview();
        return "Overall seat utilization is {$o['utilization']}% — {$o['seated']} of {$o['capacity']} seats used across {$o['sessions']} approved sessions, leaving {$o['empty_seats']} empty seats.";
    }

    // Default: a rounded overview.
    $o = an_overview();
    $c = an_conflicts();
    return "Snapshot: {$o['sessions']} approved sessions across {$o['rooms']} rooms; {$o['utilization']}% seat utilization; {$o['empty_seats']} empty seats; {$c['total']} scheduling conflicts. Ask about utilization, underused rooms, the busiest professor, empty seats, conflicts, or optimization.";
}
