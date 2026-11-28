<?php
header("Content-Type: application/json; charset=UTF-8");
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isLoggedIn()) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$stmt = $pdo->prepare("
    SELECT c.id, c.clock_name,
        (SELECT temp FROM sensor_data WHERE clock_id = c.id ORDER BY id DESC LIMIT 1) as last_temp,
        (SELECT hum FROM sensor_data WHERE clock_id = c.id ORDER BY id DESC LIMIT 1) as last_hum,
        (SELECT alarm FROM sensor_data WHERE clock_id = c.id ORDER BY id DESC LIMIT 1) as last_alarm,
        (SELECT reading_time FROM sensor_data WHERE clock_id = c.id ORDER BY id DESC LIMIT 1) as last_time
    FROM clocks c 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$clocks = $stmt->fetchAll();

echo json_encode(["status" => "success", "clocks" => $clocks]);
?>