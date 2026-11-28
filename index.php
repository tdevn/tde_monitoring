<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireAuth();

if (isAdmin()) {
    $stmt = $pdo->prepare("
        SELECT u.id, u.user_code, u.username, u.email, ui.company_name, ui.phone,
               (SELECT COUNT(*) FROM clocks WHERE user_id = u.id) as clock_count
        FROM users u
        LEFT JOIN user_info ui ON u.id = ui.user_id
        WHERE u.role = 'user'
        ORDER BY u.id DESC
    ");
    $stmt->execute();
    $users = $stmt->fetchAll();
    
    include __DIR__ . '/includes/header.php';
    ?>
    <h2>👑 <?php echo __('admin_overview'); ?></h2>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Tên tài khoản</th>
                    <th>Công ty / Đơn vị</th>
                    <th>Số điện thoại</th>
                    <th>Số đồng hồ</th>
                    <th>Số ngày cloud</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($users as $u): ?>
                <tr>
                    <td><code><?php echo htmlspecialchars($u['user_code']); ?></code></td>
                    <td><strong><?php echo htmlspecialchars($u['username']); ?></strong></td>
                    <td><?php echo htmlspecialchars($u['company_name'] ?: 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($u['phone'] ?: 'N/A'); ?></td>
                    <td><span class="btn btn-sm"><?php echo $u['clock_count']; ?></span></td>
                    <td><?php echo getRemainingDays($u['id']); ?> ngày</td>
                    <td>
                        <a href="admin/generate_license.php?user_code=<?php echo $u['user_code']; ?>" class="btn btn-sm btn-success">Cấp License Key</a>
                        <a href="admin/delete_user.php?id=<?php echo $u['id']; ?>" 
                           onclick="return confirm('⚠️ CẢNH BÁO: Xóa user [<?php echo htmlspecialchars($u['username']); ?>] sẽ XÓA TOÀN BỘ đồng hồ và DỮ LIỆU CẢM BIẾN tích lũy! Bạn có chắc chắn không?');" 
                           class="btn btn-sm btn-danger">Xóa User</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
    include __DIR__ . '/includes/footer.php';
    exit();
}

$stmt_info = $pdo->prepare("SELECT * FROM user_info WHERE user_id = ?");
$stmt_info->execute([$_SESSION['user_id']]);
$company = $stmt_info->fetch() ?: [];

include __DIR__ . '/includes/header.php';
?>

<div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px;">
    <div>
        <h3>🏢 <?php echo htmlspecialchars($company['company_name'] ?: 'Chưa cập nhật tên đơn vị'); ?></h3>
        <p style="font-size: 14px; color: var(--text-muted);">
            📍 <?php echo htmlspecialchars($company['address'] ?: 'N/A'); ?> | 
            👤 <?php echo htmlspecialchars($company['responsible_person'] ?: 'N/A'); ?> - 
            📞 <?php echo htmlspecialchars($company['phone'] ?: 'N/A'); ?>
        </p>
    </div>
    <a href="company_info.php" class="btn btn-sm"><?php echo __('edit_info'); ?></a>
</div>

<h2>📊 <?php echo __('dashboard'); ?></h2>
<div class="grid-cards" id="clockGrid"></div>

<script>
function loadDashboardData() {
    fetch('api/get-dashboard-data.php')
        .then(res => res.json())
        .then(data => {
            if(data.status === 'success') {
                let html = '';
                if(data.clocks.length === 0) {
                    html = '<p>Chưa có đồng hồ nào. Hãy vào trang <a href="clocks.php">Quản lý đồng hồ</a> để thêm.</p>';
                } else {
                    data.clocks.forEach(c => {
                        const isAlarm = c.last_alarm > 0;
                        const cardClass = isAlarm ? 'alarm' : 'normal';
                        
                        let alarmText = '<?php echo __("normal"); ?>';
                        if(c.last_alarm == 1) alarmText = '<?php echo __("temp_alarm"); ?>';
                        if(c.last_alarm == 2) alarmText = '<?php echo __("hum_alarm"); ?>';
                        if(c.last_alarm == 3) alarmText = '<?php echo __("both_alarm"); ?>';

                        html += `
                        <div class="card card-clock ${cardClass}">
                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                <h3>${c.clock_name}</h3>
                                <span style="font-size: 12px; color: var(--text-muted);">#${c.id}</span>
                            </div>
                            
                            <div style="font-size: 12px; color: var(--text-muted); margin-top: 4px;">
                                🕒 Đo lúc: <strong>${c.last_time ? c.last_time : '--:--:--'}</strong>
                            </div>

                            <div class="metrics-box">
                                <div>
                                    <span style="font-size: 12px; font-weight: bold;"><?php echo __("temp"); ?></span>
                                    <div class="metric-val" style="color: ${c.last_alarm == 1 || c.last_alarm == 3 ? '#dc2626' : '#2563eb'};">
                                        ${c.last_temp !== null ? c.last_temp + ' °C' : '--'}
                                    </div>
                                </div>
                                <div>
                                    <span style="font-size: 12px; font-weight: bold;"><?php echo __("hum"); ?></span>
                                    <div class="metric-val" style="color: ${c.last_alarm == 2 || c.last_alarm == 3 ? '#dc2626' : '#0284c7'};">
                                        ${c.last_hum !== null ? c.last_hum + ' %' : '--'}
                                    </div>
                                </div>
                            </div>
                            <div style="text-align: center; margin-bottom: 12px; font-size: 13px;">
                                ${isAlarm ? `<span class="bell-pulse">🔔</span> <strong style="color: #dc2626;">${alarmText}</strong>` : `<span style="color: #059669;">✔️ ${alarmText}</span>`}
                            </div>
                            <a href="clock_detail.php?id=${c.id}" class="btn" style="width: 100%; text-align: center;"><?php echo __("view_detail"); ?></a>
                        </div>`;
                    });
                }
                document.getElementById('clockGrid').innerHTML = html;
            }
        });
}

loadDashboardData();
setInterval(loadDashboardData, 3000);
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>