<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$message = '';
$error = '';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $now = time();
        $window = $_SESSION['reset_request_window'] ?? 0;
        $count = $_SESSION['reset_request_count'] ?? 0;
        if ($now - $window >= 900) {
            $_SESSION['reset_request_window'] = $now;
            $_SESSION['reset_request_count'] = 0;
            $count = 0;
        }

        if ($count >= 5) {
            $message = 'Nếu địa chỉ email này được đăng ký, bạn sẽ nhận được hướng dẫn đặt lại mật khẩu.';
        } else {
            $_SESSION['reset_request_count'] = $count + 1;
            $email = trim($_POST['email'] ?? '');
            if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $stmt = $pdo->prepare('SELECT id, username, email FROM users WHERE email = ? LIMIT 1');
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                if ($user) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token);
                    $expiresAt = date('Y-m-d H:i:s', $now + 3600);
                    $pdo->prepare('DELETE FROM password_resets WHERE email = ? OR expires_at < NOW()')->execute([$user['email']]);
                    $insert = $pdo->prepare('INSERT INTO password_resets (email, token_hash, expires_at) VALUES (?, ?, ?)');
                    $insert->execute([$user['email'], $tokenHash, $expiresAt]);

                    try {
                        $autoload = __DIR__ . '/vendor/autoload.php';
                        if (!is_file($autoload)) {
                            throw new RuntimeException('PHPMailer is not installed. Run composer install.');
                        }
                        require_once $autoload;
                        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                        $mail->isSMTP();
                        $mail->Host = getenv('SMTP_HOST') ?: 'smtp.hostinger.com';
                        $mail->SMTPAuth = true;
                        $mail->Username = getenv('SMTP_USERNAME') ?: 'admin@giamsat.tde.vn';
                        $mail->Password = getenv('SMTP_PASSWORD') ?: '';
                        $mail->Port = (int)(getenv('SMTP_PORT') ?: 465);
                        $mail->SMTPSecure = $mail->Port === 465
                            ? PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                            : PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->CharSet = 'UTF-8';
                        $mail->setFrom('admin@giamsat.tde.vn', 'TDE Monitoring');
                        $mail->addAddress($user['email'], $user['username']);

                        $appUrl = rtrim(getenv('APP_URL') ?: 'https://giamsat.tde.vn/tde_monitoring', '/');
                        $resetUrl = $appUrl . '/reset_password.php?token=' . rawurlencode($token);
                        $safeName = htmlspecialchars($user['username'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $safeUrl = htmlspecialchars($resetUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                        $mail->isHTML(true);
                        $mail->Subject = 'Đặt lại mật khẩu TDE Monitoring';
                        $mail->Body = '<p>Xin chào ' . $safeName . ',</p><p>Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản của bạn.</p><p><a href="' . $safeUrl . '">Đặt lại mật khẩu</a></p><p>Liên kết có hiệu lực trong 60 phút và chỉ sử dụng được một lần. Nếu bạn không yêu cầu, hãy bỏ qua email này.</p>';
                        $mail->AltBody = "Xin chào {$user['username']},\n\nĐặt lại mật khẩu tại: {$resetUrl}\nLiên kết hết hạn sau 60 phút.";
                        $mail->send();
                    } catch (Throwable $e) {
                        error_log('Password reset email failed: ' . $e->getMessage());
                    }
                }
            }
            // Không tiết lộ liệu email có tồn tại hay không.
            $message = 'Nếu địa chỉ email này được đăng ký, bạn sẽ nhận được hướng dẫn đặt lại mật khẩu.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($_SESSION['lang'] ?? 'vi', ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu - TDE Monitoring</title>
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/navigation.css'); ?>">
</head>
<body class="auth-body">
    <main class="auth-box">
        <div class="auth-mark" aria-hidden="true">TDE</div>
        <p class="auth-eyebrow">KHÔI PHỤC TÀI KHOẢN</p>
        <h1>Quên mật khẩu?</h1>
        <p class="auth-description">Nhập email đã đăng ký. Chúng tôi sẽ gửi liên kết đặt lại mật khẩu nếu email tồn tại trong hệ thống.</p>
        <?php if ($message): ?><p class="notice notice-success" role="status"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
        <?php if ($error): ?><p class="notice notice-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
        <form method="POST" action="<?php echo htmlspecialchars(get_base_url('forgot_password.php'), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <label class="sr-only" for="reset-email">Email đã đăng ký</label>
            <input id="reset-email" type="email" name="email" placeholder="Email đã đăng ký" autocomplete="email" required>
            <button type="submit" class="btn auth-submit">Gửi liên kết đặt lại</button>
        </form>
        <p class="auth-secondary"><a href="<?php echo htmlspecialchars(get_base_url('login.php'), ENT_QUOTES, 'UTF-8'); ?>">← Quay lại đăng nhập</a></p>
    </main>
</body>
</html>
