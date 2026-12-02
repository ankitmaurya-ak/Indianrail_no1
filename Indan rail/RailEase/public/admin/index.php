<?php
require_once __DIR__ . '/../../includes/helpers.php';
requireAdminLogin();

$pdo = getDBConnection();
$csrfToken = generateCsrfToken();
$adminId = $_SESSION['admin_id'];
$errorMsg = '';

// Handle New Train Addition (with Category & Image Upload)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_train'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid security token. Please refresh and try again.';
    } else {
        $tnum = trim($_POST['train_number'] ?? '');
        $tname = trim($_POST['train_name'] ?? '');
        $category = $_POST['category'] ?? 'Superfast';
        $src = intval($_POST['source_station_id'] ?? 0);
        $dest = intval($_POST['dest_station_id'] ?? 0);
        $dep = $_POST['departure_time'] ?? '08:00';
        $arr = $_POST['arrival_time'] ?? '18:00';
        $ssl = max(0, intval($_POST['total_seats_sleeper'] ?? 120));
        $s3a = max(0, intval($_POST['total_seats_3ac'] ?? 64));
        $s2a = max(0, intval($_POST['total_seats_2ac'] ?? 48));
        $s1a = max(0, intval($_POST['total_seats_1ac'] ?? 24));
        $fsl = max(0, floatval($_POST['fare_sleeper'] ?? 400));
        $f3a = max(0, floatval($_POST['fare_3ac'] ?? 1100));
        $f2a = max(0, floatval($_POST['fare_2ac'] ?? 1600));
        $f1a = max(0, floatval($_POST['fare_1ac'] ?? 2600));

        $upload = handleTrainImageUpload('train_image');
        if ($upload['error']) {
            $errorMsg = $upload['error'];
        } elseif (!empty($tnum) && !empty($tname) && $src !== $dest) {
            try {
                $stmtIns = $pdo->prepare("INSERT INTO `trains` 
                    (`train_number`, `train_name`, `category`, `image_path`, `source_station_id`, `dest_station_id`, `departure_time`, `arrival_time`, `total_seats_sleeper`, `total_seats_3ac`, `total_seats_2ac`, `total_seats_1ac`, `fare_sleeper`, `fare_3ac`, `fare_2ac`, `fare_1ac`)
                    VALUES (:tnum, :tname, :cat, :img, :src, :dest, :dep, :arr, :ssl, :s3a, :s2a, :s1a, :fsl, :f3a, :f2a, :f1a)");
                $stmtIns->execute([
                    'tnum' => $tnum, 'tname' => $tname, 'cat' => $category, 'img' => $upload['path'],
                    'src' => $src, 'dest' => $dest, 'dep' => $dep, 'arr' => $arr,
                    'ssl' => $ssl, 's3a' => $s3a, 's2a' => $s2a, 's1a' => $s1a,
                    'fsl' => $fsl, 'f3a' => $f3a, 'f2a' => $f2a, 'f1a' => $f1a
                ]);
                logAudit($pdo, 'employee', $adminId, "Added train #$tnum ($tname)");
                header("Location: index.php?msg=" . urlencode("Train #$tnum - $tname added successfully!"));
                exit();
            } catch (PDOException $e) {
                $errorMsg = "Could not add train (Train number may already exist).";
            }
        } else {
            $errorMsg = "Please provide valid train details and ensure Origin & Destination differ.";
        }
    }
}

