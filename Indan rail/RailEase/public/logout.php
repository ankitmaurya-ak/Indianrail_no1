<?php
require_once __DIR__ . '/../includes/helpers.php';
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email'], $_SESSION['user_login_time'], $_SESSION['booking_payload']);
clearAppCookie('railease_user_remember');
header("Location: " . BASE_URL . "/index.php");
exit();
