<?php
require_once __DIR__ . '/../includes/helpers.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $captcha = trim($_POST['captcha'] ?? '');

    if (!verifyCaptcha($captcha)) {
        $error = 'Captcha verification failed. Please try again.';
    } elseif (empty($fullname) || empty($email) || empty($phone) || empty($password)) {
        $error = 'Please fill in all the required fields.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id FROM `users` WHERE `email` = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $pdo->prepare("INSERT INTO `users` (`fullname`, `email`, `phone`, `password`) VALUES (:name, :email, :phone, :pass)");
            $stmt->execute([
                'name' => $fullname,
                'email' => $email,
                'phone' => $phone,
                'pass' => $hash
            ]);

            header("Location: " . BASE_URL . "/login.php?registered=1");
            exit();
        }
    }
}

$pageTitle = "Passenger Registration - RailEase";
require_once __DIR__ . '/../includes/header.php';
$captchaQuestion = generateCaptcha();
?>

<div class="container py-5 my-3">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="bg-navy p-4 text-white text-center">
                    <div class="bg-gradient-orange d-inline-block p-3 rounded-circle mb-2">
                        <i class="fa-solid fa-id-card fa-2x"></i>
                    </div>
                    <h4 class="fw-bold mb-1">Create Passenger Account</h4>
                    <p class="text-secondary small mb-0">Join RailEase for instant ticket booking & instant refunds</p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
                            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Full Name</label>
                            <input type="text" name="fullname" class="form-control" placeholder="e.g. Rahul Sharma" required value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>">
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Email Address</label>
                                <input type="email" name="email" class="form-control" placeholder="rahul@example.com" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold text-muted">Mobile Number</label>
                                <input type="tel" name="phone" class="form-control" placeholder="9876543210" required value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-muted">Choose Password</label>
                            <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                        </div>

                        <!-- Captcha -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-muted">Security Verification</label>
                            <div class="d-flex align-items-center gap-3">
                                <span class="badge bg-dark fs-6 px-3 py-2 text-warning rounded-3 user-select-none">
                                    <?= $captchaQuestion ?>
                                </span>
                                <input type="number" name="captcha" class="form-control" placeholder="Answer" required autocomplete="off">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-warning w-100 py-2 fw-bold text-dark rounded-3 shadow-sm">
                            <i class="fa-solid fa-user-plus me-1"></i> Register Account
                        </button>
                    </form>

                    <div class="mt-4 pt-3 border-top text-center small text-muted">
                        Already have an account? <a href="<?= BASE_URL ?>/login.php" class="text-orange fw-bold text-decoration-none">Sign In</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
