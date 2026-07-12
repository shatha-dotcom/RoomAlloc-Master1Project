<?php
/** Admin · Manage Students */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_admin();

[$__cs, $__cp] = campus_scope('u.campus');
$rows = db_all(
    "SELECT u.id, u.full_name, u.email, u.department_id, d.name AS dept,
            (SELECT COUNT(*) FROM registrations r WHERE r.student_id = u.id) AS courses
       FROM users u LEFT JOIN departments d ON d.id = u.department_id
      WHERE u.role = 'Student' AND {$__cs} ORDER BY u.full_name",
    $__cp
);

$pageTitle = 'Students';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Students</h2><p class="text-muted mb-0 small"><?= count($rows) ?> enrolled students.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Student">
        <i class="bi bi-person-plus"></i> Add Student
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search students…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="15">
            <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Courses</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $editData = ['id'=>$r['id'],'full_name'=>$r['full_name'],'email'=>$r['email'],'department_id'=>$r['department_id']]; ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['full_name']) ?></td>
                    <td class="text-muted"><?= e($r['email']) ?></td>
                    <td><?= e($r['dept'] ?? '—') ?></td>
                    <td data-sort="<?= (int)$r['courses'] ?>"><?= (int)$r['courses'] ?></td>
                    <td class="text-end"><?= row_actions('student', (int)$r['id'], $editData, $r['full_name'], 'Edit Student') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="student" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Student</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="mb-3"><label class="form-label">Full name *</label><input class="form-control" name="full_name" required></div>
        <div class="mb-3"><label class="form-label">Email *</label><input class="form-control" type="email" name="email" required></div>
        <div class="mb-3"><label class="form-label">Department *</label><select class="form-select" name="department_id" required><?= dept_options() ?></select></div>
        <div class="mb-1"><label class="form-label">Password</label><input class="form-control" type="password" name="password" placeholder="Leave blank to keep unchanged"><small class="text-muted">Required for new accounts.</small></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save</button></div>
    </form>
  </div></div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
