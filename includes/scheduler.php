<?php
/**
 * Scheduling / room-recommendation engine (rule-based core).
 *
 * This is the deterministic heart of the system: given a section and a desired
 * day/time, it finds every room that satisfies the HARD constraints and ranks
 * them by the optimization goals (primarily: minimize empty seats).
 *
 * Phase 7 extends this into a full semester scheduler; Phase 8 wraps the AI
 * explanation around these same results. Depends on the conflict helpers in
 * includes/crud.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/crud.php';

/**
 * Map a day-of-week name to the FullCalendar/JS weekday number (Sun=0).
 */
function day_number(string $day): int
{
    return ['Sunday'=>0,'Monday'=>1,'Tuesday'=>2,'Wednesday'=>3,'Thursday'=>4,'Friday'=>5,'Saturday'=>6][$day] ?? 1;
}

/**
 * The standard university teaching slots (start, end).
 *
 * @return array<int,array{0:string,1:string}>
 */
function standard_slots(): array
{
    return [
        ['08:00:00', '09:30:00'],
        ['09:30:00', '11:00:00'],
        ['11:00:00', '12:30:00'],
        ['12:30:00', '14:00:00'],
        ['14:00:00', '15:30:00'],
        ['15:30:00', '17:00:00'],
    ];
}

/* =====================================================================
 |  Semester auto-scheduler (Phase 7)
 |
 |  A greedy, constraint-aware heuristic. Sections are placed hardest-
 |  first; each placement satisfies every HARD constraint and is scored
 |  by the five optimization priorities:
 |    P1 minimize empty seats   P2 respect preferred time
 |    P3 reduce building movement  P4 balance room utilization
 |    P5 keep large halls free for large classes
 | ===================================================================== */

/**
 * Build a proposed timetable for every section that has no active session.
 *
 * Deterministic: given the same DB state it always yields the same plan, so
 * "preview" and "commit" agree without persisting anything between them.
 *
 * @param array{days?:array<int,string>} $opts
 * @return array{assignments:array<int,array<string,mixed>>, unscheduled:array<int,array<string,mixed>>, summary:array<string,mixed>}
 */
function build_schedule_plan(array $opts = []): array
{
    $days  = $opts['days'] ?? ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'];
    $slots = standard_slots();

    /* ---- Load rooms with capability sets ---- */
    $rooms = [];
    foreach (db_all('SELECT id, room_number, building, campus, room_type, capacity FROM rooms ORDER BY capacity ASC') as $r) {
        $r['equip'] = [];
        $rooms[(int) $r['id']] = $r;
    }
    foreach (db_all('SELECT room_id, equipment_id FROM room_equipment') as $re) {
        $rid = (int) $re['room_id'];
        if (isset($rooms[$rid])) { $rooms[$rid]['equip'][(int) $re['equipment_id']] = true; }
    }

    /* ---- Occupancy from EXISTING sessions (overlap-marked per slot) ---- */
    $roomBusy = [];   // [roomId][day][slotIdx]
    $profBusy = [];   // [profId][day][slotIdx]
    $roomUse  = [];   // [roomId] => count (utilization balance)
    $profDayBuilding = []; // [profId][day] => [building => true]

    $existing = db_all(
        "SELECT s.room_id, s.day_of_week, s.start_time, s.end_time, cs.professor_id, r.building
           FROM sessions s
           JOIN course_sections cs ON cs.id = s.section_id
           JOIN rooms r ON r.id = s.room_id
          WHERE s.status <> 'Cancelled'"
    );
    foreach ($existing as $s) {
        $rid = (int) $s['room_id'];
        $pid = (int) ($s['professor_id'] ?? 0);
        $roomUse[$rid] = ($roomUse[$rid] ?? 0) + 1;
        if ($pid) { $profDayBuilding[$pid][$s['day_of_week']][$s['building']] = true; }
        foreach ($slots as $i => $slot) {
            if ($s['start_time'] < $slot[1] && $slot[0] < $s['end_time']) { // overlap
                $roomBusy[$rid][$s['day_of_week']][$i] = true;
                if ($pid) { $profBusy[$pid][$s['day_of_week']][$i] = true; }
            }
        }
    }

    /* ---- Sections needing a session (optionally scoped to one course) ---- */
    $secWhere = "cs.id NOT IN (SELECT section_id FROM sessions WHERE status <> 'Cancelled')";
    $secParams = [];
    if (!empty($opts['course_id'])) {
        $secWhere .= ' AND cs.course_id = ?';
        $secParams[] = (int) $opts['course_id'];
    }
    $sections = db_all(
        "SELECT cs.id, cs.registered_students, cs.professor_id, cs.preferred_time,
                c.id AS course_id, c.course_code, c.title
           FROM course_sections cs
           JOIN courses c ON c.id = cs.course_id
          WHERE {$secWhere}",
        $secParams
    );
    // Attach requirements + a difficulty score, then order hardest-first.
    foreach ($sections as &$sec) {
        $reqs = db_all('SELECT equipment_id FROM course_requirements WHERE course_id = ?', [(int) $sec['course_id']]);
        $sec['reqs'] = array_map(static fn($x) => (int) $x['equipment_id'], $reqs);
        $sec['difficulty'] = count($sec['reqs']) * 1000 + (int) $sec['registered_students'];
    }
    unset($sec);
    usort($sections, static fn($a, $b) => $b['difficulty'] <=> $a['difficulty']);

    /* ---- Greedy placement ---- */
    $assignments = [];
    $unscheduled = [];

    foreach ($sections as $sec) {
        $reg  = (int) $sec['registered_students'];
        $pid  = (int) ($sec['professor_id'] ?? 0);
        $reqs = $sec['reqs'];
        $prefSlot = pref_slot_index($sec['preferred_time'], $slots);

        $best = null;
        $bestCost = PHP_INT_MAX;

        foreach ($days as $day) {
            foreach ($slots as $si => $slot) {
                if ($pid && !empty($profBusy[$pid][$day][$si])) { continue; }
                foreach ($rooms as $rid => $room) {
                    if ((int) $room['capacity'] < $reg) { continue; }
                    if (!empty($roomBusy[$rid][$day][$si])) { continue; }
                    if (!equip_ok($room['equip'], $reqs)) { continue; }

                    $cost = placement_cost($room, $reg, $si, $prefSlot, $day, $pid, $profDayBuilding, $roomUse);
                    if ($cost < $bestCost) {
                        $bestCost = $cost;
                        $best = ['room' => $room, 'rid' => $rid, 'day' => $day, 'slot' => $si];
                    }
                }
            }
        }

        if ($best === null) {
            $unscheduled[] = [
                'section_id' => (int) $sec['id'],
                'course'     => $sec['course_code'] . ' — ' . $sec['title'],
                'registered' => $reg,
                'reason'     => unschedulable_reason($rooms, $reg, $reqs),
            ];
            continue;
        }

        // Commit to in-memory state so later sections respect it.
        $rid = $best['rid']; $day = $best['day']; $si = $best['slot'];
        $roomBusy[$rid][$day][$si] = true;
        if ($pid) {
            $profBusy[$pid][$day][$si] = true;
            $profDayBuilding[$pid][$day][$best['room']['building']] = true;
        }
        $roomUse[$rid] = ($roomUse[$rid] ?? 0) + 1;

        $assignments[] = [
            'section_id'  => (int) $sec['id'],
            'course'      => $sec['course_code'] . ' — ' . $sec['title'],
            'registered'  => $reg,
            'room_id'     => $rid,
            'room'        => $best['room']['room_number'] . ' (' . $best['room']['building'] . ')',
            'capacity'    => (int) $best['room']['capacity'],
            'empty_seats' => (int) $best['room']['capacity'] - $reg,
            'day'         => $day,
            'start_time'  => $slots[$si][0],
            'end_time'    => $slots[$si][1],
            'preferred'   => ($prefSlot !== null && $prefSlot === $si),
        ];
    }

    $emptyTotal = array_sum(array_column($assignments, 'empty_seats'));
    $summary = [
        'to_schedule'  => count($sections),
        'scheduled'    => count($assignments),
        'unscheduled'  => count($unscheduled),
        'avg_empty'    => $assignments ? round($emptyTotal / count($assignments), 1) : 0,
        'pref_honored' => count(array_filter($assignments, static fn($a) => $a['preferred'])),
    ];

    return ['assignments' => $assignments, 'unscheduled' => $unscheduled, 'summary' => $summary];
}

