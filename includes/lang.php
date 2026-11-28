<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_GET['lang'])) {
    $lang = $_GET['lang'] === 'en' ? 'en' : 'vi';
    $_SESSION['lang'] = $lang;
    setcookie('lang', $lang, time() + (86400 * 30), "/");
    $uri = strtok($_SERVER['REQUEST_URI'], '?');
    $queryParams = $_GET;
    unset($queryParams['lang']);
    $queryString = http_build_query($queryParams);
    header("Location: " . $uri . ($queryString ? '?' . $queryString : ''));
    exit();
}

$current_lang = $_SESSION['lang'] ?? $_COOKIE['lang'] ?? 'vi';

$translations = [
    'vi' => [
        'dashboard' => 'Dashboard Tổng Quan',
        'clocks' => 'Quản Lý Đồng Hồ',
        'licenses' => 'Quản Lý License',
        'license_page' => 'Kích Hoạt License',
        'company_info' => 'Thông Tin Đơn Vị',
        'logout' => 'Đăng Xuất',
        'login' => 'Đăng Nhập',
        'register' => 'Đăng Ký Tài Khoản',
        'temp' => 'Nhiệt độ',
        'hum' => 'Độ ẩm',
        'alarm' => 'Cảnh báo',
        'normal' => 'Bình thường',
        'temp_alarm' => 'Cảnh Báo Nhiệt Độ!',
        'hum_alarm' => 'Cảnh Báo Độ Ẩm!',
        'both_alarm' => 'Cảnh Báo Nhiệt Độ & Độ Ẩm!',
        'cloud_days' => 'Thời gian sử dụng cloud còn lại',
        'user_id' => 'Dãy ID Duy Nhất Tài Khoản',
        'enter_license' => 'Nhập License Key',
        'activate_trial' => 'Kích Hoạt Dùng Thử 7 Ngày',
        'view_detail' => 'Giám Sát Chi Tiết',
        'add_clock' => 'Thêm Đồng Hồ Mới',
        'edit_info' => 'Chỉnh Sửa Thông Tin Đơn Vị',
        'admin_overview' => 'Giám Sát Người Dùng (Admin)',
        'min' => 'Thấp Nhất',
        'max' => 'Cao Nhất',
        'avg' => 'Trung Bình',
        'last_reading' => 'Thông số mới nhất được đo vào lúc',
        'readings_count' => 'Số lần đọc',
        'update' => 'Cập Nhật',
        'download_pdf' => 'Tải Báo Cáo PDF',
        'combined_chart' => 'Biểu Đồ Gộp (Nhiệt & Ẩm)',
        'separate_chart' => 'Biểu Đồ Tách Biệt',
        'theme' => 'Giao Diện',
        'theme_default' => 'Sáng Modern',
        'theme_dark' => 'Tối Glassmorphism',
        'theme_corporate' => 'Xanh Doanh Nghiệp',
        'company_name' => 'Tên Công ty / Đơn vị',
        'address' => 'Địa chỉ',
        'location_area' => 'Vị trí / Khu vực lắp đặt',
        'responsible_person' => 'Người chịu trách nhiệm',
        'phone' => 'Số điện thoại liên hệ',
        'clock_count' => 'Số lượng đồng hồ'
    ],
    'en' => [
        'dashboard' => 'Overview Dashboard',
        'clocks' => 'Clock Management',
        'licenses' => 'License Management',
        'license_page' => 'Activate License',
        'company_info' => 'Company Profile',
        'logout' => 'Logout',
        'login' => 'Login',
        'register' => 'Register Account',
        'temp' => 'Temperature',
        'hum' => 'Humidity',
        'alarm' => 'Alarm',
        'normal' => 'Normal',
        'temp_alarm' => 'Temperature Alarm!',
        'hum_alarm' => 'Humidity Alarm!',
        'both_alarm' => 'Temperature & Humidity Alarm!',
        'cloud_days' => 'Remaining Cloud Usage Time',
        'user_id' => 'Unique User Account ID',
        'enter_license' => 'Enter License Key',
        'activate_trial' => 'Activate 7-Day Free Trial',
        'view_detail' => 'View Details',
        'add_clock' => 'Add New Clock',
        'edit_info' => 'Edit Company Info',
        'admin_overview' => 'User Management (Admin)',
        'min' => 'Minimum',
        'max' => 'Maximum',
        'avg' => 'Average',
        'last_reading' => 'Latest parameters measured at',
        'readings_count' => 'Readings Limit',
        'update' => 'Update',
        'download_pdf' => 'Download PDF Report',
        'combined_chart' => 'Combined Chart',
        'separate_chart' => 'Separated Charts',
        'theme' => 'Theme',
        'theme_default' => 'Modern Light',
        'theme_dark' => 'Glassmorphism Dark',
        'theme_corporate' => 'Corporate Blue',
        'company_name' => 'Company / Organization',
        'address' => 'Address',
        'location_area' => 'Installation Location',
        'responsible_person' => 'Person in Charge',
        'phone' => 'Contact Phone',
        'clock_count' => 'Clock Count'
    ]
];

function __($key) {
    global $translations, $current_lang;
    return $translations[$current_lang][$key] ?? $key;
}
?>