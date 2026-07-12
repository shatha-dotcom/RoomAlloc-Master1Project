<?php
/** Admin · Manage Departments */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_ADMIN);

$rows = db_all(
    'SELECT d.id, d.name, d.building,
            (SELECT COUNT(*) FROM courses c WHERE c.department_id = d.id) AS courses,
            (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role = "Professor") AS professors
       FROM departments d ORDER BY d.name'
);

$pageTitle = 'Departments';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Departments</h2><p class="text-muted mb-0 small">Academic departments and their home buildings.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Department">
        <i class="bi bi-plus-lg"></i> Add Department
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:320px;">
        <input id="search" class="form-control" type="search" placeholder="Search departments…">
    </div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Name</th><th>Building</th><th>Professors</th><th>Courses</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['name']) ?></td>
                    <td class="text-muted"><?= e($r['building']) ?: '—' ?></td>
                    <td data-sort="<?= (int)$r['professors'] ?>"><?= (int)$r['professors'] ?></td>
                    <td data-sort="<?= (int)$r['courses'] ?>"><?= (int)$r['courses'] ?></td>
                    <td class="text-end"><?= row_actions('department', (int)$r['id'],
                        ['id' => $r['id'], 'name' => $r['name'], 'building' => $r['building']], $r['name'], 'Edit Department') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="department" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Department</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" required></div>
        <div class="mb-1"><label class="form-label">Building</label><input class="form-control" name="building" placeholder="e.g. Science Building — Hadath"></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save</button></div>
    </form>
  </div></div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
