<?php
/**
 * AJAX: semester schedule generator.
 * POST { mode: preview|commit }. Admin-only, CSRF-protected.
 *  preview -> returns the proposed plan (nothing written)
 *  commit  -> writes the plan as Approved sessions
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/scheduler.php';

require_role(ROLE_ADMIN);
require_csrf();

$mode = input('mode', 'preview');

// Optional: exclude Saturday unless explicitly included.
$opts = [];
if (!empty($_POST['include_saturday'])) {
    $opts['days'] = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
}

try {
    if ($mode === 'commit') {
        $res = commit_schedule_plan($opts);
        json_ok($res, "Schedule committed — {$res['inserted']} session(s) added to the timetable.");
    }

    // preview
    $plan = build_schedule_plan($opts);
    json_ok($plan, 'Preview generated.');
} catch (Throwable $e) {
    json_error(APP_DEBUG ? $e->getMessage() : 'Failed to generate schedule.', 500);
}