/**
 * Automatically split a course into sections sized to the largest suitable room.
 *
 * Number of sections = ceil(expected_students / target_size), where target_size
 * is the capacity of the biggest room that satisfies the course's equipment
 * requirements. Students are distributed as evenly as possible, professors from
 * the course's department are assigned round-robin, and sections are named A, B, C…
 *
 * Called on course creation. Each generated section is then scheduled
 * independently by build_schedule_plan().
 *
 * @return array{created:int, target:int, sections:array<int,array<string,mixed>>}
 */
function auto_generate_sections(int $courseId, int $expected, string $semester = 'Fall', string $year = '2025-2026'): array
{
    if ($expected <= 0) {
        return ['created' => 0, 'target' => 0, 'sections' => []];
    }
    $course = db_one('SELECT id, department_id FROM courses WHERE id = ?', [$courseId]);
    if (!$course) {
        return ['created' => 0, 'target' => 0, 'sections' => []];
    }

    // Size sections to fit ACTUAL rooms: fill the largest suitable rooms first.
    // e.g. 300 students with a 200-seat and a 100-seat room => sections of 200 & 100.
    $sizes = section_sizes_for_rooms($courseId, $expected);

    // Distribute the sections among the course's assigned professors (round-robin);
    // if none are assigned, sections stay in the pool for professors to claim.
    $profs = course_professor_ids($courseId);

    $letters = range('A', 'Z');
    $created = [];
    foreach ($sizes as $i => $size) {
        $name = $letters[$i] ?? ('S' . ($i + 1));
        $prof = $profs ? $profs[$i % count($profs)] : null;
        db_run(
            'INSERT INTO course_sections (course_id, professor_id, section_name, semester, academic_year, registered_students, preferred_time)
             VALUES (?,?,?,?,?,?,?)',
            [$courseId, $prof, $name, $semester, $year, $size, '']
        );
        $created[] = ['name' => $name, 'size' => $size, 'professor_id' => $prof];
    }
    return ['created' => count($sizes), 'target' => $sizes ? max($sizes) : 0, 'sections' => $created];
}

/** Professor ids assigned to a course by the admin (many-to-many). */
function course_professor_ids(int $courseId): array
{
    return array_map(static fn($x) => (int) $x['professor_id'],
        db_all('SELECT professor_id FROM course_professors WHERE course_id = ? ORDER BY professor_id', [$courseId]));
}

/**
 * Hand a course's still-unassigned (pool) sections to the given professors,
 * round-robin. Sections already owned by a professor are left untouched.
 * Returns the number of sections assigned.
 *
 * @param array<int,int> $professorIds
 */
function assign_pool_sections(int $courseId, array $professorIds): int
{
    $professorIds = array_values(array_unique(array_filter(array_map('intval', $professorIds))));
    if (!$professorIds) {
        return 0;
    }
    $pool = array_map(static fn($x) => (int) $x['id'],
        db_all('SELECT id FROM course_sections WHERE course_id = ? AND professor_id IS NULL ORDER BY id', [$courseId]));
    foreach ($pool as $i => $sid) {
        db_run('UPDATE course_sections SET professor_id = ? WHERE id = ?', [$professorIds[$i % count($professorIds)], $sid]);
    }
    return count($pool);
}

/**
 * Compute section sizes for a course by packing students into the largest
 * suitable rooms first, then balancing within the chosen rooms so no section
 * exceeds its room. Rooms may be reused (at different times) if the course is
 * bigger than the total suitable capacity.
 *
 * @return array<int,int> the size of each section
 */
