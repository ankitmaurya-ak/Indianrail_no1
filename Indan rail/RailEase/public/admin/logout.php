<?php
require_once __DIR__ . '/../../includes/helpers.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['admin_code'], $_SESSION['admin_login_time']);
clearAppCookie('railease_admin_remember');
header("Location: " . BASE_URL . "/admin/login.php");
exit();
