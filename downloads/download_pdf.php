<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

$clock_id = isset($_GET['clock_id']) ? intval($_GET['clock_id']) : 0;
$start_dt = $_GET['start_dt'] ?? date('Y-m-d\T00:00');
$end_dt   = $_GET['end_dt'] ?? date('Y-m-d\TH:i');
$template = $_GET['template'] ?? 'template1';

if (!hasClockAccess($pdo, $clock_id)) {
    die("Bạn không có quyền xuất báo cáo cho đồng hồ này!");
}

// Lấy thông tin đơn vị
$stmt_info = $pdo->prepare("SELECT * FROM user_info WHERE user_id = ?");
$stmt_info->execute([$_SESSION['user_id']]);
$info = $stmt_info->fetch() ?: [];

// Lấy thông tin đồng hồ
$stmt_clock = $pdo->prepare("SELECT * FROM clocks WHERE id = ?");
$stmt_clock->execute([$clock_id]);
$clock = $stmt_clock->fetch();

// Chuyển đổi định dạng datetime-local sang MySQL DATETIME
$start_formatted = date('Y-m-d H:i:s', strtotime($start_dt));
$end_formatted   = date('Y-m-d H:i:s', strtotime($end_dt));

$stmt = $pdo->prepare("SELECT * FROM sensor_data 
                        WHERE clock_id = ? AND reading_time BETWEEN ? AND ? 
                        ORDER BY id ASC");
$stmt->execute([$clock_id, $start_formatted, $end_formatted]);
$rows = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>BÁO CÁO | GIÁM SÁT NHIỆT ĐỘ & ĐỘ ẨM <?php echo htmlspecialchars($clock['clock_name']); ?></title>
    <link rel="icon" href="https://thietbidiennhaxuong.net/wp-content/uploads/2022/12/cropped-d5196ff47b72ba2ce363.jpg" type="image/x-icon">
    <link rel="shortcut icon" href="https://thietbidiennhaxuong.net/wp-content/uploads/2022/12/cropped-d5196ff47b72ba2ce363.jpg" type="image/x-icon">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta property="og:image" content="https://thietbidiennhaxuong.net/wp-content/uploads/2022/12/z3971957515863_7ac29a146bad0f22caf8ac85a6d6632e-1024x493.jpg" />
    <meta property="og:image:width" content="WIDTH_OF_IMAGE_IN_PIXELS" />
    <meta property="og:image:height" content="HEIGHT_OF_IMAGE_IN_PIXELS" />
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; }
        body { padding: 25px; color: #0f172a; background: #fff; }
        
        .no-print-bar {
            background: #1e293b; color: white; padding: 15px; border-radius: 8px; margin-bottom: 25px;
            display: flex; justify-content: space-between; align-items: center;
        }
        .no-print-bar select { padding: 8px; border-radius: 4px; font-weight: bold; }
        .btn-print { background: #10b981; color: white; border: none; padding: 8px 18px; border-radius: 4px; cursor: pointer; font-weight: bold; }

        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: center; font-size: 13px; }
        th { background: #f8fafc; font-weight: 700; }

        /* Template 1: Thông dụng */
        .tpl-template1 .header-box { border-bottom: 3px solid #0284c7; padding-bottom: 12px; margin-bottom: 20px; display: flex; justify-content: space-between; }
        
        /* Template 2: Nhà máy - Xí nghiệp */
        .tpl-template2 .header-box { background: #0f172a; color: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .tpl-template2 th { background: #334155; color: white; }

        /* Template 3: Văn phòng */
        .tpl-template3 .header-box { border-left: 6px solid #10b981; padding-left: 15px; margin-bottom: 20px; }
        .tpl-template3 th { background: #ecfdf5; color: #047857; }

        /* Template 4: Kho lạnh */
        .tpl-template4 .header-box { background: #e0f2fe; border: 1px solid #0284c7; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .tpl-template4 th { background: #0284c7; color: white; }

        /* Template 5: Phòng sạch */
        .tpl-template5 .header-box { text-align: center; border-bottom: 1px solid #000; padding-bottom: 15px; margin-bottom: 20px; }
        .tpl-template5 table, .tpl-template5 th, .tpl-template5 td { border: 1px solid #000; }

        .val-normal-temp { color: #059669; font-weight: bold; }
        .val-normal-hum { color: #0284c7; font-weight: bold; }
        .val-alarm { color: #dc2626; font-weight: bold; background: #fef2f2; }

        @media print {
            .no-print-bar { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body class="tpl-<?php echo htmlspecialchars($template); ?>">

    <!-- Thanh chuyển đổi Template & In PDF trực tiếp -->
    <div class="no-print-bar">
        <div>
            <strong>Chọn mẫu giao diện Báo cáo: </strong>
            <select onchange="location = 'download_pdf.php?clock_id=<?php echo $clock_id; ?>&start_dt=<?php echo urlencode($start_dt); ?>&end_dt=<?php echo urlencode($end_dt); ?>&template=' + this.value;">
                <option value="template1" <?php echo $template === 'template1' ? 'selected' : ''; ?>>Mẫu 1: Standard (Thông dụng)</option>
                <option value="template2" <?php echo $template === 'template2' ? 'selected' : ''; ?>>Mẫu 2: Factory (Nhà máy / Xí nghiệp)</option>
                <option value="template3" <?php echo $template === 'template3' ? 'selected' : ''; ?>>Mẫu 3: Office (Văn phòng hiện đại)</option>
                <option value="template4" <?php echo $template === 'template4' ? 'selected' : ''; ?>>Mẫu 4: Cold Storage (Kho lạnh tiêu chuẩn)</option>
                <option value="template5" <?php echo $template === 'template5' ? 'selected' : ''; ?>>Mẫu 5: Clean Room (Phòng sạch nghiêm ngặt)</option>
            </select>
        </div>
        <button onclick="window.print()" class="btn-print">🖨️ In / Tải Xuống Báo Cáo PDF</button>
    </div>

    <!-- Header Báo Cáo Thay Đổi Theo Template -->
    <div class="header-box">
        <div>
            <h2 style="margin-bottom: 5px;"><?php echo htmlspecialchars($info['company_name'] ?: 'CÔNG TY TNHH TDE'); ?></h2>
            <p><strong>Địa chỉ:</strong> <?php echo htmlspecialchars($info['address'] ?: 'N/A'); ?></p>
            <p><strong>Khu vực / Vị trí:</strong> <?php echo htmlspecialchars($info['location_area'] ?: 'N/A'); ?></p>
            <p><strong>Phụ trách:</strong> <?php echo htmlspecialchars($info['responsible_person'] ?: 'N/A'); ?> - <strong>SĐT:</strong> <?php echo htmlspecialchars($info['phone'] ?: 'N/A'); ?></p>
        </div>
        <div style="text-align: right; margin-top: 10px;">
            <h3 style="text-transform: uppercase;">BÁO CÁO GIÁM SÁT MÔI TRƯỜNG</h3>
            <p><strong>Thiết bị:</strong> <?php echo htmlspecialchars($clock['clock_name']); ?></p>
            <p><strong>Khoảng thời gian:</strong> <?php echo date('d/m/Y H:i', strtotime($start_dt)); ?> ➔ <?php echo date('d/m/Y H:i', strtotime($end_dt)); ?></p>
        </div>
    </div>

    <!-- Bảng Dữ Liệu Báo Cáo -->
    <table>
        <thead>
            <tr>
                <th>STT</th>
                <th>Cảm Biến</th>
                <th>Vị Trí</th>
                <th>Nhiệt Độ (°C)</th>
                <th>Độ Ẩm (%RH)</th>
                <th>Trạng Thái Cảnh Báo</th>
                <th>Thời Gian Ghi Nhận</th>
            </tr>
        </thead>
        <tbody>
            <?php if(empty($rows)): ?>
                <tr>
                    <td colspan="7" style="padding: 20px;">Không tìm thấy dữ liệu trong khoảng thời gian đã chọn.</td>
                </tr>
            <?php else: ?>
                <?php foreach ($rows as $idx => $r): 
                    $alm = (int)$r['alarm'];
                    $tAlarm = ($alm === 1 || $alm === 3);
                    $hAlarm = ($alm === 2 || $alm === 3);

                    $tClass = $tAlarm ? 'val-alarm' : 'val-normal-temp';
                    $hClass = $hAlarm ? 'val-alarm' : 'val-normal-hum';

                    $statusStr = '✔️ Bình thường';
                    if($alm === 1) $statusStr = '🔔 Cảnh báo Nhiệt độ';
                    if($alm === 2) $statusStr = '🔔 Cảnh báo Độ ẩm';
                    if($alm === 3) $statusStr = '🔔 Cảnh báo Nhiệt độ & Độ ẩm';
                ?>
                <tr>
                    <td><?php echo $idx + 1; ?></td>
                    <td><?php echo htmlspecialchars($r['sensor_name']); ?></td>
                    <td><?php echo htmlspecialchars($r['location']); ?></td>
                    <td class="<?php echo $tClass; ?>"><?php echo $r['temp']; ?> °C</td>
                    <td class="<?php echo $hClass; ?>"><?php echo $r['hum']; ?> %</td>
                    <td style="font-weight: bold; color: <?php echo $alm > 0 ? '#dc2626' : '#059669'; ?>;"><?php echo $statusStr; ?></td>
                    <td><?php echo date('d/m/Y H:i:s', strtotime($r['reading_time'])); ?></td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Khối Chữ Ký Dành Cho Template Kỹ Thuật (Nhà máy, Kho lạnh, Phòng sạch) -->
    <?php if(in_array($template, ['template2', 'template4', 'template5'])): ?>
    <div style="margin-top: 40px; display: flex; justify-content: space-between; text-align: center;">
        <div>
            <p><strong>Người Lập Báo Cáo</strong></p>
            <p style="font-size: 11px; color: #64748b;">(Ký và ghi rõ họ tên)</p>
        </div>
        <div>
            <p><strong>Quản Lý Kỹ Thuật / Giám Sát</strong></p>
            <p style="font-size: 11px; color: #64748b;">(Ký và đóng dấu)</p>
        </div>
    </div>
    <?php endif; ?>

</body>
</html>