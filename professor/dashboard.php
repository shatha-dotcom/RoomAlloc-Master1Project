<?php
/** Professor · Dashboard (read-only) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_role(ROLE_PROFESSOR);

$me = (int) current_user()['id'];
$today = date('l');

$kpi = [
    'courses'  => (int) db_scalar('SELECT COUNT(DISTINCT course_id) FROM course_sections WHERE professor_id = ?', [$me]),
    'sections' => (int) db_scalar('SELECT COUNT(*) FROM course_sections WHERE professor_id = ?', [$me]),
    'students' => (int) db_scalar('SELECT COUNT(DISTINCT reg.student_id) FROM registrations reg JOIN course_sections cs ON cs.id=reg.section_id WHERE cs.professor_id = ?', [$me]),
    'sessions' => (int) db_scalar('SELECT COUNT(*) FROM sessions s JOIN course_sections cs ON cs.id=s.section_id WHERE cs.professor_id = ?', [$me]),
];

$todayClasses = db_all(
    "SELECT c.course_code, c.title, cs.section_name, s.start_time, s.end_time, r.room_number, r.building, c.is_lab
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN courses c ON c.id = cs.course_id
       JOIN rooms r   ON r.id = s.room_id
      WHERE cs.professor_id = ? AND s.day_of_week = ? AND s.status <> 'Cancelled'
      ORDER BY s.start_time", [$me, $today]
);

$myCourses = db_all(
    "SELECT c.course_code, c.title, cs.section_name, cs.registered_students,
            (SELECT COUNT(*) FROM registrations r WHERE r.section_id = cs.id) AS enrolled
       FROM course_sections cs JOIN courses c ON c.id = cs.course_id
      WHERE cs.professor_id = ? ORDER BY c.course_code, cs.section_name", [$me]
);

$pageTitle = 'Dashboard';
require BASE_PATH . '/includes/header.php';
?>
<div class="page-hero mb-4">
    <h2 class="h3 fw-bold mb-1">Hello, <?= e(current_user()['full_name']) ?> 👋</h2>
    <p class="mb-0 opacity-75">Your teaching snapshot for <?= e($today) ?>.</p>
</div>

<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['My Courses', $kpi['courses'], 'bi-journal-text', 'bg-grad-red'],
        ['My Sections', $kpi['sections'], 'bi-collection', 'bg-grad-slate'],
        ['My Students', $kpi['students'], 'bi-people', 'bg-grad-blue'],
        ['Weekly Sessions', $kpi['sessions'], 'bi-calendar-week', 'bg-grad-green'],
    ];
    foreach ($cards as [$label, $value, $icon, $grad]): ?>
    <div class="col-6 col-lg-3">
        <div class="card-lu stat-card hover-raise h-100">
            <div class="stat-icon <?= $grad ?>"><i class="bi <?= $icon ?>"></i></div>
            <div><div class="stat-value"><?= number_format($value) ?></div><div class="stat-label"><?= $label ?></div></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-calendar-day text-danger"></i> Today's Classes — <?= e($today) ?></h3>
            <?php if (!$todayClasses): ?>
                <div class="text-center text-muted py-4"><i class="bi bi-cup-hot" style="font-size:2rem;"></i><p class="mb-0 mt-2">No classes scheduled today. Enjoy!</p></div>
            <?php else: foreach ($todayClasses as $c): ?>
                <div class="d-flex align-items-center gap-3 py-2 border-bottom">
                    <div class="text-center" style="min-width:76px;">
                        <div class="fw-bold" style="color:var(--lu-red)"><?= e(fmt_time($c['start_time'])) ?></div>
                        <small class="text-muted"><?= e(fmt_time($c['end_time'])) ?></small>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold"><?= e($c['course_code']) ?> <span class="text-muted small">(<?= e($c['section_name']) ?>)</span></div>
                        <small class="text-muted"><?= e($c['title']) ?></small>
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
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-journal-text text-danger"></i> My Courses</h3>
                <a href="<?= e(BASE_URL) ?>/professor/my_courses.php" class="small fw-semibold" style="color:var(--lu-red)">All →</a>
            </div>
            <?php if (!$myCourses): ?>
                <p class="text-muted small">You are not assigned to any courses yet.</p>
            <?php else: foreach ($myCourses as $c): ?>
                <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                    <div><span class="fw-semibold"><?= e($c['course_code']) ?></span> <small class="text-muted">Sec <?= e($c['section_name']) ?></small>
                        <div class="small text-muted"><?= e($c['title']) ?></div></div>
                    <span class="badge-soft" style="background:#eef1f6;color:#5b6472"><i class="bi bi-people"></i> <?= (int)$c['enrolled'] ?></span>
                </div>
            <?php endforeach; endif; ?>
        </div>
    </div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
