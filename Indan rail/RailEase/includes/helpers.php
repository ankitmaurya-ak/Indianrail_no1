<?php
// Common Helper Functions for RailEase (PHP Sessions & Cookies Enabled)
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

require_once __DIR__ . '/../config/database.php';

// Secret key for HMAC-signed Remember-Me cookies
define('COOKIE_SECRET', 'RailEase_CSE56D_Secure_Key_2026');
define('SESSION_TIMEOUT_SECONDS', 1800); // 30 minutes inactivity timeout

// Enforce session inactivity timeout
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT_SECONDS)) {
    session_unset();
    session_destroy();
    session_start();
}
$_SESSION['last_activity'] = time();

// Helper: Set an HMAC-signed secure cookie
function setSignedCookie($name, $value, $days = 7) {
    $expiry = time() + ($days * 86400);
    $payload = base64_encode($value . '|' . $expiry);
    $sig = hash_hmac('sha256', $payload, COOKIE_SECRET);
    setcookie($name, $payload . '.' . $sig, [
        'expires' => $expiry,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// Helper: Read & verify an HMAC-signed cookie
function getSignedCookie($name) {
    if (empty($_COOKIE[$name]) || strpos($_COOKIE[$name], '.') === false) {
        return null;
    }
    list($payload, $sig) = explode('.', $_COOKIE[$name], 2);
    $expectedSig = hash_hmac('sha256', $payload, COOKIE_SECRET);
    if (!hash_equals($expectedSig, $sig)) {
        return null;
    }
    $decoded = base64_decode($payload, true);
    if (!$decoded || strpos($decoded, '|') === false) {
        return null;
    }
    list($value, $expiry) = explode('|', $decoded, 2);
    if (time() > intval($expiry)) {
        return null;
    }
    return $value;
}

// Helper: Delete a cookie
function clearAppCookie($name) {
    setcookie($name, '', [
        'expires' => time() - 3600,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    unset($_COOKIE[$name]);
}

// Auto-restore Passenger Session from Remember-Me Cookie if session expired
if (!isset($_SESSION['user_id'])) {
    $rememberedUserId = getSignedCookie('railease_user_remember');
    if ($rememberedUserId) {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT id, fullname, email FROM `users` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => intval($rememberedUserId)]);
            $u = $stmt->fetch();
            if ($u) {
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['user_name'] = $u['fullname'];
                $_SESSION['user_email'] = $u['email'];
                $_SESSION['user_login_time'] = date('d M Y, h:i A');
            }
        } catch (Exception $e) {
            // Ignore DB errors during cookie auto-restore
        }
    }
}

// Auto-restore Admin Session from Remember-Me Cookie if session expired
if (!isset($_SESSION['admin_id'])) {
    $rememberedAdminId = getSignedCookie('railease_admin_remember');
    if ($rememberedAdminId) {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT id, emp_code, fullname, role FROM `employees` WHERE `id` = :id LIMIT 1");
            $stmt->execute(['id' => intval($rememberedAdminId)]);
            $emp = $stmt->fetch();
            if ($emp) {
                $_SESSION['admin_id'] = $emp['id'];
                $_SESSION['admin_name'] = $emp['fullname'];
                $_SESSION['admin_role'] = $emp['role'];
                $_SESSION['admin_code'] = $emp['emp_code'];
                $_SESSION['admin_login_time'] = date('d M Y, h:i A');
            }
        } catch (Exception $e) {
            // Ignore DB errors during cookie auto-restore
        }
    }
}

// Generate 10-digit authentic Indian Railway format PNR
function generatePNR() {
    // 3 digits zone prefix + 7 random digits (e.g. 245-8910482)
    $zonePrefixes = ['211', '245', '452', '623', '814'];
    $prefix = $zonePrefixes[array_rand($zonePrefixes)];
    $suffix = str_pad(mt_rand(1000000, 9999999), 7, '0', STR_PAD_LEFT);
    return $prefix . $suffix;
}

// Generate simple visual math captcha
function generateCaptcha() {
    $num1 = rand(1, 9);
    $num2 = rand(1, 9);
    $_SESSION['captcha_answer'] = $num1 + $num2;
    $_SESSION['captcha_question'] = "$num1 + $num2 = ?";
    return $_SESSION['captcha_question'];
}

// Verify Captcha
function verifyCaptcha($userAnswer) {
    $ans = trim((string)$userAnswer);
    if ($ans !== '' && is_numeric($ans) && isset($_SESSION['captcha_answer']) && intval($ans) === intval($_SESSION['captcha_answer'])) {
        unset($_SESSION['captcha_answer']);
        return true;
    }
    return false;
}

// Check logged in user
function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check logged in employee/admin
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

// Require User Login (stores intended URL in PHP Session)
function requireUserLogin() {
    if (!isUserLoggedIn()) {
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'];
        header("Location: " . BASE_URL . "/login.php?msg=login_required");
        exit();
    }
}

// Require Admin Login
function requireAdminLogin() {
    if (!isAdminLoggedIn()) {
        header("Location: " . BASE_URL . "/admin/login.php?msg=admin_required");
        exit();
    }
}

// Calculate Berth & Coach Allocation
function allocateSeat($class, $index) {
    $coaches = [
        'SL' => ['S1', 'S2', 'S3', 'S4'],
        '3A' => ['B1', 'B2', 'B3'],
        '2A' => ['A1', 'A2'],
        '1A' => ['H1']
    ];
    $berths = [
        'SL' => ['Lower', 'Middle', 'Upper', 'Side Lower', 'Side Upper'],
        '3A' => ['Lower', 'Middle', 'Upper', 'Side Lower', 'Side Upper'],
        '2A' => ['Lower', 'Upper', 'Side Lower', 'Side Upper'],
        '1A' => ['Cabin A (Lower)', 'Cabin A (Upper)', 'Coupe B (Lower)', 'Coupe B (Upper)']
    ];
    
    $selectedCoach = $coaches[$class][array_rand($coaches[$class])];
    $selectedBerth = $berths[$class][array_rand($berths[$class])];
    $seatNum = rand(1, 64);
    
    return [
        'coach' => $selectedCoach,
        'berth' => "$seatNum ($selectedBerth)"
    ];
}

// Format Currency
function formatINR($amount) {
    return '₹' . number_format($amount, 2);
}

// CSRF Token Protection
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken($token) {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

// Map travel class to trains table seat & fare columns
function getClassColumns($travelClass) {
    $map = [
        'SL' => ['seats' => 'total_seats_sleeper', 'fare' => 'fare_sleeper'],
        '3A' => ['seats' => 'total_seats_3ac', 'fare' => 'fare_3ac'],
        '2A' => ['seats' => 'total_seats_2ac', 'fare' => 'fare_2ac'],
        '1A' => ['seats' => 'total_seats_1ac', 'fare' => 'fare_1ac'],
    ];
    return $map[$travelClass] ?? $map['SL'];
}

// Secure Image Upload Handler for Trains
function handleTrainImageUpload($inputName, $oldPath = null) {
    if (!isset($_FILES[$inputName]) || $_FILES[$inputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => $oldPath, 'error' => null];
    }
    $file = $_FILES[$inputName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => $oldPath, 'error' => 'Image upload failed. Please try again.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['path' => $oldPath, 'error' => 'Image size must be under 2 MB.'];
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        return ['path' => $oldPath, 'error' => 'Only JPG, JPEG, PNG and WEBP images are allowed.'];
    }
    $uploadDir = __DIR__ . '/../public/uploads/trains';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $filename = 'train_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $destPath = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['path' => $oldPath, 'error' => 'Could not save uploaded image.'];
    }
    // Delete previous uploaded image if replaced
    if ($oldPath) {
        $oldFull = __DIR__ . '/../public/' . ltrim($oldPath, '/');
        if (is_file($oldFull)) {
            @unlink($oldFull);
        }
    }
    return ['path' => 'uploads/trains/' . $filename, 'error' => null];
}

// Write action to audit_logs table
function logAudit($pdo, $actorType, $actorId, $action) {
    try {
        $stmt = $pdo->prepare("INSERT INTO `audit_logs` (`actor_type`, `actor_id`, `action`, `ip_address`) VALUES (:type, :id, :act, :ip)");
        $stmt->execute([
            'type' => $actorType,
            'id' => intval($actorId),
            'act' => $action,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
    } catch (Exception $e) {
        // Non-blocking audit log
    }
}

// Log / Dispatch Booking Confirmation Email
function dispatchBookingEmail($toEmail, $toName, $toPhone, $pnr, $trainNum, $trainName, $travelClass, $jdate, $fare, $passengers) {
    $logDir = __DIR__ . '/../logs';
    if (!is_dir($logDir)) {
        mkdir($logDir, 0775, true);
    }
    $timestamp = date('d-m-Y h:i:s A');
    $paxLines = [];
    foreach ($passengers as $p) {
        $paxLines[] = "  - {$p['name']} ({$p['age']}y/{$p['gender']}) | Coach: {$p['coach']} | Berth: {$p['berth']}";
    }
    $paxText = implode("\n", $paxLines);
    $content = "========================================================================\n"
             . "[RAILEASE OFFICIAL E-TICKET CONFIRMATION MAIL]\n"
             . "Timestamp: $timestamp\n"
             . "To: $toName <$toEmail> | Mobile: $toPhone\n"
             . "Subject: RailEase Ticket Confirmed - PNR $pnr (#$trainNum $trainName)\n"
             . "========================================================================\n"
             . "PNR NUMBER:   $pnr\n"
             . "TRAIN:        #$trainNum - $trainName\n"
             . "JOURNEY DATE: $jdate | CLASS: $travelClass\n"
             . "FARE PAID:    Rs. " . number_format($fare, 2) . "\n"
             . "PASSENGERS:\n$paxText\n"
             . "========================================================================\n\n";
    @file_put_contents($logDir . '/sent_emails.log', $content, FILE_APPEND);
}
