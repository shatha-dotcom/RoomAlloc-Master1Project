<?php
/** Admin · Manage Courses (+ equipment requirements) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_ADMIN);

$rows = db_all(
    'SELECT c.*, d.name AS dept,
            (SELECT COUNT(*) FROM course_sections cs WHERE cs.course_id = c.id) AS sections
       FROM courses c JOIN departments d ON d.id = c.department_id
      ORDER BY c.course_code'
);
$reqByCourse = [];
foreach (db_all('SELECT cr.course_id, cr.equipment_id, eq.name FROM course_requirements cr JOIN equipment eq ON eq.id = cr.equipment_id ORDER BY eq.name') as $x) {
    $reqByCourse[(int)$x['course_id']]['ids'][]   = (int)$x['equipment_id'];
    $reqByCourse[(int)$x['course_id']]['names'][] = $x['name'];
}
// Professors assigned to each course.
$profByCourse = [];
foreach (db_all("SELECT cp.course_id, cp.professor_id, u.full_name FROM course_professors cp JOIN users u ON u.id = cp.professor_id ORDER BY u.full_name") as $x) {
    $profByCourse[(int)$x['course_id']]['ids'][]   = (int)$x['professor_id'];
    $profByCourse[(int)$x['course_id']]['names'][] = $x['full_name'];
}

$pageTitle = 'Courses';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Courses</h2><p class="text-muted mb-0 small">Course catalog and their equipment requirements.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Course">
        <i class="bi bi-plus-lg"></i> Add Course
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search courses…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Code</th><th>Title</th><th>Term</th><th>Department</th><th>Professors</th><th>Type</th><th>Requirements</th><th>Sections</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $cid = (int)$r['id'];
                $ids = $reqByCourse[$cid]['ids'] ?? [];
                $names = $reqByCourse[$cid]['names'] ?? [];
                $profIds = $profByCourse[$cid]['ids'] ?? [];
                $profNames = $profByCourse[$cid]['names'] ?? [];
                $editData = ['id'=>$r['id'],'course_code'=>$r['course_code'],'title'=>$r['title'],'credit_hours'=>$r['credit_hours'],
                    'semester'=>$r['semester'] ?? 'Fall','academic_year'=>$r['academic_year'] ?? '2025-2026',
                    'expected_students'=>$r['expected_students'] ?? 0,'is_lab'=>$r['is_lab'],'department_id'=>$r['department_id'],
                    'requirements'=>$ids,'professors'=>$profIds]; ?>
                <tr>
                    <td class="fw-semibold"><a href="<?= e(BASE_URL) ?>/admin/course.php?id=<?= $cid ?>" style="color:var(--lu-red)"><?= e($r['course_code']) ?></a></td>
                    <td><?= e($r['title']) ?></td>
                    <td class="small"><span class="badge-soft" style="background:var(--lu-red-soft);color:var(--lu-red-dark)"><?= e($r['semester'] ?? 'Fall') ?></span>
                        <div class="text-muted" style="font-size:.7rem"><?= e($r['academic_year'] ?? '') ?></div></td>
                    <td class="text-muted small"><?= e($r['dept']) ?></td>
                    <td style="max-width:180px;"><small class="text-muted"><?= $profNames ? e(implode(', ', $profNames)) : '—' ?></small></td>
                    <td><?php if ($r['is_lab']): ?><span class="badge-soft badge-approved">Lab</span><?php else: ?><span class="badge-soft" style="background:#eef1f6;color:#5b6472">Lecture</span><?php endif; ?></td>
                    <td style="max-width:170px;"><small class="text-muted"><?= $names ? e(implode(', ', $names)) : '—' ?></small></td>
                    <td data-sort="<?= (int)$r['sections'] ?>"><?= (int)$r['sections'] ?></td>
                    <td class="text-end"><?= row_actions('course', $cid, $editData, $r['course_code'], 'Edit Course') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="course" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Course</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="row g-3">
          <div class="col-md-3"><label class="form-label">Code *</label><input class="form-control" name="course_code" required placeholder="CS101"></div>
          <div class="col-md-6"><label class="form-label">Title *</label><input class="form-control" name="title" required></div>
          <div class="col-md-3"><label class="form-label">Credit hours</label><input class="form-control" type="number" min="1" max="6" name="credit_hours" value="3"></div>
          <div class="col-md-3"><label class="form-label">Term *</label>
            <select class="form-select" name="semester" required>
              <option value="Fall">Fall</option><option value="Spring">Spring</option><option value="Summer">Summer</option>
            </select></div>
          <div class="col-md-3"><label class="form-label">Academic year</label><input class="form-control" name="academic_year" value="2025-2026" placeholder="2025-2026"></div>
          <div class="col-md-6"><label class="form-label">Department *</label><select class="form-select" name="department_id" required><?= dept_options() ?></select></div>
          <div class="col-md-6"><label class="form-label">Expected students</label><input class="form-control" type="number" min="0" name="expected_students" value="0" placeholder="e.g. 300">
            <small class="text-muted"><i class="bi bi-magic"></i> On create, sections are auto-generated, sized to your actual rooms (largest first) and split among the assigned professors.</small></div>
          <div class="col-md-6 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_lab" id="is_lab"><label class="form-check-label" for="is_lab">This is a laboratory course</label></div></div>
          <div class="col-12">
            <label class="form-label">Professors (doctors) <span class="text-muted fw-normal">— assign one or more; sections are shared between them</span></label>
            <input type="search" class="form-control form-control-sm mb-2" id="profSearch" placeholder="Search professors…">
            <div class="border rounded p-2" style="max-height:170px;overflow:auto;"><?= professor_checkboxes('professors') ?></div>
          </div>
          <div class="col-12"><label class="form-label">Required equipment</label><?= equipment_checkboxes('requirements') ?></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save Course</button></div>
    </form>
  </div></div>
</div>
<?php
$pageInlineJs = <<<'JS'
document.getElementById('profSearch')?.addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('.prof-item').forEach(it => {
        it.style.display = !q || it.dataset.name.includes(q) ? '' : 'none';
    });
});
JS;
require BASE_PATH . '/includes/footer.php';
?>
