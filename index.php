<?php
/**
 * Application entry point.
 * Sends the visitor to their role dashboard, or to the login page.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/includes/auth.php';

redirect(is_logged_in() ? role_home() : 'login.php');
