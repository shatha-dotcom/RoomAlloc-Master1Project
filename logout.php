<?php
/**
 * Log the current user out and return to the login page.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
require_once BASE_PATH . '/includes/auth.php';

logout_user();

// Start a fresh session just to carry the goodbye flash message.
session_start();
flash('You have been signed out.', 'info');
redirect('login.php');
