<?php
/** Admin · Equipment Inventory (stock management) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_ADMIN);   // inventory is a global setting → Super Admin only

// "In use" is derived from how many rooms have the item installed — keep it true.
recalc_equipment_usage();

$rows = db_all(
    'SELECT eq.id, eq.name, eq.quantity_total, eq.quantity_in_use, eq.min_stock, eq.purchase_date,
            (eq.quantity_total - eq.quantity_in_use) AS remaining,
            (SELECT COUNT(*) FROM room_equipment re WHERE re.equipment_id = eq.id) AS rooms,
            (SELECT COUNT(*) FROM course_requirements cr WHERE cr.equipment_id = eq.id) AS courses
       FROM equipment eq ORDER BY eq.name'
);

// KPI roll-ups.
$kTypes = count($rows);
$kUnits = array_sum(array_column($rows, 'quantity_total'));
$kLow = 0; $kOut = 0;
foreach ($rows as $r) {
    $rem = (int) $r['remaining'];
    if ($rem <= 0) { $kOut++; }
    elseif ($rem <= (int) $r['min_stock']) { $kLow++; }
}

$pageTitle = 'Equipment Inventory';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Equipment Inventory</h2><p class="text-muted mb-0 small">Stock levels for room facilities. Usage updates automatically when requests are approved.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Equipment">
        <i class="bi bi-plus-lg"></i> Add Equipment
    </button>
</div>

<!-- Inventory KPIs -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Equipment Types', $kTypes, 'bi-tools', 'bg-grad-red'],
        ['Total Units', $kUnits, 'bi-box-seam', 'bg-grad-blue'],
        ['Low Stock', $kLow, 'bi-exclamation-triangle', 'bg-grad-amber'],
        ['Out of Stock', $kOut, 'bi-x-octagon', 'bg-grad-slate'],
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

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search equipment…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="10">
            <thead><tr><th>Equipment</th><th>Total</th><th>In Use</th><th>Remaining</th><th>Min</th><th>Status</th><th>Rooms</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $rem = (int) $r['remaining'];
                [$stLabel, $stClass] = equipment_status($rem, (int) $r['min_stock']);
                $pct = (int) $r['quantity_total'] > 0 ? round($r['quantity_in_use'] / $r['quantity_total'] * 100) : 0;
                $editData = ['id'=>$r['id'],'name'=>$r['name'],'quantity_total'=>$r['quantity_total'],'min_stock'=>$r['min_stock'],'purchase_date'=>$r['purchase_date']]; ?>
                <tr>
                    <td class="fw-semibold"><i class="bi bi-tools text-muted me-2"></i><?= e($r['name']) ?></td>
                    <td data-sort="<?= (int)$r['quantity_total'] ?>"><?= (int)$r['quantity_total'] ?></td>
                    <td data-sort="<?= (int)$r['quantity_in_use'] ?>">
                        <div class="d-flex align-items-center gap-2">
                            <span><?= (int)$r['quantity_in_use'] ?></span>
                            <div class="progress flex-grow-1" style="height:6px;max-width:80px;border-radius:99px;">
                                <div class="progress-bar" style="width:<?= $pct ?>%;background:var(--grad-red);"></div>
                            </div>
                        </div>
                    </td>
                    <td data-sort="<?= $rem ?>"><span class="fw-semibold <?= $rem <= 0 ? 'text-danger' : ($rem <= (int)$r['min_stock'] ? 'text-warning' : '') ?>"><?= $rem ?></span></td>
                    <td class="text-muted"><?= (int)$r['min_stock'] ?></td>
                    <td data-sort="<?= $rem ?>"><span class="badge-soft <?= $stClass ?>"><?= $stLabel ?></span></td>
                    <td data-sort="<?= (int)$r['rooms'] ?>"><?= (int)$r['rooms'] ?></td>
                    <td class="text-end"><?= row_actions('equipment', (int)$r['id'], $editData, $r['name'], 'Edit Equipment') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="equipment" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Equipment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="mb-3"><label class="form-label">Name *</label><input class="form-control" name="name" required placeholder="e.g. Smart Board"></div>
        <div class="row g-3">
          <div class="col-6"><label class="form-label">Total quantity *</label><input class="form-control" type="number" min="0" name="quantity_total" value="0" required></div>
          <div class="col-6"><label class="form-label">Min stock alert</label><input class="form-control" type="number" min="0" name="min_stock" value="3"></div>
          <div class="col-12"><label class="form-label">Purchase date</label><input class="form-control" type="date" name="purchase_date"></div>
        </div>
        <small class="text-muted d-block mt-2"><i class="bi bi-info-circle"></i> "In use" is tracked automatically as room requests are approved.</small>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save</button></div>
    </form>
  </div></div>
</div>
<?php require BASE_PATH . '/includes/footer.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. الاستماع لجميع نقرات أزرار التعديل لتعيين الحد الأدنى ديناميكياً
    document.body.addEventListener('click', function(e) {
        const editBtn = e.target.closest('[data-edit]');
        if (editBtn) {
            try {
                const data = JSON.parse(editBtn.getAttribute('data-edit'));
                const totalInput = document.querySelector('input[name="quantity_total"]');
                if (totalInput && data.quantity_in_use !== undefined) {
                    // إجبار حقل الإدخال على ألا يقل عن الكمية المحجوزة
                    totalInput.setAttribute('min', data.quantity_in_use);
                }
            } catch(err) { console.error(err); }
        }
    });

    // 2. الاستماع لأزرار الإضافة (فتح مودال فارغ) لإعادة تعيين الحد الأدنى إلى 0
    document.body.addEventListener('click', function(e) {
        const addBtn = e.target.closest('[data-bs-toggle="modal"]');
        if (addBtn && !addBtn.hasAttribute('data-edit')) {
            const totalInput = document.querySelector('input[name="quantity_total"]');
            if (totalInput) {
                totalInput.setAttribute('min', '0');
            }
        }
    });
});
</script>
