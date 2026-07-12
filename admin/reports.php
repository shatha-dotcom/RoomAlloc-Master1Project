<?php
/** Admin · Reports (utilization, workload, occupancy, schedule, AI) */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';
require_once BASE_PATH . '/includes/reports.php';
require_admin();

$types = report_types();

/* ---- Chart data per report (computed once) ---- */
$utilTop = an_room_utilization(12);
$workTop = an_busiest_professors(10);
$emptyT  = an_empty_by_type();
$occTop  = an_room_occupancy(12);
$dayRows = db_all("SELECT day_of_week, COUNT(*) c FROM sessions WHERE status='Approved' GROUP BY day_of_week");
$dayMap  = array_column($dayRows, 'c', 'day_of_week');
$days    = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'];

$charts = [
    'utilization' => ['type'=>'bar', 'labels'=>array_column($utilTop,'room_number'), 'data'=>array_map('intval',array_column($utilTop,'sessions')), 'label'=>'Sessions'],
    'workload'    => ['type'=>'bar', 'labels'=>array_column($workTop,'full_name'), 'data'=>array_map('floatval',array_column($workTop,'hours')), 'label'=>'Hours/week'],
    'empty_seats' => ['type'=>'bar', 'labels'=>array_column($emptyT,'room_type'), 'data'=>array_map('intval',array_column($emptyT,'empty')), 'label'=>'Empty seats'],
    'occupancy'   => ['type'=>'bar', 'labels'=>array_column($occTop,'room_number'), 'data'=>array_map('intval',array_column($occTop,'occupancy')), 'label'=>'Occupancy %'],
    'schedule'    => ['type'=>'bar', 'labels'=>$days, 'data'=>array_map(fn($d)=>(int)($dayMap[$d]??0),$days), 'label'=>'Sessions'],
];

$pageTitle = 'Reports';
$useCharts = true;
$pageJs = [ASSETS_URL . '/js/admin.js'];
require BASE_PATH . '/includes/header.php';
?>
<div class="mb-3 no-print"><h2 class="h4 fw-bold mb-0">Reports</h2><p class="text-muted mb-0 small">Analytics across utilization, workload, occupancy and scheduling. Export any report to CSV or print as PDF.</p></div>

<ul class="nav nav-pills gap-2 mb-3 no-print" id="reportTabs" role="tablist">
    <?php $i = 0; foreach ($types as $key => $label): $active = $i === 0 ? ' active' : ''; ?>
    <li class="nav-item"><button class="nav-link<?= $active ?>" data-bs-toggle="pill" data-bs-target="#tab-<?= $key ?>" data-report="<?= $key ?>" type="button"><?= e($label) ?></button></li>
    <?php $i++; endforeach; ?>
</ul>

<div class="tab-content">
    <?php $i = 0; foreach ($types as $key => $label): $ds = report_dataset($key); $active = $i === 0 ? ' show active' : ''; ?>
    <div class="tab-pane fade<?= $active ?>" id="tab-<?= $key ?>" role="tabpanel">
        <div class="card-lu p-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h3 class="h6 fw-bold mb-0"><i class="bi bi-file-earmark-bar-graph text-danger"></i> <?= e($ds['title']) ?></h3>
                <div class="d-flex gap-2 no-print">
                    <input class="form-control form-control-sm" style="max-width:220px" type="search" placeholder="Search…" id="search-<?= $key ?>">
                    <a class="btn btn-lu-outline btn-sm" href="<?= e(BASE_URL) ?>/ajax/report_export.php?type=<?= $key ?>"><i class="bi bi-filetype-csv"></i> CSV</a>
                    <button class="btn btn-lu btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
                </div>
            </div>

            <div class="row g-3">
                <div class="col-lg-5">
                    <canvas id="chart-<?= $key ?>" height="220"></canvas>
                </div>
                <div class="col-lg-7">
                    <div class="table-responsive" style="max-height:430px;overflow:auto;">
                        <table class="table table-lu table-sm align-middle" data-datatable data-search="#search-<?= $key ?>" data-pager="#pager-<?= $key ?>" data-page-size="12">
                            <thead><tr><?php foreach ($ds['columns'] as $col): ?><th><?= e($col) ?></th><?php endforeach; ?></tr></thead>
                            <tbody>
                            <?php if (!$ds['rows']): ?>
                                <tr data-empty><td colspan="<?= count($ds['columns']) ?>" class="text-center text-muted py-4">No data.</td></tr>
                            <?php else: foreach ($ds['rows'] as $row): ?>
                                <tr><?php foreach ($row as $cell): ?><td class="small"><?= e($cell) ?></td><?php endforeach; ?></tr>
                            <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <nav class="no-print"><ul id="pager-<?= $key ?>" class="pagination pagination-sm justify-content-center mb-0 mt-2"></ul></nav>
                </div>
            </div>
        </div>
    </div>
    <?php $i++; endforeach; ?>
</div>

<?php
$chartsJson = json_encode($charts);
$firstKey = array_key_first($types);
$pageInlineJs = <<<JS
const chartConfigs = {$chartsJson};
const palette = ['#C8102E','#e0576b','#f0a3ae','#9c0c23','#f59e0b','#3b82f6','#22c55e','#64748b','#8b5cf6','#14b8a6','#ef4444','#0ea5e9'];
const built = {};
Chart.defaults.font.family = "Inter, system-ui, sans-serif";
Chart.defaults.color = '#8a93a2';

function buildChart(key) {
    if (built[key]) return;
    const cfg = chartConfigs[key];
    const el = document.getElementById('chart-' + key);
    if (!cfg || !el) return;
    const isDoughnut = cfg.type === 'doughnut';
    new Chart(el, {
        type: cfg.type,
        data: {
            labels: cfg.labels,
            datasets: [{
                label: cfg.label,
                data: cfg.data,
                backgroundColor: isDoughnut ? ['#f59e0b','#22c55e','#d93544'] : '#C8102E',
                borderRadius: isDoughnut ? 0 : 6,
            }]
        },
        options: {
            plugins: { legend: { display: isDoughnut, position: 'bottom' } },
            scales: isDoughnut ? {} : { y: { beginAtZero: true, grid: { color: 'rgba(20,25,40,.06)' } }, x: { grid: { display: false }, ticks: { autoSkip: false, maxRotation: 60, minRotation: 30 } } },
            indexAxis: (key === 'workload') ? 'y' : 'x',
        }
    });
    built[key] = true;
}

document.addEventListener('DOMContentLoaded', () => buildChart('{$firstKey}'));
document.querySelectorAll('#reportTabs .nav-link').forEach(btn =>
    btn.addEventListener('shown.bs.tab', () => buildChart(btn.dataset.report)));
JS;
require BASE_PATH . '/includes/footer.php';
?>
