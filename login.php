<?php
/**
 * Login page — Lebanese University branded, AJAX-driven sign in.
 * Already-authenticated users are bounced to their dashboard.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/includes/auth.php';

if (is_logged_in()) {
    redirect(role_home());
}

$flashes = get_flashes();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sign in · <?= e(APP_NAME) ?></title>

    <meta name="app-base" content="<?= e(BASE_URL) ?>">
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect width='32' height='32' rx='7' fill='%23C8102E'/><text x='16' y='23' font-size='18' text-anchor='middle' fill='white' font-family='Arial' font-weight='bold'>L</text></svg>">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="<?= e(ASSETS_URL) ?>/css/theme.css" rel="stylesheet">
    <link href="<?= e(ASSETS_URL) ?>/css/auth.css" rel="stylesheet">
</head>
<body class="auth-body">

    <div class="auth-card">
        <div class="auth-logo"><i class="bi bi-mortarboard-fill"></i></div>
        <div class="text-center">
            <h1 class="auth-title">Lebanese University</h1>
            <p class="auth-sub">Room Allocation &amp; Course Scheduling System</p>
        </div>

        <form id="loginForm" novalidate autocomplete="off">
            <div class="auth-field">
                <i class="bi bi-envelope"></i>
                <input type="email" class="form-control" name="email" id="email"
                       placeholder="Email address" autocomplete="off" required autofocus>
            </div>

            <div class="auth-field">
                <i class="bi bi-lock"></i>
                <input type="password" class="form-control" name="password" id="password"
                       placeholder="Password" autocomplete="off" required>
                <button type="button" class="toggle-pass" id="togglePass" aria-label="Show password">
                    <i class="bi bi-eye"></i>
                </button>
            </div>

            <button type="submit" class="btn btn-lu w-100 py-2 mt-1" id="loginBtn">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign in
            </button>
        </form>

        <div class="auth-demo">
            Demo access — email <code>admin@ul.edu.lb</code> · password <code>admin123</code>
        </div>
    </div>

    <div class="auth-foot">© <?= date('Y') ?> The Lebanese University · All rights reserved</div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="<?= e(ASSETS_URL) ?>/js/app.js"></script>
    <script>
        // Surface any server flash messages (e.g. after logout).
        <?php foreach ($flashes as $f): ?>
        LU.toast(<?= json_encode($f['message']) ?>, <?= json_encode($f['type']) ?>);
        <?php endforeach; ?>

        // Show/hide password.
        document.getElementById('togglePass').addEventListener('click', function () {
            const input = document.getElementById('password');
            const icon = this.querySelector('i');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });

        // AJAX submit.
        document.getElementById('loginForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const btn = document.getElementById('loginBtn');
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value;

            if (!email || !password) {
                LU.toast('Please enter your email and password.', 'warning');
                return;
            }

            LU.loading(btn, true, 'Signing in…');
            try {
                const res = await LU.post('ajax/login.php', { email, password });
                if (res.success) {
                    LU.toast(res.message, 'success');
                    setTimeout(() => (window.location.href = res.data.redirect), 500);
                } else {
                    LU.toast(res.message || 'Sign in failed.', 'danger');
                    LU.loading(btn, false);
                }
            } catch (err) {
                LU.toast('Could not reach the server. Please try again.', 'danger');
                LU.loading(btn, false);
            }
        });
    </script>
</body>
</html>
