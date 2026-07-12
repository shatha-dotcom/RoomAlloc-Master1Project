<?php
/** Admin · Manage Course Sections */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_ADMIN);

$rows = db_all(
    'SELECT cs.*, c.course_code, c.title, u.full_name AS professor,
            (SELECT COUNT(*) FROM registrations r WHERE r.section_id = cs.id) AS enrolled
       FROM course_sections cs
       JOIN courses c ON c.id = cs.course_id
       LEFT JOIN users u ON u.id = cs.professor_id
      ORDER BY c.course_code, cs.section_name'
);

$pageTitle = 'Course Sections';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Course Sections</h2><p class="text-muted mb-0 small">Term offerings taught by a professor.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Section">
        <i class="bi bi-plus-lg"></i> Add Section
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search sections…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Course</th><th>Sec</th><th>Professor</th><th>Term</th><th>Registered</th><th>Enrolled</th><th>Preferred</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $editData = ['id'=>$r['id'],'course_id'=>$r['course_id'],'professor_id'=>$r['professor_id'],'section_name'=>$r['section_name'],
                    'semester'=>$r['semester'],'academic_year'=>$r['academic_year'],'registered_students'=>$r['registered_students'],'preferred_time'=>$r['preferred_time']]; ?>
                <tr>
                    <td><span class="fw-semibold"><?= e($r['course_code']) ?></span> <small class="text-muted"><?= e($r['title']) ?></small></td>
                    <td><?= e($r['section_name']) ?></td>
                    <td><?= e($r['professor'] ?? '—') ?></td>
                    <td class="small"><?= e($r['semester']) ?> <span class="text-muted"><?= e($r['academic_year']) ?></span></td>
                    <td data-sort="<?= (int)$r['registered_students'] ?>"><?= (int)$r['registered_students'] ?></td>
                    <td data-sort="<?= (int)$r['enrolled'] ?>"><?= (int)$r['enrolled'] ?></td>
                    <td class="small text-muted"><?= e($r['preferred_time']) ?: '—' ?></td>
                    <td class="text-end"><?= row_actions('section', (int)$r['id'], $editData, $r['course_code'].' '.$r['section_name'], 'Edit Section') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="section" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Section</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="row g-3">
          <div class="col-md-8"><label class="form-label">Course *</label><select class="form-select" name="course_id" required><?= course_options() ?></select></div>
          <div class="col-md-4"><label class="form-label">Section name *</label><input class="form-control" name="section_name" value="A" required></div>
          <div class="col-md-8"><label class="form-label">Professor</label><select class="form-select" name="professor_id"><?= professor_options() ?></select></div>
          <div class="col-md-4"><label class="form-label">Registered students</label><input class="form-control" type="number" min="0" name="registered_students" value="0"></div>
          <div class="col-md-4"><label class="form-label">Semester *</label>
            <select class="form-select" name="semester" required><option>Fall</option><option>Spring</option><option>Summer</option></select></div>
          <div class="col-md-4"><label class="form-label">Academic year *</label><input class="form-control" name="academic_year" value="2025-2026" required></div>
          <div class="col-md-4"><label class="form-label">Preferred time</label><input class="form-control" name="preferred_time" placeholder="e.g. 09:30-11:00"></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save Section</button></div>
    </form>
  </div></div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
