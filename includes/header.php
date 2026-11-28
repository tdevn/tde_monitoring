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

// Hàm giữ nguyên các tham số GET khi chuyển đổi Theme
function buildThemeUrl($themeCode) {
    $queryParams = $_GET;
    $queryParams['set_theme'] = $themeCode;
    return '?' . http_build_query($queryParams);
}

$current_lang = $_SESSION['lang'] ?? 'vi';
$current_page = basename($_SERVER['SCRIPT_NAME'] ?? '');
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($current_lang, ENT_QUOTES, 'UTF-8'); ?>" data-theme="<?php echo htmlspecialchars($theme, ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <title>HỆ THỐNG GIÁM SÁT | TDE Monitoring System</title>
    <link rel="icon" href="https://thietbidiennhaxuong.net/wp-content/uploads/2022/12/cropped-d5196ff47b72ba2ce363.jpg" type="image/x-icon">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/navigation.css'); ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <nav class="navbar" aria-label="Điều hướng chính">
        <a href="<?php echo get_base_url('index.php'); ?>" class="brand" title="TDE Cloud Monitoring">
            <img src="https://giamsat.tde.vn/uploads/logo-tde-monitorring.svg" alt="TDE Monitoring" width="180" height="100">
        </a>

        <div class="menu">
            <div class="menu-links">
                <a class="<?php echo $current_page === 'index.php' ? 'is-active' : ''; ?>" href="<?php echo get_base_url('index.php'); ?>"><?php echo __('dashboard'); ?></a>
                <a class="<?php echo in_array($current_page, ['clocks.php', 'clock_detail.php'], true) ? 'is-active' : ''; ?>" href="<?php echo get_base_url('clocks.php'); ?>"><?php echo __('clocks'); ?></a>
                <?php if (!isAdmin()): ?>
                    <a class="<?php echo $current_page === 'company_info.php' ? 'is-active' : ''; ?>" href="<?php echo get_base_url('company_info.php'); ?>"><?php echo __('company_info'); ?></a>
                    <a class="<?php echo $current_page === 'license.php' ? 'is-active' : ''; ?>" href="<?php echo get_base_url('license.php'); ?>"><?php echo __('license_page'); ?></a>
                <?php else: ?>
                    <a class="<?php echo $current_page === 'generate_license.php' ? 'is-active' : ''; ?>" href="<?php echo get_base_url('admin/generate_license.php'); ?>"><?php echo __('licenses'); ?></a>
                <?php endif; ?>
            </div>

            <div class="menu-controls">
                <label class="sr-only" for="language-select">Ngôn ngữ</label>
                <select id="language-select" class="nav-select" onchange="location = this.value;">
                    <option value="<?php echo htmlspecialchars(buildLangUrl('vi'), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $current_lang === 'vi' ? 'selected' : ''; ?>>🇻🇳 VI</option>
                    <option value="<?php echo htmlspecialchars(buildLangUrl('en'), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $current_lang === 'en' ? 'selected' : ''; ?>>🇬🇧 EN</option>
                </select>
                <label class="sr-only" for="theme-select"><?php echo __('theme'); ?></label>
                <select id="theme-select" class="nav-select" onchange="location = this.value;">
                    <option value="<?php echo htmlspecialchars(buildThemeUrl('default'), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $theme === 'default' ? 'selected' : ''; ?>><?php echo __('theme_default'); ?></option>
                    <option value="<?php echo htmlspecialchars(buildThemeUrl('dark'), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $theme === 'dark' ? 'selected' : ''; ?>><?php echo __('theme_dark'); ?></option>
                    <option value="<?php echo htmlspecialchars(buildThemeUrl('corporate'), ENT_QUOTES, 'UTF-8'); ?>" <?php echo $theme === 'corporate' ? 'selected' : ''; ?>><?php echo __('theme_corporate'); ?></option>
                </select>
                <a href="<?php echo get_base_url('logout.php'); ?>" class="nav-user" title="<?php echo __('logout'); ?>">
                    <span class="nav-avatar" aria-hidden="true"><?php echo htmlspecialchars(strtoupper(substr($_SESSION['username'] ?? 'U', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="nav-user-name"><?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                    <span class="nav-logout"><?php echo __('logout'); ?> ↗</span>
                </a>
            </div>
        </div>
    </nav>
    <div class="container">
