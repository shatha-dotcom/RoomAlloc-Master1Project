<?php
/**
 * Report definitions — a single dataset builder used by both the on-screen
 * report tables and the CSV export, so the two never drift apart.
 *
 * Each dataset is { title, columns[], rows[][] } built on the deterministic
 * analytics engine (includes/analytics.php).
 */

declare(strict_types=1);

require_once __DIR__ . '/analytics.php';

/** Available reports: key => human label. */
function report_types(): array
{
    return [
        'utilization' => 'Room Utilization',
        'workload'    => 'Professor Workload',
        'empty_seats' => 'Empty Seat Analysis',
        'occupancy'   => 'Room Occupancy',
        'schedule'    => 'Semester Schedule',
    ];
}

/**
 * Build a report dataset.
 *
 * @return array{title:string, columns:array<int,string>, rows:array<int,array<int,mixed>>}
 */
function report_dataset(string $key): array
{
    switch ($key) {
        case 'utilization':
            $rows = array_map(
                static fn($r) => [$r['room_number'], $r['building'], $r['room_type'], (int) $r['capacity'], (int) $r['sessions'], (int) $r['avg_fill']],
                an_room_utilization(300)
            );
            return ['title' => 'Room Utilization', 'columns' => ['Room', 'Building', 'Type', 'Capacity', 'Sessions', 'Avg Fill %'], 'rows' => $rows];

        case 'workload':
            $rows = array_map(
                static fn($r) => [$r['full_name'], (int) $r['sessions'], (float) $r['hours']],
                an_busiest_professors(300)
            );
            return ['title' => 'Professor Workload', 'columns' => ['Professor', 'Sessions', 'Hours / Week'], 'rows' => $rows];

        case 'empty_seats':
            $rows = array_map(
                static fn($r) => [$r['room_type'], (int) $r['sessions'], (int) $r['empty']],
                an_empty_by_type()
            );
            return ['title' => 'Empty Seat Analysis', 'columns' => ['Room Type', 'Sessions', 'Empty Seats'], 'rows' => $rows];

        case 'occupancy':
            $rows = array_map(
                static fn($r) => [$r['room_number'], $r['building'], (int) $r['capacity'], (int) $r['sessions'], (int) $r['occupancy']],
                an_room_occupancy(300)
            );
            return ['title' => 'Room Occupancy', 'columns' => ['Room', 'Building', 'Capacity', 'Sessions', 'Occupancy %'], 'rows' => $rows];

        case 'schedule':
            $rows = array_map(
                static fn($r) => [
                    $r['course_code'], $r['section_name'], $r['professor'] ?? 'TBA',
                    $r['day_of_week'], fmt_time($r['start_time']), fmt_time($r['end_time']),
                    $r['room_number'], $r['building'], $r['status'],
                ],
                an_semester_schedule()
            );
            return ['title' => 'Semester Schedule', 'columns' => ['Course', 'Sec', 'Professor', 'Day', 'Start', 'End', 'Room', 'Building', 'Status'], 'rows' => $rows];

        default:
            return ['title' => 'Unknown', 'columns' => [], 'rows' => []];
    }
}

/** Stream a dataset as a CSV download and stop. */
function report_stream_csv(string $key): never
{
    $data = report_dataset($key);
    $filename = 'LU_' . $key . '_' . date('Ymd') . '.csv';

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fprintf($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accents correctly
    fputcsv($out, $data['columns']);
    foreach ($data['rows'] as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}
