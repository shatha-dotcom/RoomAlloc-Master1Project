<?php
/**
 * Application configuration & bootstrap.
 *
 * Central place for app-wide constants, paths, session start, error handling,
 * and loading of the shared helper/database layer. Every entry point
 * (index.php, admin/*.php, ajax/*.php, ...) should require this file first.
 */

declare(strict_types=1);

/* -------------------------------------------------------------------------
 |  Environment
 | ------------------------------------------------------------------------- */

// Toggle to false in production. Controls error display + verbose AI errors.
define('APP_DEBUG', true);

define('APP_NAME', 'Lebanese University Scheduler');
define('APP_SHORT_NAME', 'LU Scheduler');

/* -------------------------------------------------------------------------
 |  Paths & URLs
 | ------------------------------------------------------------------------- */

// Absolute filesystem root of the project (no trailing slash).
define('BASE_PATH', dirname(__DIR__));

// Public base URL. Because the app lives in htdocs/<folder>, we derive the
// web path from the script location so it works regardless of folder name.
$__docRoot   = str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'] ?? '', '/'));
$__basePath  = str_replace('\\', '/', BASE_PATH);
$__urlBase   = $__docRoot && str_starts_with($__basePath, $__docRoot)
    ? substr($__basePath, strlen($__docRoot))
    : '';
define('BASE_URL', rtrim($__urlBase, '/'));          // e.g. /Isd-Project-Master-Hala-Shatha
define('ASSETS_URL', BASE_URL . '/assets');
define('UPLOADS_PATH', BASE_PATH . '/uploads');

/* -------------------------------------------------------------------------
 |  Error handling
 | ------------------------------------------------------------------------- */

if (APP_DEBUG) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

/* -------------------------------------------------------------------------
 |  Session
 | ------------------------------------------------------------------------- */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* -------------------------------------------------------------------------
 |  Timezone & locale
 | ------------------------------------------------------------------------- */

date_default_timezone_set('Asia/Beirut');

/* -------------------------------------------------------------------------
 |  Roles (single source of truth)
 | ------------------------------------------------------------------------- */

define('ROLE_ADMIN', 'Admin');
define('ROLE_PROFESSOR', 'Professor');
define('ROLE_STUDENT', 'Student');

// Target students per auto-generated section (large courses split into several).
define('AUTO_SECTION_TARGET', 60);

// Calendar span of each semester (see term_date_range()). Weekly classes stop
// recurring once their term is over. Summer is a short intensive session.
//   [start month, start day, number of months]
define('TERM_SPANS', [
    'Fall'   => [10, 1, 4],   // October  -> January  (of the next year)
    'Spring' => [3,  1, 4],   // March    -> June
    'Summer' => [8,  1, 1],   // August only
]);

/* -------------------------------------------------------------------------
 |  AI configuration
 |
 |  Two backends are supported (see api/ai.php):
 |    'rule' — the built-in deterministic engine. Zero setup, works offline.
 |    'groq' — free cloud LLM (OpenAI-compatible). Needs a free API key.
 |
 |  To enable Groq: create config/secrets.php (copy secrets.example.php) and
 |  put your key there, OR set the GROQ_API_KEY environment variable. The key
 |  never has to live in version control.
 | ------------------------------------------------------------------------- */

// Load local secrets (git-ignored) if present — may define GROQ_API_KEY etc.
if (is_file(BASE_PATH . '/config/secrets.php')) {
    require_once BASE_PATH . '/config/secrets.php';
}

// Default provider: 'rule' (so the app works out of the box). Switch to 'groq'
// once a key is set, or let the user pick per-request in the UI.
if (!defined('AI_PROVIDER')) define('AI_PROVIDER', getenv('AI_PROVIDER') ?: 'rule');

// Groq (free, OpenAI-compatible endpoint).
if (!defined('GROQ_API_KEY')) define('GROQ_API_KEY', getenv('GROQ_API_KEY') ?: '');
if (!defined('GROQ_MODEL'))   define('GROQ_MODEL', getenv('GROQ_MODEL') ?: 'llama-3.1-8b-instant');
if (!defined('GROQ_ENDPOINT')) define('GROQ_ENDPOINT', 'https://api.groq.com/openai/v1/chat/completions');

// Verify TLS certificates on outbound AI calls. Keep true; only disable if your
// XAMPP PHP has no CA bundle configured and you understand the risk.
if (!defined('AI_SSL_VERIFY')) define('AI_SSL_VERIFY', true);

/* -------------------------------------------------------------------------
 |  Load shared layers
 | ------------------------------------------------------------------------- */

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
