<?php
/** Student · Dashboard (read-only) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_role(ROLE_STUDENT);

$me = (int) current_user()['id'];
$today = date('l');

$kpi = [
    'courses' => (int) db_scalar('SELECT COUNT(*) FROM registrations WHERE student_id = ?', [$me]),
    'sessions'=> (int) db_scalar(
        'SELECT COUNT(*) FROM sessions s WHERE s.section_id IN (SELECT section_id FROM registrations WHERE student_id = ?)', [$me]),
    'hours'   => (float) db_scalar(
        'SELECT COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(s.end_time, s.start_time)))/3600, 0)
           FROM sessions s WHERE s.section_id IN (SELECT section_id FROM registrations WHERE student_id = ?)', [$me]),
    'profs'   => (int) db_scalar(
        'SELECT COUNT(DISTINCT cs.professor_id) FROM course_sections cs
          WHERE cs.id IN (SELECT section_id FROM registrations WHERE student_id = ?)', [$me]),
];

$todayClasses = db_all(
    "SELECT c.course_code, c.title, s.start_time, s.end_time, r.room_number, r.building, u.full_name AS professor, c.is_lab
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN courses c ON c.id = cs.course_id
       JOIN rooms r   ON r.id = s.room_id
       LEFT JOIN users u ON u.id = cs.professor_id
      WHERE s.section_id IN (SELECT section_id FROM registrations WHERE student_id = ?)
        AND s.day_of_week = ? AND s.status <> 'Cancelled'
      ORDER BY s.start_time", [$me, $today]
);

$courses = db_all(
    "SELECT c.course_code, c.title, c.credit_hours, c.is_lab, cs.section_name, u.full_name AS professor
       FROM registrations reg
       JOIN course_sections cs ON cs.id = reg.section_id
       JOIN courses c ON c.id = cs.course_id
       LEFT JOIN users u ON u.id = cs.professor_id
      WHERE reg.student_id = ?
      ORDER BY c.course_code", [$me]
);

$pageTitle = 'Dashboard';
require BASE_PATH . '/includes/header.php';
?>
<div class="page-hero mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h2 class="h3 fw-bold mb-1">Welcome, <?= e(current_user()['full_name']) ?> 🎓</h2>
        <p class="mb-0 opacity-75">Your classes for <?= e($today) ?> and this semester at a glance.</p>
    </div>
    <a href="<?= e(BASE_URL) ?>/student/my_schedule.php" class="btn btn-light fw-semibold"><i class="bi bi-calendar-week"></i> Full Schedule</a>
</div>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Enrolled Courses', $kpi['courses'], 'bi-journal-bookmark', 'bg-grad-red'],
        ['Weekly Sessions',  $kpi['sessions'], 'bi-calendar-week', 'bg-grad-blue'],
        ['Hours / Week',     rtrim(rtrim(number_format($kpi['hours'], 1), '0'), '.'), 'bi-clock', 'bg-grad-green'],
        ['Professors',       $kpi['profs'], 'bi-person-video3', 'bg-grad-amber'],
    ];
    foreach ($cards as [$label, $value, $icon, $grad]): ?>
    <div class="col-6 col-lg-3">
        <div class="card-lu stat-card hover-raise h-100">
            <div class="stat-icon <?= $grad ?>"><i class="bi <?= $icon ?>"></i></div>
            <div><div class="stat-value"><?= is_numeric($value) ? number_format((float)$value) : e($value) ?></div><div class="stat-label"><?= $label ?></div></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-calendar-day text-danger"></i> Today's Classes — <?= e($today) ?></h3>
            <?php if (!$todayClasses): ?>
                <div class="text-center text-muted py-4"><i class="bi bi-emoji-smile" style="font-size:2rem;"></i><p class="mb-0 mt-2">No classes today. Time to study (or relax)!</p></div>
            <?php else: foreach ($todayClasses as $c): ?>
                <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                    <div class="text-center" style="min-width:76px;">
                        <div class="fw-bold" style="color:var(--lu-red)"><?= e(fmt_time($c['start_time'])) ?></div>
                        <small class="text-muted"><?= e(fmt_time($c['end_time'])) ?></small>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold"><?= e($c['course_code']) ?> — <?= e($c['title']) ?></div>
                        <small class="text-muted"><i class="bi bi-person"></i> <?= e($c['professor'] ?? 'TBA') ?></small>
                    </div>
                    <div class="text-end">
                        <span class="badge-soft" style="background:var(--lu-red-soft);color:var(--lu-red-dark)"><i class="bi bi-geo-alt"></i> <?= e($c['room_number']) ?></span>
                        <div class="small text-muted mt-1"><?= e($c['building']) ?></div>
                    </div>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-journal-text text-danger"></i> My Courses</h3>
            <?php if (!$courses): ?>
                <p class="text-muted small">You are not registered in any courses yet.</p>
            <?php else: foreach ($courses as $c): ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div>
                        <span class="fw-semibold"><?= e($c['course_code']) ?></span> <small class="text-muted"><?= e($c['title']) ?></small>
                        <div class="small text-muted"><i class="bi bi-person"></i> <?= e($c['professor'] ?? 'TBA') ?></div>
                    </div>
                    <span class="badge-soft <?= $c['is_lab'] ? 'badge-pending' : '' ?>" style="<?= $c['is_lab'] ? '' : 'background:#eef1f6;color:#5b6472' ?>"><?= $c['is_lab'] ? 'Lab' : 'Lecture' ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
