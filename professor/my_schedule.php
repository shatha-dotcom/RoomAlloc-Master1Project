<?php
/** Professor · My Schedule (FullCalendar, filtered by academic term) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_role(ROLE_PROFESSOR);

$me    = (int) current_user()['id'];
$terms = user_terms($me, ROLE_PROFESSOR);
$term  = selected_term($terms);   // defaults to the most recent term

$pageTitle = 'My Schedule';
$useCalendar = true;
$pageJs = [ASSETS_URL . '/js/calendar.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h2 class="h4 fw-bold mb-0">My Schedule</h2>
        <p class="text-muted mb-0 small">
            Your weekly teaching timetable.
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
        <div class="d-flex align-items-center gap-3 small">
            <span><span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#C8102E"></span> Lecture</span>
            <span><span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#e0a500"></span> Lab</span>
            <span><span class="d-inline-block rounded-circle" style="width:10px;height:10px;background:#94a3b8"></span> Cancelled</span>
        </div>
    </div>
</div>

<?php if (!$terms): ?>
<div class="card-lu p-5 text-center text-muted">
    <i class="bi bi-calendar-x" style="font-size:2.5rem;color:var(--lu-red)"></i>
    <p class="mb-0 mt-2">You have no scheduled classes yet.</p>
</div>
<?php else: ?>
<div class="card-lu p-3">
    <div id="calendar"></div>
</div>
<?php endif; ?>

<?php require BASE_PATH . '/includes/_event_modal.php'; ?>

<?php
$calParams = json_encode(['semester' => $term['semester'], 'academic_year' => $term['academic_year']]);
// "All terms" falls back to the newest term's start date.
$anchor  = $term['semester'] !== '' ? $term : ($terms[0] ?? ['semester' => '', 'academic_year' => '']);
$calDate = json_encode(term_initial_date((string) $anchor['semester'], (string) $anchor['academic_year']));
$pageInlineJs = "document.addEventListener('DOMContentLoaded',function(){ LU.initCalendar('calendar', { params: {$calParams}, initialDate: {$calDate} }); });";
require BASE_PATH . '/includes/footer.php';
?>
