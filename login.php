<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
        $error = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$login_input, $login_input]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['user_code'] = $user['user_code'];
            header('Location: ' . get_base_url('index.php'));
            exit();
        }
        $error = 'Tài khoản hoặc mật khẩu không chính xác!';
    }
}

$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
?>
<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($_SESSION['lang'] ?? 'vi', ENT_QUOTES, 'UTF-8'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo __('login'); ?> - TDE Monitoring</title>
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/navigation.css'); ?>">
</head>
<body class="auth-body">
    <main class="auth-box">
        <div class="auth-mark" aria-hidden="true">TDE</div>
        <p class="auth-eyebrow">MONITORING SYSTEM</p>
        <h1>⚡ <?php echo __('login'); ?></h1>
        <div class="auth-language">
            <a href="?lang=vi">🇻🇳 Tiếng Việt</a><span>·</span><a href="?lang=en">🇬🇧 English</a>
        </div>
        <?php if (isset($_GET['registered'])): ?>
            <p class="notice notice-success">Đăng ký thành công! Vui lòng đăng nhập.</p>
        <?php endif; ?>
        <?php if ($error): ?><p class="notice notice-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p><?php endif; ?>
        <form method="POST" action="<?php echo htmlspecialchars(get_base_url('login.php'), ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <label class="sr-only" for="login-input">Username / Email</label>
            <input id="login-input" type="text" name="login_input" placeholder="Username / Email" autocomplete="username" required>
            <label class="sr-only" for="login-password">Mật khẩu</label>
            <input id="login-password" type="password" name="password" placeholder="Mật khẩu" autocomplete="current-password" required>
            <button type="submit" class="btn auth-submit"><?php echo __('login'); ?></button>
        </form>
        <p class="auth-secondary"><a href="<?php echo htmlspecialchars(get_base_url('forgot_password.php'), ENT_QUOTES, 'UTF-8'); ?>">Quên mật khẩu?</a></p>
        <p class="auth-secondary">Chưa có tài khoản? <a href="register.php"><?php echo __('register'); ?></a></p>
    </main>
</body>
</html>
