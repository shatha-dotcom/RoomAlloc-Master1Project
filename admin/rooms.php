<?php
/** Admin · Manage Rooms (+ equipment) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_admin();

[$cScope, $cParams] = campus_scope('campus');
$rows = db_all("SELECT * FROM rooms WHERE {$cScope} ORDER BY campus, building, room_number", $cParams);

// Map room_id -> [equipment ids] and -> [equipment names] for display/edit.
$equipByRoom = [];
foreach (db_all('SELECT re.room_id, re.equipment_id, eq.name FROM room_equipment re JOIN equipment eq ON eq.id = re.equipment_id ORDER BY eq.name') as $x) {
    $equipByRoom[(int)$x['room_id']]['ids'][]   = (int)$x['equipment_id'];
    $equipByRoom[(int)$x['room_id']]['names'][] = $x['name'];
}
$types = ['Classroom', 'Lecture Hall', 'Auditorium', 'Computer Lab', 'Laboratory', 'Seminar Room'];

$pageTitle = 'Rooms';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Rooms</h2><p class="text-muted mb-0 small">Physical rooms, their capacity and installed equipment.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Room">
        <i class="bi bi-plus-lg"></i> Add Room
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search by room, building, campus…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Room</th><th>Type</th><th>Campus / Building</th><th>Floor</th><th>Capacity</th><th>Equipment</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $rid = (int)$r['id'];
                $ids = $equipByRoom[$rid]['ids'] ?? [];
                $names = $equipByRoom[$rid]['names'] ?? [];
                $editData = ['id'=>$r['id'],'room_number'=>$r['room_number'],'building'=>$r['building'],'floor'=>$r['floor'],
                    'capacity'=>$r['capacity'],'room_type'=>$r['room_type'],'campus'=>$r['campus'],'equipment'=>$ids]; ?>
                <tr>
                    <td class="fw-semibold"><i class="bi bi-door-open text-muted me-1"></i><?= e($r['room_number']) ?></td>
                    <td><span class="badge-soft" style="background:var(--lu-red-soft);color:var(--lu-red-dark)"><?= e($r['room_type']) ?></span></td>
                    <td><div><?= e($r['campus']) ?></div><small class="text-muted"><?= e($r['building']) ?></small></td>
                    <td data-sort="<?= (int)$r['floor'] ?>"><?= (int)$r['floor'] ?></td>
                    <td data-sort="<?= (int)$r['capacity'] ?>"><span class="fw-semibold"><?= (int)$r['capacity'] ?></span></td>
                    <td style="max-width:220px;"><small class="text-muted"><?= $names ? e(implode(', ', $names)) : '—' ?></small></td>
                    <td class="text-end"><?= row_actions('room', $rid, $editData, $r['room_number'], 'Edit Room') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="room" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Room</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="row g-3">
          <div class="col-md-4"><label class="form-label">Room number *</label><input class="form-control" name="room_number" required></div>
          <div class="col-md-4"><label class="form-label">Room type *</label>
            <select class="form-select" name="room_type" required><?= options(array_map(fn($t)=>['v'=>$t], $types), 'v', 'v') ?></select>
          </div>
          <div class="col-md-4"><label class="form-label">Capacity *</label><input class="form-control" type="number" min="1" name="capacity" required></div>
          <div class="col-md-6"><label class="form-label">Campus *</label><input class="form-control" name="campus" required placeholder="e.g. Hadath Campus"></div>
          <div class="col-md-4"><label class="form-label">Building *</label><input class="form-control" name="building" required></div>
          <div class="col-md-2"><label class="form-label">Floor</label><input class="form-control" type="number" name="floor" value="0"></div>
          <div class="col-12"><label class="form-label">Installed equipment</label><?= equipment_checkboxes('equipment') ?></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save Room</button></div>
    </form>
  </div></div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
