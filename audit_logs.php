<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/logger.php';
requireAuth();

// Tự động quét và ghi log thiết bị mất kết nối quá 5 phút mỗi khi vào trang log
check_offline_clocks($pdo);

// Lọc dữ liệu theo quyền
if (isAdmin()) {
    $stmt = $pdo->prepare("
        SELECT a.*, u.username, c.clock_name 
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id
        LEFT JOIN clocks c ON a.clock_id = c.id
        ORDER BY a.id DESC LIMIT 200
    ");
    $stmt->execute();
} else {
    $stmt = $pdo->prepare("
        SELECT a.*, u.username, c.clock_name 
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.id
        LEFT JOIN clocks c ON a.clock_id = c.id
        WHERE a.user_id = ?
        ORDER BY a.id DESC LIMIT 200
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$logs = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>

<h2>🛡️ Nhật Ký Thao Tác Hệ Thống (Audit Trail Log)</h2>
<p style="color: var(--text-muted); font-size: 14px;">Đáp ứng tiêu chuẩn kiểm toán nhà máy Dược phẩm (GMP/GLP) và Kho lạnh thực phẩm (HACCP).</p>

<div class="card" style="margin-top: 15px;">
    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Thời Gian</th>
                <th>Tài Khoản Thực Hiện</th>
                <th>Đồng Hồ Liên Quan</th>
                <th>Mã Hành Động</th>
                <th>Chi Tiết Nhật Ký Thao Tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $index => $log): 
                $isOffline = $log['action'] === 'DEVICE_OFFLINE';
            ?>
            <tr style="<?php echo $isOffline ? 'background: #fef2f2;' : ''; ?>">
                <td><?php echo $index + 1; ?></td>
                <td><code><?php echo $log['created_at']; ?></code></td>
                <td><strong><?php echo htmlspecialchars($log['username'] ?: 'System'); ?></strong></td>
                <td><?php echo htmlspecialchars($log['clock_name'] ?: ($log['clock_id'] ? '#'.$log['clock_id'] : 'N/A')); ?></td>
                <td>
                    <span class="btn btn-sm <?php echo $isOffline ? 'btn-danger' : ''; ?>" style="font-size: 11px;">
                        <?php echo htmlspecialchars($log['action']); ?>
                    </span>
                </td>
                <td style="text-align: left; <?php echo $isOffline ? 'color: #dc2626; font-weight: bold;' : ''; ?>">
                    <?php echo htmlspecialchars($log['details']); ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>