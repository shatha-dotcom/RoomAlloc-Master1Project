<?php
/** Professor · My Students (read-only roster) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_PROFESSOR);

$me = (int) current_user()['id'];
$rows = db_all(
    "SELECT u.full_name, u.email, c.course_code, c.title, cs.section_name
       FROM registrations reg
       JOIN users u            ON u.id  = reg.student_id
       JOIN course_sections cs ON cs.id = reg.section_id
       JOIN courses c          ON c.id  = cs.course_id
      WHERE cs.professor_id = ?
      ORDER BY c.course_code, cs.section_name, u.full_name", [$me]
);

$pageTitle = 'My Students';
$pageJs = [ASSETS_URL . '/js/admin.js']; // datatable search/pagination
require BASE_PATH . '/includes/header.php';
?>
<div class="mb-3"><h2 class="h4 fw-bold mb-0">My Students</h2><p class="text-muted mb-0 small"><?= count($rows) ?> student enrolments across your sections.</p></div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search students, courses…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="15">
            <thead><tr><th>Student</th><th>Email</th><th>Course</th><th>Section</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr data-empty><td colspan="4" class="text-center text-muted py-4">No students are enrolled in your sections yet.</td></tr>
            <?php else: foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['full_name']) ?></td>
                    <td class="text-muted small"><?= e($r['email']) ?></td>
                    <td><span class="fw-semibold"><?= e($r['course_code']) ?></span> <small class="text-muted"><?= e($r['title']) ?></small></td>
                    <td><span class="badge-soft" style="background:var(--lu-red-soft);color:var(--lu-red-dark)">Sec <?= e($r['section_name']) ?></span></td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
