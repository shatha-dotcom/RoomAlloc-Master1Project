<?php
/**
 * AJAX endpoint: authenticate a user.
 * Expects POST { email, password, csrf_token }. Responds with a JSON envelope
 * containing a redirect URL on success.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once BASE_PATH . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_error('Method not allowed.', 405);
}

require_csrf();  // aborts with JSON on invalid token

$email    = (string) input('email');
$password = (string) ($_POST['password'] ?? '');

if ($email === '' || $password === '') {
    json_error('Please enter both your email and password.', 422);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    json_error('Please enter a valid email address.', 422);
}

$user = attempt_login($email, $password);
if ($user === null) {
    // Deliberately vague to avoid revealing which field was wrong.
    json_error('Invalid email or password.', 401);
}

login_user($user);

json_ok(
    ['redirect' => BASE_URL . '/' . role_home($user['role'])],
    'Welcome back, ' . $user['full_name'] . '!'
);
