<?php
/**
 * Shared helper functions.
 *
 * Small, reusable, side-effect-light utilities used across every layer:
 * output escaping, redirects, JSON responses for AJAX, CSRF protection,
 * flash messaging, lightweight query shortcuts, and session accessors.
 *
 * Auth *decisions* (login, role gating) live in includes/auth.php from
 * Phase 3 onward; this file only provides the primitives they build on.
 */

declare(strict_types=1);

/* =========================================================================
 |  Output & HTTP
 | ========================================================================= */

/**
 * HTML-escape a value for safe output. Use everywhere untrusted data is echoed.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Redirect to an app-relative path (prefixed with BASE_URL) and stop.
 */
function redirect(string $path): never
{
    $target = str_starts_with($path, 'http') ? $path : BASE_URL . '/' . ltrim($path, '/');
    header('Location: ' . $target);
    exit;
}

/**
 * Send a JSON response and stop. Standard envelope for all AJAX endpoints.
 *
 * @param array<string,mixed> $payload
 */
function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Shorthand for a successful AJAX response. */
function json_ok(array $data = [], string $message = ''): never
{
    json_response(['success' => true, 'message' => $message, 'data' => $data]);
}

/** Shorthand for a failed AJAX response. */
function json_error(string $message, int $status = 400, array $data = []): never
{
    json_response(['success' => false, 'message' => $message, 'data' => $data], $status);
}

/* =========================================================================
 |  CSRF protection
 | ========================================================================= */

/**
 * Return the session CSRF token, generating it once per session.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input for forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate a submitted token against the session token (timing-safe).
 */
function csrf_verify(?string $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Guard for state-changing requests. Aborts with 419 on failure.
 * For AJAX callers it returns JSON; otherwise it dies with a message.
 */
function require_csrf(bool $ajax = true): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!csrf_verify($token)) {
        if ($ajax) {
            json_error('Invalid or expired security token. Please refresh and retry.', 419);
        }
        http_response_code(419);
        die('Invalid CSRF token.');
    }
}

/* =========================================================================
 |  Flash messages (one-shot notices surviving a redirect)
 | ========================================================================= */

/**
 * Queue a flash message. $type maps to a Bootstrap contextual class.
 */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

/**
 * Pull and clear all queued flash messages.
 *
 * @return array<int,array{message:string,type:string}>
 */
function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

/* =========================================================================
 |  Query shortcuts (thin sugar over PDO prepared statements)
 | ========================================================================= */

/**
 * Run a prepared statement and return the PDOStatement.
 *
 * @param array<int|string,mixed> $params
 */
