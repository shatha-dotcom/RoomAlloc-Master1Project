<?php
/**
 * Database access layer.
 *
 * Thin singleton wrapper around PDO. Gives the whole app one shared,
 * lazily-created connection configured for real exceptions, native prepared
 * statements, and associative fetches. Business code should depend on the
 * PDO instance returned by Database::conn() rather than opening its own.
 */

declare(strict_types=1);

/* -------------------------------------------------------------------------
 |  Connection credentials
 |  Defaults match a stock XAMPP install. Override via environment if needed.
 | ------------------------------------------------------------------------- */

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'lu_scheduler');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');       // stock XAMPP root has no password
define('DB_CHARSET', 'utf8mb4');

final class Database
{
    private static ?PDO $instance = null;

    /** Prevent instantiation — use Database::conn(). */
    private function __construct() {}

    /**
     * Return the shared PDO connection, creating it on first use.
     */
    public static function conn(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST,
            DB_PORT,
            DB_NAME,
            DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
        ];

        try {
            self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Never leak credentials/DSN to the browser.
            if (defined('APP_DEBUG') && APP_DEBUG) {
                die('Database connection failed: ' . $e->getMessage());
            }
            http_response_code(500);
            die('A database error occurred. Please try again later.');
        }

        return self::$instance;
    }
}

/**
 * Convenience accessor used throughout the app: db()->prepare(...).
 */
function db(): PDO
{
    return Database::conn();
}
