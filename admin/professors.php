<?php
/** Admin · Manage Professors */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_admin();

[$__cs, $__cp] = campus_scope('u.campus');
$rows = db_all(
    "SELECT u.id, u.full_name, u.email, u.department_id, d.name AS dept,
            (SELECT COUNT(*) FROM course_sections cs WHERE cs.professor_id = u.id) AS sections
       FROM users u LEFT JOIN departments d ON d.id = u.department_id
      WHERE u.role = 'Professor' AND {$__cs} ORDER BY u.full_name",
    $__cp
);

$pageTitle = 'Professors';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Professors</h2><p class="text-muted mb-0 small">Teaching staff accounts.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Professor">
        <i class="bi bi-person-plus"></i> Add Professor
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search professors…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Name</th><th>Email</th><th>Department</th><th>Sections</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $editData = ['id'=>$r['id'],'full_name'=>$r['full_name'],'email'=>$r['email'],'department_id'=>$r['department_id']]; ?>
                <tr>
                    <td class="fw-semibold"><span class="avatar d-inline-grid me-2" style="width:30px;height:30px;font-size:.75rem;"><?= e(strtoupper(mb_substr($r['full_name'],0,1))) ?></span><?= e($r['full_name']) ?></td>
                    <td class="text-muted"><?= e($r['email']) ?></td>
                    <td><?= e($r['dept'] ?? '—') ?></td>
                    <td data-sort="<?= (int)$r['sections'] ?>"><?= (int)$r['sections'] ?></td>
                    <td class="text-end"><?= row_actions('professor', (int)$r['id'], $editData, $r['full_name'], 'Edit Professor') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="professor" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Professor</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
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
