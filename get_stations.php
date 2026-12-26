<?php
/**
 * get_stations.php
 * JSON endpoint returning stations for a given city_id, used by fetch() dropdowns.
 */

require_once __DIR__ . '/config/db.php';

header('Content-Type: application/json; charset=utf-8');

$city_id = isset($_GET['city_id']) ? (int)$_GET['city_id'] : 0;

if ($city_id <= 0) {
    echo json_encode([]);
    exit;
}

$stmt = mysqli_prepare($conn, 'SELECT id, name FROM stations WHERE city_id = ? ORDER BY name ASC');
mysqli_stmt_bind_param($stmt, 'i', $city_id);
mysqli_stmt_execute($stmt);
$stations = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
mysqli_stmt_close($stmt);

echo json_encode($stations);