function section_sizes_for_rooms(int $courseId, int $expected): array
{
    if ($expected <= 0) {
        return [];
    }
    // Suitable room capacities (satisfying the course's equipment), largest first.
    $reqIds = array_map(static fn($x) => (int) $x['equipment_id'],
        db_all('SELECT equipment_id FROM course_requirements WHERE course_id = ?', [$courseId]));
    if ($reqIds) {
        $ph = implode(',', array_fill(0, count($reqIds), '?'));
        $rows = db_all(
            "SELECT r.capacity FROM rooms r
              WHERE (SELECT COUNT(DISTINCT re.equipment_id) FROM room_equipment re
                      WHERE re.room_id = r.id AND re.equipment_id IN ({$ph})) = ?
              ORDER BY r.capacity DESC",
            array_merge($reqIds, [count($reqIds)])
        );
    } else {
        $rows = db_all('SELECT capacity FROM rooms ORDER BY capacity DESC');
    }
    $caps = array_map(static fn($x) => (int) $x['capacity'], $rows);
    if (!$caps) {
        $caps = [max(1, min($expected, AUTO_SECTION_TARGET))]; // no rooms: fall back
    }

    // 1) Choose rooms largest-first until they can hold everyone (reuse largest
    //    room if the course exceeds total capacity).
    $chosen = [];
    $sum = 0; $i = 0; $guard = 0;
    while ($sum < $expected && $guard++ < 500) {
        $cap = $caps[$i] ?? $caps[0];   // reuse the largest once distinct rooms run out
        $chosen[] = $cap;
        $sum += $cap;
        $i++;
    }

    // 2) Water-fill: give each chosen room a fair share, capped by its capacity,
    //    filling smallest rooms first so leftover flows to the bigger rooms.
    sort($chosen); // ascending
    $remaining = $expected;
    $left = count($chosen);
    $sizes = [];
    foreach ($chosen as $cap) {
        $fair = (int) ceil($remaining / $left);
        $size = max(1, min($cap, $fair));
        $size = min($size, $remaining);
        $sizes[] = $size;
        $remaining -= $size;
        $left--;
    }
    // Any rounding leftover goes into the largest section (last after sort).
    if ($remaining > 0 && $sizes) {
        $sizes[count($sizes) - 1] += $remaining;
    }
    rsort($sizes); // present largest section first (A = biggest)
    return $sizes;
}

/**
 * Ensure a professor has a section of a course, assigning one automatically.
 *
 * Order of preference: (1) a section they already teach, (2) claim an
 * unassigned section of the course, (3) create a fresh section. Returns the
 * section id (0 if the course does not exist).
 */
function assign_section_to_professor(int $courseId, int $professorId, string $semester = 'Fall', string $year = '2025-2026'): int
{
    // Already teaching a section of this course?
    $existing = db_scalar('SELECT id FROM course_sections WHERE course_id = ? AND professor_id = ? ORDER BY id LIMIT 1',
        [$courseId, $professorId]);
    if ($existing) {
        return (int) $existing;
    }
    // Claim an unassigned section.
    $free = db_scalar('SELECT id FROM course_sections WHERE course_id = ? AND professor_id IS NULL ORDER BY id LIMIT 1',
        [$courseId]);
    if ($free) {
        db_run('UPDATE course_sections SET professor_id = ? WHERE id = ?', [$professorId, (int) $free]);
        return (int) $free;
    }
    // Otherwise create a new section for this course.
    $course = db_one('SELECT expected_students FROM courses WHERE id = ?', [$courseId]);
    if (!$course) {
        return 0;
    }
    // Size = typical section size for the course, else the auto target.
    $size = (int) db_scalar('SELECT MAX(registered_students) FROM course_sections WHERE course_id = ?', [$courseId]);
    if ($size <= 0) {
        $size = min((int) $course['expected_students'] ?: AUTO_SECTION_TARGET, AUTO_SECTION_TARGET);
    }
    // Next free section letter for this course/term.
    $name = 'A';
    foreach (range('A', 'Z') as $L) {
        $taken = db_scalar('SELECT id FROM course_sections WHERE course_id=? AND section_name=? AND semester=? AND academic_year=?',
            [$courseId, $L, $semester, $year]);
        if (!$taken) { $name = $L; break; }
    }
    db_run(
        'INSERT INTO course_sections (course_id, professor_id, section_name, semester, academic_year, registered_students, preferred_time)
         VALUES (?,?,?,?,?,?,?)',
        [$courseId, $professorId, $name, $semester, $year, $size, '']
    );
    return db_last_id();
}

/** Which standard slot matches a "HH:MM-HH:MM" preference, or null. */
function pref_slot_index(?string $pref, array $slots): ?int
{
    if (!$pref) { return null; }
    $start = substr(trim(explode('-', $pref)[0]), 0, 5); // "09:30"
    foreach ($slots as $i => $slot) {
        if (substr($slot[0], 0, 5) === $start) { return $i; }
    }
    return null;
}

/** Does a room's equipment set contain every required equipment id? */
function equip_ok(array $roomEquip, array $reqs): bool
{
    foreach ($reqs as $eid) {
        if (empty($roomEquip[$eid])) { return false; }
    }
    return true;
}

/**
 * Weighted placement cost (lower = better). Encodes the five priorities.
 */
function placement_cost(array $room, int $reg, int $slotIdx, ?int $prefSlot, string $day, int $pid, array $profDayBuilding, array $roomUse): int
{
    $emptySeats = (int) $room['capacity'] - $reg;                       // P1
    $prefMiss   = ($prefSlot !== null && $prefSlot !== $slotIdx) ? 1 : 0; // P2

    // P3 building movement: professor already teaches elsewhere that day.
    $movement = 0;
    if ($pid && !empty($profDayBuilding[$pid][$day])) {
        $movement = isset($profDayBuilding[$pid][$day][$room['building']]) ? 0 : 1;
    }

    $useCount = $roomUse[(int) $room['id']] ?? 0;                        // P4

    // P5 keep large halls free: penalize putting a small class in a big hall.
    $bigHall = in_array($room['room_type'], ['Auditorium', 'Lecture Hall'], true);
    $largeHallWaste = ($bigHall && $reg < (int) $room['capacity'] * 0.5) ? 1 : 0;

    return $emptySeats * 100   // P1 dominant
         + $prefMiss   * 40    // P2
         + $largeHallWaste * 30 // P5
         + $movement   * 25    // P3
         + $useCount   * 5;    // P4
}

/** Human-readable reason a section could not be placed. */
function unschedulable_reason(array $rooms, int $reg, array $reqs): string
{
    $bigEnough = array_filter($rooms, static fn($r) => (int) $r['capacity'] >= $reg);
    if (!$bigEnough) {
        return "No room has capacity for {$reg} students.";
    }
    $fit = array_filter($bigEnough, static fn($r) => equip_ok($r['equip'], $reqs));
    if (!$fit) {
        return "No room with capacity {$reg}+ also has all required equipment.";
    }
    return 'All suitable rooms are fully booked across every day and slot.';
}

/**
 * Persist a freshly-built plan as Approved sessions (transactional).
 * Recomputes the plan so preview/commit stay consistent.
 *
 * @return array{inserted:int, summary:array<string,mixed>}
 */
