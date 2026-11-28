<?php
$remaining_days = isLoggedIn() && !isAdmin() ? getRemainingDays($_SESSION['user_id']) : null;
?>
    </div> <!-- End container -->
    <footer class="footer">
        <p>&copy; <?php echo date('Y'); ?> <strong>TDE Monitoring System</strong>. All rights reserved.</p>
        <?php if($remaining_days !== null): ?>
            <p style="margin-top: 5px; font-weight: 600; color: <?php echo $remaining_days <= 5 ? '#ef4444' : '#10b981'; ?>;">
                ☁️ <?php echo __('cloud_days'); ?>: <strong><?php echo $remaining_days; ?></strong> ngày
            </p>
        <?php endif; ?>
    </footer>
</body>
</html>