<?php
require_once __DIR__ . '/../includes/helpers.php';
requireUserLogin();

$pdo = getDBConnection();
$userId = $_SESSION['user_id'];

// Handle ticket cancellation
if (isset($_POST['cancel_booking_id'])) {
    $cancelId = intval($_POST['cancel_booking_id']);
    
    // Fetch booking
    $stmtB = $pdo->prepare("SELECT * FROM `bookings` WHERE `id` = :id AND `user_id` = :uid AND `booking_status` IN ('CONFIRMED', 'WAITLIST', 'RAC')");
    $stmtB->execute(['id' => $cancelId, 'uid' => $userId]);
    $bookingToCancel = $stmtB->fetch();

    if ($bookingToCancel) {
        $cancellationFee = 120.00; // Flat IRCTC standard clerkage fee
        $refundAmount = max(0, $bookingToCancel['final_fare'] - $cancellationFee);

        // Update booking status & restore train seats
        $pdo->beginTransaction();
        $stmtUp = $pdo->prepare("UPDATE `bookings` SET `booking_status` = 'CANCELLED' WHERE `id` = :id");
        $stmtUp->execute(['id' => $cancelId]);

        $cols = getClassColumns($bookingToCancel['travel_class']);
        $seatCol = $cols['seats'];
        $stmtRestore = $pdo->prepare("UPDATE `trains` SET `$seatCol` = `$seatCol` + :cnt WHERE `id` = :tid");
        $stmtRestore->execute(['cnt' => intval($bookingToCancel['total_passengers']), 'tid' => $bookingToCancel['train_id']]);

        // Insert Cancellation log
        $stmtC = $pdo->prepare("INSERT INTO `cancellations` (`booking_id`, `refund_amount`, `cancellation_charge`) VALUES (:bid, :refund, :charge)");
        $stmtC->execute([
            'bid' => $cancelId,
            'refund' => $refundAmount,
            'charge' => $cancellationFee
        ]);

        // Update payment status
        $stmtP = $pdo->prepare("UPDATE `payments` SET `payment_status` = 'REFUNDED' WHERE `booking_id` = :bid");
        $stmtP->execute(['bid' => $cancelId]);

        logAudit($pdo, 'user', $userId, "Cancelled PNR {$bookingToCancel['pnr_number']} (Refund ₹$refundAmount)");
        $pdo->commit();
        $msg = "Ticket cancelled successfully. ₹" . number_format($refundAmount, 2) . " has been refunded to your original UPI account!";
    }
}

// Fetch all bookings for logged-in user
$stmt = $pdo->prepare("SELECT b.*, 
                              t.train_number, t.train_name,
                              s1.station_name as from_name, s1.station_code as from_code,
                              s2.station_name as to_name, s2.station_code as to_code
                       FROM `bookings` b
                       JOIN `trains` t ON b.train_id = t.id
                       JOIN `stations` s1 ON t.source_station_id = s1.id
                       JOIN `stations` s2 ON t.dest_station_id = s2.id
                       WHERE b.user_id = :uid
                       ORDER BY b.id DESC");
$stmt->execute(['uid' => $userId]);
$bookings = $stmt->fetchAll();

$pageTitle = "My Train Bookings - RailEase";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h3 class="fw-bold mb-1 text-dark"><i class="fa-solid fa-clock-rotate-left text-warning me-2"></i> My Train Bookings</h3>
            <p class="text-muted small mb-0">Manage all your upcoming journeys, view e-tickets and initiate instant refunds</p>
        </div>
        <div>
            <a href="<?= BASE_URL ?>/index.php" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm">
                <i class="fa-solid fa-plus me-1"></i> Book New Ticket
            </a>
        </div>
    </div>

    <?php if (isset($msg)): ?>
        <div class="alert alert-success py-3 px-4 rounded-3 d-flex align-items-center gap-2 mb-4">
            <i class="fa-solid fa-circle-check fa-lg"></i> <?= htmlspecialchars($msg) ?>
        </div>
    <?php endif; ?>

    <?php if (empty($bookings)): ?>
        <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
            <i class="fa-solid fa-ticket fa-3x text-muted mb-3"></i>
            <h5 class="fw-bold">No Bookings Yet</h5>
            <p class="text-muted small">You haven't booked any train tickets with RailEase yet.</p>
            <div>
                <a href="<?= BASE_URL ?>/index.php" class="btn btn-warning fw-bold px-4 rounded-pill">Start Booking</a>
            </div>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($bookings as $b): ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <div class="card-body p-4">
                            <div class="row align-items-center g-3">
                                <div class="col-lg-3">
                                    <div class="text-secondary small">PNR NUMBER</div>
                                    <div class="fs-5 fw-extrabold text-navy font-monospace"><?= htmlspecialchars($b['pnr_number']) ?></div>
                                    <span class="badge <?= ($b['booking_status'] === 'CONFIRMED') ? 'bg-success' : 'bg-danger' ?> mt-1">
                                        <?= $b['booking_status'] ?>
                                    </span>
                                </div>

                                <div class="col-lg-4">
                                    <div class="fw-bold text-dark">#<?= htmlspecialchars($b['train_number']) ?> - <?= htmlspecialchars($b['train_name']) ?></div>
                                    <div class="small text-muted mt-1">
                                        <?= htmlspecialchars($b['from_code']) ?> <i class="fa-solid fa-arrow-right text-xs"></i> <?= htmlspecialchars($b['to_code']) ?>
                                    </div>
                                    <div class="text-xs text-secondary mt-1">
                                        Journey: <strong class="text-dark"><?= date('d M Y', strtotime($b['journey_date'])) ?></strong> | Class: <strong><?= $b['travel_class'] ?></strong> (<?= $b['total_passengers'] ?> Pax)
                                    </div>
                                </div>

                                <div class="col-lg-2">
                                    <div class="text-secondary small">Total Paid</div>
                                    <div class="fs-5 fw-bold text-orange"><?= formatINR($b['final_fare']) ?></div>
                                    <div class="text-xs text-muted">Booked: <?= date('d M', strtotime($b['created_at'])) ?></div>
                                </div>

                                <div class="col-lg-3 text-lg-end d-flex flex-wrap gap-2 justify-content-lg-end">
                                    <a href="<?= BASE_URL ?>/ticket.php?pnr=<?= $b['pnr_number'] ?>" class="btn btn-sm btn-outline-dark rounded-pill px-3">
                                        <i class="fa-solid fa-receipt me-1"></i> View Ticket
                                    </a>

                                    <?php if (in_array($b['booking_status'], ['CONFIRMED', 'RAC', 'WAITLIST'], true)): ?>
                                        <form action="" method="POST" onsubmit="return confirm('Are you sure you want to cancel this ticket? Standard refund will be processed immediately to your UPI.');">
                                            <input type="hidden" name="cancel_booking_id" value="<?= $b['id'] ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                Cancel Ticket
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
