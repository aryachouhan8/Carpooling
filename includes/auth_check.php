<?php
/**
 * includes/auth_check.php
 * Protects private pages by checking active login session.
 * Also provides require_admin() helper for admin-only pages.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$login_url = (defined('BASE_URL') ? BASE_URL : '/carpool/') . 'login.php';
$dashboard_url = (defined('BASE_URL') ? BASE_URL : '/carpool/') . 'dashboard.php';

if (!isset($_SESSION['user_id'])) {
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Please log in to access that page.',
    ];
    header('Location: ' . $login_url);
    exit;
}

/**
 * Restrict access to users with the 'admin' role.
 */
function require_admin()
{
    global $dashboard_url;

    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        $_SESSION['flash'] = [
            'type' => 'error',
            'message' => 'Access denied. Admin privileges are required.',
        ];
        header('Location: ' . $dashboard_url);
        exit;
    }
}
