<?php
/**
 * Authentication & authorization layer.
 *
 * Everything that decides *who* may do *what*:
 *  - credential verification (attempt_login)
 *  - session lifecycle (login_user / logout_user)
 *  - route guards (require_login / require_role)
 *
 * Builds on the session/CSRF primitives in includes/functions.php.
 */

declare(strict_types=1);

/**
 * Verify an email/password pair against the users table.
 *
 * NOTE: For this local academic project, passwords are stored and compared as
 * PLAIN TEXT (no hashing) by design. Do not use this approach in production.
 *
 * @return array<string,mixed>|null  Safe user row (no password) or null.
 */
function attempt_login(string $email, string $password): ?array
{
    $email = strtolower(trim($email));
    $user = db_one(
        'SELECT id, full_name, email, password, role, department_id, campus
           FROM users WHERE email = ? LIMIT 1',
        [$email]
    );

    // Plain-text comparison (academic project only).
    if (!$user || !hash_equals((string) $user['password'], $password)) {
        return null;
    }

    unset($user['password']);              // don't keep it in the session
    return $user;
}

/**
 * Establish an authenticated session for a user row.
 * Regenerates the session id to prevent session fixation.
 *
 * @param array<string,mixed> $user
 */
function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'            => (int) $user['id'],
        'full_name'     => $user['full_name'],
        'email'         => $user['email'],
        'role'          => $user['role'],
        'department_id' => $user['department_id'] !== null ? (int) $user['department_id'] : null,
        'campus'        => $user['campus'] ?? null,
    ];
    $_SESSION['login_at'] = time();
}

/**
 * Fully tear down the current session.
 */
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/**
 * Map a role to its dashboard landing page (app-relative).
 */
function role_home(?string $role = null): string
{
    return match ($role ?? current_role()) {
        ROLE_ADMIN     => 'admin/dashboard.php',
        ROLE_PROFESSOR => 'professor/dashboard.php',
        ROLE_STUDENT   => 'student/dashboard.php',
        default        => 'login.php',
    };
}

/**
 * Shortcut guard for the admin area.
 */
function require_admin(): void
{
    require_role(ROLE_ADMIN);
}

/** True for the Admin role. */
function is_admin(): bool
{
    return current_role() === ROLE_ADMIN;
}

/** True for the Admin role (kept as an alias; there is only one admin tier). */
function is_super_admin(): bool
{
    return current_role() === ROLE_ADMIN;
}

/** Human-friendly label for a role. */
function role_label(?string $role = null): string
{
    return match ($role ?? current_role()) {
        ROLE_ADMIN     => 'Super Admin',
        ROLE_PROFESSOR => 'Professor',
        ROLE_STUDENT   => 'Student',
        default        => 'User',
    };
}

/**
 * No campus-scoped admin tier exists; always null.
 */
function current_campus(): ?string
{
    return null;
}

/**
 * Build a campus-scoping SQL fragment for a given column, e.g.
 *   [$sql, $params] = campus_scope('r.campus');
 * Always unrestricted now that there is only one (global) admin tier.
 *
 * @return array{0:string,1:array<int,string>}
 */
function campus_scope(string $column): array
{
    return ['1=1', []];
}

/**
 * Guard: require an authenticated user, else send to login.
 * For AJAX callers, respond with 401 JSON instead of redirecting.
 */
function require_login(bool $ajax = false): void
{
    if (is_logged_in()) {
        return;
    }
    if ($ajax) {
        json_error('Your session has expired. Please sign in again.', 401);
    }
    redirect('login.php');
}

/**
 * Guard: require the current user to hold one of the given roles.
 * Redirects to the user's own dashboard on mismatch (or 403 for AJAX).
 */
function require_role(string $role, string ...$more): void
{
    $allowed = array_merge([$role], $more);
    $ajax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

    require_login($ajax);

    if (!in_array(current_role(), $allowed, true)) {
        if ($ajax) {
            json_error('You do not have permission to perform this action.', 403);
        }
        flash('You do not have access to that page.', 'danger');
        redirect(role_home());
    }
}
