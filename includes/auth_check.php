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

// Sync user's city_id into session if not already cached
if (!array_key_exists('user_city_id', $_SESSION) && isset($conn)) {
    $uid = (int)$_SESSION['user_id'];
    $city_stmt = mysqli_prepare(
        $conn,
        'SELECT u.city_id, c.name AS city_name
         FROM users u
         LEFT JOIN cities c ON u.city_id = c.id
         WHERE u.id = ?
         LIMIT 1'
    );
    mysqli_stmt_bind_param($city_stmt, 'i', $uid);
    mysqli_stmt_execute($city_stmt);
    $city_data = mysqli_fetch_assoc(mysqli_stmt_get_result($city_stmt));
    mysqli_stmt_close($city_stmt);

    $_SESSION['user_city_id'] = ($city_data && !empty($city_data['city_id'])) ? (int)$city_data['city_id'] : null;
    $_SESSION['user_city_name'] = $city_data['city_name'] ?? '';
}

// Enforce city selection for regular users who do not have a city assigned yet
$current_script = basename($_SERVER['PHP_SELF']);
if (
    ($_SESSION['user_role'] ?? 'user') !== 'admin'
    && empty($_SESSION['user_city_id'])
    && $current_script !== 'select_city.php'
) {
    $select_city_url = (defined('BASE_URL') ? BASE_URL : '/carpool/') . 'select_city.php';
    $_SESSION['flash'] = [
        'type' => 'error',
        'message' => 'Please choose your city before continuing.',
    ];
    header('Location: ' . $select_city_url);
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
