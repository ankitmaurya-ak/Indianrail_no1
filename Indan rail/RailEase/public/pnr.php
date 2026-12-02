<?php
require_once __DIR__ . '/../includes/helpers.php';

$pnrInput = trim($_GET['pnr'] ?? '');
$booking = null;
$passengers = [];
$searched = false;

if (!empty($pnrInput)) {
    $searched = true;
    // Save recently checked PNR numbers in Cookie (up to 3)
    $recentPnrs = !empty($_COOKIE['railease_recent_pnrs']) ? json_decode($_COOKIE['railease_recent_pnrs'], true) : [];
    if (!is_array($recentPnrs)) {
        $recentPnrs = [];
    }
    $recentPnrs = array_values(array_unique(array_merge([$pnrInput], $recentPnrs)));
    $recentPnrs = array_slice($recentPnrs, 0, 3);
    setcookie('railease_recent_pnrs', json_encode($recentPnrs), time() + (30 * 86400), '/');

    $pdo = getDBConnection();
    $stmt = $pdo->prepare("SELECT b.*, 
                                  t.train_number, t.train_name, t.departure_time, t.arrival_time,
                                  s1.station_name as from_name, s1.station_code as from_code,
                                  s2.station_name as to_name, s2.station_code as to_code,
                                  u.fullname as user_name
                           FROM `bookings` b
                           JOIN `trains` t ON b.train_id = t.id
                           JOIN `stations` s1 ON t.source_station_id = s1.id
                           JOIN `stations` s2 ON t.dest_station_id = s2.id
                           JOIN `users` u ON b.user_id = u.id
                           WHERE b.pnr_number = :pnr LIMIT 1");
    $stmt->execute(['pnr' => $pnrInput]);
    $booking = $stmt->fetch();

    if ($booking) {
        $stmtP = $pdo->prepare("SELECT * FROM `passengers` WHERE `booking_id` = :bid");
        $stmtP->execute(['bid' => $booking['id']]);
        $passengers = $stmtP->fetchAll();
    }
}

$pageTitle = "Real-Time PNR Status Enquiry - RailEase";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <!-- PNR Search Box -->
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden mb-4">
                <div class="bg-navy p-4 text-white text-center">
                    <div class="bg-warning text-dark d-inline-block p-3 rounded-circle mb-2">
                        <i class="fa-solid fa-magnifying-glass-chart fa-2x"></i>
                    </div>
                    <h3 class="fw-bold mb-1">Check Live PNR Status</h3>
                    <p class="text-secondary small mb-0">Enter 10-digit Indian Railway PNR to track real-time confirmation & coach position</p>
                </div>

                <div class="card-body p-4 p-md-5">
                    <form action="" method="GET">
                        <div class="input-group input-group-lg shadow-sm">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-ticket text-orange"></i></span>
                            <input type="text" name="pnr" class="form-control fw-bold font-monospace text-uppercase" placeholder="Enter 10-Digit PNR (e.g. 2458910482)" maxlength="10" required value="<?= htmlspecialchars($pnrInput) ?>">
                            <button type="submit" class="btn btn-warning fw-bold px-4">
                                <i class="fa-solid fa-bolt me-1"></i> Get PNR Status
                            </button>
                        </div>
                    </form>
                    <?php
                    $displayRecentPnrs = $recentPnrs ?? (!empty($_COOKIE['railease_recent_pnrs']) ? json_decode($_COOKIE['railease_recent_pnrs'], true) : []);
                    if (!empty($displayRecentPnrs) && is_array($displayRecentPnrs)):
                    ?>
                        <div class="mt-3 small text-muted">
                            <i class="fa-solid fa-cookie-bite text-warning me-1"></i> Recent PNR Lookups:
                            <?php foreach ($displayRecentPnrs as $rpnr): ?>
                                <a href="?pnr=<?= urlencode($rpnr) ?>" class="badge bg-light text-dark border text-decoration-none me-1"><?= htmlspecialchars($rpnr) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PNR Result View -->
            <?php if ($searched): ?>
                <?php if ($booking): ?>
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                        <div class="p-4 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <span class="badge bg-secondary">PNR NUMBER</span>
                                <h4 class="fw-extrabold text-navy font-monospace mb-0"><?= htmlspecialchars($booking['pnr_number']) ?></h4>
                            </div>
                            <div>
                                <span class="badge <?= ($booking['booking_status'] === 'CONFIRMED') ? 'bg-success' : 'bg-danger' ?> fs-6 px-3 py-2 rounded-pill">
                                    <i class="fa-solid fa-circle-check me-1"></i> STATUS: <?= $booking['booking_status'] ?>
                                </span>
                            </div>
                        </div>

                        <div class="card-body p-4">
                            <div class="row g-3 mb-4">
                                <div class="col-md-6">
                                    <div class="fw-bold fs-5 text-dark">#<?= htmlspecialchars($booking['train_number']) ?> - <?= htmlspecialchars($booking['train_name']) ?></div>
                                    <div class="text-muted small">Date of Journey: <strong class="text-dark"><?= date('D, d M Y', strtotime($booking['journey_date'])) ?></strong> | Class: <strong><?= $booking['travel_class'] ?></strong></div>
                                </div>
                                <div class="col-md-6 text-md-end">
                                    <div class="fw-bold text-dark"><?= htmlspecialchars($booking['from_name']) ?> (<?= $booking['from_code'] ?>) <i class="fa-solid fa-arrow-right text-warning"></i> <?= htmlspecialchars($booking['to_name']) ?> (<?= $booking['to_code'] ?>)</div>
                                    <div class="text-muted small">Departure: <?= date('H:i', strtotime($booking['departure_time'])) ?> | Arrival: <?= date('H:i', strtotime($booking['arrival_time'])) ?></div>
                                </div>
                            </div>

                            <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-users text-primary me-2"></i> Current Passenger Status</h6>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>#</th>
                                            <th>Passenger</th>
                                            <th>Booking Status</th>
                                            <th>Current Status</th>
                                            <th>Coach</th>
                                            <th>Berth</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($passengers as $idx => $p): ?>
                                            <tr>
                                                <td class="fw-bold"><?= $idx + 1 ?></td>
                                                <td><?= htmlspecialchars($p['fullname']) ?> (<?= $p['age'] ?> / <?= $p['gender'] ?>)</td>
                                                <td><span class="badge bg-success">CNF</span></td>
                                                <td><span class="badge bg-success"><?= $p['current_status'] ?></span></td>
                                                <td class="fw-bold text-primary"><?= htmlspecialchars($p['coach_number']) ?></td>
                                                <td class="fw-bold text-success"><?= htmlspecialchars($p['allocated_berth']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="d-flex justify-content-end mt-3">
                                <a href="<?= BASE_URL ?>/ticket.php?pnr=<?= $booking['pnr_number'] ?>" class="btn btn-navy text-white rounded-pill px-4 fw-bold">
                                    <i class="fa-solid fa-file-invoice me-1"></i> View Electronic Slip
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger p-4 rounded-4 shadow-sm text-center">
                        <i class="fa-solid fa-circle-xmark fa-3x mb-3 text-danger"></i>
                        <h5 class="fw-bold">No Record Found for PNR "<?= htmlspecialchars($pnrInput) ?>"</h5>
                        <p class="small mb-0">Please check the 10-digit number and try again, or book a fresh ticket.</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
