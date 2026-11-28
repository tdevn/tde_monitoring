<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login_input = trim($_POST['login_input']);
    $password    = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$login_input, $login_input]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['username']  = $user['username'];
        $_SESSION['role']      = $user['role'];
        $_SESSION['user_code'] = $user['user_code'];
        header("Location: " . get_base_url('index.php'));
        exit();
    } else {
        $error = "Tài khoản hoặc mật khẩu không chính xác!";
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang']??'vi'; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo __('login'); ?> - TDE Monitoring</title>
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
</head>
<body class="auth-body">
    <div class="auth-box">
        <h2>⚡ <?php echo __('login'); ?></h2>
        <div style="margin: 10px 0;">
            <a href="?lang=vi">🇻🇳 Tiếng Việt</a> | <a href="?lang=en">🇬🇧 English</a>
        </div>
        <?php if(isset($_GET['registered'])): ?>
            <p style="color: green; font-weight: bold;">Đăng ký thành công! Vui lòng đăng nhập.</p>
        <?php endif; ?>
        <?php if($error): ?><p style="color: red;"><?php echo $error; ?></p><?php endif; ?>
        <form method="POST">
            <input type="text" name="login_input" placeholder="Username / Email" required>
            <input type="password" name="password" placeholder="Mật khẩu" required>
            <button type="submit" class="btn" style="width: 100%; margin-top: 10px;"><?php echo __('login'); ?></button>
        </form>
        <p style="margin-top: 15px; font-size: 14px;">Chưa có tài khoản? <a href="register.php"><?php echo __('register'); ?></a></p>
    </div>
</body>
</html>