// Handle Train Edit / Update (CRUD Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_train'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errorMsg = 'Invalid security token.';
    } else {
        $tid = intval($_POST['train_id'] ?? 0);
        $stmtOld = $pdo->prepare("SELECT * FROM `trains` WHERE `id` = :id LIMIT 1");
        $stmtOld->execute(['id' => $tid]);
        $existingTrain = $stmtOld->fetch();

        if ($existingTrain) {
            $tnum = trim($_POST['train_number'] ?? '');
            $tname = trim($_POST['train_name'] ?? '');
            $category = $_POST['category'] ?? 'Superfast';
            $src = intval($_POST['source_station_id'] ?? 0);
            $dest = intval($_POST['dest_station_id'] ?? 0);
            $dep = $_POST['departure_time'] ?? '08:00';
            $arr = $_POST['arrival_time'] ?? '18:00';
            $status = $_POST['status'] ?? 'active';
            $ssl = max(0, intval($_POST['total_seats_sleeper'] ?? 0));
            $s3a = max(0, intval($_POST['total_seats_3ac'] ?? 0));
            $s2a = max(0, intval($_POST['total_seats_2ac'] ?? 0));
            $s1a = max(0, intval($_POST['total_seats_1ac'] ?? 0));
            $fsl = max(0, floatval($_POST['fare_sleeper'] ?? 0));
            $f3a = max(0, floatval($_POST['fare_3ac'] ?? 0));
            $f2a = max(0, floatval($_POST['fare_2ac'] ?? 0));
            $f1a = max(0, floatval($_POST['fare_1ac'] ?? 0));

            $upload = handleTrainImageUpload('train_image', $existingTrain['image_path']);
            if ($upload['error']) {
                $errorMsg = $upload['error'];
            } elseif (!empty($tnum) && !empty($tname) && $src !== $dest) {
                $stmtUpd = $pdo->prepare("UPDATE `trains` SET
                    `train_number` = :tnum, `train_name` = :tname, `category` = :cat, `image_path` = :img,
                    `source_station_id` = :src, `dest_station_id` = :dest, `departure_time` = :dep, `arrival_time` = :arr,
                    `total_seats_sleeper` = :ssl, `total_seats_3ac` = :s3a, `total_seats_2ac` = :s2a, `total_seats_1ac` = :s1a,
                    `fare_sleeper` = :fsl, `fare_3ac` = :f3a, `fare_2ac` = :f2a, `fare_1ac` = :f1a, `status` = :st
                    WHERE `id` = :id");
                $stmtUpd->execute([
                    'tnum' => $tnum, 'tname' => $tname, 'cat' => $category, 'img' => $upload['path'],
                    'src' => $src, 'dest' => $dest, 'dep' => $dep, 'arr' => $arr,
                    'ssl' => $ssl, 's3a' => $s3a, 's2a' => $s2a, 's1a' => $s1a,
                    'fsl' => $fsl, 'f3a' => $f3a, 'f2a' => $f2a, 'f1a' => $f1a,
                    'st' => $status, 'id' => $tid
                ]);
                logAudit($pdo, 'employee', $adminId, "Updated train #$tnum ($tname) - Status: $status");
                header("Location: index.php?msg=" . urlencode("Train #$tnum updated successfully!"));
                exit();
            } else {
                $errorMsg = "Invalid edit inputs: ensure Origin and Destination stations are different.";
            }
        }
    }
}

// Handle Train Deletion (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_train_id'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $delId = intval($_POST['delete_train_id']);
        $stmtFind = $pdo->prepare("SELECT train_number, image_path FROM `trains` WHERE `id` = :id");
        $stmtFind->execute(['id' => $delId]);
        $tRow = $stmtFind->fetch();

        if ($tRow) {
            if (!empty($tRow['image_path'])) {
                $imgFull = __DIR__ . '/../' . ltrim($tRow['image_path'], '/');
                if (is_file($imgFull)) {
                    @unlink($imgFull);
                }
            }
            $pdo->prepare("DELETE FROM `trains` WHERE `id` = :id")->execute(['id' => $delId]);
            logAudit($pdo, 'employee', $adminId, "Deleted train #{$tRow['train_number']}");
            header("Location: index.php?msg=" . urlencode("Train #{$tRow['train_number']} deleted from system."));
            exit();
        }
    }
}

// Handle Coupon CRUD (Add / Update / Delete)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_coupon'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $code = strtoupper(trim($_POST['code'] ?? ''));
        $pct = min(90, max(1, intval($_POST['discount_percent'] ?? 10)));
        $maxDisc = max(10, floatval($_POST['max_discount'] ?? 200));
        $validUntil = $_POST['valid_until'] ?? date('Y-m-d', strtotime('+6 months'));
        if (!empty($code)) {
            $stmtC = $pdo->prepare("INSERT INTO `coupons` (`code`, `discount_percent`, `max_discount`, `valid_until`, `status`) VALUES (:c, :p, :m, :v, 'active')");
            try {
                $stmtC->execute(['c' => $code, 'p' => $pct, 'm' => $maxDisc, 'v' => $validUntil]);
                logAudit($pdo, 'employee', $adminId, "Created coupon $code ($pct% off)");
                header("Location: index.php?msg=" . urlencode("Coupon $code created!"));
                exit();
            } catch (PDOException $e) {
                $errorMsg = "Coupon code already exists.";
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['toggle_coupon_id'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $cid = intval($_POST['toggle_coupon_id']);
        $newCStatus = ($_POST['current_status'] === 'active') ? 'expired' : 'active';
        $pdo->prepare("UPDATE `coupons` SET `status` = :st WHERE `id` = :id")->execute(['st' => $newCStatus, 'id' => $cid]);
        logAudit($pdo, 'employee', $adminId, "Changed coupon ID $cid status to $newCStatus");
        header("Location: index.php?msg=" . urlencode("Coupon status updated to $newCStatus."));
        exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_coupon_id'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $cid = intval($_POST['delete_coupon_id']);
        $pdo->prepare("DELETE FROM `coupons` WHERE `id` = :id")->execute(['id' => $cid]);
        logAudit($pdo, 'employee', $adminId, "Deleted coupon ID $cid");
        header("Location: index.php?msg=" . urlencode("Coupon deleted."));
        exit();
    }
}

// Handle Support Ticket Resolution
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['resolve_ticket'])) {
    if (verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $ticketId = intval($_POST['ticket_id']);
        $newStatus = $_POST['status'] ?? 'RESOLVED';
        $reply = trim($_POST['admin_reply'] ?? '');

        $stmtSt = $pdo->prepare("UPDATE `support_tickets` SET `status` = :st, `admin_reply` = :reply WHERE `id` = :id");
        $stmtSt->execute(['st' => $newStatus, 'reply' => $reply, 'id' => $ticketId]);
        logAudit($pdo, 'employee', $adminId, "Updated RailMadad ticket #$ticketId to $newStatus");
        header("Location: index.php?msg=" . urlencode("RailMadad complaint updated successfully!"));
        exit();
    }
}

