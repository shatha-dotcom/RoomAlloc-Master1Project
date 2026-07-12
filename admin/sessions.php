<?php
/** Admin · Manage Sessions (timetable) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_admin();

[$__cs, $__cp] = campus_scope('r.campus');
$rows = db_all(
    "SELECT s.*, c.course_code, cs.section_name, u.full_name AS professor,
            r.room_number, r.building, cs.registered_students, r.capacity
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN courses c          ON c.id  = cs.course_id
       LEFT JOIN users u       ON u.id  = cs.professor_id
       JOIN rooms r            ON r.id  = s.room_id
      WHERE {$__cs}
      ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.start_time",
    $__cp
);
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

$pageTitle = 'Sessions';
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div><h2 class="h4 fw-bold mb-0">Sessions</h2><p class="text-muted mb-0 small">The official timetable. Hard constraints are enforced on save.</p></div>
    <button class="btn btn-lu" data-bs-toggle="modal" data-bs-target="#crudModal" data-add="#crudForm" data-add-title="Add Session">
        <i class="bi bi-calendar-plus"></i> Add Session
    </button>
</div>

<div class="card-lu p-3">
    <div class="mb-3" style="max-width:340px;"><input id="search" class="form-control" type="search" placeholder="Search sessions…"></div>
    <div class="table-responsive">
        <table class="table table-lu align-middle" data-datatable data-search="#search" data-pager="#pager" data-page-size="12">
            <thead><tr><th>Course</th><th>Sec</th><th>Professor</th><th>Day</th><th>Time</th><th>Room</th><th>Fill</th><th>Status</th><th data-sort="false" class="text-end">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r):
                $editData = ['id'=>$r['id'],'section_id'=>$r['section_id'],'room_id'=>$r['room_id'],'day_of_week'=>$r['day_of_week'],
                    'start_time'=>substr($r['start_time'],0,5),'end_time'=>substr($r['end_time'],0,5),'status'=>$r['status']];
                $badge = ['Pending'=>'badge-pending','Approved'=>'badge-approved','Cancelled'=>'badge-cancelled'][$r['status']] ?? 'badge-pending';
                $fill = (int)$r['capacity'] ? round($r['registered_students']/$r['capacity']*100) : 0; ?>
                <tr>
                    <td class="fw-semibold"><?= e($r['course_code']) ?></td>
                    <td><?= e($r['section_name']) ?></td>
                    <td class="small"><?= e($r['professor'] ?? '—') ?></td>
                    <td><?= e($r['day_of_week']) ?></td>
                    <td class="small" data-sort="<?= e($r['start_time']) ?>"><?= e(fmt_time($r['start_time'])) ?>–<?= e(fmt_time($r['end_time'])) ?></td>
                    <td><span class="fw-semibold"><?= e($r['room_number']) ?></span> <small class="text-muted"><?= e($r['building']) ?></small></td>
                    <td data-sort="<?= $fill ?>"><small><?= (int)$r['registered_students'] ?>/<?= (int)$r['capacity'] ?></small></td>
                    <td><span class="badge-soft <?= $badge ?>"><?= e($r['status']) ?></span></td>
                    <td class="text-end"><?= row_actions('session', (int)$r['id'], $editData, $r['course_code'].' '.$r['day_of_week'], 'Edit Session') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <nav><ul id="pager" class="pagination pagination-sm justify-content-center mb-0 mt-3"></ul></nav>
</div>

<div class="modal fade" id="crudModal" tabindex="-1">
  <div class="modal-dialog modal-lg"><div class="modal-content border-0">
    <form class="crud-form" id="crudForm" data-entity="session" data-title="#crudTitle">
      <div class="modal-header"><h5 class="modal-title" id="crudTitle">Add Session</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="alert alert-light border small mb-3"><i class="bi bi-shield-check text-success"></i> Capacity, equipment, and room/professor time conflicts are validated automatically.</div>
        <div class="row g-3">
          <div class="col-md-6"><label class="form-label">Section *</label><select class="form-select" name="section_id" required><?= section_options() ?></select></div>
          <div class="col-md-3"><label class="form-label">Day *</label><select class="form-select" name="day_of_week" required><?= options(array_map(fn($d)=>['v'=>$d], $days), 'v', 'v') ?></select></div>
          <div class="col-md-3 d-flex align-items-end"><button type="button" class="btn btn-lu-outline w-100" id="suggestRoomBtn"><i class="bi bi-stars"></i> Suggest Best Room</button></div>
          <div class="col-md-3"><label class="form-label">Start *</label><input class="form-control" type="time" name="start_time" required></div>
          <div class="col-md-3"><label class="form-label">End *</label><input class="form-control" type="time" name="end_time" required></div>
          <div class="col-md-3"><label class="form-label">Room *</label><select class="form-select" name="room_id" required><?= room_options() ?></select></div>
          <div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><option>Approved</option><option>Pending</option><option>Cancelled</option></select></div>
          <div class="col-12"><div id="roomSuggest" class="small"></div></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-lu">Save Session</button></div>
    </form>
  </div></div>
</div>
<?php
$pageInlineJs = <<<'JS'
document.getElementById('suggestRoomBtn').addEventListener('click', async function () {
    const form = document.getElementById('crudForm');
    const data = {
        section_id: form.section_id.value, day: form.day_of_week.value,
        start_time: form.start_time.value, end_time: form.end_time.value,
    };
    if (!data.section_id || !data.start_time || !data.end_time) { LU.toast('Pick a section, day, start and end time first.', 'warning'); return; }
    LU.loading(this, true, 'Thinking…');
    const r = await LU.post('ajax/admin_suggest_room.php', data);
    LU.loading(this, false);
    const out = document.getElementById('roomSuggest');
    if (!r.success) { out.innerHTML = `<div class="alert alert-warning small mb-0">${r.message}</div>`; return; }
    const d = r.data;

    if (d.mode === 'none') { out.innerHTML = `<div class="alert alert-warning small mb-0">${d.reason}</div>`; return; }

    if (d.mode === 'single') {
        form.room_id.value = d.best.id;   // auto-select the recommended room
        const chip = (rm, best) => `<button type="button" class="btn btn-sm ${best?'btn-lu':'btn-lu-outline'} me-1 mb-1 pickRoom" data-id="${rm.id}">
            ${best?'<i class="bi bi-star-fill"></i> ':''}${rm.room_number} · cap ${rm.capacity} · ${rm.empty_seats} empty</button>`;
        out.innerHTML = `<div class="alert alert-light border small mb-1"><i class="bi bi-stars text-danger"></i> ${d.registered} students fit in one room. Best pick:</div>`
            + chip(d.best, true) + d.alternatives.map(a=>chip(a,false)).join('');
        out.querySelectorAll('.pickRoom').forEach(b => b.addEventListener('click', () => { form.room_id.value = b.dataset.id; LU.toast('Room selected.', 'success', 1200); }));
        return;
    }

    // mode === 'split' — no single room fits, show the multi-room plan.
    let rows = d.parts.map(p => `<tr><td class="fw-semibold">${p.room.room_number}</td><td>cap ${p.room.capacity}</td><td><span class="badge bg-danger">${p.students} students</span></td></tr>`).join('');
    out.innerHTML = `<div class="alert alert-info small mb-2"><i class="bi bi-diagram-3 text-danger"></i>
        <strong>${d.registered} students don't fit in one room.</strong> Suggested split across ${d.parts.length} rooms:</div>
        <table class="table table-sm table-lu mb-2"><thead><tr><th>Room</th><th>Capacity</th><th>Assigned</th></tr></thead><tbody>${rows}</tbody></table>
        <button type="button" class="btn btn-lu btn-sm" id="createSplitBtn"><i class="bi bi-check2-circle"></i> Create ${d.parts.length} Split Sessions</button>
        <div class="small text-muted mt-1">This splits the section into ${d.parts.length} sub-sections (one per room) and schedules each conflict-free.</div>`;
    document.getElementById('createSplitBtn').addEventListener('click', async function () {
        if (!confirm(`Split "${d.registered} students" into ${d.parts.length} rooms and create sessions?`)) return;
        LU.loading(this, true, 'Creating…');
        const payload = { section_id: data.section_id, day: data.day, start_time: data.start_time, end_time: data.end_time };
        d.parts.forEach((p, i) => { payload[`parts[${i}][room_id]`] = p.room.id; payload[`parts[${i}][students]`] = p.students; });
        const res = await LU.post('ajax/create_split_sessions.php', payload);
        LU.loading(this, false);
        if (res.success) {
            sessionStorage.setItem('lu_flash', JSON.stringify({ m: res.message, t: 'success' }));
            location.reload();
        } else LU.toast(res.message, 'danger');
    });
});
JS;
require BASE_PATH . '/includes/footer.php';
?>
