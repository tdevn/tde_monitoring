<?php
// Thiết lập múi giờ Việt Nam (UTC+7) cho toàn bộ hệ thống
date_default_timezone_set('Asia/Ho_Chi_Minh');

$host     = 'localhost';
$dbname   = 'u584403837_tde_monitoring';
$username = 'u584403837_tde_admin';
$password = 'Thientrang1@@';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    // Đảm bảo MySQL session cũng sử dụng múi giờ +07:00
    $pdo->exec("SET time_zone = '+07:00'");
} catch (PDOException $e) {
    die("Lỗi kết nối CSDL: " . $e->getMessage());
}

function get_base_url($path = '') {
    $script_name = $_SERVER['SCRIPT_NAME'] ?? '';
    $dir = str_replace('\\', '/', dirname($script_name));
    if (strpos($dir, '/admin') !== false) $dir = dirname($dir);
    if (strpos($dir, '/downloads') !== false) $dir = dirname($dir);
    if (strpos($dir, '/api') !== false) $dir = dirname($dir);
    $dir = rtrim($dir, '/');
    return $dir . '/' . ltrim($path, '/');
}

function asset_url($path) {
    $file_path = __DIR__ . '/../' . ltrim($path, '/');
    $version = file_exists($file_path) ? filemtime($file_path) : time();
    return get_base_url($path) . '?v=' . $version;
}
?>