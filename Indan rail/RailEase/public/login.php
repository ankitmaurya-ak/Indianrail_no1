<?php
require_once __DIR__ . '/../includes/helpers.php';

$error = '';
$activeRoleTab = ($_POST['login_role'] ?? $_GET['role'] ?? 'user') === 'admin' ? 'admin' : 'user';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha = trim($_POST['captcha'] ?? '');
    $remember = isset($_POST['remember_me']);
    $loginRole = ($_POST['login_role'] ?? 'user') === 'admin' ? 'admin' : 'user';
    $activeRoleTab = $loginRole;

    if (!verifyCaptcha($captcha)) {
        $error = 'Incorrect Security Captcha answer. Please solve the math question and try again.';
    } elseif (empty($email) || empty($password)) {
        $error = 'Please enter both Email and Password.';
    } else {
        $pdo = getDBConnection();

        if ($loginRole === 'admin') {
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

                if ($remember) {
                    setSignedCookie('railease_admin_remember', (string)$emp['id'], 7);
                    setcookie('railease_saved_admin_email', $emp['email'], time() + (30 * 86400), '/');
                } else {
                    clearAppCookie('railease_admin_remember');
                }

                logAudit($pdo, 'employee', $emp['id'], 'Employee logged in');
                header("Location: " . BASE_URL . "/admin/index.php");
                exit();
            } else {
                $error = 'Invalid Railway Employee / Admin email or password.';
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM `users` WHERE `email` = :email LIMIT 1");
            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_login_time'] = date('d M Y, h:i A');

                if ($remember) {
                    setSignedCookie('railease_user_remember', (string)$user['id'], 7);
                    setcookie('railease_saved_user_email', $user['email'], time() + (30 * 86400), '/');
                } else {
                    clearAppCookie('railease_user_remember');
                }

                logAudit($pdo, 'user', $user['id'], 'Passenger logged in');
                $redirect = $_SESSION['redirect_after_login'] ?? BASE_URL . '/index.php';
                unset($_SESSION['redirect_after_login']);
                header("Location: " . $redirect);
                exit();
            } else {
                $error = 'Invalid Passenger email address or password.';
            }
        }
    }
}

$savedUserEmail = $_COOKIE['railease_saved_user_email'] ?? '';
$savedAdminEmail = $_COOKIE['railease_saved_admin_email'] ?? '';
$initialEmail = $_POST['email'] ?? ($activeRoleTab === 'admin' ? $savedAdminEmail : $savedUserEmail);

$pageTitle = "Login Portal (Passenger & Admin) - RailEase";
require_once __DIR__ . '/../includes/header.php';
$captchaQuestion = generateCaptcha();
?>

