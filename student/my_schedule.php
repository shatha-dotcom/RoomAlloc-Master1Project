<?php
/** Student · My Schedule — calendar, searchable classes, PDF export */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_role(ROLE_STUDENT);

$me = (int) current_user()['id'];
$dayOrder = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

$terms = user_terms($me, ROLE_STUDENT);
$term  = selected_term($terms);   // defaults to the most recent term

// The calendar, the class table and the printed PDF all honour the term.
$termWhere = '';
$params = [$me];
if ($term['semester'] !== '') {
    $termWhere = ' AND cs.semester = ? AND cs.academic_year = ?';
    $params[] = $term['semester'];
    $params[] = $term['academic_year'];
}

$sessions = db_all(
    "SELECT c.course_code, c.title, cs.section_name, s.day_of_week, s.start_time, s.end_time,
            r.room_number, r.building, u.full_name AS professor, c.is_lab
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN courses c ON c.id = cs.course_id
       JOIN rooms r   ON r.id = s.room_id
       LEFT JOIN users u ON u.id = cs.professor_id
      WHERE s.section_id IN (SELECT section_id FROM registrations WHERE student_id = ?)
        AND s.status <> 'Cancelled'{$termWhere}
      ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.start_time",
    $params
);

$pageTitle = 'My Schedule';
$useCalendar = true;
$pageJs = [ASSETS_URL . '/js/calendar.js', ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2 no-print">
    <div>
        <h2 class="h4 fw-bold mb-0">My Schedule</h2>
        <p class="text-muted mb-0 small">
            Your weekly classes. Export a PDF for offline reference.
            <?php if ($term['semester'] !== ''): ?>
                Classes run <?= e(term_range_label($term['semester'], $term['academic_year'])) ?>.
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex align-items-center gap-3 flex-wrap">
        <?php if ($terms): ?>
        <div class="d-flex align-items-center gap-2">
            <label class="small text-muted mb-0"><i class="bi bi-funnel"></i> Term</label>
            <?= term_select_html($terms, $term['value']) ?>
        </div>
        <?php endif; ?>
        <div class="d-none d-md-flex align-items-center gap-3 small">
            <span><span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#C8102E"></span> Lecture</span>
            <span><span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#e0a500"></span> Lab</span>
        </div>
        <button class="btn btn-lu" onclick="window.print()"><i class="bi bi-filetype-pdf"></i> Export PDF</button>
    </div>
</div>

<!-- Interactive calendar -->
<div class="card-lu p-3 mb-4 no-print"><div id="calendar"></div></div>

<!-- Searchable class list -->
<div class="card-lu p-3 no-print">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="h6 fw-bold mb-0"><i class="bi bi-search text-danger"></i> Search My Classes</h3>
        <div style="max-width:280px;width:100%;"><input id="search" class="form-control form-control-sm" type="search" placeholder="Search course, professor, room…"></div>
    </div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Course</th><th>Professor</th><th>Day</th><th>Time</th><th>Room</th><th>Type</th></tr></thead>
            <tbody>
            <?php if (!$sessions): ?>
                <tr data-empty><td colspan="6" class="text-center text-muted py-4">You have no scheduled classes.</td></tr>
            <?php else: foreach ($sessions as $s): ?>
                <tr>
                    <td><span class="fw-semibold"><?= e($s['course_code']) ?></span> <small class="text-muted"><?= e($s['title']) ?></small></td>
                    <td class="small"><?= e($s['professor'] ?? 'TBA') ?></td>
                    <td data-sort="<?= array_search($s['day_of_week'], $dayOrder, true) ?>"><?= e($s['day_of_week']) ?></td>
                    <td class="small" data-sort="<?= e($s['start_time']) ?>"><?= e(fmt_time($s['start_time'])) ?>–<?= e(fmt_time($s['end_time'])) ?></td>
                    <td><span class="fw-semibold"><?= e($s['room_number']) ?></span> <small class="text-muted"><?= e($s['building']) ?></small></td>
                    <td><span class="badge-soft <?= $s['is_lab'] ? 'badge-pending' : '' ?>" style="<?= $s['is_lab'] ? '' : 'background:#eef1f6;color:#5b6472' ?>"><?= $s['is_lab'] ? 'Lab' : 'Lecture' ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<!-- Print-only formatted timetable -->
<div class="print-only">
    <div style="text-align:center;margin-bottom:16px;">
        <h2 style="color:#C8102E;margin:0;">Lebanese University</h2>
        <div style="font-size:14px;">Weekly Class Schedule<?= $term['semester'] !== '' ? ' — ' . e($term['semester'] . ' ' . $term['academic_year']) : '' ?></div>
        <?php if ($term['semester'] !== ''): ?>
        <div style="font-size:12px;color:#555;"><?= e(term_range_label($term['semester'], $term['academic_year'])) ?></div>
        <?php endif; ?>
        <div style="font-size:13px;color:#555;"><?= e(current_user()['full_name']) ?> · <?= e(current_user()['email']) ?> · Printed <?= date('M j, Y') ?></div>
    </div>
    <table class="print-grid" style="width:100%;border-collapse:collapse;font-size:12px;">
        <thead><tr style="background:#C8102E;color:#fff;">
            <th style="padding:6px;text-align:left;">Day</th><th style="padding:6px;text-align:left;">Time</th>
            <th style="padding:6px;text-align:left;">Course</th><th style="padding:6px;text-align:left;">Professor</th><th style="padding:6px;text-align:left;">Room</th>
        </tr></thead>
        <tbody>
        <?php foreach ($sessions as $s): ?>
            <tr>
                <td style="padding:6px;"><?= e($s['day_of_week']) ?></td>
                <td style="padding:6px;"><?= e(fmt_time($s['start_time'])) ?>–<?= e(fmt_time($s['end_time'])) ?></td>
                <td style="padding:6px;"><strong><?= e($s['course_code']) ?></strong> <?= e($s['title']) ?> (<?= e($s['section_name']) ?>)</td>
                <td style="padding:6px;"><?= e($s['professor'] ?? 'TBA') ?></td>
                <td style="padding:6px;"><?= e($s['room_number']) ?>, <?= e($s['building']) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$sessions): ?><tr><td colspan="5" style="padding:10px;text-align:center;">No classes scheduled.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<?php require BASE_PATH . '/includes/_event_modal.php'; ?>

<?php
$calParams = json_encode(['semester' => $term['semester'], 'academic_year' => $term['academic_year']]);
// "All terms" falls back to the newest term's start date.
$anchor  = $term['semester'] !== '' ? $term : ($terms[0] ?? ['semester' => '', 'academic_year' => '']);
$calDate = json_encode(term_initial_date((string) $anchor['semester'], (string) $anchor['academic_year']));
$pageInlineJs = "document.addEventListener('DOMContentLoaded',function(){ LU.initCalendar('calendar', { params: {$calParams}, initialDate: {$calDate} }); });";
require BASE_PATH . '/includes/footer.php';
?>
