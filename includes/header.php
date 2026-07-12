<?php
/**
 * Shared page shell — top half.
 *
 * A page includes this after requiring config + auth and (optionally) setting:
 *   $pageTitle    string  browser + topbar title
 *   $useCharts    bool    load Chart.js (footer)
 *   $useCalendar  bool    load FullCalendar (footer)
 *   $pageCss      string  extra stylesheet URL
 *
 * Renders <head>, opens the app shell, and pulls in the sidebar + topbar,
 * leaving the page to emit its content before including footer.php.
 */

declare(strict_types=1);

if (!is_logged_in()) {
    redirect('login.php');
}

// Prevent the browser from serving this authenticated page out of its
// back/forward cache after logout (or across different logged-in users).
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$pageTitle = $pageTitle ?? APP_SHORT_NAME;
$__user    = current_user();
$__role    = current_role();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(APP_SHORT_NAME) ?></title>

    <meta name="app-base" content="<?= e(BASE_URL) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%23C8102E'/><text x='16' y='23' font-size='18' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>L</text></svg>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php if (!empty($useCalendar)): ?>
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
    <?php endif; ?>
    <link href="<?= e(ASSETS_URL) ?>/css/theme.css" rel="stylesheet">
    <?php if (!empty($pageCss)): ?>
    <link href="<?= e($pageCss) ?>" rel="stylesheet">
    <?php endif; ?>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <div class="app-main">
        <?php require __DIR__ . '/navbar.php'; ?>
        <main class="content fade-up">
