<?php
/**
 * config/db.php
 * Establishes procedural MySQLi database connection and starts PHP session.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Asia/Kolkata');

// XAMPP MySQL configuration (port 3307)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'carpool_db');
define('DB_PORT', 3307);

// Base URL path for consistent links across root and admin/ pages
define('BASE_URL', '/carpool/');

// Connect to MySQL using procedural MySQLi
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

/**
 * Safely escape output for HTML rendering to prevent XSS.
 */
function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
