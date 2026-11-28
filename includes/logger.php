<?php
require_once __DIR__ . '/../config/db.php';

/**
 * Ghi nhật ký thao tác kiểm toán (Audit Log)
 */
function log_audit($pdo, $user_id, $action, $details = '', $clock_id = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, clock_id, action, details, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([$user_id, $clock_id, $action, $details]);
    } catch (Exception $e) {
        error_log("Lỗi ghi Audit Log: " . $e->getMessage());
    }
}

/**
 * Quét và ghi log các thiết bị mất kết nối (Offline > 5 phút)
 */
function check_offline_clocks($pdo) {
    // Lấy các đồng hồ có dữ liệu đọc gần nhất quá 5 phút
    $sql = "
        SELECT c.id, c.clock_name, c.user_id, MAX(s.reading_time) as last_time
        FROM clocks c
        LEFT JOIN sensor_data s ON c.id = s.clock_id
        GROUP BY c.id
        HAVING last_time IS NULL OR last_time < NOW() - INTERVAL 5 MINUTE
    ";
    $stmt = $pdo->query($sql);
    $offline_clocks = $stmt->fetchAll();

    foreach ($offline_clocks as $clock) {
        // Kiểm tra xem trong 15 phút qua đã ghi log offline cho đồng hồ này chưa (tránh spam log)
        $check = $pdo->prepare("
            SELECT COUNT(*) FROM audit_logs 
            WHERE clock_id = ? AND action = 'DEVICE_OFFLINE' 
            AND created_at > NOW() - INTERVAL 15 MINUTE
        ");
        $check->execute([$clock['id']]);
        if ($check->fetchColumn() == 0) {
            $last_reading = $clock['last_time'] ? $clock['last_time'] : 'Chưa có dữ liệu';
            log_audit(
                $pdo, 
                $clock['user_id'], 
                'DEVICE_OFFLINE', 
                "Đồng hồ '{$clock['clock_name']}' (#{$clock['id']}) mất kết nối quá 5 phút. Lần cuối ghi nhận: {$last_reading}", 
                $clock['id']
            );
        }
    }
}
?>