function commit_schedule_plan(array $opts = []): array
{
    $plan = build_schedule_plan($opts);
    if (!$plan['assignments']) {
        return ['inserted' => 0, 'summary' => $plan['summary']];
    }
    db()->beginTransaction();
    try {
        $stmt = db()->prepare(
            'INSERT INTO sessions (section_id, room_id, day_of_week, start_time, end_time, status)
             VALUES (?,?,?,?,?,\'Approved\')'
        );
        foreach ($plan['assignments'] as $a) {
            $stmt->execute([$a['section_id'], $a['room_id'], $a['day'], $a['start_time'], $a['end_time']]);
        }
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
    return ['inserted' => count($plan['assignments']), 'summary' => $plan['summary']];
}

/**
 * All rooms that satisfy every hard constraint for a section at a given slot,
 * ranked best-first (smallest penalty = fewest wasted seats).
 *
 * Each returned room carries: penalty, empty_seats, equipment (names), and a
 * same_building_as_pref hint used as a soft tie-breaker.
 *
 * @return array<int,array<string,mixed>>
 */
function available_rooms_for(int $sectionId, string $day, string $start, string $end, ?array $requiredEquip = null): array
{
    $sec = db_one(
        'SELECT cs.registered_students, cs.course_id, cs.preferred_time
           FROM course_sections cs WHERE cs.id = ?',
        [$sectionId]
    );
    if (!$sec) {
        return [];
    }
    $reg    = (int) $sec['registered_students'];
    $reqIds = required_equipment_ids($sectionId, $requiredEquip);

    // Any required equipment that is out of stock makes the whole request
    // unfulfillable — no room can be recommended for it.
    if ($reqIds && equipment_out_of_stock($reqIds)) {
        return [];
    }

    // Hard filter in SQL: capacity + every required equipment installed.
    if ($reqIds) {
        $ph = implode(',', array_fill(0, count($reqIds), '?'));
        $rooms = db_all(
            "SELECT r.* FROM rooms r
              WHERE r.capacity >= ?
                AND (SELECT COUNT(DISTINCT re.equipment_id) FROM room_equipment re
                      WHERE re.room_id = r.id AND re.equipment_id IN ({$ph})) = ?
              ORDER BY r.capacity ASC, r.building ASC",
            array_merge([$reg], $reqIds, [count($reqIds)])
        );
    } else {
        $rooms = db_all(
            'SELECT r.* FROM rooms r WHERE r.capacity >= ? ORDER BY r.capacity ASC, r.building ASC',
            [$reg]
        );
    }

    $out = [];
    foreach ($rooms as $room) {
        if (room_has_conflict((int) $room['id'], $day, $start, $end)) {
            continue;
        }
        $room['penalty']     = (int) $room['capacity'] - $reg;
        $room['empty_seats'] = $room['penalty'];
        $out[] = $room;
    }
    return $out; // already ordered by capacity asc == penalty asc
}

/**
 * Resolve the required equipment ids: the professor's explicit selection when
 * given, otherwise the course's declared requirements.
 *
 * @param array<int,int|string>|null $selected
 * @return array<int,int>
 */
function required_equipment_ids(int $sectionId, ?array $selected = null): array
{
    if ($selected !== null) {
        return array_values(array_unique(array_filter(array_map('intval', $selected))));
    }
    $courseId = (int) db_scalar('SELECT course_id FROM course_sections WHERE id = ?', [$sectionId]);
    $rows = db_all('SELECT equipment_id FROM course_requirements WHERE course_id = ?', [$courseId]);
    return array_map(static fn($x) => (int) $x['equipment_id'], $rows);
}

/**
 * Names of any of the given equipment ids that are currently out of stock
 * (remaining = total - in_use <= 0). Empty array = all in stock.
 *
 * @param array<int,int> $equipIds
 * @return array<int,string>
 */
function equipment_out_of_stock(array $equipIds): array
{
    if (!$equipIds) { return []; }
    $ph = implode(',', array_fill(0, count($equipIds), '?'));
    $rows = db_all(
        "SELECT name FROM equipment WHERE id IN ({$ph}) AND (quantity_total - quantity_in_use) <= 0",
        $equipIds
    );
    return array_column($rows, 'name');
}

/** Do two [start,end) intervals overlap? */
function times_overlap(string $aStart, string $aEnd, string $bStart, string $bEnd): bool
{
    return $aStart < $bEnd && $bStart < $aEnd;
}

/**
 * Rooms usable for a course, largest first.
 *
 * A room qualifies if, for every piece of equipment the course requires, the
 * room either already has it installed OR the item still has units left in
 * stock (so the scheduler can install one when the plan is confirmed).
 *
 * Each returned room gains `missing_equipment` — the items that would have to
 * be taken from stock and fitted into that room.
 */
function course_suitable_rooms(int $courseId): array
{
    $req = db_all(
        'SELECT cr.equipment_id, e.name, e.quantity_total, e.quantity_in_use
           FROM course_requirements cr JOIN equipment e ON e.id = cr.equipment_id
          WHERE cr.course_id = ?', [$courseId]);

    $rooms = db_all('SELECT r.* FROM rooms r ORDER BY r.capacity DESC');
    if (!$req) {
        foreach ($rooms as &$r) { $r['missing_equipment'] = []; }
        unset($r);
        return $rooms;
    }

    // What each room already has.
    $installed = [];
    foreach (db_all('SELECT room_id, equipment_id FROM room_equipment') as $re) {
        $installed[(int) $re['room_id']][(int) $re['equipment_id']] = true;
    }

    $out = [];
    foreach ($rooms as $room) {
        $rid = (int) $room['id'];
        $missing = [];
        $usable  = true;
        foreach ($req as $q) {
            $eid = (int) $q['equipment_id'];
            if (!empty($installed[$rid][$eid])) { continue; }        // already fitted
            $remaining = (int) $q['quantity_total'] - (int) $q['quantity_in_use'];
            if ($remaining <= 0) { $usable = false; break; }         // nothing left in stock
            $missing[] = ['id' => $eid, 'name' => $q['name']];
        }
        if ($usable) {
            $room['missing_equipment'] = $missing;
            $out[] = $room;
        }
    }
    return $out;
}

/**
 * Busy intervals per student, from every session they are registered in.
 *
 * @param array<int,int> $studentIds
 * @return array<int,array<int,array{0:string,1:string,2:string}>> [id => [[day,start,end], …]]
 */
function student_busy_intervals(array $studentIds): array
{
    if (!$studentIds) { return []; }
    $ph = implode(',', array_fill(0, count($studentIds), '?'));
    $rows = db_all(
        "SELECT reg.student_id, s.day_of_week, s.start_time, s.end_time
           FROM registrations reg JOIN sessions s ON s.section_id = reg.section_id
          WHERE s.status <> 'Cancelled' AND reg.student_id IN ({$ph})",
        $studentIds
    );
    $map = [];
    foreach ($rows as $r) {
        $map[(int) $r['student_id']][] = [$r['day_of_week'], $r['start_time'], $r['end_time']];
    }
    return $map;
}

/** Is a student free at day/[start,end) given their busy intervals? */
function student_free_at(array $busy, int $studentId, string $day, string $start, string $end): bool
{
    foreach ($busy[$studentId] ?? [] as [$d, $s, $e]) {
        if ($d === $day && times_overlap($start, $end, $s, $e)) { return false; }
    }
    return true;
}

/**
 * Plan a course's sections from its ENROLLED students and the rooms that
 * actually exist.
 *
 * A section is one (room × day × time-slot) cell. A cell may only take students
 * who are genuinely FREE at that time (no clash with their other courses), so
 * students are never double-booked. The greedy picks the cell that absorbs the
 * most students, creating as many sections as needed and spreading naturally
 * across days. Rooms and professors are never double-booked either.
 *
 * @return array{ok:bool, reason?:string, enrolled:int, placed:int, unplaced:int,
 *                parts:array<int,array<string,mixed>>, unassigned_ids:array<int,int>}
 */
function plan_course_sections(int $courseId): array
{
    $course = db_one('SELECT id, course_code, title FROM courses WHERE id = ?', [$courseId]);
    if (!$course) {
        return ['ok' => false, 'reason' => 'Course not found.', 'enrolled' => 0, 'placed' => 0, 'unplaced' => 0, 'parts' => []];
    }
    $enrolled = (int) db_scalar('SELECT COUNT(*) FROM course_enrollments WHERE course_id = ?', [$courseId]);
    if ($enrolled <= 0) {
        return ['ok' => false, 'reason' => 'No students are enrolled yet. Import a student list first.',
                'enrolled' => 0, 'placed' => 0, 'unplaced' => 0, 'parts' => []];
    }

    /* ---- Rooms usable for this course (already equipped, or equippable from stock) ---- */
    $reqRows = db_all('SELECT cr.equipment_id, e.name FROM course_requirements cr JOIN equipment e ON e.id=cr.equipment_id WHERE cr.course_id = ?', [$courseId]);
    $rooms   = course_suitable_rooms($courseId);
    if (!$rooms) {
        $names = implode(', ', array_column($reqRows, 'name'));
        $reason = $reqRows
            ? "No room can host this course. It requires {$names}, and no room has it installed nor is there any left in stock. Increase the stock under Equipment, or remove the requirement."
            : 'No rooms exist yet. Create at least one room first.';
        return ['ok' => false, 'reason' => $reason, 'enrolled' => $enrolled, 'placed' => 0, 'unplaced' => $enrolled,
                'parts' => [], 'unassigned_ids' => []];
    }

    // Stock budget: how many more rooms each required item can still be fitted into.
    $budget = [];
    foreach ($reqRows as $q) { $budget[(int) $q['equipment_id']] = equipment_remaining((int) $q['equipment_id']); }
    $willInstall = [];   // roomId => [ ['id'=>, 'name'=>], … ] equipment to fit on confirm

    /* ---- Occupancy from existing sessions ---- */
    $days  = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
    $slots = standard_slots();
    $roomBusy = []; $profBusy = [];
    foreach (db_all("SELECT s.room_id, s.day_of_week, s.start_time, s.end_time, cs.professor_id
                       FROM sessions s JOIN course_sections cs ON cs.id=s.section_id
                      WHERE s.status <> 'Cancelled'") as $s) {
        foreach ($slots as $i => $slot) {
            if ($s['start_time'] < $slot[1] && $slot[0] < $s['end_time']) {
                $roomBusy[(int) $s['room_id']][$s['day_of_week']][$i] = true;
                if ($s['professor_id']) { $profBusy[(int) $s['professor_id']][$s['day_of_week']][$i] = true; }
            }
        }
    }

    /* ---- Professors assigned to the course (round-robin) ---- */
    $profs = course_professor_ids($courseId);
    $profNames = [];
    foreach ($profs as $pid) {
        $profNames[$pid] = (string) db_scalar('SELECT full_name FROM users WHERE id=?', [$pid]);
    }

    /* ---- Students and their existing commitments (other courses) ---- */
    $studentIds = array_map(static fn($x) => (int) $x['student_id'],
        db_all('SELECT student_id FROM course_enrollments WHERE course_id = ? ORDER BY student_id', [$courseId]));
    $busy = student_busy_intervals($studentIds);
    $unassigned = $studentIds;   // students still to place

    /* ---- Greedy: repeatedly take the cell that absorbs the most students ---- */
    $parts = [];
    $profIdx = 0;
    $guard = 0;
    while ($unassigned && $guard++ < 200) {
        $best = null;

        foreach ($rooms as $room) {
            $rid = (int) $room['id'];
            $cap = (int) $room['capacity'];

            // If this room still needs equipment fitted, make sure stock allows it.
            $needs = $room['missing_equipment'] ?? [];
            if ($needs && !isset($willInstall[$rid])) {
                $affordable = true;
                foreach ($needs as $m) { if (($budget[$m['id']] ?? 0) <= 0) { $affordable = false; break; } }
                if (!$affordable) { continue; }   // cannot equip this room — skip it
            }

            foreach ($days as $day) {
                foreach ($slots as $si => [$st, $en]) {
                    if (!empty($roomBusy[$rid][$day][$si])) { continue; }

                    // A professor who is free in this cell (if the course has any).
                    $prof = null;
                    if ($profs) {
                        $n = count($profs);
                        for ($k = 0; $k < $n; $k++) {
                            $cand = $profs[($profIdx + $k) % $n];
                            if (empty($profBusy[$cand][$day][$si])) { $prof = $cand; break; }
                        }
                        if ($prof === null) { continue; }
                    }

                    // Only students genuinely free at this time may sit here.
                    $eligible = [];
                    foreach ($unassigned as $sid) {
                        if (student_free_at($busy, $sid, $day, $st, $en)) {
                            $eligible[] = $sid;
                            if (count($eligible) >= $cap) { break; }
                        }
                    }
                    $take = count($eligible);
                    if ($take === 0) { continue; }

                    // Maximise students absorbed; tie-break on fewer wasted seats.
                    $waste = $cap - $take;
                    if ($best === null || $take > $best['take'] || ($take === $best['take'] && $waste < $best['waste'])) {
                        $best = ['room' => $room, 'rid' => $rid, 'cap' => $cap, 'day' => $day, 'si' => $si,
                                 'start' => $st, 'end' => $en, 'prof' => $prof, 'eligible' => $eligible,
                                 'take' => $take, 'waste' => $waste];
                    }
                }
            }
        }

        if ($best === null) { break; }   // nothing else can be placed

        // First time we use this room, reserve any equipment it still needs.
        $bRid  = $best['rid'];
        $needs = $best['room']['missing_equipment'] ?? [];
        $justInstalled = [];
        if ($needs && !isset($willInstall[$bRid])) {
            foreach ($needs as $m) { $budget[$m['id']] = max(0, ($budget[$m['id']] ?? 0) - 1); }
            $willInstall[$bRid] = $needs;
            $justInstalled = $needs;   // report the fitting once, on this section
        }

        // Commit this cell.
        $chosen = $best['eligible'];
        $parts[] = [
            'room_id'      => $bRid,
            'room_number'  => $best['room']['room_number'],
            'building'     => $best['room']['building'],
            'capacity'     => $best['cap'],
            'day'          => $best['day'],
            'start'        => $best['start'],
            'end'          => $best['end'],
            'students'     => count($chosen),
            'student_ids'  => $chosen,
            'professor_id' => $best['prof'],
            'professor'    => $best['prof'] ? ($profNames[$best['prof']] ?? '') : null,
            'install'      => $justInstalled,   // equipment taken from stock for this room
        ];
        $roomBusy[$best['rid']][$best['day']][$best['si']] = true;
        if ($best['prof']) {
            $profBusy[$best['prof']][$best['day']][$best['si']] = true;
            $profIdx = ($profIdx + 1) % max(1, count($profs));
        }
        foreach ($chosen as $sid) {
            $busy[$sid][] = [$best['day'], $best['start'], $best['end']];   // now busy here
        }
        $unassigned = array_values(array_diff($unassigned, $chosen));
    }

    $placed = $enrolled - count($unassigned);
    return [
        'ok'             => $parts !== [],
        'reason'         => $parts ? null : 'No free room/time slot works for these students (they may all be busy then).',
        'enrolled'       => $enrolled,
        'placed'         => $placed,
        'unplaced'       => count($unassigned),
        'parts'          => $parts,
        'unassigned_ids' => $unassigned,
    ];
}

/**
 * Materialise a course plan: (re)create sections, sessions, and assign the
 * enrolled students to their sections. Session-less sections are replaced.
 *
 * @return array{sections:int, sessions:int, assigned:int, unplaced:int}
 */
function commit_course_plan(int $courseId): array
{
    $plan = plan_course_sections($courseId);
    if (!$plan['ok']) {
        throw new RuntimeException($plan['reason'] ?? 'Nothing to schedule.');
    }
    return validate_and_commit_plan($courseId, $plan['parts']);
}

/**
 * Validate an (possibly admin-edited) plan and, if clean, write it.
 *
 * Each part: ['room_id','day','start','end','professor_id'|null,'students'=>[ids]].
 * Enforces: room exists & free, professor free, capacity, students enrolled,
 * each student assigned once, and no student double-booked with any other class.
 *
 * @return array{sections:int, sessions:int, assigned:int, unplaced:int, errors:array<int,string>}
 */
function validate_and_commit_plan(int $courseId, array $parts): array
{
    if (!$parts) {
        return ['sections'=>0,'sessions'=>0,'assigned'=>0,'unplaced'=>0,'installed'=>[],'errors'=>['The plan is empty.']];
    }
    $enrolledIds = array_map(static fn($x) => (int) $x['student_id'],
        db_all('SELECT student_id FROM course_enrollments WHERE course_id = ?', [$courseId]));
    $enrolledSet = array_flip($enrolledIds);

    // Rooms that satisfy this course's equipment.
    $reqIds = array_map(static fn($x) => (int) $x['equipment_id'],
        db_all('SELECT equipment_id FROM course_requirements WHERE course_id = ?', [$courseId]));

    $errors = [];
    $seenStudents = [];
    $planned = [];    // accumulated [day,start,end] per room / professor / student
    $toInstall = [];  // roomId => [equipmentId => name]  equipment to fit from stock
    $reserved  = [];  // equipmentId => units reserved by this plan

    foreach ($parts as $i => $p) {
        $n = $i + 1;
        $roomId = (int) ($p['room_id'] ?? 0);
        $day    = (string) ($p['day'] ?? '');
        $start  = (string) ($p['start'] ?? '');
        $end    = (string) ($p['end'] ?? '');
        $prof   = !empty($p['professor_id']) ? (int) $p['professor_id'] : null;

        // Student ids: the auto-plan supplies `student_ids` (array) while it also
        // carries `students` as a COUNT. The edited plan posts `students` as a CSV
        // string. Prefer the explicit array, and never treat a count as an id.
        $raw = [];
        if (isset($p['student_ids']) && is_array($p['student_ids'])) {
            $raw = $p['student_ids'];
        } elseif (isset($p['students'])) {
            $raw = $p['students'];
            if (is_string($raw)) { $raw = array_filter(explode(',', $raw), 'strlen'); }
            if (!is_array($raw)) { $raw = []; }
        }
        $studs = array_values(array_unique(array_map('intval', $raw)));

        $room = db_one('SELECT * FROM rooms WHERE id = ?', [$roomId]);
        if (!$room) { $errors[] = "Section {$n}: room not found."; continue; }
        if (!in_array($day, ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'], true) || $end <= $start) {
            $errors[] = "Section {$n}: invalid day or time."; continue;
        }
        if (count($studs) > (int) $room['capacity']) {
            $errors[] = "Section {$n}: {$room['room_number']} holds " . (int) $room['capacity'] . " but " . count($studs) . " students were assigned.";
        }
        // Equipment: fit anything missing from stock (one unit per room).
        foreach ($reqIds as $eid) {
            $has = (int) db_scalar('SELECT COUNT(*) FROM room_equipment WHERE room_id=? AND equipment_id=?', [$roomId, $eid]);
            if ($has || isset($toInstall[$roomId][$eid])) { continue; }
            $eqName = (string) db_scalar('SELECT name FROM equipment WHERE id=?', [$eid]);
            $free = equipment_remaining($eid) - ($reserved[$eid] ?? 0);
            if ($free <= 0) {
                $errors[] = "Section {$n}: {$room['room_number']} needs {$eqName}, but none is left in stock. Increase its quantity under Equipment.";
                continue;
            }
            $toInstall[$roomId][$eid] = $eqName;      // install on commit
            $reserved[$eid] = ($reserved[$eid] ?? 0) + 1;
        }
        // Room free (existing sessions + earlier parts)
        if (room_has_conflict($roomId, $day, $start, $end)) {
            $errors[] = "Section {$n}: {$room['room_number']} is already booked on {$day} at " . substr($start, 0, 5) . '.';
        }
        foreach ($planned as $q) {
            if ($q['room_id'] === $roomId && $q['day'] === $day && times_overlap($start, $end, $q['start'], $q['end'])) {
                $errors[] = "Section {$n}: room clashes with section {$q['n']} in this plan.";
            }
            if ($prof && $q['prof'] === $prof && $q['day'] === $day && times_overlap($start, $end, $q['start'], $q['end'])) {
                $errors[] = "Section {$n}: the professor also teaches section {$q['n']} at that time.";
            }
        }
        // Professor free against existing sessions
        if ($prof && professor_busy($prof, $day, $start, $end)) {
            $errors[] = "Section {$n}: the professor already has a class on {$day} at " . substr($start, 0, 5) . '.';
        }
        // Students
        $busy = student_busy_intervals($studs);
        foreach ($studs as $sid) {
            if (!isset($enrolledSet[$sid])) { $errors[] = "Section {$n}: a selected student is not enrolled in this course."; continue; }
            if (isset($seenStudents[$sid])) { $errors[] = "Section {$n}: a student is assigned to more than one section."; continue; }
            if (!student_free_at($busy, $sid, $day, $start, $end)) {
                $name = (string) db_scalar('SELECT full_name FROM users WHERE id=?', [$sid]);
                $errors[] = "Section {$n}: {$name} already has another class on {$day} at " . substr($start, 0, 5) . '.';
            }
            $seenStudents[$sid] = true;
        }
        $planned[] = ['n'=>$n,'room_id'=>$roomId,'prof'=>$prof,'day'=>$day,'start'=>$start,'end'=>$end,'students'=>$studs];
    }

    if ($errors) {
        return ['sections'=>0,'sessions'=>0,'assigned'=>0,'unplaced'=>0,'installed'=>[],
                'errors'=>array_values(array_unique($errors))];
    }

    /* ---- Write it ---- */
    $term = db_one('SELECT semester, academic_year FROM courses WHERE id = ?', [$courseId])
          ?: ['semester' => 'Fall', 'academic_year' => '2025-2026'];

    db()->beginTransaction();
    try {
        // Take the required equipment out of stock and fit it into the rooms.
        $installed = [];
        foreach ($toInstall as $roomId => $items) {
            foreach ($items as $eid => $eqName) {
                db_run('INSERT IGNORE INTO room_equipment (room_id, equipment_id) VALUES (?,?)', [$roomId, $eid]);
                $installed[] = $eqName;
            }
        }
        if ($installed) { recalc_equipment_usage(); }

        // Replace any stale (unscheduled) sections of this course.
        db_run("DELETE FROM course_sections
                 WHERE course_id = ?
                   AND id NOT IN (SELECT section_id FROM sessions WHERE status <> 'Cancelled')", [$courseId]);

        $letters = range('A', 'Z');
        $sections = 0; $sessions = 0; $assigned = 0;
        foreach ($planned as $i => $p) {
            $name = $letters[$i] ?? ('S' . ($i + 1));
            db_run('INSERT INTO course_sections (course_id, professor_id, section_name, semester, academic_year, registered_students, preferred_time)
                    VALUES (?,?,?,?,?,?,?)',
                [$courseId, $p['prof'], $name, $term['semester'], $term['academic_year'], count($p['students']), '']);
            $secId = db_last_id();
            $sections++;

            db_run('INSERT INTO sessions (section_id, room_id, day_of_week, start_time, end_time, status) VALUES (?,?,?,?,?,?)',
                [$secId, $p['room_id'], $p['day'], $p['start'], $p['end'], 'Approved']);
            $sessions++;

            foreach ($p['students'] as $sid) {
                db_run('INSERT IGNORE INTO registrations (student_id, section_id) VALUES (?,?)', [$sid, $secId]);
                $assigned++;
            }
        }
        db()->commit();
        return ['sections'=>$sections,'sessions'=>$sessions,'assigned'=>$assigned,
                'unplaced'=>max(0, count($enrolledIds) - $assigned),
                'installed'=>array_values(array_unique($installed)), 'errors'=>[]];
    } catch (Throwable $e) {
        if (db()->inTransaction()) { db()->rollBack(); }
        throw $e;
    }
}

/**
 * Suggest room(s) for a section at a slot — splitting across several rooms when
 * no single room is large enough.
 *
 * Returns one of:
 *  - ['mode'=>'single', best, alternatives, registered]         one room fits
 *  - ['mode'=>'split',  parts:[{room, students}], registered]   split needed
 *  - ['mode'=>'none',   reason, registered]                     impossible
 */
function suggest_room_split(int $sectionId, string $day, string $start, string $end): array
{
    $sec = db_one('SELECT registered_students, course_id FROM course_sections WHERE id = ?', [$sectionId]);
    if (!$sec) {
        return ['mode' => 'none', 'reason' => 'Section not found.', 'registered' => 0];
    }
    $reg = (int) $sec['registered_students'];
    $reqIds = required_equipment_ids($sectionId, null);

    // Rooms that satisfy the course's equipment, largest first.
    if ($reqIds) {
        $ph = implode(',', array_fill(0, count($reqIds), '?'));
        $rooms = db_all(
            "SELECT r.* FROM rooms r
              WHERE (SELECT COUNT(DISTINCT re.equipment_id) FROM room_equipment re
                      WHERE re.room_id = r.id AND re.equipment_id IN ({$ph})) = ?
              ORDER BY r.capacity DESC", array_merge($reqIds, [count($reqIds)]));
    } else {
        $rooms = db_all('SELECT r.* FROM rooms r ORDER BY r.capacity DESC');
    }
    // Keep only rooms free at this slot.
    $free = array_values(array_filter($rooms, static fn($r) => !room_has_conflict((int) $r['id'], $day, $start, $end)));
    if (!$free) {
        return ['mode' => 'none', 'reason' => 'No room with the required equipment is free at this time.', 'registered' => $reg];
    }

    $shape = static fn(array $r) => [
        'id' => (int) $r['id'], 'room_number' => $r['room_number'], 'building' => $r['building'],
        'capacity' => (int) $r['capacity'],
    ];

    // A single room fits → return the smallest fitting room (fewest empty seats).
    $fitting = array_values(array_filter($free, static fn($r) => (int) $r['capacity'] >= $reg));
    if ($fitting) {
        usort($fitting, static fn($a, $b) => (int) $a['capacity'] <=> (int) $b['capacity']);
        $best = $fitting[0];
        return [
            'mode' => 'single', 'registered' => $reg,
            'best' => $shape($best) + ['empty_seats' => (int) $best['capacity'] - $reg, 'penalty' => (int) $best['capacity'] - $reg],
            'alternatives' => array_map(static fn($r) => $shape($r) + ['empty_seats' => (int) $r['capacity'] - $reg, 'penalty' => (int) $r['capacity'] - $reg], array_slice($fitting, 1, 3)),
        ];
    }

    // No single room fits → split greedily across the largest free rooms.
    $remaining = $reg;
    $parts = [];
    foreach ($free as $r) {
        if ($remaining <= 0) { break; }
        $take = min($remaining, (int) $r['capacity']);
        $parts[] = ['room' => $shape($r), 'students' => $take];
        $remaining -= $take;
    }
    if ($remaining > 0) {
        return ['mode' => 'none', 'registered' => $reg,
            'reason' => "Even using every suitable free room, capacity is short by {$remaining} seat(s)."];
    }
    return ['mode' => 'split', 'registered' => $reg, 'parts' => $parts];
}

/**
 * First free (day, start, end) for a room + professor, starting from a preferred
 * slot then scanning the standard grid. Returns [day, start, end] or null.
 */
function first_free_slot(int $roomId, ?int $professorId, string $prefDay, string $prefStart, string $prefEnd): ?array
{
    if (!room_has_conflict($roomId, $prefDay, $prefStart, $prefEnd)
        && !professor_busy((int) $professorId, $prefDay, $prefStart, $prefEnd)) {
        return [$prefDay, $prefStart, $prefEnd];
    }
    foreach (['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day) {
        foreach (standard_slots() as [$st, $en]) {
            if (!room_has_conflict($roomId, $day, $st, $en) && !professor_busy((int) $professorId, $day, $st, $en)) {
                return [$day, $st, $en];
            }
        }
    }
    return null;
}

/**
 * Produce a room recommendation for a section at a slot.
 *
 * @return array{
 *   ok:bool, best:?array<string,mixed>, alternatives:array<int,array<string,mixed>>,
 *   reason:string, conflicts:array<int,string>, registered:int
 * }
 */
function recommend_rooms(int $sectionId, string $day, string $start, string $end, ?array $requiredEquip = null): array
{
    $sec = db_one(
        'SELECT cs.registered_students, c.title, c.course_code
           FROM course_sections cs JOIN courses c ON c.id = cs.course_id
          WHERE cs.id = ?',
        [$sectionId]
    );
    $reg = (int) ($sec['registered_students'] ?? 0);

    // Hard block: a professor cannot hold two classes at the same time.
    if (professor_has_conflict($sectionId, $day, $start, $end)) {
        return [
            'ok' => false, 'best' => null, 'alternatives' => [],
            'reason' => 'You already have another class scheduled at this time. Please choose a different day or time.',
            'conflicts' => ['The professor is already teaching another class at this time.'],
            'registered' => $reg,
        ];
    }

    $conflicts = [];
    $reqIds = required_equipment_ids($sectionId, $requiredEquip);
    $rooms  = available_rooms_for($sectionId, $day, $start, $end, $requiredEquip);

    if (!$rooms) {
        // Diagnose *why* nothing is available, for a helpful explanation.
        $outOfStock = equipment_out_of_stock($reqIds);
        $bigEnough  = (int) db_scalar('SELECT COUNT(*) FROM rooms WHERE capacity >= ?', [$reg]);

        if ($outOfStock) {
            $conflicts[] = 'Required equipment is out of stock: ' . implode(', ', $outOfStock) . '.';
        } elseif ($bigEnough === 0) {
            $conflicts[] = "No room on any campus has capacity for {$reg} students.";
        } elseif ($reqIds) {
            $ph = implode(',', array_fill(0, count($reqIds), '?'));
            $withEquip = (int) db_scalar(
                "SELECT COUNT(*) FROM rooms r WHERE r.capacity >= ?
                   AND (SELECT COUNT(DISTINCT re.equipment_id) FROM room_equipment re
                         WHERE re.room_id = r.id AND re.equipment_id IN ({$ph})) = ?",
                array_merge([$reg], $reqIds, [count($reqIds)])
            );
            if ($withEquip === 0) {
                $names = db_all("SELECT name FROM equipment WHERE id IN ({$ph})", $reqIds);
                $conflicts[] = 'No room large enough also has all selected equipment (' . implode(', ', array_column($names, 'name')) . ').';
            } else {
                $conflicts[] = 'Every suitable room is already booked at the requested time.';
            }
        } else {
            $conflicts[] = 'Every suitable room is already booked at the requested time.';
        }
        return [
            'ok' => false, 'best' => null, 'alternatives' => [],
            'reason' => 'No room satisfies all constraints for this slot. ' . implode(' ', $conflicts),
            'conflicts' => $conflicts, 'registered' => $reg,
        ];
    }

    $best = $rooms[0];
    $alts = array_slice($rooms, 1, 3);

    $reasonBits = [
        "Capacity {$best['capacity']} fits {$reg} registered students ({$best['empty_seats']} empty seats — the lowest penalty).",
        'All required equipment is present.',
        'No room or time conflicts.',
    ];

    return [
        'ok' => true,
        'best' => $best,
        'alternatives' => $alts,
        'reason' => implode(' ', $reasonBits),
        'conflicts' => $conflicts,
        'registered' => $reg,
    ];
}
