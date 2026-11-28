<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
requireAdmin();

$generated_key = '';
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {
    $target_code = trim($_POST['user_code']);
    $days        = intval($_POST['days']);

    if (!empty($target_code) && $days > 0) {
        $generated_key = generateLicenseKey($target_code, $days);
        $msg = "Tạo Key thành công cho User ID: $target_code ($days ngày)";
    }
}

$user_code_param = $_GET['user_code'] ?? '';
include __DIR__ . '/../includes/header.php';
?>

<div class="card" style="max-width: 600px; margin: 30px auto;">
    <h2>🔑 Tạo License Key (Dành Cho Admin)</h2>
    <?php if($msg): ?><p style="color: green; font-weight: bold;"><?php echo $msg; ?></p><?php endif; ?>

    <form method="POST" style="display: flex; flex-direction: column; gap: 12px; margin-top: 15px;">
        <div>
            <label><strong>Nhập ID duy nhất của User:</strong></label>
            <input type="text" name="user_code" value="<?php echo htmlspecialchars($user_code_param); ?>" placeholder="VD: USR-8F92A1B2" required style="width: 100%; padding: 8px;">
        </div>
        <div>
            <label><strong>Số ngày sử dụng:</strong></label>
            <input type="number" name="days" value="30" min="1" required style="width: 100%; padding: 8px;">
        </div>
        <button type="submit" name="generate" class="btn btn-success">Sinh License Key</button>
    </form>

    <?php if($generated_key): ?>
        <div style="margin-top: 20px; padding: 15px; background: #e0f2fe; border-radius: 8px;">
            <p><strong>License Key tạo ra:</strong></p>
            <code style="font-size: 1.3rem; font-weight: bold; color: #0284c7;"><?php echo $generated_key; ?></code>
            <p style="font-size: 12px; color: #64748b; margin-top: 5px;">* Gửi dãy License Key này cho khách hàng để họ kích hoạt.</p>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>