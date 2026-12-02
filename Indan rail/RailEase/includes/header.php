<?php
require_once __DIR__ . '/helpers.php';
$activeUser = $_SESSION['user_name'] ?? null;
$isAdmin = isset($_SESSION['admin_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'RailEase - Next-Gen Indian Railway Reservation Portal' ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Custom Style -->
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <!-- html2pdf.js for 1-Click Ticket Download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>

<!-- Top Utility Bar -->
<div class="top-nav-bar py-1 bg-dark text-white text-xs">
    <div class="container d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <span><i class="fa-solid fa-train-subway text-warning me-1"></i> Official RailEase Reservation System</span>
            <span class="d-none d-md-inline text-secondary">|</span>
            <span class="d-none d-md-inline text-light"><i class="fa-regular fa-clock me-1"></i> 24x7 Real-time Booking Portal</span>
        </div>
        <div class="d-flex align-items-center gap-3">
            <?php if ($isAdmin): ?>
                <a href="<?= BASE_URL ?>/admin/index.php" class="text-warning text-decoration-none fw-semibold">
                    <i class="fa-solid fa-gauge-high me-1"></i> Open Admin Console (<?= htmlspecialchars($_SESSION['admin_name']) ?>)
                </a>
            <?php else: ?>
                <a href="<?= BASE_URL ?>/login.php?role=admin" class="text-warning text-decoration-none fw-semibold">
                    <i class="fa-solid fa-user-shield me-1"></i> Railway Employee / Admin Login
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Main Header / Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-navy sticky-top shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="<?= BASE_URL ?>/index.php">
            <div class="brand-logo bg-gradient-orange p-2 rounded-3 text-white">
                <i class="fa-solid fa-train-tram fa-lg"></i>
            </div>
            <div>
                <span class="fw-bold tracking-tight fs-4 text-white">Rail<span class="text-orange">Ease</span></span>
                <span class="badge bg-warning text-dark text-uppercase ms-1 px-2 py-0.5 rounded-pill" style="font-size: 10px;">IRCTC NEXT-GEN</span>
            </div>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#railNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="railNavbar">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1">
                <li class="nav-item">
                    <a class="nav-link fw-medium text-white text-nowrap px-2" href="<?= BASE_URL ?>/index.php?reset=1"><i class="fa-solid fa-magnifying-glass me-1"></i> Book Tickets</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium text-white text-nowrap px-2" href="<?= BASE_URL ?>/pnr.php"><i class="fa-solid fa-ticket me-1"></i> PNR Enquiry</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium text-white text-nowrap px-2" href="<?= BASE_URL ?>/live-status.php"><i class="fa-solid fa-satellite me-1 text-warning"></i> Live Status</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-medium text-white text-nowrap px-2" href="<?= BASE_URL ?>/support.php"><i class="fa-solid fa-headset me-1 text-danger"></i> RailMadad</a>
                </li>
                <?php if (isUserLoggedIn()): ?>
                <li class="nav-item">
                    <a class="nav-link fw-medium text-white text-nowrap px-2" href="<?= BASE_URL ?>/my-bookings.php"><i class="fa-solid fa-clock-rotate-left me-1"></i> My Bookings</a>
                </li>
                <?php endif; ?>
            </ul>

            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                <?php if (isUserLoggedIn()): ?>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-light dropdown-toggle px-3 py-2 rounded-pill d-flex align-items-center gap-2 text-nowrap" type="button" data-bs-toggle="dropdown">
                            <i class="fa-solid fa-circle-user text-warning"></i>
                            <span><?= htmlspecialchars($_SESSION['user_name']) ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                            <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/my-bookings.php"><i class="fa-solid fa-receipt me-2 text-primary"></i> My Bookings</a></li>
                            <li><a class="dropdown-item py-2" href="<?= BASE_URL ?>/pnr.php"><i class="fa-solid fa-magnifying-glass-chart me-2 text-info"></i> Track PNR</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item py-2 text-danger" href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-arrow-right-from-bracket me-2"></i> Logout</a></li>
                        </ul>
                    </div>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>/login.php" class="btn btn-sm btn-outline-light px-3 py-2 rounded-pill fw-semibold text-nowrap">
                        <i class="fa-solid fa-right-to-bracket me-1"></i> Login
                    </a>
                    <a href="<?= BASE_URL ?>/register.php" class="btn btn-sm btn-warning px-3 py-2 rounded-pill fw-bold text-dark text-nowrap">
                        Register
                    </a>
                <?php endif; ?>
                <?php if ($isAdmin): ?>
                    <a href="<?= BASE_URL ?>/admin/index.php" class="btn btn-sm btn-danger px-3 py-2 rounded-pill fw-bold text-white text-nowrap">
                        <i class="fa-solid fa-user-shield me-1"></i> Admin
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>
