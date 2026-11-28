<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$message = '';
$error = '';

// Lấy thông tin user_code
$stmt = $pdo->prepare("SELECT user_code FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user_code = $stmt->fetchColumn();

// Xử lý Kích hoạt License Key
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_key'])) {
    $license_key = trim($_POST['license_key']);
    $days = verifyLicenseKey($user_code, $license_key);

    if ($days !== false) {
        $expires_at = date('Y-m-d H:i:s', strtotime("+$days days"));
        $stmt = $pdo->prepare("INSERT INTO licenses (user_id, license_key, days, expires_at) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $license_key, $days, $expires_at]);
        $message = "Kích hoạt License thành công! Bạn có $days ngày sử dụng.";
    } else {
        $error = "License Key không hợp lệ hoặc không khớp với ID tài khoản của bạn!";
    }
}

// Xử lý Đăng ký Dùng thử 7 Ngày
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activate_trial'])) {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM licenses WHERE user_id = ? AND is_trial = 1");
    $stmt->execute([$_SESSION['user_id']]);
    if ($stmt->fetchColumn() > 0) {
        $error = "Tài khoản của bạn đã sử dụng gói dùng thử trước đây!";
    } else {
        $days = 7;
        $trial_key = "TRIAL-7DAYS-KEY";
        $expires_at = date('Y-m-d H:i:s', strtotime("+$days days"));
        $stmt = $pdo->prepare("INSERT INTO licenses (user_id, license_key, days, expires_at, is_trial) VALUES (?, ?, ?, ?, 1)");
        $stmt->execute([$_SESSION['user_id'], $trial_key, $days, $expires_at]);
        $message = "Đã kích hoạt thành công 7 ngày dùng thử miễn phí!";
    }
}

$remaining = getRemainingDays($_SESSION['user_id']);
include __DIR__ . '/includes/header.php';
?>

<div class="card" style="max-width: 600px; margin: 30px auto;">
    <h2>🔑 <?php echo __('license_page'); ?></h2>
    <?php if(isset($_GET['expired'])): ?>
        <p style="color: red; font-weight: bold; margin-bottom: 15px;">⚠️ Phần mềm của bạn đã hết hạn hoặc chưa kích hoạt License. Vui lòng nhập Key để tiếp tục!</p>
    <?php endif; ?>

    <?php if($message): ?><p style="color: green; font-weight: bold; margin-bottom: 10px;"><?php echo $message; ?></p><?php endif; ?>
    <?php if($error): ?><p style="color: red; font-weight: bold; margin-bottom: 10px;"><?php echo $error; ?></p><?php endif; ?>

    <div style="background: #e2e8f0; padding: 15px; border-radius: 8px; margin-bottom: 20px;">
        <p><strong><?php echo __('user_id'); ?>:</strong></p>
        <code style="font-size: 1.2rem; font-weight: bold; color: #2563eb;"><?php echo htmlspecialchars($user_code); ?></code>
        <p style="font-size: 12px; color: #64748b; margin-top: 5px;">* Cung cấp dãy ID này cho Admin để nhận License Key tương ứng.</p>
    </div>

    <p style="margin-bottom: 15px;">Thời gian còn lại: <strong><?php echo $remaining; ?> ngày</strong></p>

    <form method="POST">
        <label><strong><?php echo __('enter_license'); ?>:</strong></label>
        <input type="text" name="license_key" placeholder="VD: TDE-30D-A1B2C3D4E5F67890" style="width: 100%; padding: 10px; margin: 10px 0; border-radius: 6px; border: 1px solid #ccc;" required>
        <button type="submit" name="submit_key" class="btn" style="width: 100%;"><?php echo __('update'); ?></button>
    </form>

    <hr style="margin: 20px 0;">

    <form method="POST">
        <button type="submit" name="activate_trial" class="btn btn-success" style="width: 100%;">🎁 <?php echo __('activate_trial'); ?></button>
    </form>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>