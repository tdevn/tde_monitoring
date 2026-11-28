<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$clock_id = isset($_GET['clock_id']) ? intval($_GET['clock_id']) : 0;
$limit    = isset($_GET['limit']) ? intval($_GET['limit']) : 100;

if (!hasClockAccess($pdo, $clock_id)) {
    echo json_encode(["status" => "error", "message" => "Access Denied"]);
    exit();
}

$stmt = $pdo->prepare("SELECT id, sensor_name, location, temp, hum, alarm, reading_time 
                        FROM sensor_data 
                        WHERE clock_id = ? 
                        ORDER BY id DESC LIMIT ?");
$stmt->bindValue(1, $clock_id, PDO::PARAM_INT);
$stmt->bindValue(2, $limit, PDO::PARAM_INT);
$stmt->execute();
$data = $stmt->fetchAll();

echo json_encode(["status" => "success", "data" => $data]);
?>