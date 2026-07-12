<?php
/**
 * Top navigation bar: menu toggle, page title, AI assistant shortcut, and the
 * user dropdown. Expects $pageTitle and $__user in scope (set by header.php).
 */

declare(strict_types=1);

$__user    = $__user    ?? current_user();
$__role    = $__role    ?? current_role();
$__title   = $pageTitle ?? APP_SHORT_NAME;
$__initials = strtoupper(mb_substr((string) ($__user['full_name'] ?? '?'), 0, 1));
?>
<header class="topbar">
    <button class="btn btn-lu-outline border-0 d-lg-none px-2" data-sidebar-toggle aria-label="Toggle menu">
        <i class="bi bi-list fs-4"></i>
    </button>

    <h1 class="h5 fw-bold mb-0 me-auto d-none d-sm-block"><?= e($__title) ?></h1>

    <?php if (is_admin()): ?>
    <a href="<?= e(BASE_URL) ?>/admin/analytics.php"
       class="btn btn-lu-outline d-none d-sm-inline-flex align-items-center gap-1" title="AI Assistant">
        <i class="bi bi-stars"></i> <span class="d-none d-lg-inline">AI Assistant</span>
    </a>
    <?php endif; ?>

    <div class="dropdown">
        <button class="btn d-flex align-items-center gap-2 border-0 px-2" data-bs-toggle="dropdown">
            <span class="avatar"><?= e($__initials) ?></span>
            <span class="text-start d-none d-md-block lh-1">
                <span class="fw-semibold d-block" style="font-size:.85rem;"><?= e($__user['full_name'] ?? '') ?></span>
                <small class="text-muted"><?= e(role_label($__role)) ?></small>
            </span>
            <i class="bi bi-chevron-down small text-muted d-none d-md-block"></i>
        </button>
        <div class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="min-width:220px;">
            <div class="px-2 py-1">
                <div class="fw-semibold"><?= e($__user['full_name'] ?? '') ?></div>
                <small class="text-muted"><?= e($__user['email'] ?? '') ?></small>
            </div>
            <hr class="my-1">
            <a class="dropdown-item rounded text-danger d-flex align-items-center gap-2" href="<?= e(BASE_URL) ?>/logout.php">
                <i class="bi bi-box-arrow-right"></i> Sign out
            </a>
        </div>
    </div>
</header>
