<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

$clock_id      = isset($_GET['clock_id']) ? intval($_GET['clock_id']) : 0;
$startDateTime = $_GET['startDateTime'] ?? date('Y-m-d 00:00:00');
$endDateTime   = $_GET['endDateTime'] ?? date('Y-m-d 23:59:59');
$template      = $_GET['template'] ?? 'factory';

if (!hasClockAccess($pdo, $clock_id)) {
    die("Bạn không có quyền xuất báo cáo!");
}

$stmt_info = $pdo->prepare("SELECT * FROM user_info WHERE user_id = ?");
$stmt_info->execute([$_SESSION['user_id']]);
$info = $stmt_info->fetch() ?: [];

$stmt_clock = $pdo->prepare("SELECT * FROM clocks WHERE id = ?");
$stmt_clock->execute([$clock_id]);
$clock = $stmt_clock->fetch();

$stmt = $pdo->prepare("SELECT * FROM sensor_data 
                        WHERE clock_id = ? AND reading_time BETWEEN ? AND ? 
                        ORDER BY id ASC");
$stmt->execute([$clock_id, str_replace('T', ' ', $startDateTime), str_replace('T', ' ', $endDateTime)]);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Báo Cáo Giám Sát - <?php echo htmlspecialchars($clock['clock_name']); ?></title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { padding: 20px; background: #fff; color: #1e293b; }
        
        /* Bộ Chọn Template In Trực Tiếp */
        .template-selector { background: #f8fafc; padding: 15px; border: 1px solid #cbd5e1; border-radius: 8px; margin-bottom: 20px; }
        .template-selector select { padding: 8px; font-size: 14px; border-radius: 4px; }

        /* CSS Mẫu 1: Nhà Máy Xí Nghiệp (Factory) */
        .tpl-factory { border-top: 5px solid #0284c7; }
        
        /* CSS Mẫu 2: Kho Lạnh (Cold Storage) */
        .tpl-coldstorage { border-top: 5px solid #06b6d4; background: #f0fdf4; }

        /* CSS Mẫu 3: Phòng Sạch Y Tế (Cleanroom) */
        .tpl-cleanroom { border: 2px solid #10b981; border-radius: 10px; padding: 15px; }

        /* CSS Mẫu 4: Văn Phòng Tòa Nhà (Office) */
        .tpl-office { border-top: 5px solid #6366f1; }

        /* CSS Mẫu 5: Tiêu Chuẩn Thông Dụng (Standard) */
        .tpl-standard { border-top: 5px solid #475569; }

        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 9px; text-align: center; font-size: 13px; }
        th { background: #f1f5f9; font-weight: bold; }

        .text-red { color: #dc2626; font-weight: bold; }
        .text-blue { color: #2563eb; font-weight: bold; }
        .text-cyan { color: #0284c7; font-weight: bold; }

        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

    <!-- Thanh Điều Hướng & Chọn Template -->
    <div class="no-print template-selector" style="display: flex; justify-content: space-between; align-items: center;">
        <div>
            <label><strong>🎨 Chọn Template Báo Cáo:</strong></label>
            <select onchange="document.getElementById('reportContainer').className = this.value;">
                <option value="tpl-factory" <?php echo $template === 'factory' ? 'selected' : ''; ?>>Mẫu 1: Nhà Máy & Xí Nghiệp</option>
                <option value="tpl-coldstorage" <?php echo $template === 'coldstorage' ? 'selected' : ''; ?>>Mẫu 2: Kho Lạnh Thực Phẩm</option>
                <option value="tpl-cleanroom" <?php echo $template === 'cleanroom' ? 'selected' : ''; ?>>Mẫu 3: Phòng Sạch / Dược Phẩm</option>
                <option value="tpl-office" <?php echo $template === 'office' ? 'selected' : ''; ?>>Mẫu 4: Văn Phòng / Tòa Nhà</option>
                <option value="tpl-standard" <?php echo $template === 'standard' ? 'selected' : ''; ?>>Mẫu 5: Tiêu Chuẩn Thông Dụng</option>
            </select>
        </div>
        <button onclick="window.print()" style="padding: 10px 20px; background: #10b981; color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;">🖨️ In Báo Cáo / Tải PDF</button>
    </div>

    <!-- Container Nội Dung Báo Cáo -->
    <div id="reportContainer" class="tpl-<?php echo htmlspecialchars($template); ?>">
        
        <div style="display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #e2e8f0; padding-bottom: 12px;">
            <div>
                <h2 style="margin: 0; color: #0f172a;"><?php echo htmlspecialchars($info['company_name'] ?: 'CÔNG TY TNHH TDE'); ?></h2>
                <p style="font-size: 13px; margin-top: 4px; color: #64748b;">
                    📍 Địa chỉ: <?php echo htmlspecialchars($info['address'] ?: 'N/A'); ?><br>
                    👤 Người quản lý: <?php echo htmlspecialchars($info['responsible_person'] ?: 'N/A'); ?> | SĐT: <?php echo htmlspecialchars($info['phone'] ?: 'N/A'); ?>
                </p>
            </div>
            <div style="text-align: right;">
                <h3 style="margin: 0; color: #0284c7;">BÁO CÁO GIÁM SÁT MÔI TRƯỜNG</h3>
                <p style="font-size: 13px; margin-top: 4px;">
                    Thiết bị: <strong><?php echo htmlspecialchars($clock['clock_name']); ?></strong><br>
                    Thời gian: <?php echo $startDateTime; ?> ➔ <?php echo $endDateTime; ?>
                </p>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>STT</th>
                    <th>Cảm Biến</th>
                    <th>Vị Trí Lắp Đặt</th>
                    <th>Nhiệt Độ (°C)</th>
                    <th>Độ Ẩm (%RH)</th>
                    <th>Trạng Thái Cảnh Báo</th>
                    <th>Thời Gian Ghi Nhận</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $index => $r): 
                    $alarm = intval($r['alarm']);
                    $tempAlarm = ($alarm === 1 || $alarm === 3);
                    $humAlarm  = ($alarm === 2 || $alarm === 3);

                    $alarmText = 'Bình thường';
                    if($alarm === 1) $alarmText = 'Cảnh Báo Nhiệt Độ';
                    if($alarm === 2) $alarmText = 'Cảnh Báo Độ Ẩm';
                    if($alarm === 3) $alarmText = 'Cảnh Báo Nhiệt & Ẩm';
                ?>
                <tr>
                    <td><?php echo $index + 1; ?></td>
                    <td><?php echo htmlspecialchars($r['sensor_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['location']); ?></td>
                    
                    <!-- Đổi màu riêng biệt từng giá trị khi có cảnh báo -->
                    <td class="<?php echo $tempAlarm ? 'text-red' : 'text-blue'; ?>">
                        <?php echo $r['temp']; ?> °C
                    </td>
                    <td class="<?php echo $humAlarm ? 'text-red' : 'text-cyan'; ?>">
                        <?php echo $r['hum']; ?> %
                    </td>
                    
                    <td class="<?php echo $alarm > 0 ? 'text-red' : ''; ?>">
                        <?php echo $alarm > 0 ? '⚠️ ' . $alarmText : '✔️ Bình thường'; ?>
                    </td>
                    <td><?php echo $r['reading_time']; ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="margin-top: 30px; display: flex; justify-content: space-between; text-align: center; font-size: 13px;">
            <div>
                <strong>Người Lập Báo Cáo</strong><br><br><br>
                (Ký & ghi rõ họ tên)
            </div>
            <div>
                <strong>Xác Nhận Của Trưởng Đơn Vị</strong><br><br><br>
                (Ký & đóng dấu)
            </div>
        </div>
    </div>

</body>
</html>