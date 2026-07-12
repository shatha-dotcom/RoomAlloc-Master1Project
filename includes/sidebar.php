<?php
/**
 * Role-aware left sidebar.
 *
 * Builds the navigation from a per-role menu map and highlights the active
 * item by comparing the current script's basename. Links use BASE_URL so
 * they are correct regardless of the htdocs folder name.
 */

declare(strict_types=1);

$__role = $__role ?? current_role();

/** Menu definition per role: [group label => [ [file, icon, label], ... ] ]. */
$__menus = [
    ROLE_ADMIN => [
        'Overview' => [
            ['admin/dashboard.php', 'bi-speedometer2', 'Dashboard'],
        ],
        'Academics' => [
            ['admin/departments.php', 'bi-diagram-3',        'Departments'],
            ['admin/courses.php',     'bi-journal-bookmark',  'Courses'],
            ['admin/sections.php',    'bi-collection',        'Course Sections'],
            ['admin/professors.php',  'bi-person-video3',     'Professors'],
            ['admin/students.php',    'bi-mortarboard',       'Students'],
        ],
        'Facilities' => [
            ['admin/rooms.php',     'bi-door-open',   'Rooms'],
            ['admin/equipment.php', 'bi-tools',       'Equipment'],
        ],
        'Scheduling' => [
            ['admin/sessions.php', 'bi-calendar3', 'Sessions'],
            ['admin/generate.php', 'bi-magic',     'Generate Schedule'],
        ],
        'Insights' => [
            ['admin/analytics.php', 'bi-graph-up-arrow', 'Analytics'],
            ['admin/reports.php',   'bi-file-earmark-bar-graph', 'Reports'],
        ],
    ],
    ROLE_PROFESSOR => [
        'Menu' => [
            ['professor/dashboard.php',   'bi-speedometer2',  'Dashboard'],
            ['professor/my_courses.php',  'bi-journal-text',  'My Courses'],
            ['professor/my_students.php', 'bi-people',        'My Students'],
            ['professor/my_schedule.php', 'bi-calendar-week', 'My Schedule'],
        ],
    ],
    ROLE_STUDENT => [
        'Menu' => [
            ['student/dashboard.php',   'bi-speedometer2',  'Dashboard'],
            ['student/my_schedule.php', 'bi-calendar-week', 'My Schedule'],
        ],
    ],
];

$__current = basename($_SERVER['SCRIPT_NAME'] ?? '');
$__menu = $__menus[$__role] ?? [];
?>
<aside class="sidebar" id="appSidebar">
    <div class="side-head">
        <a class="lu-brand" href="<?= e(BASE_URL) ?>/index.php">
            <span class="lu-logo"><i class="bi bi-mortarboard-fill"></i></span>
            <span class="lu-title">
                Lebanese University
                <small><?= e(role_label($__role)) ?> Portal</small>
            </span>
        </a>
    </div>

    <nav class="side-nav">
        <?php foreach ($__menu as $group => $items): ?>
            <div class="text-uppercase text-muted fw-semibold px-2 mt-3 mb-1" style="font-size:.68rem;letter-spacing:.06em;">
                <?= e($group) ?>
            </div>
            <?php foreach ($items as [$file, $icon, $label]):
                $active = basename($file) === $__current ? ' active' : ''; ?>
                <a class="nav-link<?= $active ?>" href="<?= e(BASE_URL . '/' . $file) ?>">
                    <i class="bi <?= e($icon) ?>"></i> <span><?= e($label) ?></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </nav>

    <div class="side-foot">
        <a class="nav-link text-danger" href="<?= e(BASE_URL) ?>/logout.php">
            <i class="bi bi-box-arrow-right"></i> <span>Sign out</span>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop d-lg-none" data-sidebar-toggle hidden></div>
