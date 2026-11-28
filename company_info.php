<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
requireAuth();

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $company_name       = trim($_POST['company_name']);
    $address            = trim($_POST['address']);
    $location_area      = trim($_POST['location_area']);
    $responsible_person = trim($_POST['responsible_person']);
    $phone              = trim($_POST['phone']);

    $stmt = $pdo->prepare("INSERT INTO user_info (user_id, company_name, address, location_area, responsible_person, phone)
                           VALUES (?, ?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE company_name=?, address=?, location_area=?, responsible_person=?, phone=?");
    $stmt->execute([
        $_SESSION['user_id'], $company_name, $address, $location_area, $responsible_person, $phone,
        $company_name, $address, $location_area, $responsible_person, $phone
    ]);
    $msg = "Cập nhật thông tin thành công!";
}

$stmt = $pdo->prepare("SELECT * FROM user_info WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$info = $stmt->fetch() ?: [];

include __DIR__ . '/includes/header.php';
?>
<div class="card" style="max-width: 650px; margin: 20px auto;">
    <h2>🏢 <?php echo __('edit_info'); ?></h2>
    <?php if($msg): ?><p style="color: green; font-weight: bold;"><?php echo $msg; ?></p><?php endif; ?>
    <form method="POST" style="display: flex; flex-direction: column; gap: 12px; margin-top: 15px;">
        <div>
            <label><?php echo __('company_name'); ?>:</label>
            <input type="text" name="company_name" value="<?php echo htmlspecialchars($info['company_name']??''); ?>" style="width: 100%; padding: 8px;" required>
        </div>
        <div>
            <label><?php echo __('address'); ?>:</label>
            <input type="text" name="address" value="<?php echo htmlspecialchars($info['address']??''); ?>" style="width: 100%; padding: 8px;" required>
        </div>
        <div>
            <label><?php echo __('location_area'); ?>:</label>
            <input type="text" name="location_area" value="<?php echo htmlspecialchars($info['location_area']??''); ?>" style="width: 100%; padding: 8px;" required>
        </div>
        <div>
            <label><?php echo __('responsible_person'); ?>:</label>
            <input type="text" name="responsible_person" value="<?php echo htmlspecialchars($info['responsible_person']??''); ?>" style="width: 100%; padding: 8px;" required>
        </div>
        <div>
            <label><?php echo __('phone'); ?>:</label>
            <input type="text" name="phone" value="<?php echo htmlspecialchars($info['phone']??''); ?>" style="width: 100%; padding: 8px;" required>
        </div>
        <button type="submit" class="btn btn-success"><?php echo __('update'); ?></button>
    </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>