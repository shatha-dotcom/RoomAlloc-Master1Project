<?php
/**
 * AJAX: "Suggest Best Room" for the admin session form.
 * POST { section_id, day, start_time, end_time }. Admin only.
 *
 * Returns a single fitting room, OR — when no single room is big enough — a
 * multi-room SPLIT (e.g. 80 students → Room A 60 + Room B 20).
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/scheduler.php';

require_admin();
require_csrf();

$sectionId = (int) ($_POST['section_id'] ?? 0);
$day       = trim((string) ($_POST['day'] ?? ''));
$start     = trim((string) ($_POST['start_time'] ?? ''));
$end       = trim((string) ($_POST['end_time'] ?? ''));

$validDays = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];
if (!$sectionId || !in_array($day, $validDays, true) || $start === '' || $end === '' || $end <= $start) {
    json_error('Choose a section, day, and a valid start/end time.', 422);
}

json_ok(suggest_room_split($sectionId, $day, $start, $end));