<div class="container py-5 my-2">
    <div class="row justify-content-center">
        <div class="col-lg-5 col-md-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <!-- Simple Role Switcher Tabs -->
                <div class="bg-navy p-4 text-white text-center">
                    <div class="bg-gradient-orange d-inline-block p-3 rounded-circle mb-2">
                        <i class="fa-solid fa-right-to-bracket fa-2x"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Sign In to RailEase</h4>
                    <p class="text-secondary small mb-3">Choose Passenger or Railway Employee portal below</p>

                    <div class="btn-group w-100 bg-dark p-1 rounded-pill" role="group">
                        <button type="button" id="tabUserBtn" onclick="switchLoginRole('user')" class="btn btn-sm rounded-pill fw-bold <?= ($activeRoleTab === 'user') ? 'btn-warning text-dark' : 'text-light' ?>">
                            <i class="fa-solid fa-user me-1"></i> Passenger Login
                        </button>
                        <button type="button" id="tabAdminBtn" onclick="switchLoginRole('admin')" class="btn btn-sm rounded-pill fw-bold <?= ($activeRoleTab === 'admin') ? 'btn-warning text-dark' : 'text-light' ?>">
                            <i class="fa-solid fa-user-shield me-1"></i> Employee / Admin
                        </button>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'login_required'): ?>
                        <div class="alert alert-warning py-2 small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-ticket"></i> Ticket book karne ke liye pehle Passenger account se login karein.
                        </div>
                    <?php endif; ?>

                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['registered'])): ?>
                        <div class="alert alert-success py-2 small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-check"></i> Registration successful! Please log in with your credentials.
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <input type="hidden" name="login_role" id="loginRoleInput" value="<?= htmlspecialchars($activeRoleTab) ?>">

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted" id="emailLabel">
                                <?= ($activeRoleTab === 'admin') ? 'Railway Official Email ID' : 'Passenger Email Address' ?>
                            </label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-regular fa-envelope text-muted"></i></span>
                                <input type="email" name="email" id="loginEmailInput" class="form-control" placeholder="<?= ($activeRoleTab === 'admin') ? 'admin@railease.test' : 'user@railease.test' ?>" required value="<?= htmlspecialchars($initialEmail) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="fa-solid fa-lock text-muted"></i></span>
                                <input type="password" name="password" id="loginPassInput" class="form-control" placeholder="••••••••" required>
                            </div>
                        </div>

                        <!-- Remember Me Cookie Checkbox -->
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="rememberUser" name="remember_me" <?= ($activeRoleTab === 'admin' ? !empty($savedAdminEmail) : !empty($savedUserEmail)) ? 'checked' : '' ?>>
                            <label class="form-check-label small text-muted" for="rememberUser">
                                Remember me for 7 days (Save Cookie)
                            </label>
                        </div>

                        <!-- Captcha -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-muted">Security Captcha</label>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-dark fs-6 px-3 py-2 text-warning rounded-3 tracking-wider user-select-none">
                                    <i class="fa-solid fa-shield me-1"></i> <?= $captchaQuestion ?>
                                </span>
                                <input type="number" name="captcha" class="form-control" placeholder="Answer" required autocomplete="off">
                            </div>
                        </div>

                        <button type="submit" id="loginSubmitBtn" class="btn btn-warning w-100 py-2.5 fw-bold text-dark rounded-3 shadow-sm">
                            <i class="fa-solid fa-right-to-bracket me-1"></i>
                            <?= ($activeRoleTab === 'admin') ? 'Login to Admin Console' : 'Login as Passenger' ?>
                        </button>
                    </form>

                    <div class="mt-3 pt-3 border-top text-center small text-muted">
                        New Passenger? <a href="<?= BASE_URL ?>/register.php" class="text-orange fw-bold text-decoration-none">Create Account</a>
                    </div>

                    <!-- Easy 1-Click Demo Credentials Helper -->
                    <div class="alert alert-info py-2.5 px-3 mt-4 small border-0 bg-light">
                        <div class="fw-bold mb-2"><i class="fa-solid fa-key text-primary me-1"></i> Quick Demo Accounts (1-Click Fill):</div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span>Passenger: <code>user@railease.test</code> / <code>User@123</code></span>
                            <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2" onclick="fillDemo('user')">Fill</button>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span>Admin (Ankit/Raaj): <code>admin@railease.test</code> / <code>Admin@123</code></span>
                            <button type="button" class="btn btn-xs btn-outline-dark py-0 px-2" onclick="fillDemo('admin')">Fill</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchLoginRole(role) {
    document.getElementById('loginRoleInput').value = role;
    const uBtn = document.getElementById('tabUserBtn');
    const aBtn = document.getElementById('tabAdminBtn');
    const emailLabel = document.getElementById('emailLabel');
    const emailInput = document.getElementById('loginEmailInput');
    const submitBtn = document.getElementById('loginSubmitBtn');

    if (role === 'admin') {
        aBtn.className = 'btn btn-sm rounded-pill fw-bold btn-warning text-dark';
        uBtn.className = 'btn btn-sm rounded-pill fw-bold text-light';
        emailLabel.innerText = 'Railway Official Email ID';
        emailInput.placeholder = 'admin@railease.test';
        submitBtn.innerHTML = '<i class="fa-solid fa-user-shield me-1"></i> Login to Admin Console';
    } else {
        uBtn.className = 'btn btn-sm rounded-pill fw-bold btn-warning text-dark';
        aBtn.className = 'btn btn-sm rounded-pill fw-bold text-light';
        emailLabel.innerText = 'Passenger Email Address';
        emailInput.placeholder = 'user@railease.test';
        submitBtn.innerHTML = '<i class="fa-solid fa-right-to-bracket me-1"></i> Login as Passenger';
    }
}

function fillDemo(role) {
    switchLoginRole(role);
    if (role === 'admin') {
        document.getElementById('loginEmailInput').value = 'admin@railease.test';
        document.getElementById('loginPassInput').value = 'Admin@123';
    } else {
        document.getElementById('loginEmailInput').value = 'user@railease.test';
        document.getElementById('loginPassInput').value = 'User@123';
    }
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
