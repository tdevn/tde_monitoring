<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// 1. Thêm đồng hồ mới (cho phép nhập custom API Key hoặc tự động tạo nếu bỏ trống)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_clock') {
    $clock_name = trim($_POST['clock_name']);
    $custom_api_key = trim($_POST['api_key']);
    
    if (!empty($clock_name)) {
        // Nếu người dùng có nhập API key thì dùng, nếu không thì tự động tạo random
        $api_key = !empty($custom_api_key) ? $custom_api_key : bin2hex(random_bytes(16));
        
        // Kiểm tra xem API key đã tồn tại trong hệ thống chưa
        $checkStmt = $pdo->prepare("SELECT id FROM clocks WHERE api_key = ?");
        $checkStmt->execute([$api_key]);
        if ($checkStmt->fetch()) {
            $error = "API Key này đã tồn tại trong hệ thống! Vui lòng chọn key khác.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO clocks (user_id, clock_name, api_key) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $clock_name, $api_key]);
            $message = "Đã thêm đồng hồ mới thành công!";
        }
    } else {
        $error = "Tên đồng hồ không được để trống!";
    }
}

// 2. Thay đổi API Key cho đồng hồ hiện có
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_api_key') {
    $clock_id = intval($_POST['clock_id']);
    $new_api_key = trim($_POST['new_api_key']);
    
    if (hasClockAccess($pdo, $clock_id)) {
        if (empty($new_api_key)) {
            // Tự động sinh key mới nếu người dùng để trống
            $new_api_key = bin2hex(random_bytes(16));
        }
        
        // Kiểm tra xem API Key mới có trùng với đồng hồ nào khác không
        $checkStmt = $pdo->prepare("SELECT id FROM clocks WHERE api_key = ? AND id != ?");
        $checkStmt->execute([$new_api_key, $clock_id]);
        if ($checkStmt->fetch()) {
            $error = "API Key mới đã bị trùng với thiết bị khác trong hệ thống!";
        } else {
            $stmt = $pdo->prepare("UPDATE clocks SET api_key = ? WHERE id = ? AND user_id = ?");
            $stmt->execute([$new_api_key, $clock_id, $user_id]);
            $message = "Cập nhật API Key cho đồng hồ #$clock_id thành công!";
        }
    } else {
        $error = "Bạn không có quyền thao tác trên đồng hồ này!";
    }
}

// 3. Xử lý Xóa toàn bộ Data HOẶC Xóa hoàn toàn Đồng hồ
if (isset($_GET['action']) && isset($_GET['id'])) {
    $clock_id = intval($_GET['id']);
    
    if (hasClockAccess($pdo, $clock_id)) {
        // Chỉ xóa toàn bộ dữ liệu cảm biến thu thập được
        if ($_GET['action'] === 'clear_data') {
            $stmt = $pdo->prepare("DELETE FROM sensor_data WHERE clock_id = ?");
            $stmt->execute([$clock_id]);
            $message = "Đã xóa sạch toàn bộ lịch sử dữ liệu của đồng hồ #$clock_id trong SQL!";
        }
        
        // Xóa cả đồng hồ và dữ liệu
        if ($_GET['action'] === 'delete_clock') {
            $pdo->beginTransaction();
            $stmt1 = $pdo->prepare("DELETE FROM sensor_data WHERE clock_id = ?");
            $stmt1->execute([$clock_id]);
            
            $stmt2 = $pdo->prepare("DELETE FROM clocks WHERE id = ? AND user_id = ?");
            $stmt2->execute([$clock_id, $user_id]);
            $pdo->commit();
            
            $message = "Đã xóa thành công đồng hồ #$clock_id và toàn bộ dữ liệu đi kèm!";
        }
    } else {
        $error = "Bạn không có quyền thao tác trên đồng hồ này!";
    }
}

