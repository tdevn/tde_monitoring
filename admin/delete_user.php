<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

if (!isAdmin()) {
    die("Bạn không có quyền thực hiện chức năng này!");
}

$user_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($user_id > 0) {
    try {
        $pdo->beginTransaction();

        // 1. Lấy danh sách ID các đồng hồ thuộc về User này
        $stmt = $pdo->prepare("SELECT id FROM clocks WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $clock_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($clock_ids)) {
            $inQuery = implode(',', array_fill(0, count($clock_ids), '?'));
            // 2. Xóa toàn bộ dữ liệu sensor_data của tất cả đồng hồ của user
            $stmt_del_data = $pdo->prepare("DELETE FROM sensor_data WHERE clock_id IN ($inQuery)");
            $stmt_del_data->execute($clock_ids);
        }

        // 3. Xóa danh sách đồng hồ của User
        $stmt_del_clocks = $pdo->prepare("DELETE FROM clocks WHERE user_id = ?");
        $stmt_del_clocks->execute([$user_id]);

        // 4. Xóa thông tin doanh nghiệp / user_info
        $stmt_del_info = $pdo->prepare("DELETE FROM user_info WHERE user_id = ?");
        $stmt_del_info->execute([$user_id]);

        // 5. Xóa các License của User
        $stmt_del_lic = $pdo->prepare("DELETE FROM licenses WHERE user_id = ?");
        $stmt_del_lic->execute([$user_id]);

        // 6. Xóa tài khoản trong bảng users
        $stmt_del_user = $pdo->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'");
        $stmt_del_user->execute([$user_id]);

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Có lỗi xảy ra trong quá trình xóa user: " . $e->getMessage());
    }
}

header("Location: " . get_base_url('index.php'));
exit();
?>