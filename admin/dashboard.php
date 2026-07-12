<?php
/**
 * Admin dashboard — KPI cards, analytics charts, quick actions, recent activity.
 * All figures come live from the database.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_admin();

/* ---- Campus scoping (Super Admin: all campuses; Campus Admin: theirs) ---- */
[$uCs, $uCp]   = campus_scope('campus');    // users.campus
[$rmCs, $rmCp] = campus_scope('campus');    // rooms.campus
[$rCs, $rCp]   = campus_scope('r.campus');  // rooms via join
[$puCs, $puCp] = campus_scope('u.campus');  // professor via join

/* ---- KPI counts ---------------------------------------------------- */
$kpi = [
    'professors' => (int) db_scalar("SELECT COUNT(*) FROM users WHERE role = 'Professor' AND {$uCs}", $uCp),
    'students'   => (int) db_scalar("SELECT COUNT(*) FROM users WHERE role = 'Student' AND {$uCs}", $uCp),
    'courses'    => (int) db_scalar("SELECT COUNT(*) FROM courses"),
    'sections'   => (int) db_scalar("SELECT COUNT(*) FROM course_sections"),
    'rooms'      => (int) db_scalar("SELECT COUNT(*) FROM rooms WHERE {$rmCs}", $rmCp),
    'sessions'   => (int) db_scalar("SELECT COUNT(*) FROM sessions s JOIN rooms r ON r.id=s.room_id WHERE {$rCs}", $rCp),
    'unscheduled'=> (int) db_scalar("SELECT COUNT(*) FROM course_sections cs WHERE cs.id NOT IN (SELECT section_id FROM sessions WHERE status<>'Cancelled')"),
    'depts'      => (int) db_scalar("SELECT COUNT(*) FROM departments"),
];

/* ---- Seat utilization (approved sessions) -------------------------- */
$util = db_one(
    "SELECT COALESCE(SUM(cs.registered_students),0) AS seated,
            COALESCE(SUM(r.capacity),0)             AS capacity
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN rooms r            ON r.id  = s.room_id
      WHERE s.status = 'Approved' AND {$rCs}",
    $rCp
);
$capacity   = (int) $util['capacity'];
$seated     = (int) $util['seated'];
$emptySeats = max(0, $capacity - $seated);
$utilPct    = $capacity > 0 ? round($seated / $capacity * 100) : 0;

/* ---- Chart: sessions per weekday ----------------------------------- */
$days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$byDayRaw = db_all("SELECT s.day_of_week, COUNT(*) c FROM sessions s JOIN rooms r ON r.id=s.room_id WHERE {$rCs} GROUP BY s.day_of_week", $rCp);
$byDayMap = array_column($byDayRaw, 'c', 'day_of_week');
$byDay = array_map(fn($d) => (int) ($byDayMap[$d] ?? 0), $days);

/* ---- Chart: rooms by type ------------------------------------------ */
$byType = db_all("SELECT room_type, COUNT(*) c FROM rooms WHERE {$rmCs} GROUP BY room_type ORDER BY c DESC", $rmCp);

/* ---- Chart: sessions per campus ------------------------------------ */
$byCampus = db_all(
    "SELECT r.campus, COUNT(*) c FROM sessions s JOIN rooms r ON r.id = s.room_id
      WHERE {$rCs} GROUP BY r.campus ORDER BY c DESC", $rCp
);

/* ---- Chart: top 5 busiest professors ------------------------------- */
$busiest = db_all(
    "SELECT u.full_name, COUNT(s.id) c
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN users u            ON u.id  = cs.professor_id
       JOIN rooms r            ON r.id  = s.room_id
      WHERE {$rCs}
      GROUP BY u.id, u.full_name
      ORDER BY c DESC LIMIT 5", $rCp
);

/* ---- Recent sessions ----------------------------------------------- */
$recent = db_all(
    "SELECT s.status, s.day_of_week, s.start_time, c.course_code, c.title,
            u.full_name AS professor, r.room_number
       FROM sessions s
       JOIN course_sections cs ON cs.id = s.section_id
       JOIN courses c          ON c.id  = cs.course_id
       JOIN rooms r            ON r.id  = s.room_id
       LEFT JOIN users u       ON u.id  = cs.professor_id
      WHERE {$rCs}
      ORDER BY s.id DESC
      LIMIT 6", $rCp
);

