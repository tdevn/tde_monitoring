<?php 
require_once __DIR__ . '/auth.php'; 

// Lưu ngôn ngữ vào Session
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

// Cập nhật giao diện khi đổi theme
if (isset($_GET['set_theme'])) {
    $_SESSION['theme'] = $_GET['set_theme'];
    $uri = strtok($_SERVER['REQUEST_URI'], '?');
    $queryParams = $_GET;
    unset($queryParams['set_theme']);
    $queryString = http_build_query($queryParams);
    header("Location: " . $uri . ($queryString ? '?' . $queryString : ''));
    exit();
}

$theme = $_SESSION['theme'] ?? 'default';

// Hàm giữ nguyên các tham số GET khi chuyển đổi Ngôn ngữ
function buildLangUrl($langCode) {
    $queryParams = $_GET;
    $queryParams['lang'] = $langCode;
    return '?' . http_build_query($queryParams);
}

// Hàm giữ nguyên các tham số GET khi chuyển đổi Theme (Sửa lỗi mất ID clock)
function buildThemeUrl($themeCode) {
    $queryParams = $_GET;
    $queryParams['set_theme'] = $themeCode;
    return '?' . http_build_query($queryParams);
}

$current_lang = $_SESSION['lang'] ?? 'vi';
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($current_lang); ?>" data-theme="<?php echo htmlspecialchars($theme); ?>">
<head>
    <meta charset="UTF-8">
    <title>HỆ THỐNG GIÁM SÁT | TDE Monitoring System</title>
    <link rel="icon" href="https://thietbidiennhaxuong.net/wp-content/uploads/2022/12/cropped-d5196ff47b72ba2ce363.jpg" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar">
        <a href="https://giamsat.tde.vn/tde_monitoring/" class="brand" title="TDE Cloud Monitoring">
            <img src="https://giamsat.tde.vn/uploads/logo-tde-monitorring.svg" alt="Logo TDE Monitoring - Hệ Thống Giám Sát Nhiệt Độ Độ Ẩm" width="180" height="100">
        </a>

        <div class="menu">
            <a href="<?php echo get_base_url('index.php'); ?>"><?php echo __('dashboard'); ?></a>
            <a href="<?php echo get_base_url('clocks.php'); ?>"><?php echo __('clocks'); ?></a>
            <?php if(!isAdmin()): ?>
                <a href="<?php echo get_base_url('company_info.php'); ?>"><?php echo __('company_info'); ?></a>
                <a href="<?php echo get_base_url('license.php'); ?>"><?php echo __('license_page'); ?></a>
            <?php else: ?>
                <a href="<?php echo get_base_url('admin/generate_license.php'); ?>"><?php echo __('licenses'); ?></a>
            <?php endif; ?>
            
            <!-- Chuyển ngôn ngữ -->
            <select onchange="location = this.value;" style="padding: 4px 8px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-main);">
                <option value="<?php echo buildLangUrl('vi'); ?>" <?php echo $current_lang === 'vi' ? 'selected' : ''; ?>>🇻🇳 VI</option>
                <option value="<?php echo buildLangUrl('en'); ?>" <?php echo $current_lang === 'en' ? 'selected' : ''; ?>>🇬🇧 EN</option>
            </select>
            
            <!-- Chuyển đổi Theme Giao diện -->
            <select onchange="location = this.value;" style="padding: 4px 8px; border-radius: 6px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-main);">
                <option value="<?php echo buildThemeUrl('default'); ?>" <?php echo $theme === 'default' ? 'selected' : ''; ?>><?php echo __('theme_default'); ?></option>
                <option value="<?php echo buildThemeUrl('dark'); ?>" <?php echo $theme === 'dark' ? 'selected' : ''; ?>><?php echo __('theme_dark'); ?></option>
                <option value="<?php echo buildThemeUrl('corporate'); ?>" <?php echo $theme === 'corporate' ? 'selected' : ''; ?>><?php echo __('theme_corporate'); ?></option>
            </select>
            <a href="<?php echo get_base_url('logout.php'); ?>" class="btn btn-sm btn-danger"><?php echo __('logout'); ?> (<?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>)</a>
        </div>
    </nav>
    <div class="container">