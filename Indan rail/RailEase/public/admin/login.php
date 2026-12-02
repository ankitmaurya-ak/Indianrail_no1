<?php
require_once __DIR__ . '/../../includes/helpers.php';

if (isAdminLoggedIn()) {
    header("Location: " . BASE_URL . "/admin/index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha = trim($_POST['captcha'] ?? '');
    $remember = isset($_POST['remember_me']);

    if (!verifyCaptcha($captcha)) {
        $error = 'Captcha verification failed.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter both Employee Email and Password.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT * FROM `employees` WHERE `email` = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        $emp = $stmt->fetch();

        if ($emp && password_verify($password, $emp['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $emp['id'];
            $_SESSION['admin_name'] = $emp['fullname'];
            $_SESSION['admin_role'] = $emp['role'];
            $_SESSION['admin_code'] = $emp['emp_code'];
            $_SESSION['admin_login_time'] = date('d M Y, h:i A');

            // Set Cookies if "Remember Me" checked
            if ($remember) {
                setSignedCookie('railease_admin_remember', (string)$emp['id'], 7);
                setcookie('railease_saved_admin_email', $emp['email'], time() + (30 * 86400), '/');
            } else {
                clearAppCookie('railease_admin_remember');
            }

            header("Location: " . BASE_URL . "/admin/index.php");
            exit();
        } else {
            $error = 'Invalid Railway Employee credentials.';
        }
    }
}

$savedAdminEmail = $_POST['email'] ?? ($_COOKIE['railease_saved_admin_email'] ?? '');

$captchaQuestion = generateCaptcha();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Railway Employee / Admin Portal - RailEase</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="bg-navy-dark d-flex align-items-center justify-content-center min-vh-100 py-5">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-8">
            <div class="card bg-navy border border-secondary shadow-2xl rounded-4 overflow-hidden text-white">
                <div class="p-4 text-center border-bottom border-secondary">
                    <div class="bg-warning text-dark d-inline-block p-3 rounded-circle mb-2 shadow">
                        <i class="fa-solid fa-user-shield fa-2x"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Railway Employee Portal</h4>
                    <span class="badge bg-danger text-uppercase px-2 py-1">Authorized Access Only</span>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-triangle-exclamation"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-light">Official Email ID</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-regular fa-envelope"></i></span>
                                <input type="email" name="email" id="adminEmail" class="form-control bg-dark text-white border-secondary" placeholder="admin@railease.test" required value="<?= htmlspecialchars($savedAdminEmail) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-light">Security Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-dark border-secondary text-secondary"><i class="fa-solid fa-key"></i></span>
                                <input type="password" name="password" id="adminPass" class="form-control bg-dark text-white border-secondary" placeholder="••••••••" required>
                            </div>
                        </div>

                        <!-- Remember Me Cookie Checkbox -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="rememberAdmin" name="remember_me" <?= isset($_COOKIE['railease_saved_admin_email']) ? 'checked' : '' ?>>
                            <label class="form-check-label small text-secondary" for="rememberAdmin">
                                Keep me signed in for 7 days (Cookie Auth)
                            </label>
                        </div>

                        <!-- Captcha -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-light">Captcha Verification</label>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-warning text-dark fs-6 px-3 py-2 rounded-3">
                                    <?= $captchaQuestion ?>
                                </span>
                                <input type="number" name="captcha" class="form-control bg-dark text-white border-secondary" placeholder="Answer" required autocomplete="off">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning w-100 py-2 fw-bold text-dark rounded-3 shadow">
                            <i class="fa-solid fa-unlock-keyhole me-1"></i> Access Master Console
                        </button>
                    </form>

                    <div class="alert alert-secondary py-2 px-3 mt-4 small border-secondary bg-dark text-light d-flex justify-content-between align-items-center">
                        <div>
                            <strong><i class="fa-solid fa-circle-info text-warning me-1"></i> Team Admin Credentials:</strong><br>
                            Email: <code>admin@railease.test</code> (or <code>raaj@railease.test</code>)<br>
                            Pass: <code>Admin@123</code>
                        </div>
                        <button type="button" class="btn btn-sm btn-warning fw-bold" onclick="document.getElementById('adminEmail').value='admin@railease.test';document.getElementById('adminPass').value='Admin@123';">Fill</button>
                    </div>

                    <div class="text-center mt-3 d-flex justify-content-between">
                        <a href="<?= BASE_URL ?>/login.php" class="text-warning small text-decoration-none">
                            <i class="fa-solid fa-user me-1"></i> Passenger Login
                        </a>
                        <a href="<?= BASE_URL ?>/index.php" class="text-secondary small text-decoration-none">
                            <i class="fa-solid fa-arrow-left me-1"></i> Back to Home
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
