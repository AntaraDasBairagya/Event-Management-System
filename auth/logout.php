<?php
/**
 * College Event Management System
 * Logout Handler
 */

require_once __DIR__ . '/../config/config.php';

// Unset all session variables
$_SESSION = [];

// Delete session cookie if configured
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Destroy session on the server
session_destroy();

// Start a fresh session to set flash notice
session_start();
set_flash('info', 'You have been successfully logged out.');

// Redirect to Homepage
header('Location: ' . url());
exit;