// Fetch summary metrics
$totalTrains = $pdo->query("SELECT COUNT(*) FROM `trains`")->fetchColumn();
$totalUsers = $pdo->query("SELECT COUNT(*) FROM `users`")->fetchColumn();
$totalBookings = $pdo->query("SELECT COUNT(*) FROM `bookings`")->fetchColumn();
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM `payments` WHERE `payment_status` = 'SUCCESS'")->fetchColumn();

// Admin Train Filter / Search
$adminSearch = trim($_GET['search_train'] ?? '');
$adminCat = trim($_GET['filter_cat'] ?? '');

$trainSql = "SELECT t.*, s1.station_code as from_code, s2.station_code as to_code 
             FROM `trains` t
             JOIN `stations` s1 ON t.source_station_id = s1.id
             JOIN `stations` s2 ON t.dest_station_id = s2.id
             WHERE 1=1";
$trainParams = [];
if (!empty($adminSearch)) {
    $trainSql .= " AND (t.train_number LIKE :q OR t.train_name LIKE :q2 OR s1.station_code LIKE :q3 OR s2.station_code LIKE :q4)";
    $like = '%' . $adminSearch . '%';
    $trainParams['q'] = $like;
    $trainParams['q2'] = $like;
    $trainParams['q3'] = $like;
    $trainParams['q4'] = $like;
}
if (!empty($adminCat)) {
    $trainSql .= " AND t.category = :cat";
    $trainParams['cat'] = $adminCat;
}
$trainSql .= " ORDER BY t.train_number ASC";
$stmtTrains = $pdo->prepare($trainSql);
$stmtTrains->execute($trainParams);
$trainsList = $stmtTrains->fetchAll();