$pageTitle = 'Dashboard';
$useCharts = true;
require BASE_PATH . '/includes/header.php';
?>

<!-- Welcome hero -->
<div class="page-hero mb-4 d-flex flex-wrap align-items-center justify-content-between gap-3">
    <div>
        <h2 class="h3 fw-bold mb-1">Welcome back, <?= e(current_user()['full_name']) ?> 👋</h2>
        <p class="mb-0 opacity-75">Here's what's happening across the Lebanese University campuses today.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/admin/generate.php" class="btn btn-light fw-semibold">
            <i class="bi bi-magic"></i> Generate Schedule
            <?php if ($kpi['unscheduled']): ?><span class="badge bg-danger ms-1"><?= $kpi['unscheduled'] ?></span><?php endif; ?>
        </a>
        <a href="<?= e(BASE_URL) ?>/admin/sessions.php" class="btn btn-light fw-semibold">
            <i class="bi bi-calendar-plus"></i> Sessions
        </a>
    </div>
</div>

<!-- KPI cards -->
<div class="row g-3 mb-4">
    <?php
    $cards = [
        ['Professors', $kpi['professors'], 'bi-person-video3', 'bg-grad-red'],
        ['Students',   $kpi['students'],   'bi-mortarboard',   'bg-grad-blue'],
        ['Courses',    $kpi['courses'],    'bi-journal-bookmark', 'bg-grad-green'],
        ['Sections',   $kpi['sections'],   'bi-collection',    'bg-grad-slate'],
        ['Rooms',      $kpi['rooms'],      'bi-door-open',     'bg-grad-amber'],
        ['Sessions',   $kpi['sessions'],   'bi-calendar3',     'bg-grad-blue'],
    ];
    foreach ($cards as [$label, $value, $icon, $grad]): ?>
    <div class="col-6 col-lg-2">
        <div class="card-lu stat-card hover-raise h-100">
            <div class="stat-icon <?= $grad ?>"><i class="bi <?= $icon ?>"></i></div>
            <div>
                <div class="stat-value"><?= number_format($value) ?></div>
                <div class="stat-label"><?= $label ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Utilization strip + pending -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-lu p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-pie-chart text-danger"></i> Seat Utilization (approved sessions)</h3>
                <span class="fw-bold" style="color:var(--lu-red)"><?= $utilPct ?>%</span>
            </div>
            <div class="progress mb-2" style="height:12px;border-radius:999px;">
                <div class="progress-bar" role="progressbar"
                     style="width:<?= $utilPct ?>%;background:var(--grad-red);" aria-valuenow="<?= $utilPct ?>"></div>
            </div>
            <div class="d-flex justify-content-between text-muted small">
                <span><i class="bi bi-people"></i> <?= number_format($seated) ?> seats used</span>
                <span><i class="bi bi-slash-circle"></i> <?= number_format($emptySeats) ?> empty seats wasted</span>
                <span><i class="bi bi-building"></i> <?= number_format($capacity) ?> total capacity</span>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-lu stat-card hover-raise h-100">
            <div class="stat-icon bg-grad-amber"><i class="bi bi-calendar-x"></i></div>
            <div>
                <div class="stat-value"><?= number_format($kpi['unscheduled']) ?></div>
                <div class="stat-label">Sections without a session</div>
                <a href="<?= e(BASE_URL) ?>/admin/generate.php" class="small fw-semibold" style="color:var(--lu-red)">Schedule now →</a>
            </div>
        </div>
    </div>
</div>

<!-- Charts -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-bar-chart text-danger"></i> Sessions per Weekday</h3>
            <canvas id="chartByDay" height="110"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-diagram-2 text-danger"></i> Rooms by Type</h3>
            <canvas id="chartByType"></canvas>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-geo-alt text-danger"></i> Sessions by Campus</h3>
            <canvas id="chartByCampus"></canvas>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-trophy text-danger"></i> Busiest Professors</h3>
            <canvas id="chartBusiest" height="130"></canvas>
        </div>
    </div>
</div>