function db_run(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/**
 * Fetch a single row (or null).
 *
 * @param array<int|string,mixed> $params
 * @return array<string,mixed>|null
 */
function db_one(string $sql, array $params = []): ?array
{
    $row = db_run($sql, $params)->fetch();
    return $row === false ? null : $row;
}

/**
 * Fetch all rows.
 *
 * @param array<int|string,mixed> $params
 * @return array<int,array<string,mixed>>
 */
function db_all(string $sql, array $params = []): array
{
    return db_run($sql, $params)->fetchAll();
}

/**
 * Fetch a single scalar value from the first column of the first row.
 *
 * @param array<int|string,mixed> $params
 */
function db_scalar(string $sql, array $params = []): mixed
{
    return db_run($sql, $params)->fetchColumn();
}

/**
 * Return the id of the last inserted row.
 */
function db_last_id(): int
{
    return (int) db()->lastInsertId();
}

/* =========================================================================
 |  Session / current-user accessors
 |  (Populated at login in Phase 3; safe to read from anywhere now.)
 | ========================================================================= */

/** Whether a user session is active. */
function is_logged_in(): bool
{
    return !empty($_SESSION['user']['id']);
}

/**
 * The current user array, or null.
 *
 * @return array<string,mixed>|null
 */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

/** The current user's role, or null. */
function current_role(): ?string
{
    return $_SESSION['user']['role'] ?? null;
}

/** Whether the current user holds the given role. */
function has_role(string $role): bool
{
    return current_role() === $role;
}

/* =========================================================================
 |  Misc utilities
 | ========================================================================= */

/**
 * Read a trimmed request value with a default.
 */
function input(string $key, mixed $default = ''): mixed
{
    $value = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

/* =========================================================================
 |  Academic term (semester + academic year) filtering for schedule pages
 | ========================================================================= */

/**
 * Distinct terms that appear in a user's timetable, newest first.
 *
 * @return array<int,array{semester:string,academic_year:string}>
 */
function user_terms(int $userId, string $role): array
{
    if ($role === ROLE_PROFESSOR) {
        return db_all(
            "SELECT DISTINCT cs.semester, cs.academic_year
               FROM course_sections cs
              WHERE cs.professor_id = ?
              ORDER BY cs.academic_year DESC, FIELD(cs.semester,'Fall','Spring','Summer')", [$userId]);
    }
    return db_all(
        "SELECT DISTINCT cs.semester, cs.academic_year
           FROM registrations reg JOIN course_sections cs ON cs.id = reg.section_id
          WHERE reg.student_id = ?
          ORDER BY cs.academic_year DESC, FIELD(cs.semester,'Fall','Spring','Summer')", [$userId]);
}

/**
 * Resolve the term chosen via ?term=Semester|Year.
 * Defaults to the most recent term, so a Spring course never mixes into Fall.
 * An empty semester/academic_year means "all terms".
 *
 * @param array<int,array{semester:string,academic_year:string}> $terms
 * @return array{value:string,semester:string,academic_year:string}
 */
function selected_term(array $terms): array
{
    $raw = (string) ($_GET['term'] ?? '');
    if ($raw === 'all') {
        return ['value' => 'all', 'semester' => '', 'academic_year' => ''];
    }
    foreach ($terms as $t) {
        $v = $t['semester'] . '|' . $t['academic_year'];
        if ($raw === $v) {
            return ['value' => $v, 'semester' => $t['semester'], 'academic_year' => $t['academic_year']];
        }
    }
    if ($terms) {
        $t = $terms[0];
        return ['value' => $t['semester'] . '|' . $t['academic_year'], 'semester' => $t['semester'], 'academic_year' => $t['academic_year']];
    }
    return ['value' => 'all', 'semester' => '', 'academic_year' => ''];
}

/**
 * Render the term picker for schedule pages (reloads with ?term=…).
 *
 * @param array<int,array{semester:string,academic_year:string}> $terms
 */
function term_select_html(array $terms, string $selected): string
{
    if (!$terms) {
        return '';
    }
    $html = '<select class="form-select form-select-sm" style="max-width:230px" aria-label="Filter by term"'
          . ' onchange="location.href=\'?term=\'+encodeURIComponent(this.value)">';
    foreach ($terms as $t) {
        $v = $t['semester'] . '|' . $t['academic_year'];
        $html .= '<option value="' . e($v) . '"' . ($v === $selected ? ' selected' : '') . '>'
               . e($t['semester'] . ' · ' . $t['academic_year']) . '</option>';
    }
    $html .= '<option value="all"' . ($selected === 'all' ? ' selected' : '') . '>All terms</option></select>';
    return $html;
}

/**
 * Calendar bounds of an academic term, so a weekly class stops recurring once
 * its term is over. Spans come from TERM_SPANS.
 *
 * `academic_year` looks like "2025-2026": Fall belongs to the first year,
 * Spring and Summer to the second. `end` is EXCLUSIVE (FullCalendar's endRecur).
 *
 * @return array{start:string,end:string,last:string}  Y-m-d dates
 */
function term_date_range(string $semester, string $academicYear): array
{
    preg_match_all('/\d{4}/', $academicYear, $m);
    $y1 = isset($m[0][0]) ? (int) $m[0][0] : (int) date('Y');
    $y2 = isset($m[0][1]) ? (int) $m[0][1] : $y1 + 1;

    $spans = TERM_SPANS;
    [$month, $day, $months] = $spans[$semester] ?? $spans['Fall'];

    // Fall opens the academic year; Spring and Summer fall in the second year.
    $year = ($semester === 'Spring' || $semester === 'Summer') ? $y2 : $y1;

    $start = sprintf('%04d-%02d-%02d', $year, $month, $day);
    $end   = date('Y-m-d', strtotime($start . ' +' . $months . ' months'));
    $last  = date('Y-m-d', strtotime($end . ' -1 day'));

    return ['start' => $start, 'end' => $end, 'last' => $last];
}

/**
 * Human label for a term's date span, e.g. "Sep 15, 2025 – Jan 14, 2026".
 */
function term_range_label(string $semester, string $academicYear): string
{
    $r = term_date_range($semester, $academicYear);
    return date('M j, Y', strtotime($r['start'])) . ' – ' . date('M j, Y', strtotime($r['last']));
}

/**
 * The date a schedule calendar should open on: today when we are inside the
 * term, otherwise the term's first day (so the timetable is never blank).
 */
function term_initial_date(string $semester, string $academicYear): string
{
    if ($semester === '') {
        return date('Y-m-d');
    }
    $r     = term_date_range($semester, $academicYear);
    $today = date('Y-m-d');
    return ($today >= $r['start'] && $today < $r['end']) ? $today : $r['start'];
}

/**
 * Format a HH:MM(:SS) time string as a readable 12-hour label.
 */
function fmt_time(?string $time): string
{
    if (!$time) {
        return '';
    }
    $ts = strtotime($time);
    return $ts ? date('g:i A', $ts) : $time;
}

/**
 * Return an "Xh Ym" duration label between two time strings.
 */
function duration_label(string $start, string $end): string
{
    $mins = (int) round((strtotime($end) - strtotime($start)) / 60);
    $h = intdiv($mins, 60);
    $m = $mins % 60;
    return trim(($h ? "{$h}h " : '') . ($m ? "{$m}m" : '')) ?: '0m';
}