// Fetch Recent Bookings with Payment UTR
$recentBookings = $pdo->query("SELECT b.*, t.train_number, t.train_name, u.fullname, u.email, p.transaction_id, p.upi_id
                               FROM `bookings` b 
                               JOIN `trains` t ON b.train_id = t.id 
                               JOIN `users` u ON b.user_id = u.id 
                               LEFT JOIN `payments` p ON b.id = p.booking_id
                               ORDER BY b.id DESC LIMIT 10")->fetchAll();

// Stations, Coupons, Support Tickets, Audit Logs
$stations = $pdo->query("SELECT * FROM `stations` ORDER BY `station_name` ASC")->fetchAll();
$couponsList = $pdo->query("SELECT * FROM `coupons` ORDER BY `id` DESC")->fetchAll();
$tickets = $pdo->query("SELECT * FROM `support_tickets` ORDER BY `id` DESC LIMIT 15")->fetchAll();
$pendingTicketsCount = $pdo->query("SELECT COUNT(*) FROM `support_tickets` WHERE `status` IN ('OPEN', 'IN_PROGRESS')")->fetchColumn();
$auditLogs = $pdo->query("SELECT * FROM `audit_logs` ORDER BY `id` DESC LIMIT 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Railway Control Master Dashboard - RailEase Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="bg-light">

<div class="d-flex">
    <!-- Admin Left Navigation Sidebar -->
    <div class="admin-sidebar d-flex flex-column p-3" style="width: 270px;">
        <div class="d-flex align-items-center gap-2 mb-4 px-2">
            <div class="bg-warning text-dark p-2 rounded-3">
                <i class="fa-solid fa-train-subway fa-lg"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0 text-white">RailEase</h5>
                <span class="badge bg-danger text-uppercase px-1.5 py-0.5 text-xs">OFFICIAL ADMIN</span>
            </div>
        </div>

        <nav class="d-flex flex-column gap-2 mb-auto">
            <a href="index.php" class="active"><i class="fa-solid fa-chart-line me-2"></i> Master Dashboard</a>
            <a href="#trainsSection"><i class="fa-solid fa-train me-2"></i> Manage Trains (CRUD)</a>
            <a href="#couponsSection"><i class="fa-solid fa-tags me-2"></i> Manage Coupons</a>
            <a href="#bookingsSection"><i class="fa-solid fa-ticket me-2"></i> Passenger Bookings</a>
            <a href="#supportSection"><i class="fa-solid fa-headset me-2"></i> RailMadad Support <span class="badge bg-danger rounded-pill ms-auto"><?= $pendingTicketsCount ?></span></a>
            <a href="#auditSection"><i class="fa-solid fa-list-check me-2"></i> Audit Logs</a>
            <a href="<?= BASE_URL ?>/index.php" target="_blank"><i class="fa-solid fa-globe me-2"></i> View Live Site</a>
        </nav>

        <div class="border-top border-secondary pt-3 mt-3 px-2">
            <div class="small text-light fw-bold mb-1"><?= htmlspecialchars($_SESSION['admin_name']) ?></div>
            <div class="text-xs text-secondary mb-1"><?= htmlspecialchars($_SESSION['admin_code']) ?> (<?= strtoupper(htmlspecialchars($_SESSION['admin_role'])) ?>)</div>
            <div class="text-xs text-warning mb-2">
                <i class="fa-solid fa-shield-halved me-1"></i> Session Active <?= !empty($_SESSION['admin_login_time']) ? '(' . htmlspecialchars($_SESSION['admin_login_time']) . ')' : '' ?><br>
                <i class="fa-solid fa-cookie-bite me-1"></i> Cookie Auth: <?= isset($_COOKIE['railease_admin_remember']) ? 'Remembered (7d)' : 'Session Only' ?>
            </div>
            <a href="<?= BASE_URL ?>/admin/logout.php" class="btn btn-sm btn-outline-danger w-100 rounded-pill">
                <i class="fa-solid fa-arrow-right-from-bracket me-1"></i> Sign Out
            </a>
        </div>
    </div>

    <!-- Main Content Area -->
    <div class="flex-grow-1 p-4 p-md-5 overflow-auto" style="height: 100vh;">
        <!-- Top Greeting Bar -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h3 class="fw-bold text-dark mb-1">Railway Operational Dashboard</h3>
                <p class="text-muted small mb-0">Full CRUD control over trains, uploaded photos, coupons, reservations & RailMadad support</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-dark fw-semibold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addCouponModal">
                    <i class="fa-solid fa-tag me-1"></i> Add Coupon
                </button>
                <button class="btn btn-warning fw-bold rounded-pill px-4" data-bs-toggle="modal" data-bs-target="#addTrainModal">
                    <i class="fa-solid fa-plus me-1"></i> Add New Train
                </button>
            </div>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert alert-success py-2.5 px-3 rounded-3 mb-4">
                <i class="fa-solid fa-circle-check me-1"></i> <?= htmlspecialchars($_GET['msg']) ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($errorMsg)): ?>
            <div class="alert alert-danger py-2.5 px-3 rounded-3 mb-4">
                <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($errorMsg) ?>
            </div>
        <?php endif; ?>

        <!-- Key Metrics Cards -->
        <div class="row g-4 mb-5">
            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-semibold">TOTAL TRAINS</div>
                            <h2 class="fw-extrabold text-navy mb-0 mt-1"><?= $totalTrains ?></h2>
                        </div>
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                            <i class="fa-solid fa-train fa-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-semibold">REGISTERED PASSENGERS</div>
                            <h2 class="fw-extrabold text-navy mb-0 mt-1"><?= $totalUsers ?></h2>
                        </div>
                        <div class="bg-info-subtle text-info p-3 rounded-circle">
                            <i class="fa-solid fa-users fa-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-semibold">TICKETS ISSUED</div>
                            <h2 class="fw-extrabold text-navy mb-0 mt-1"><?= $totalBookings ?></h2>
                        </div>
                        <div class="bg-warning-subtle text-warning p-3 rounded-circle">
                            <i class="fa-solid fa-ticket fa-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <div class="card border-0 shadow-sm rounded-4 p-4 bg-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="text-secondary small fw-semibold">TOTAL REVENUE (UPI)</div>
                            <h2 class="fw-extrabold text-success mb-0 mt-1">₹<?= number_format($totalRevenue, 0) ?></h2>
                        </div>
                        <div class="bg-success-subtle text-success p-3 rounded-circle">
                            <i class="fa-solid fa-sack-dollar fa-xl"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Trains Fleet Management Section (Full CRUD + Image Upload) -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5" id="trainsSection">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-train text-primary me-2"></i> Fleet Management (Add, Edit, Images & Delete)</h5>
                <form action="#trainsSection" method="GET" class="d-flex gap-2">
                    <input type="text" name="search_train" class="form-control form-control-sm" placeholder="Search train # or name" value="<?= htmlspecialchars($adminSearch) ?>">
                    <select name="filter_cat" class="form-select form-select-sm">
                        <option value="">All Categories</option>
                        <?php foreach (['Rajdhani', 'Vande Bharat', 'Tejas', 'Superfast', 'Express'] as $c): ?>
                            <option value="<?= $c ?>" <?= ($adminCat === $c) ? 'selected' : '' ?>><?= $c ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-sm btn-dark">Filter</button>
                    <?php if (!empty($adminSearch) || !empty($adminCat)): ?>
                        <a href="index.php#trainsSection" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Photo</th>
                            <th>Train # & Name</th>
                            <th>Category</th>
                            <th>Route & Timing</th>
                            <th>SL / 3AC Fares</th>
                            <th>Status</th>
                            <th class="text-end">CRUD Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($trainsList as $t): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($t['image_path'])): ?>
                                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($t['image_path']) ?>" alt="Train" class="rounded-2 border object-fit-cover" style="width: 56px; height: 40px;">
                                    <?php else: ?>
                                        <div class="bg-light border rounded-2 d-flex align-items-center justify-content-center text-muted" style="width: 56px; height: 40px;">
                                            <i class="fa-solid fa-train"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-bold font-monospace text-dark">#<?= htmlspecialchars($t['train_number']) ?></div>
                                    <div class="fw-semibold small"><?= htmlspecialchars($t['train_name']) ?></div>
                                </td>
                                <td><span class="badge bg-info-subtle text-primary"><?= htmlspecialchars($t['category'] ?? 'Superfast') ?></span></td>
                                <td>
                                    <div>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($t['from_code']) ?></span>
                                        <i class="fa-solid fa-arrow-right text-xs mx-1"></i>
                                        <span class="badge bg-secondary"><?= htmlspecialchars($t['to_code']) ?></span>
                                    </div>
                                    <div class="text-xs text-muted mt-1"><?= date('H:i', strtotime($t['departure_time'])) ?> → <?= date('H:i', strtotime($t['arrival_time'])) ?></div>
                                </td>
                                <td class="small fw-bold text-dark">
                                    SL: ₹<?= intval($t['fare_sleeper']) ?> | 3A: ₹<?= intval($t['fare_3ac']) ?>
                                </td>
                                <td>
                                    <?php
                                    $stClass = ($t['status'] === 'active') ? 'bg-success-subtle text-success' : (($t['status'] === 'delayed') ? 'bg-warning-subtle text-dark' : 'bg-danger-subtle text-danger');
                                    ?>
                                    <span class="badge <?= $stClass ?> text-uppercase"><?= htmlspecialchars($t['status']) ?></span>
                                </td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editTrainModal<?= $t['id'] ?>" title="Edit Train">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Delete train #<?= htmlspecialchars($t['train_number']) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="delete_train_id" value="<?= $t['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Train">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>

                                    <!-- Edit Train Modal -->
                                    <div class="modal fade text-start" id="editTrainModal<?= $t['id'] ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <form action="" method="POST" enctype="multipart/form-data" class="modal-content">
                                                <div class="modal-header bg-navy text-white">
                                                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square text-warning me-2"></i> Edit Train #<?= htmlspecialchars($t['train_number']) ?></h5>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                    <input type="hidden" name="edit_train" value="1">
                                                    <input type="hidden" name="train_id" value="<?= $t['id'] ?>">

                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">Train #</label>
                                                            <input type="text" name="train_number" class="form-control" value="<?= htmlspecialchars($t['train_number']) ?>" required>
                                                        </div>
                                                        <div class="col-md-5">
                                                            <label class="form-label small fw-semibold">Train Name</label>
                                                            <input type="text" name="train_name" class="form-control" value="<?= htmlspecialchars($t['train_name']) ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Category</label>
                                                            <select name="category" class="form-select">
                                                                <?php foreach (['Rajdhani', 'Vande Bharat', 'Tejas', 'Superfast', 'Express'] as $cat): ?>
                                                                    <option value="<?= $cat ?>" <?= (($t['category'] ?? 'Superfast') === $cat) ? 'selected' : '' ?>><?= $cat ?></option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-5">
                                                            <label class="form-label small fw-semibold">Origin Station</label>
                                                            <select name="source_station_id" class="form-select">
                                                                <?php foreach ($stations as $s): ?>
                                                                    <option value="<?= $s['id'] ?>" <?= ($t['source_station_id'] == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['city']) ?> (<?= $s['station_code'] ?>)</option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-5">
                                                            <label class="form-label small fw-semibold">Destination Station</label>
                                                            <select name="dest_station_id" class="form-select">
                                                                <?php foreach ($stations as $s): ?>
                                                                    <option value="<?= $s['id'] ?>" <?= ($t['dest_station_id'] == $s['id']) ? 'selected' : '' ?>><?= htmlspecialchars($s['city']) ?> (<?= $s['station_code'] ?>)</option>
                                                                <?php endforeach; ?>
                                                            </select>
                                                        </div>
                                                        <div class="col-md-2">
                                                            <label class="form-label small fw-semibold">Status</label>
                                                            <select name="status" class="form-select">
                                                                <option value="active" <?= ($t['status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                                                <option value="delayed" <?= ($t['status'] === 'delayed') ? 'selected' : '' ?>>Delayed</option>
                                                                <option value="cancelled" <?= ($t['status'] === 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                                                            </select>
                                                        </div>
                                                    </div>

                                                    <div class="row g-3 mb-3">
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Departure Time</label>
                                                            <input type="time" name="departure_time" class="form-control" value="<?= htmlspecialchars(substr($t['departure_time'], 0, 5)) ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Arrival Time</label>
                                                            <input type="time" name="arrival_time" class="form-control" value="<?= htmlspecialchars(substr($t['arrival_time'], 0, 5)) ?>" required>
                                                        </div>
                                                        <div class="col-md-4">
                                                            <label class="form-label small fw-semibold">Replace Train Photo (Optional)</label>
                                                            <input type="file" name="train_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                                                        </div>
                                                    </div>

                                                    <div class="row g-2 mb-3">
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">SL Seats</label>
                                                            <input type="number" name="total_seats_sleeper" class="form-control" value="<?= $t['total_seats_sleeper'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">3A Seats</label>
                                                            <input type="number" name="total_seats_3ac" class="form-control" value="<?= $t['total_seats_3ac'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">2A Seats</label>
                                                            <input type="number" name="total_seats_2ac" class="form-control" value="<?= $t['total_seats_2ac'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">1A Seats</label>
                                                            <input type="number" name="total_seats_1ac" class="form-control" value="<?= $t['total_seats_1ac'] ?>">
                                                        </div>
                                                    </div>

                                                    <div class="row g-2">
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">SL Fare (₹)</label>
                                                            <input type="number" step="0.01" name="fare_sleeper" class="form-control" value="<?= $t['fare_sleeper'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">3A Fare (₹)</label>
                                                            <input type="number" step="0.01" name="fare_3ac" class="form-control" value="<?= $t['fare_3ac'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">2A Fare (₹)</label>
                                                            <input type="number" step="0.01" name="fare_2ac" class="form-control" value="<?= $t['fare_2ac'] ?>">
                                                        </div>
                                                        <div class="col-md-3">
                                                            <label class="form-label small fw-semibold">1A Fare (₹)</label>
                                                            <input type="number" step="0.01" name="fare_1ac" class="form-control" value="<?= $t['fare_1ac'] ?>">
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="modal-footer bg-light">
                                                    <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-warning fw-bold rounded-pill px-4">Update Train</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Discount Coupons Management Section -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-5" id="couponsSection">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-tags text-success me-2"></i> Discount Coupons Management</h5>
                <button class="btn btn-sm btn-warning fw-bold rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#addCouponModal">
                    <i class="fa-solid fa-plus me-1"></i> New Coupon
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Coupon Code</th>
                            <th>Discount %</th>
                            <th>Max Cap</th>
                            <th>Valid Until</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($couponsList as $cp): ?>
                            <tr>
                                <td class="fw-bold font-monospace text-primary"><?= htmlspecialchars($cp['code']) ?></td>
                                <td><?= $cp['discount_percent'] ?>% OFF</td>
                                <td>₹<?= number_format($cp['max_discount'], 2) ?></td>
                                <td><?= date('d M Y', strtotime($cp['valid_until'])) ?></td>
                                <td>
                                    <span class="badge <?= ($cp['status'] === 'active') ? 'bg-success' : 'bg-secondary' ?>"><?= strtoupper($cp['status']) ?></span>
                                </td>
                                <td class="text-end">
                                    <form action="" method="POST" class="d-inline">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="toggle_coupon_id" value="<?= $cp['id'] ?>">
                                        <input type="hidden" name="current_status" value="<?= $cp['status'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-dark me-1">
                                            <?= ($cp['status'] === 'active') ? 'Disable' : 'Activate' ?>
                                        </button>
                                    </form>
                                    <form action="" method="POST" class="d-inline" onsubmit="return confirm('Delete coupon <?= htmlspecialchars($cp['code']) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                        <input type="hidden" name="delete_coupon_id" value="<?= $cp['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Recent Passenger Bookings Section -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden" id="bookingsSection">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-receipt text-warning me-2"></i> Recent Passenger Bookings & Real-Time PNR Log</h5>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>PNR</th>
                            <th>Passenger</th>
                            <th>Train</th>
                            <th>Class</th>
                            <th>Date</th>
                            <th>Amount &amp; UPI UTR</th>
                            <th>Status</th>
                            <th>Slip</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentBookings)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">No reservations yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentBookings as $rb): ?>
                                <tr>
                                    <td class="fw-bold font-monospace text-primary"><?= $rb['pnr_number'] ?></td>
                                    <td>
                                        <div class="fw-semibold text-dark"><?= htmlspecialchars($rb['fullname']) ?></div>
                                        <div class="text-xs text-muted"><?= htmlspecialchars($rb['email']) ?></div>
                                    </td>
                                    <td>#<?= $rb['train_number'] ?> - <?= htmlspecialchars($rb['train_name']) ?></td>
                                    <td><span class="badge bg-secondary"><?= $rb['travel_class'] ?></span> (<?= $rb['total_passengers'] ?> Pax)</td>
                                    <td><?= date('d M Y', strtotime($rb['journey_date'])) ?></td>
                                    <td>
                                        <div class="fw-bold text-success">₹<?= number_format($rb['final_fare'], 2) ?></div>
                                        <?php if (!empty($rb['transaction_id'])): ?>
                                            <div class="text-xs font-monospace text-muted">UTR: <?= htmlspecialchars($rb['transaction_id']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge <?= ($rb['booking_status'] === 'CONFIRMED') ? 'bg-success' : 'bg-danger' ?>"><?= $rb['booking_status'] ?></span></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/ticket.php?pnr=<?= $rb['pnr_number'] ?>" target="_blank" class="btn btn-sm btn-outline-dark">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- RailMadad Customer Grievances Management -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mt-5" id="supportSection">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-headset text-danger me-2"></i> RailMadad Passenger Grievance Redressal Portal</h5>
                <span class="badge bg-danger px-3 py-1.5 rounded-pill"><?= $pendingTicketsCount ?> Active Pending</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ref Code</th>
                            <th>Category</th>
                            <th>Passenger</th>
                            <th>Subject & Description</th>
                            <th>Status</th>
                            <th class="text-end">Action & Reply</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($tickets)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">No complaints registered yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($tickets as $tk): ?>
                                <tr>
                                    <td class="fw-bold font-monospace text-primary"><?= $tk['ticket_ref'] ?></td>
                                    <td>
                                        <span class="badge bg-secondary-subtle text-dark"><?= str_replace('_', ' ', $tk['category']) ?></span>
                                        <?php if ($tk['pnr_number']): ?>
                                            <div class="text-xs text-muted mt-1">PNR: <code><?= $tk['pnr_number'] ?></code></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($tk['passenger_name']) ?></div>
                                        <div class="text-xs text-muted"><?= htmlspecialchars($tk['passenger_phone']) ?></div>
                                    </td>
                                    <td style="max-width: 320px;">
                                        <div class="fw-semibold text-dark text-truncate"><?= htmlspecialchars($tk['subject']) ?></div>
                                        <div class="text-xs text-muted text-truncate"><?= htmlspecialchars($tk['description']) ?></div>
                                        <?php if ($tk['admin_reply']): ?>
                                            <div class="text-xs text-success mt-1"><strong>Action:</strong> <?= htmlspecialchars($tk['admin_reply']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php 
                                        $sc = ($tk['status'] === 'RESOLVED') ? 'bg-success' : (($tk['status'] === 'IN_PROGRESS') ? 'bg-warning text-dark' : 'bg-danger');
                                        ?>
                                        <span class="badge <?= $sc ?>"><?= $tk['status'] ?></span>
                                    </td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#replyModal<?= $tk['id'] ?>">
                                            Respond
                                        </button>

                                        <!-- Respond Modal -->
                                        <div class="modal fade" id="replyModal<?= $tk['id'] ?>" tabindex="-1">
                                            <div class="modal-dialog text-start">
                                                <form action="" method="POST" class="modal-content">
                                                    <div class="modal-header bg-navy text-white">
                                                        <h6 class="modal-title fw-bold">Update Complaint #<?= $tk['ticket_ref'] ?></h6>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body p-4">
                                                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                                        <input type="hidden" name="resolve_ticket" value="1">
                                                        <input type="hidden" name="ticket_id" value="<?= $tk['id'] ?>">

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Complaint Status</label>
                                                            <select name="status" class="form-select">
                                                                <option value="OPEN" <?= ($tk['status'] === 'OPEN') ? 'selected' : '' ?>>OPEN</option>
                                                                <option value="IN_PROGRESS" <?= ($tk['status'] === 'IN_PROGRESS') ? 'selected' : '' ?>>IN_PROGRESS</option>
                                                                <option value="RESOLVED" <?= ($tk['status'] === 'RESOLVED') ? 'selected' : '' ?>>RESOLVED</option>
                                                                <option value="CLOSED" <?= ($tk['status'] === 'CLOSED') ? 'selected' : '' ?>>CLOSED</option>
                                                            </select>
                                                        </div>

                                                        <div class="mb-3">
                                                            <label class="form-label small fw-semibold">Action Taken / Resolution Reply</label>
                                                            <textarea name="admin_reply" rows="3" class="form-control" placeholder="Action initiated by Railway Controller..."><?= htmlspecialchars($tk['admin_reply'] ?? '') ?></textarea>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer bg-light">
                                                        <button type="button" class="btn btn-secondary rounded-pill btn-sm" data-bs-dismiss="modal">Close</button>
                                                        <button type="submit" class="btn btn-warning fw-bold rounded-pill btn-sm px-3">Update Grievance</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Security Audit Logs -->
        <div class="card border-0 shadow-sm rounded-4 overflow-hidden mt-5" id="auditSection">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-list-check text-info me-2"></i> System Activity & Security Audit Logs</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr><th>Actor</th><th>Action Performed</th><th>IP</th><th>Timestamp</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($auditLogs)): ?>
                            <tr><td colspan="4" class="text-center py-3 text-muted small">No audit logs recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($auditLogs as $al): ?>
                                <tr>
                                    <td><span class="badge bg-dark"><?= strtoupper($al['actor_type']) ?> #<?= $al['actor_id'] ?></span></td>
                                    <td class="small fw-semibold"><?= htmlspecialchars($al['action']) ?></td>
                                    <td class="text-xs font-monospace text-muted"><?= htmlspecialchars($al['ip_address']) ?></td>
                                    <td class="text-xs text-muted"><?= date('d M Y, h:i A', strtotime($al['created_at'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add New Train -->
<div class="modal fade" id="addTrainModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form action="" method="POST" enctype="multipart/form-data" class="modal-content">
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-train me-2 text-warning"></i> Add New Express Train to Schedule</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="add_train" value="1">
                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Train Number</label>
                        <input type="text" name="train_number" class="form-control" placeholder="e.g. 12951" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label small fw-semibold">Train Name</label>
                        <input type="text" name="train_name" class="form-control" placeholder="e.g. Mumbai Tejas Rajdhani" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Category</label>
                        <select name="category" class="form-select">
                            <option value="Rajdhani">Rajdhani</option>
                            <option value="Vande Bharat">Vande Bharat</option>
                            <option value="Tejas">Tejas</option>
                            <option value="Superfast" selected>Superfast</option>
                            <option value="Express">Express</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Origin Station</label>
                        <select name="source_station_id" class="form-select" required>
                            <?php foreach ($stations as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= $s['city'] ?> (<?= $s['station_code'] ?>) - <?= $s['station_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Destination Station</label>
                        <select name="dest_station_id" class="form-select" required>
                            <?php foreach ($stations as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= $s['city'] ?> (<?= $s['station_code'] ?>) - <?= $s['station_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Departure Time</label>
                        <input type="time" name="departure_time" class="form-control" value="16:00" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Arrival Time</label>
                        <input type="time" name="arrival_time" class="form-control" value="09:30" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Upload Train Photo</label>
                        <input type="file" name="train_image" class="form-control" accept=".jpg,.jpeg,.png,.webp">
                    </div>
                </div>

                <h6 class="fw-bold text-dark mt-3 mb-2">Class-wise Seats & Ticket Fares (₹ INR)</h6>
                <div class="row g-2 mb-2">
                    <div class="col-md-3"><input type="number" name="total_seats_sleeper" class="form-control form-control-sm" value="120" placeholder="SL Seats"></div>
                    <div class="col-md-3"><input type="number" name="total_seats_3ac" class="form-control form-control-sm" value="64" placeholder="3A Seats"></div>
                    <div class="col-md-3"><input type="number" name="total_seats_2ac" class="form-control form-control-sm" value="48" placeholder="2A Seats"></div>
                    <div class="col-md-3"><input type="number" name="total_seats_1ac" class="form-control form-control-sm" value="24" placeholder="1A Seats"></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Sleeper (SL)</label>
                        <input type="number" name="fare_sleeper" class="form-control" value="450">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">AC 3 Tier (3A)</label>
                        <input type="number" name="fare_3ac" class="form-control" value="1250">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">AC 2 Tier (2A)</label>
                        <input type="number" name="fare_2ac" class="form-control" value="1750">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">AC 1st Class (1A)</label>
                        <input type="number" name="fare_1ac" class="form-control" value="2850">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary rounded-pill" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning fw-bold rounded-pill px-4">Save & Deploy Train</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Add Coupon -->
<div class="modal fade" id="addCouponModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="" method="POST" class="modal-content">
            <div class="modal-header bg-navy text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-tag text-warning me-2"></i> Create Discount Coupon</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="add_coupon" value="1">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Coupon Code</label>
                    <input type="text" name="code" class="form-control text-uppercase" placeholder="e.g. SUMMER15" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Discount (%)</label>
                        <input type="number" name="discount_percent" class="form-control" value="15" min="1" max="90" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Max Cap (₹)</label>
                        <input type="number" name="max_discount" class="form-control" value="300" min="10" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Valid Until</label>
                    <input type="date" name="valid_until" class="form-control" value="<?= date('Y-m-d', strtotime('+6 months')) ?>" required>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="submit" class="btn btn-warning fw-bold rounded-pill px-4">Save Coupon</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