<!-- Quick actions + recent activity -->
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-lu p-3 h-100">
            <h3 class="h6 fw-bold mb-3"><i class="bi bi-lightning-charge text-danger"></i> Quick Actions</h3>
            <div class="d-grid gap-2">
                <a href="<?= e(BASE_URL) ?>/admin/courses.php" class="btn btn-lu-outline text-start"><i class="bi bi-plus-circle"></i> Add a course</a>
                <a href="<?= e(BASE_URL) ?>/admin/rooms.php" class="btn btn-lu-outline text-start"><i class="bi bi-door-open"></i> Add a room</a>
                <a href="<?= e(BASE_URL) ?>/admin/professors.php" class="btn btn-lu-outline text-start"><i class="bi bi-person-plus"></i> Add a professor</a>
                <a href="<?= e(BASE_URL) ?>/admin/analytics.php" class="btn btn-lu text-start"><i class="bi bi-stars"></i> Ask the AI assistant</a>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card-lu p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-clock-history text-danger"></i> Recent Sessions</h3>
                <a href="<?= e(BASE_URL) ?>/admin/sessions.php" class="small fw-semibold" style="color:var(--lu-red)">View all →</a>
            </div>
            <div class="table-responsive">
                <table class="table table-lu align-middle mb-0">
                    <thead><tr><th>Course</th><th>Professor</th><th>When</th><th>Room</th></tr></thead>
                    <tbody>
                    <?php if (!$recent): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">No sessions yet.</td></tr>
                    <?php else: foreach ($recent as $r): ?>
                        <tr>
                            <td><span class="text-muted small"><?= e($r['course_code']) ?></span> <?= e($r['title']) ?></td>
                            <td class="fw-semibold"><?= e($r['professor'] ?? '—') ?></td>
                            <td class="small"><?= e($r['day_of_week']) ?>, <?= e(fmt_time($r['start_time'])) ?></td>
                            <td><span class="badge-soft" style="background:var(--lu-red-soft);color:var(--lu-red-dark)"><?= e($r['room_number']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Precompute chart JSON (heredoc can't call functions inline).
$jsDays       = json_encode($days);
$jsByDay      = json_encode($byDay);
$jsTypeLabels = json_encode(array_column($byType, 'room_type'));
$jsTypeData   = json_encode(array_map('intval', array_column($byType, 'c')));
$jsCampusLbl  = json_encode(array_column($byCampus, 'campus'));
$jsCampusData = json_encode(array_map('intval', array_column($byCampus, 'c')));
$jsBusyLbl    = json_encode(array_column($busiest, 'full_name'));
$jsBusyData   = json_encode(array_map('intval', array_column($busiest, 'c')));

$pageInlineJs = <<<JS
const gridColor = 'rgba(20,25,40,.06)';
Chart.defaults.font.family = "Inter, system-ui, sans-serif";
Chart.defaults.color = '#8a93a2';

new Chart(document.getElementById('chartByDay'), {
    type: 'bar',
    data: {
        labels: {$jsDays},
        datasets: [{ label: 'Sessions', data: {$jsByDay},
            backgroundColor: '#C8102E', borderRadius: 8, maxBarThickness: 42 }]
    },
    options: { plugins:{legend:{display:false}}, scales:{ y:{beginAtZero:true, grid:{color:gridColor}}, x:{grid:{display:false}} } }
});

new Chart(document.getElementById('chartByType'), {
    type: 'doughnut',
    data: {
        labels: {$jsTypeLabels},
        datasets: [{ data: {$jsTypeData},
            backgroundColor: ['#C8102E','#e0576b','#f0a3ae','#9c0c23','#f59e0b','#64748b','#3b82f6'] }]
    },
    options: { plugins:{legend:{position:'bottom', labels:{boxWidth:12, padding:10}}}, cutout:'62%' }
});

new Chart(document.getElementById('chartByCampus'), {
    type: 'pie',
    data: {
        labels: {$jsCampusLbl},
        datasets: [{ data: {$jsCampusData},
            backgroundColor: ['#C8102E','#3b82f6','#22c55e','#f59e0b'] }]
    },
    options: { plugins:{legend:{position:'bottom', labels:{boxWidth:12, padding:10}}} }
});

new Chart(document.getElementById('chartBusiest'), {
    type: 'bar',
    data: {
        labels: {$jsBusyLbl},
        datasets: [{ label:'Sessions', data: {$jsBusyData},
            backgroundColor:'#9c0c23', borderRadius:8 }]
    },
    options: { indexAxis:'y', plugins:{legend:{display:false}}, scales:{ x:{beginAtZero:true, grid:{color:gridColor}}, y:{grid:{display:false}} } }
});
JS;

require BASE_PATH . '/includes/footer.php';