// Lấy danh sách đồng hồ của user
$stmt = $pdo->prepare("
    SELECT c.*, 
           (SELECT COUNT(*) FROM sensor_data WHERE clock_id = c.id) as total_records 
    FROM clocks c 
    WHERE c.user_id = ? 
    ORDER BY c.id DESC
");
$stmt->execute([$user_id]);
$clocks = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<h2>⏰ Quản Lý Đồng Hồ</h2>

<?php if ($message): ?>
    <div style="background: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 15px;">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div style="background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 15px;">
        <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<!-- Form Thêm Đồng Hồ -->
<div class="card" style="margin-bottom: 20px;">
    <h3>➕ Thêm Đồng Hồ Mới</h3>
    <form method="POST" style="display: flex; gap: 10px; margin-top: 10px; flex-wrap: wrap;">
        <input type="hidden" name="action" value="add_clock">
        <input type="text" name="clock_name" placeholder="Tên đồng hồ (VD: Trạm Giám Sát Kho A)" required style="flex: 2; min-width: 200px; padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
        <input type="text" name="api_key" placeholder="API Key tùy chọn (Để trống để tự động tạo)" style="flex: 2; min-width: 220px; padding: 8px; border-radius: 4px; border: 1px solid #ccc;">
        <button type="submit" class="btn btn-success" style="flex: 1; min-width: 140px;">Thêm Đồng Hồ</button>
    </form>
</div>

<!-- Danh Sách Đồng Hồ -->
<div class="card">
    <h3>📋 Danh Sách Thiết Bị Của Bạn</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Tên Đồng Hồ</th>
                <th>API Key & Thay đổi</th>
                <th>Tổng Dữ Liệu SQL</th>
                <th>Ngày Tạo</th>
                <th>Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($clocks)): ?>
                <tr><td colspan="6">Chưa có đồng hồ nào được đăng ký.</td></tr>
            <?php else: ?>
                <?php foreach ($clocks as $c): ?>
                <tr>
                    <td><code>#<?php echo $c['id']; ?></code></td>
                    <td><strong><?php echo htmlspecialchars($c['clock_name']); ?></strong></td>
                    <td>
                        <!-- Form Đổi API Key Trực Tiếp -->
                        <form method="POST" style="display: flex; gap: 5px; align-items: center;">
                            <input type="hidden" name="action" value="update_api_key">
                            <input type="hidden" name="clock_id" value="<?php echo $c['id']; ?>">
                            <input type="text" name="new_api_key" value="<?php echo htmlspecialchars($c['api_key']); ?>" required style="padding: 4px 8px; font-family: monospace; font-size: 13px; border: 1px solid #ccc; border-radius: 4px; width: 220px;">
                            <button type="submit" title="Lưu API Key mới" class="btn btn-sm" style="background: #4b5563; color: white;">💾 Đổi</button>
                        </form>
                    </td>
                    <td><span class="btn btn-sm"><?php echo number_format($c['total_records']); ?> bản ghi</span></td>
                    <td><?php echo $c['created_at']; ?></td>
                    <td style="display: flex; gap: 6px;">
                        <a href="clock_detail.php?id=<?php echo $c['id']; ?>" class="btn btn-sm">Chi tiết</a>
                        
                        <!-- Nút Xóa toàn bộ Data -->
                        <a href="clocks.php?action=clear_data&id=<?php echo $c['id']; ?>" 
                           onclick="return confirm('⚠️ Bạn có chắc muốn XÓA SẠCH toàn bộ <?php echo $c['total_records']; ?> bản ghi dữ liệu của đồng hồ [<?php echo htmlspecialchars($c['clock_name']); ?>]? Hành động này không thể hoàn tác!');" 
                           class="btn btn-sm" style="background: #f59e0b; color: white;">Xóa Data</a>
                        
                        <!-- Nút Xóa Đồng hồ -->
                        <a href="clocks.php?action=delete_clock&id=<?php echo $c['id']; ?>" 
                           onclick="return confirm('🚨 Bạn có chắc muốn XÓA HẲN đồng hồ [<?php echo htmlspecialchars($c['clock_name']); ?>] và TOÀN BỘ DỮ LIỆU trong SQL?');" 
                           class="btn btn-sm btn-danger">Xóa ĐH</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>