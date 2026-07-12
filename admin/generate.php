<?php
/** Admin · Generate Semester Schedule (preview + commit) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_role(ROLE_ADMIN);

$unscheduledCount = (int) db_scalar(
    "SELECT COUNT(*) FROM course_sections WHERE id NOT IN (SELECT section_id FROM sessions WHERE status <> 'Cancelled')"
);

$pageTitle = 'Generate Schedule';
require BASE_PATH . '/includes/header.php';
?>
<div class="page-hero mb-4">
    <h2 class="h3 fw-bold mb-1"><i class="bi bi-magic"></i> Semester Schedule Generator</h2>
    <p class="mb-0 opacity-75">Automatically place every unscheduled section in the best-fitting room and slot — respecting all hard constraints.</p>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-2">How it works</h3>
            <p class="small text-muted mb-2">The engine places sections hardest-first and scores every candidate room/slot by the five optimization priorities:</p>
            <ol class="small text-muted mb-0">
                <li>Minimize empty seats (smallest fitting room)</li>
                <li>Respect each section's preferred time</li>
                <li>Reduce a professor's building movement per day</li>
                <li>Balance utilization across rooms</li>
                <li>Keep large halls free for large classes</li>
            </ol>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-lu stat-card h-100">
            <div class="stat-icon bg-grad-amber"><i class="bi bi-calendar-x"></i></div>
            <div>
                <div class="stat-value" id="unschedCount"><?= $unscheduledCount ?></div>
                <div class="stat-label">Sections without a session</div>
            </div>
        </div>
    </div>
</div>

<div class="card-lu p-3 mb-4">
    <div class="d-flex flex-wrap align-items-center gap-3">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="incSat">
            <label class="form-check-label small" for="incSat">Allow Saturday slots</label>
        </div>
        <button class="btn btn-lu-outline" id="previewBtn"><i class="bi bi-eye"></i> Generate Preview</button>
        <button class="btn btn-lu" id="commitBtn" disabled><i class="bi bi-check2-circle"></i> Commit to Timetable</button>
        <span class="text-muted small ms-auto"><i class="bi bi-info-circle"></i> Preview changes nothing until you commit.</span>
    </div>
</div>

<!-- Summary -->
<div id="summary" class="row g-3 mb-4 d-none"></div>

<!-- Results -->
<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-lu p-3 h-100 d-none" id="assignCard">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-check-circle text-success"></i> Proposed Assignments</h3>
            <div class="table-responsive" style="max-height:460px;overflow:auto;">
                <table class="table table-lu table-sm align-middle">
                    <thead><tr><th>Course</th><th>Room</th><th>Slot</th><th>Fit</th></tr></thead>
                    <tbody id="assignBody"></tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-lu p-3 h-100 d-none" id="unschedCard">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-exclamation-triangle text-warning"></i> Could Not Schedule</h3>
            <div id="unschedBody"></div>
        </div>
    </div>
</div>

<?php
$pageInlineJs = <<<'JS'
let hasPlan = false;

async function run(mode) {
    const btn = mode === 'commit' ? document.getElementById('commitBtn') : document.getElementById('previewBtn');
    LU.loading(btn, true, mode === 'commit' ? 'Committing…' : 'Generating…');
    try {
        const res = await LU.post('ajax/generate_schedule.php', {
            mode, include_saturday: document.getElementById('incSat').checked ? 1 : 0,
        });
        LU.loading(btn, false);
        if (!res.success) { LU.toast(res.message, 'danger'); return; }

        if (mode === 'commit') {
            LU.toast(res.message, 'success');
            document.getElementById('commitBtn').disabled = true;
            setTimeout(() => location.reload(), 1200);
            return;
        }
        render(res.data);
    } catch (e) { LU.loading(btn, false); LU.toast('Server error. Please retry.', 'danger'); }
}

function render(d) {
    const s = d.summary;
    const cards = [
        ['To schedule', s.to_schedule, 'bg-grad-slate', 'bi-list-task'],
        ['Scheduled', s.scheduled, 'bg-grad-green', 'bi-check2'],
        ['Unscheduled', s.unscheduled, 'bg-grad-amber', 'bi-x'],
        ['Avg empty seats', s.avg_empty, 'bg-grad-red', 'bi-people'],
        ['Preferred honored', s.pref_honored, 'bg-grad-blue', 'bi-clock'],
    ];
    const sum = document.getElementById('summary');
    sum.className = 'row g-3 mb-4';
    sum.innerHTML = cards.map(([l, v, g, i]) => `
        <div class="col"><div class="card-lu stat-card h-100">
            <div class="stat-icon ${g}"><i class="bi ${i}"></i></div>
            <div><div class="stat-value">${v}</div><div class="stat-label">${l}</div></div>
        </div></div>`).join('');

    const abody = document.getElementById('assignBody');
    abody.innerHTML = d.assignments.map(a => `
        <tr>
            <td class="small fw-semibold">${a.course}</td>
            <td class="small">${a.room}</td>
            <td class="small">${a.day.slice(0,3)} ${a.start_time.slice(0,5)}${a.preferred ? ' <i class=\"bi bi-star-fill text-warning\" title=\"preferred slot\"></i>' : ''}</td>
            <td class="small">${a.registered}/${a.capacity} <span class="text-muted">(${a.empty_seats} empty)</span></td>
        </tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted py-3">Nothing to schedule — every section already has a session.</td></tr>';
    document.getElementById('assignCard').classList.remove('d-none');

    const ubody = document.getElementById('unschedBody');
    if (d.unscheduled.length) {
        ubody.innerHTML = d.unscheduled.map(u => `
            <div class="border-bottom py-2">
                <div class="fw-semibold small">${u.course}</div>
                <div class="small text-muted">${u.registered} students · ${u.reason}</div>
            </div>`).join('');
    } else {
        ubody.innerHTML = '<div class="text-center text-success py-3"><i class="bi bi-check-circle"></i> Every section was placed.</div>';
    }
    document.getElementById('unschedCard').classList.remove('d-none');

    hasPlan = d.assignments.length > 0;
    document.getElementById('commitBtn').disabled = !hasPlan;
}

document.getElementById('previewBtn').addEventListener('click', () => run('preview'));
document.getElementById('commitBtn').addEventListener('click', () => {
    if (confirm('Commit the proposed schedule? This adds approved sessions to the official timetable.')) run('commit');
});
JS;
require BASE_PATH . '/includes/footer.php';
?>
