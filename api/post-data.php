<?php
header("Content-Type: text/plain; charset=UTF-8");
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit("Method Not Allowed");
}

$api_key  = $_POST['api_key'] ?? '';
$sensor   = $_POST['sensor'] ?? 'DHT22';
$location = $_POST['location'] ?? 'N/A';
$temp     = isset($_POST['value1']) ? floatval($_POST['value1']) : null;
$hum      = isset($_POST['value2']) ? floatval($_POST['value2']) : null;
$alarm    = isset($_POST['value3']) ? intval($_POST['value3']) : 0;

if (empty($api_key) || $temp === null || $hum === null) {
    http_response_code(400);
    exit("Invalid Data Payload");
}

// Kiểm tra Đồng hồ & License
$stmt = $pdo->prepare("SELECT c.id, c.user_id, c.status FROM clocks c WHERE c.api_key = ?");
$stmt->execute([$api_key]);
$clock = $stmt->fetch();

if (!$clock || $clock['status'] !== 'active') {
    http_response_code(403);
    exit("Invalid or Disabled Clock Key");
}

// Lưu dữ liệu vào Database
$stmt_insert = $pdo->prepare("INSERT INTO sensor_data (clock_id, sensor_name, location, temp, hum, alarm) VALUES (?, ?, ?, ?, ?, ?)");
if ($stmt_insert->execute([$clock['id'], $sensor, $location, $temp, $hum, $alarm])) {
    http_response_code(200);
    echo "SUCCESS";
} else {
    http_response_code(500);
    echo "Database Error";
}
?>