<?php
session_start();
session_destroy();
require_once __DIR__ . '/config/db.php';
header("Location: " . get_base_url('login.php'));
exit();
?>