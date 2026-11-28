<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/lang.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // Tự sinh User ID duy nhất
    $user_code = 'USR-' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO users (user_code, username, email, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$user_code, $username, $email, $password]);
        $user_id = $pdo->lastInsertId();

        // Tạo sẵn bản ghi thông tin công ty
        $stmt2 = $pdo->prepare("INSERT INTO user_info (user_id) VALUES (?)");
        $stmt2->execute([$user_id]);

        $pdo->commit();
        header("Location: " . get_base_url('login.php?registered=1'));
        exit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        $error = "Tên đăng nhập hoặc Email đã tồn tại!";
    }
}
?>
<!DOCTYPE html>
<html lang="<?php echo $_SESSION['lang']??'vi'; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo __('register'); ?> - TDE Monitoring</title>
    <link rel="stylesheet" href="<?php echo asset_url('assets/css/style.css'); ?>">
</head>
<body class="auth-body">
    <div class="auth-box">
        <h2>⚡ <?php echo __('register'); ?></h2>
        <div style="margin: 10px 0;">
            <a href="?lang=vi">🇻🇳 Tiếng Việt</a> | <a href="?lang=en">🇬🇧 English</a>
        </div>
        <?php if($error): ?><p style="color: red;"><?php echo $error; ?></p><?php endif; ?>
        <form method="POST">
            <input type="text" name="username" placeholder="Tên đăng nhập" required>
            <input type="email" name="email" placeholder="Địa chỉ Email" required>
            <input type="password" name="password" placeholder="Mật khẩu" required>
            <button type="submit" class="btn" style="width: 100%; margin-top: 10px;"><?php echo __('register'); ?></button>
        </form>
        <p style="margin-top: 15px; font-size: 14px;">Đã có tài khoản? <a href="login.php"><?php echo __('login'); ?></a></p>
    </div>
</body>
</html>