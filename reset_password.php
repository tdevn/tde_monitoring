<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$token = $_GET['token'] ?? $_POST['token'] ?? '';
$tokenValid = is_string($token) && preg_match('/^[a-f0-9]{64}$/i', $token);
$reset = null;
if ($tokenValid) {
    $stmt = $pdo->prepare('SELECT email FROM password_resets WHERE token_hash = ? AND expires_at > NOW() LIMIT 1');
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$error = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } elseif (!$reset) {
        $error = 'Liên kết không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.';
    } else {
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['password_confirm'] ?? '';
        if (strlen($password) < 10) {
            $error = 'Mật khẩu mới cần có ít nhất 10 ký tự.';
        } elseif ($password !== $confirm) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $pdo->beginTransaction();
            try {
                $update = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
                $update->execute([password_hash($password, PASSWORD_DEFAULT), $reset['email']]);
                $delete = $pdo->prepare('DELETE FROM password_resets WHERE email = ?');
                $delete->execute([$reset['email']]);
                $pdo->commit();
                $success = true;
            } catch (Throwable $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($_SESSION['lang'] ?? 'vi', ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đặt lại mật khẩu - TDE Monitoring</title>
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/navigation.css'); ?>">
</head>
<body class="auth-body">
    <main class="auth-box">
        <div class="auth-mark" aria-hidden="true">TDE</div>
        <p class="auth-eyebrow">BẢO MẬT TÀI KHOẢN</p>
        <h1>Đặt mật khẩu mới</h1>
        <?php if ($success): ?>
            <p class="notice notice-success">Mật khẩu đã được cập nhật. Bạn có thể đăng nhập bằng mật khẩu mới.</p>
            <p class="auth-secondary"><a href="<?php echo htmlspecialchars(get_base_url('login.php'), ENT_QUOTES, 'UTF-8'); ?>">Đăng nhập</a></p>
        <?php elseif (!$reset): ?>
            <p class="notice notice-error">Liên kết không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.</p>
            <p class="auth-secondary"><a href="<?php echo htmlspecialchars(get_base_url('forgot_password.php'), ENT_QUOTES, 'UTF-8'); ?>">Yêu cầu liên kết mới</a></p>
        <?php else: ?>
            <p class="auth-description">Chọn mật khẩu mới có ít nhất 10 ký tự.</p>
            <?php if ($error): ?><p class="notice notice-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
            <form method="POST" action="<?php echo htmlspecialchars(get_base_url('reset_password.php'), ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                <label class="sr-only" for="new-password">Mật khẩu mới</label>
                <input id="new-password" type="password" name="password" placeholder="Mật khẩu mới" autocomplete="new-password" minlength="10" required>
                <label class="sr-only" for="confirm-password">Nhập lại mật khẩu mới</label>
                <input id="confirm-password" type="password" name="password_confirm" placeholder="Nhập lại mật khẩu mới" autocomplete="new-password" minlength="10" required>
                <button type="submit" class="btn auth-submit">Lưu mật khẩu mới</button>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
