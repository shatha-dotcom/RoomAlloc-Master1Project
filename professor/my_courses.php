<?php
/** Professor · My Courses (courses the admin assigned me to teach) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_PROFESSOR);

$me = (int) current_user()['id'];
$rows = db_all(
    "SELECT cs.id, cs.section_name, cs.semester, cs.academic_year, cs.registered_students, cs.preferred_time,
            c.id AS course_id, c.course_code, c.title, c.credit_hours, c.is_lab,
            (SELECT COUNT(*) FROM sessions s WHERE s.section_id = cs.id AND s.status <> 'Cancelled') AS sessions
       FROM course_sections cs
       JOIN courses c ON c.id = cs.course_id
      WHERE cs.professor_id = ?
      ORDER BY c.course_code, cs.section_name", [$me]
);

$pageTitle = 'My Courses';
require BASE_PATH . '/includes/header.php';
?>
<div class="mb-3"><h2 class="h4 fw-bold mb-0">My Courses</h2><p class="text-muted mb-0 small">The courses and sections you have been assigned to teach.</p></div>

<?php if (!$rows): ?>
<div class="card-lu p-5 text-center text-muted">
    <i class="bi bi-journal-x" style="font-size:2.5rem;color:var(--lu-red)"></i>
    <p class="mb-0 mt-2">You are not assigned to any courses yet.<br>Your administrator assigns courses to professors.</p>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($rows as $r): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card-lu hover-raise h-100 p-3">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <span class="fw-bold" style="color:var(--lu-red)"><?= e($r['course_code']) ?></span>
                    <span class="badge-soft ms-1 <?= $r['is_lab'] ? 'badge-pending' : '' ?>" style="<?= $r['is_lab'] ? '' : 'background:#eef1f6;color:#5b6472' ?>"><?= $r['is_lab'] ? 'Lab' : 'Lecture' ?></span>
                </div>
                <span class="badge-soft" style="background:var(--lu-red-soft);color:var(--lu-red-dark)">Sec <?= e($r['section_name']) ?></span>
            </div>
            <h3 class="h6 fw-bold mb-1"><?= e($r['title']) ?></h3>
            <p class="small text-muted mb-2"><?= e($r['semester']) ?> · <?= e($r['academic_year']) ?> · <?= (int)$r['credit_hours'] ?> cr</p>
            <div class="d-flex justify-content-between small text-muted mb-2">
                <span><i class="bi bi-people"></i> <?= (int)$r['registered_students'] ?> students</span>
                <span><i class="bi bi-calendar3"></i> <?= (int)$r['sessions'] ?> sessions</span>
            </div>
            <a href="<?= e(BASE_URL) ?>/professor/my_schedule.php" class="btn btn-lu-outline btn-sm w-100">
                <i class="bi bi-calendar-week"></i> View in Schedule
            </a>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
<?php require BASE_PATH . '/includes/footer.php'; ?>
