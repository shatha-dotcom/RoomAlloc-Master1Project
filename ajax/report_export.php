<?php
/**
 * Report CSV export (admin only). GET ?type=<report key> -> CSV download.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/reports.php';

require_admin();

$type = (string) input('type');
if (!array_key_exists($type, report_types())) {
    http_response_code(400);
    exit('Unknown report type.');
}

report_stream_csv($type);
