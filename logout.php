<?php
/**
 * logout.php
 * Destroys the PHP session completely and redirects to login.php.
 */

require_once __DIR__ . '/config/db.php';

// Unset all session variables
$_SESSION = [];

// Delete session cookie from browser
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// Destroy the session on the server
session_destroy();

// Start a new session only for the logout confirmation message
session_start();
$_SESSION['flash'] = [
    'type' => 'success',
    'message' => 'You have been logged out successfully.',
];

header('Location: login.php');
exit;
