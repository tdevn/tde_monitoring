<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAuth();

// Tự động autoload PhpSpreadsheet qua Composer
if (file_exists(__DIR__ . '/../vendor/autoload.php')) {
    require_once __DIR__ . '/../vendor/autoload.php';
} else {
    die("Lỗi: Chưa cài đặt Composer PhpSpreadsheet! Vui lòng chạy lệnh 'composer require phpoffice/phpspreadsheet' trên Server.");
}

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

$clock_id      = isset($_GET['clock_id']) ? intval($_GET['clock_id']) : 0;
$startDateTime = $_GET['startDateTime'] ?? date('Y-m-d 00:00:00');
$endDateTime   = $_GET['endDateTime'] ?? date('Y-m-d 23:59:59');

if (!hasClockAccess($pdo, $clock_id)) {
    die("Bạn không có quyền truy cập dữ liệu đồng hồ này!");
}

// Lấy thông tin đồng hồ
$stmt_clock = $pdo->prepare("SELECT * FROM clocks WHERE id = ?");
$stmt_clock->execute([$clock_id]);
$clock = $stmt_clock->fetch();

// Truy vấn dữ liệu thô
$stmt = $pdo->prepare("
    SELECT * FROM sensor_data 
    WHERE clock_id = ? AND reading_time BETWEEN ? AND ? 
    ORDER BY id ASC
");
$stmt->execute([$clock_id, str_replace('T', ' ', $startDateTime), str_replace('T', ' ', $endDateTime)]);
$rows = $stmt->fetchAll();

// TẠO FILE SPREADSHEET
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle("Raw Data");

// 1. Tiêu đề Báo Cáo
$sheet->setCellValue('A1', 'BÁO CÁO DỮ LIỆU THÔ GIÁM SÁT MÔI TRƯỜNG (RAW DATA)');
$sheet->mergeCells('A1:G1');
$sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('0284C7'));
$sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->setCellValue('A2', "Thiết bị: {$clock['clock_name']} (#{$clock['id']}) | Khung thời gian: {$startDateTime} đến {$endDateTime}");
$sheet->mergeCells('A2:G2');
$sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

// 2. Header Bảng
$headers = ['STT', 'Mã Cảm Biến', 'Vị Trí', 'Nhiệt Độ (°C)', 'Độ Ẩm (%RH)', 'Trạng Thái Cảnh Báo', 'Thời Gian Ghi Nhận'];
$sheet->fromArray($headers, NULL, 'A4');

$headerStyle = [
    'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '0284C7']],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
];
$sheet->getStyle('A4:G4')->applyFromArray($headerStyle);

// 3. Đổ dữ liệu
$rowNum = 5;
foreach ($rows as $index => $r) {
    $alarm = intval($r['alarm']);
    
    $alarmText = 'Bình thường';
    if ($alarm === 1) $alarmText = 'Cảnh Báo Nhiệt Độ';
    if ($alarm === 2) $alarmText = 'Cảnh Báo Độ Ẩm';
    if ($alarm === 3) $alarmText = 'Cảnh Báo Nhiệt & Ẩm';

    $sheet->setCellValue("A{$rowNum}", $index + 1);
    $sheet->setCellValue("B{$rowNum}", $r['sensor_name']);
    $sheet->setCellValue("C{$rowNum}", $r['location']);
    $sheet->setCellValue("D{$rowNum}", $r['temp']);
    $sheet->setCellValue("E{$rowNum}", $r['hum']);
    $sheet->setCellValue("F{$rowNum}", $alarmText);
    $sheet->setCellValue("G{$rowNum}", $r['reading_time']);

    // Căn giữa
    $sheet->getStyle("A{$rowNum}:G{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

    // Nổi bật Dòng có Cảnh báo (Nền hồng nhẹ, Chữ đỏ đậm)
    if ($alarm > 0) {
        $sheet->getStyle("A{$rowNum}:G{$rowNum}")->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
            'font' => ['bold' => true, 'color' => ['rgb' => 'DC2626']]
        ]);
    }

    $rowNum++;
}

// Auto fit độ rộng cột
foreach (range('A', 'G') as $col) {
    $sheet->getColumnDimension($col)->setAutoSize(true);
}

// Xuất file về Browser
$filename = "RawData_Clock_{$clock_id}_" . date('Ymd_His') . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit();
?>