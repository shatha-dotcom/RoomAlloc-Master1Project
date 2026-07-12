<?php
/** Admin · Course detail — import students, AI schedule & rooms, AI actions */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/crud.php';
require_role(ROLE_ADMIN);   // course management is a global (Super Admin) task

$courseId = (int) ($_GET['id'] ?? 0);
$course = db_one(
    'SELECT c.*, d.name AS dept FROM courses c JOIN departments d ON d.id = c.department_id WHERE c.id = ?',
    [$courseId]
);
if (!$course) { flash('Course not found.', 'danger'); redirect('admin/courses.php'); }

$profs = db_all('SELECT u.full_name FROM course_professors cp JOIN users u ON u.id=cp.professor_id WHERE cp.course_id=? ORDER BY u.full_name', [$courseId]);
$sections = db_all(
    "SELECT cs.id, cs.section_name, cs.registered_students, u.full_name AS professor,
            (SELECT COUNT(*) FROM registrations r WHERE r.section_id=cs.id) AS enrolled,
            (SELECT COUNT(*) FROM sessions s WHERE s.section_id=cs.id AND s.status<>'Cancelled') AS sessions
       FROM course_sections cs LEFT JOIN users u ON u.id=cs.professor_id
      WHERE cs.course_id=? ORDER BY cs.section_name", [$courseId]
);
// Course-level enrolment (students belong to the course; sections come later).
$students = db_all(
    "SELECT u.full_name, u.email, cs.section_name
       FROM course_enrollments ce
       JOIN users u ON u.id = ce.student_id
       LEFT JOIN registrations reg ON reg.student_id = ce.student_id
            AND reg.section_id IN (SELECT id FROM course_sections WHERE course_id = ce.course_id)
       LEFT JOIN course_sections cs ON cs.id = reg.section_id
      WHERE ce.course_id = ?
      ORDER BY cs.section_name IS NULL, cs.section_name, u.full_name", [$courseId]
);
$assignedCount = 0;
foreach ($students as $s) { if ($s['section_name'] !== null) { $assignedCount++; } }
$unassignedCount = count($students) - $assignedCount;
$sessRows = db_all(
    "SELECT c.course_code, cs.section_name, s.day_of_week, s.start_time, s.end_time, r.room_number, r.building, u.full_name AS professor
       FROM sessions s JOIN course_sections cs ON cs.id=s.section_id JOIN courses c ON c.id=cs.course_id
       JOIN rooms r ON r.id=s.room_id LEFT JOIN users u ON u.id=cs.professor_id
      WHERE cs.course_id=? AND s.status<>'Cancelled'
      ORDER BY FIELD(s.day_of_week,'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), s.start_time", [$courseId]
);
$justCreated = !empty($_GET['created']);

$pageTitle = $course['course_code'] . ' · Course';
require BASE_PATH . '/includes/header.php';
?>
<div class="d-flex align-items-center gap-2 mb-2">
    <a href="<?= e(BASE_URL) ?>/admin/courses.php" class="btn btn-sm btn-lu-outline"><i class="bi bi-arrow-left"></i></a>
    <h2 class="h4 fw-bold mb-0"><?= e($course['course_code']) ?> — <?= e($course['title']) ?></h2>
    <?php if ($course['is_lab']): ?><span class="badge-soft badge-approved">Lab</span><?php endif; ?>
</div>
<p class="text-muted small mb-3"><?= e($course['dept']) ?> · <?= (int)$course['credit_hours'] ?> credits · Professors: <?= $profs ? e(implode(', ', array_column($profs,'full_name'))) : '—' ?></p>

<?php if ($justCreated): ?>
<div class="alert alert-success d-flex align-items-center gap-2"><i class="bi bi-check-circle-fill"></i>
    <div>Course created! Next: <strong>import students</strong> (an Excel/CSV file), then click <strong>AI Suggest Schedule &amp; Rooms</strong>.</div>
</div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <!-- Import students -->
    <div class="col-lg-6">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-2"><i class="bi bi-file-earmark-excel text-danger"></i> Import Students</h3>
            <p class="small text-muted mb-2">Upload an <strong>.xlsx</strong> or <strong>.csv</strong> — Column A = email, Column B = password. Students are created, sections generated, and everyone enrolled automatically.</p>
            <form id="importForm">
                <input type="hidden" name="course_id" value="<?= $courseId ?>">
                <div class="input-group">
                    <input type="file" class="form-control" name="import_file" accept=".xlsx,.csv,.xls" required>
                    <button class="btn btn-lu" type="submit" id="importBtn"><i class="bi bi-upload"></i> Import</button>
                </div>
            </form>
            <div id="importReport" class="mt-3"></div>
        </div>
    </div>
    <!-- AI Suggest Schedule & Rooms -->
    <div class="col-lg-6">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-2"><i class="bi bi-stars text-danger"></i> AI Suggest Schedule &amp; Rooms</h3>
            <p class="small text-muted mb-2">The AI analyses student counts, room capacities, equipment and availability, then proposes conflict-free rooms &amp; time slots for every section.</p>
            <button class="btn btn-lu" id="suggestBtn"><i class="bi bi-magic"></i> AI Suggest Schedule &amp; Rooms</button>
            <div id="suggestOut" class="mt-3"></div>
        </div>
    </div>
</div>

<!-- AI Actions panel -->
<div class="card-lu p-3 mb-3">
    <h3 class="h6 fw-bold mb-2"><i class="bi bi-robot text-danger"></i> AI Actions</h3>
    <div class="d-flex flex-wrap gap-2 mb-2">
        <?php
        $actions = [
            ['optimize','Optimize Schedule','bi-sliders'],
            ['rooms','Suggest Better Rooms','bi-door-open'],
            ['conflicts','Detect Conflicts','bi-exclamation-triangle'],
            ['balance','Balance Sections','bi-distribute-horizontal'],
            ['capacity','Analyze Capacity','bi-people'],
            ['recommend','Recommend Improvements','bi-lightbulb'],
        ];
        foreach ($actions as [$t,$lbl,$ic]): ?>
        <button class="btn btn-lu-outline btn-sm ai-action" data-topic="<?= $t ?>"><i class="bi <?= $ic ?>"></i> <?= $lbl ?></button>
        <?php endforeach; ?>
    </div>
    <div id="aiActionOut" class="small"></div>
</div>

<div class="row g-3">
    <!-- Sections -->
    <div class="col-lg-6">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-collection text-danger"></i> Sections (<?= count($sections) ?>)</h3>
            <div class="table-responsive">
                <table class="table table-lu table-sm align-middle mb-0">
                    <thead><tr><th>Sec</th><th>Students</th><th>Enrolled</th><th>Professor</th><th>Scheduled</th></tr></thead>
                    <tbody>
                    <?php if (!$sections): ?><tr><td colspan="5" class="text-center text-muted py-3">No sections yet — import students to generate them.</td></tr>
                    <?php else: foreach ($sections as $s): ?>
                        <tr><td class="fw-semibold"><?= e($s['section_name']) ?></td><td><?= (int)$s['registered_students'] ?></td>
                            <td><?= (int)$s['enrolled'] ?></td><td class="small"><?= e($s['professor'] ?? '—') ?></td>
                            <td><?= (int)$s['sessions'] ? '<span class="badge-soft badge-approved">Yes</span>' : '<span class="badge-soft badge-pending">No</span>' ?></td></tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <!-- Sessions -->
    <div class="col-lg-6">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-calendar3 text-danger"></i> Sessions (<?= count($sessRows) ?>)</h3>
            <div class="table-responsive">
                <table class="table table-lu table-sm align-middle mb-0">
                    <thead><tr><th>Sec</th><th>Day</th><th>Time</th><th>Room</th></tr></thead>
                    <tbody>
                    <?php if (!$sessRows): ?><tr><td colspan="4" class="text-center text-muted py-3">No sessions yet.</td></tr>
                    <?php else: foreach ($sessRows as $s): ?>
                        <tr><td><?= e($s['section_name']) ?></td><td class="small"><?= e($s['day_of_week']) ?></td>
                            <td class="small"><?= e(fmt_time($s['start_time'])) ?>–<?= e(fmt_time($s['end_time'])) ?></td>
                            <td><span class="fw-semibold"><?= e($s['room_number']) ?></span></td></tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Students -->
<div class="card-lu p-3 mt-3">
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h3 class="h6 fw-bold mb-0"><i class="bi bi-people text-danger"></i> Enrolled Students (<?= count($students) ?>)
            <span class="badge-soft badge-approved ms-1"><?= $assignedCount ?> assigned</span>
            <?php if ($unassignedCount): ?><span class="badge-soft badge-pending ms-1"><?= $unassignedCount ?> unassigned</span><?php endif; ?>
        </h3>
        <input id="stuSearch" class="form-control form-control-sm" style="max-width:260px" type="search" placeholder="Search students…">
    </div>
    <div class="table-responsive" style="max-height:360px;overflow:auto;">
        <table class="table table-lu table-sm align-middle mb-0" id="stuTable">
            <thead><tr><th>Name</th><th>Email</th><th>Section</th></tr></thead>
            <tbody>
            <?php if (!$students): ?><tr><td colspan="3" class="text-center text-muted py-3">No students enrolled yet — import a list above.</td></tr>
            <?php else: foreach ($students as $s): ?>
                <tr><td class="fw-semibold"><?= e($s['full_name']) ?></td><td class="small text-muted"><?= e($s['email']) ?></td>
                    <td><?= $s['section_name'] !== null ? e($s['section_name']) : '<span class="badge-soft badge-pending">Unassigned</span>' ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Student picker for an edited section -->
<div class="modal fade" id="stuPickModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content border-0">
    <div class="modal-header"><h5 class="modal-title"><i class="bi bi-people text-danger"></i> Choose students — <span id="pickSecLabel"></span></h5>
      <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
      <div class="d-flex gap-2 mb-2">
        <input type="search" class="form-control form-control-sm" id="pickSearch" placeholder="Search students…">
        <button type="button" class="btn btn-sm btn-lu-outline" id="pickFill">Fill to capacity</button>
        <button type="button" class="btn btn-sm btn-lu-outline" id="pickClear">Clear</button>
      </div>
      <div class="small text-muted mb-2"><strong><span id="pickCount">0</span></strong> selected · room capacity <strong><span id="pickCap">0</span></strong>
        · <span class="text-danger">red = busy at this time</span> · <span class="text-muted">grey = already in another section</span></div>
      <div id="pickList" style="max-height:340px;overflow:auto;"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
      <button type="button" class="btn btn-lu" id="pickSave">Save Selection</button></div>
  </div></div>
</div>

<?php
$pageInlineJs = <<<'JS'
const CID = document.querySelector('input[name=course_id]').value;

// --- Excel/CSV import (multipart) ---
document.getElementById('importForm').addEventListener('submit', async function (e) {
    e.preventDefault();
    const btn = document.getElementById('importBtn');
    LU.loading(btn, true, 'Importing…');
    const fd = new FormData(this);
    fd.append('csrf_token', LU.csrf);
    try {
        const res = await fetch(LU.url('ajax/import_students.php'), { method:'POST', headers:{'X-CSRF-Token':LU.csrf,'X-Requested-With':'XMLHttpRequest'}, body: fd });
        const r = await res.json();
        LU.loading(btn, false);
        const out = document.getElementById('importReport');
        if (!r.success) { out.innerHTML = `<div class="alert alert-danger small mb-0">${r.message}</div>`; return; }
        const d = r.data;
        out.innerHTML = `<div class="alert alert-success small mb-2">${r.message}</div>
          <div class="row g-2 text-center">
            ${statTile('Total rows', d.total)}${statTile('Created', d.created)}${statTile('Duplicates', d.duplicates)}${statTile('Failed', d.failed)}${statTile('Enrolled', d.enrolled)}${statTile('Sections', d.sections)}
          </div>${d.errors && d.errors.length ? `<div class="small text-danger mt-2">${d.errors.map(x=>'• '+x).join('<br>')}</div>`:''}`;
        setTimeout(()=>location.reload(), 1600);
    } catch (e) { LU.loading(btn, false); LU.toast('Import failed.', 'danger'); }
});
function statTile(label, val) {
    return `<div class="col"><div class="border rounded p-2"><div class="fw-bold" style="color:var(--lu-red)">${val}</div><div class="text-muted" style="font-size:.7rem">${label}</div></div></div>`;
}

/* =====================================================================
   AI Suggest Schedule & Rooms — the suggestion is fully EDITABLE:
   room, day, time, professor and the exact students of each section.
   ===================================================================== */
let PLAN = null;      // { parts, rooms, professors, students, busy, slots, days }
let pickRow = -1;     // row being edited in the student modal

const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
const hhmm = t => (t || '').slice(0, 5);

document.getElementById('suggestBtn').addEventListener('click', async function () {
    LU.loading(this, true, 'Analysing…');
    const r = await LU.post('ajax/course_ai.php', { course_id: CID, action: 'suggest_schedule' });
    LU.loading(this, false);
    const out = document.getElementById('suggestOut');
    if (!r.success) { out.innerHTML = `<div class="alert alert-warning small mb-0">${r.message}</div>`; return; }
    const d = r.data;

    if (d.mode !== 'plan') {   // course already has sessions — old read-only path
        if (!d.assignments.length) { out.innerHTML = `<div class="alert alert-info small mb-0">Every section is already scheduled.</div>`; return; }
        out.innerHTML = `<div class="alert alert-light border small">${d.narration}</div>`;
        return;
    }

    if (!d.ok) { out.innerHTML = `<div class="alert alert-warning small mb-0">${d.reason}</div>`; return; }

    PLAN = d;
    PLAN.parts = d.parts.map(p => ({
        room_id: p.room_id, day: p.day, start: p.start, end: p.end,
        professor_id: p.professor_id, student_ids: p.student_ids.slice(),
        install: p.install || [],
    }));
    renderEditor();
});

function roomById(id) { return PLAN.rooms.find(r => r.id == id) || { capacity: 0, room_number: '?' }; }

/** Students busy (from another course) at this day/time. */
function busyAt(sid, day, start, end) {
    const iv = PLAN.busy[sid] || [];
    return iv.some(([d, s, e]) => d === day && start < e && s < end);
}
/** Which row (other than `skip`) already holds this student? */
function rowOf(sid, skip) {
    for (let i = 0; i < PLAN.parts.length; i++) if (i !== skip && PLAN.parts[i].student_ids.includes(sid)) return i;
    return -1;
}

function renderEditor() {
    const out = document.getElementById('suggestOut');
    const assigned = new Set(PLAN.parts.flatMap(p => p.student_ids));
    const unassigned = PLAN.students.filter(s => !assigned.has(s.id)).length;

    let rows = PLAN.parts.map((p, i) => {
        const room = roomById(p.room_id);
        const over = p.student_ids.length > room.capacity;
        const clashes = p.student_ids.filter(sid => busyAt(sid, p.day, p.start, p.end)).length;
        return `<tr>
          <td class="fw-semibold">${LETTERS[i] || i + 1}</td>
          <td><select class="form-select form-select-sm" data-f="room_id" data-i="${i}">
            ${PLAN.rooms.map(r => `<option value="${r.id}" ${r.id == p.room_id ? 'selected' : ''}>${r.room_number} (cap ${r.capacity})</option>`).join('')}
          </select>
          ${(p.install && p.install.length) ? `<div class="small text-success"><i class="bi bi-box-seam"></i> will fit ${p.install.map(x=>x.name).join(', ')} from stock</div>` : ''}</td>
          <td><select class="form-select form-select-sm" data-f="day" data-i="${i}">
            ${PLAN.days.map(d => `<option ${d === p.day ? 'selected' : ''}>${d}</option>`).join('')}
          </select></td>
          <td><select class="form-select form-select-sm" data-f="slot" data-i="${i}">
            ${PLAN.slots.map(s => `<option value="${s[0]}|${s[1]}" ${s[0] === p.start ? 'selected' : ''}>${hhmm(s[0])}–${hhmm(s[1])}</option>`).join('')}
          </select></td>
          <td><select class="form-select form-select-sm" data-f="professor_id" data-i="${i}">
            <option value="">— none —</option>
            ${PLAN.professors.map(pr => `<option value="${pr.id}" ${pr.id == p.professor_id ? 'selected' : ''}>${pr.name}</option>`).join('')}
          </select></td>
          <td class="text-nowrap">
            <span class="${over ? 'text-danger fw-bold' : ''}">${p.student_ids.length}</span>/${room.capacity}
            <button type="button" class="btn btn-sm btn-lu-outline ms-1" data-pick="${i}"><i class="bi bi-people"></i></button>
            ${clashes ? `<div class="small text-danger">${clashes} clash</div>` : ''}
          </td>
          <td><button type="button" class="btn btn-sm btn-outline-danger" data-del="${i}"><i class="bi bi-trash"></i></button></td>
        </tr>`;
    }).join('');

    out.innerHTML = `
      <div class="alert alert-light border small"><i class="bi bi-stars text-danger"></i> ${PLAN.narration}
        <span class="badge bg-light text-muted">${PLAN.provider === 'groq' ? 'Groq AI' : 'Rule-based'}</span></div>
      <div class="small text-muted mb-1">Edit anything below — room, day, time, professor, even which students sit in each section.</div>
      <div class="table-responsive"><table class="table table-sm table-lu align-middle">
        <thead><tr><th>Sec</th><th>Room</th><th>Day</th><th>Time</th><th>Professor</th><th>Students</th><th></th></tr></thead>
        <tbody>${rows}</tbody></table></div>
      <div class="d-flex flex-wrap gap-2 align-items-center">
        <button type="button" class="btn btn-sm btn-lu-outline" id="addRowBtn"><i class="bi bi-plus-lg"></i> Add Section</button>
        <button type="button" class="btn btn-lu btn-sm" id="confirmBtn"><i class="bi bi-check2-circle"></i> Confirm & Create</button>
        ${unassigned ? `<span class="badge-soft badge-pending">${unassigned} student(s) unassigned</span>` : `<span class="badge-soft badge-approved">All students assigned</span>`}
      </div>`;

    out.querySelectorAll('select[data-f]').forEach(sel => sel.addEventListener('change', function () {
        const i = +this.dataset.i, f = this.dataset.f;
        if (f === 'slot') { const [s, e] = this.value.split('|'); PLAN.parts[i].start = s; PLAN.parts[i].end = e; }
        else if (f === 'professor_id') { PLAN.parts[i].professor_id = this.value ? +this.value : null; }
        else { PLAN.parts[i][f] = (f === 'room_id') ? +this.value : this.value; }
        renderEditor();
    }));
    out.querySelectorAll('[data-pick]').forEach(b => b.addEventListener('click', () => openPicker(+b.dataset.pick)));
    out.querySelectorAll('[data-del]').forEach(b => b.addEventListener('click', () => { PLAN.parts.splice(+b.dataset.del, 1); renderEditor(); }));
    document.getElementById('addRowBtn').addEventListener('click', () => {
        PLAN.parts.push({ room_id: PLAN.rooms[0].id, day: PLAN.days[0], start: PLAN.slots[0][0], end: PLAN.slots[0][1],
                          professor_id: PLAN.professors[0] ? PLAN.professors[0].id : null, student_ids: [] });
        renderEditor();
    });
    document.getElementById('confirmBtn').addEventListener('click', confirmPlan);
}

/* ---- Student picker ---- */
function openPicker(i) {
    pickRow = i;
    const p = PLAN.parts[i];
    document.getElementById('pickSecLabel').textContent = `Section ${LETTERS[i] || i + 1} · ${p.day} ${hhmm(p.start)}`;
    document.getElementById('pickCap').textContent = roomById(p.room_id).capacity;
    renderPickList();
    bootstrap.Modal.getOrCreateInstance(document.getElementById('stuPickModal')).show();
}
function renderPickList() {
    const p = PLAN.parts[pickRow];
    const q = (document.getElementById('pickSearch').value || '').toLowerCase();
    const sel = new Set(p.student_ids);
    document.getElementById('pickList').innerHTML = PLAN.students.map(s => {
        if (q && !(s.name + ' ' + s.email).toLowerCase().includes(q)) return '';
        const other = rowOf(s.id, pickRow);
        const clash = busyAt(s.id, p.day, p.start, p.end);
        const dis = other >= 0;
        return `<div class="form-check">
          <input class="form-check-input pickCb" type="checkbox" value="${s.id}" id="pk${s.id}" ${sel.has(s.id) ? 'checked' : ''} ${dis ? 'disabled' : ''}>
          <label class="form-check-label small ${clash ? 'text-danger' : (dis ? 'text-muted' : '')}" for="pk${s.id}">
            ${s.name} <span class="text-muted">${s.email}</span>
            ${clash ? '<i class="bi bi-exclamation-triangle-fill ms-1"></i> busy' : ''}
            ${dis ? `<span class="text-muted">· in section ${LETTERS[other]}</span>` : ''}
          </label></div>`;
    }).join('');
    document.getElementById('pickCount').textContent = p.student_ids.length;
    document.getElementById('pickList').querySelectorAll('.pickCb').forEach(cb => cb.addEventListener('change', function () {
        const id = +this.value;
        if (this.checked) { if (!p.student_ids.includes(id)) p.student_ids.push(id); }
        else p.student_ids = p.student_ids.filter(x => x !== id);
        document.getElementById('pickCount').textContent = p.student_ids.length;
    }));
}
document.getElementById('pickSearch').addEventListener('input', renderPickList);
document.getElementById('pickClear').addEventListener('click', () => { PLAN.parts[pickRow].student_ids = []; renderPickList(); });
document.getElementById('pickFill').addEventListener('click', () => {
    const p = PLAN.parts[pickRow], cap = roomById(p.room_id).capacity;
    PLAN.students.forEach(s => {
        if (p.student_ids.length >= cap) return;
        if (p.student_ids.includes(s.id)) return;
        if (rowOf(s.id, pickRow) >= 0) return;
        if (busyAt(s.id, p.day, p.start, p.end)) return;
        p.student_ids.push(s.id);
    });
    renderPickList();
});
document.getElementById('pickSave').addEventListener('click', () => {
    bootstrap.Modal.getInstance(document.getElementById('stuPickModal')).hide();
    renderEditor();
});

/* ---- Confirm the (edited) plan ---- */
async function confirmPlan() {
    const btn = document.getElementById('confirmBtn');
    if (!PLAN.parts.length) { LU.toast('Add at least one section.', 'warning'); return; }
    LU.loading(btn, true, 'Creating…');
    const payload = { course_id: CID, action: 'confirm_schedule' };
    PLAN.parts.forEach((p, i) => {
        payload[`parts[${i}][room_id]`] = p.room_id;
        payload[`parts[${i}][day]`] = p.day;
        payload[`parts[${i}][start]`] = p.start;
        payload[`parts[${i}][end]`] = p.end;
        payload[`parts[${i}][professor_id]`] = p.professor_id || '';
        payload[`parts[${i}][students]`] = p.student_ids.join(',');   // CSV keeps the POST small
    });
    const c = await LU.post('ajax/course_ai.php', payload);
    LU.loading(btn, false);
    if (c.success) { sessionStorage.setItem('lu_flash', JSON.stringify({ m: c.message, t: 'success' })); location.reload(); }
    else { document.getElementById('suggestOut').insertAdjacentHTML('afterbegin',
        `<div class="alert alert-danger small" style="white-space:pre-line">${c.message}</div>`); }
}

// --- AI Actions ---
document.querySelectorAll('.ai-action').forEach(b => b.addEventListener('click', async function () {
    LU.loading(this, true, '…');
    const r = await LU.post('ajax/course_ai.php', { course_id: CID, action: 'analyze', topic: this.dataset.topic });
    LU.loading(this, false);
    const out = document.getElementById('aiActionOut');
    if (r.success) out.innerHTML = `<div class="alert alert-light border mb-0"><strong>${this.textContent.trim()}:</strong> ${r.data.answer.replace(/</g,'&lt;')} <span class="badge bg-light text-muted">${r.data.provider==='groq'?'Groq AI':'Rule-based'}</span></div>`;
    else LU.toast(r.message, 'danger');
}));

// --- Student search ---
document.getElementById('stuSearch').addEventListener('input', function () {
    const q = this.value.trim().toLowerCase();
    document.querySelectorAll('#stuTable tbody tr').forEach(tr => tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none');
});

// post-reload flash
const f = sessionStorage.getItem('lu_flash');
if (f) { sessionStorage.removeItem('lu_flash'); try { const o = JSON.parse(f); LU.toast(o.m, o.t); } catch(e){} }
JS;
require BASE_PATH . '/includes/footer.php';
?>
