<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/lang.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function getRemainingDays($user_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT expires_at FROM licenses WHERE user_id = ? AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
    $stmt->execute([$user_id]);
    $license = $stmt->fetch();
    if (!$license) return 0;
    
    $diff = ceil((strtotime($license['expires_at']) - time()) / 86400);
    return $diff > 0 ? (int)$diff : 0;
}

function requireAuth() {
    if (!isLoggedIn()) {
        header("Location: " . get_base_url('login.php'));
        exit();
    }
    
    if (!isAdmin()) {
        $current_script = basename($_SERVER['SCRIPT_NAME']);
        $allowed_pages = ['license.php', 'logout.php', 'login.php'];
        if (!in_array($current_script, $allowed_pages)) {
            if (getRemainingDays($_SESSION['user_id']) <= 0) {
                header("Location: " . get_base_url('license.php?expired=1'));
                exit();
            }
        }
    }
}

function requireAdmin() {
    requireAuth();
    if (!isAdmin()) {
        die("Từ chối truy cập: Bạn không có quyền Admin.");
    }
}

function hasClockAccess($pdo, $clock_id) {
    if (isAdmin()) return true;
    $stmt = $pdo->prepare("SELECT id FROM clocks WHERE id = ? AND user_id = ?");
    $stmt->execute([$clock_id, $_SESSION['user_id']]);
    return $stmt->fetch() ? true : false;
}

define('LICENSE_SECRET', 'TDE_MONITORING_SECRET_SALT_2026');

function generateLicenseKey($user_code, $days) {
    $raw = $user_code . '|' . $days . '|' . LICENSE_SECRET;
    $hash = strtoupper(substr(hash('sha256', $raw), 0, 16));
    return "TDE-{$days}D-{$hash}";
}

function verifyLicenseKey($user_code, $key) {
    if (!preg_match('/^TDE-(\d+)D-([A-F0-9]{16})$/i', trim($key), $matches)) {
        return false;
    }
    $days = (int)$matches[1];
    $expected = generateLicenseKey($user_code, $days);
    return (strtoupper(trim($key)) === strtoupper($expected)) ? $days : false;
}

?>