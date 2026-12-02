<?php
require_once __DIR__ . '/../includes/helpers.php';

$pnr = trim($_GET['pnr'] ?? '');

if (empty($pnr)) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

$pdo = getDBConnection();

// Fetch Booking details with Train, Stations, User, Payment
$stmt = $pdo->prepare("SELECT b.*, 
                              t.train_number, t.train_name, t.departure_time, t.arrival_time,
                              s1.station_name as from_name, s1.station_code as from_code, s1.city as from_city,
                              s2.station_name as to_name, s2.station_code as to_code, s2.city as to_city,
                              u.fullname as user_name, u.email as user_email, u.phone as user_phone,
                              p.transaction_id, p.payment_method, p.paid_at
                       FROM `bookings` b
                       JOIN `trains` t ON b.train_id = t.id
                       JOIN `stations` s1 ON t.source_station_id = s1.id
                       JOIN `stations` s2 ON t.dest_station_id = s2.id
                       JOIN `users` u ON b.user_id = u.id
                       LEFT JOIN `payments` p ON b.id = p.booking_id
                       WHERE b.pnr_number = :pnr LIMIT 1");
$stmt->execute(['pnr' => $pnr]);
$booking = $stmt->fetch();

if (!$booking) {
    die("<h3>Invalid PNR Number</h3><p>No ticket record found for PNR: " . htmlspecialchars($pnr) . "</p>");
}

// Fetch Passengers
$stmtP = $pdo->prepare("SELECT * FROM `passengers` WHERE `booking_id` = :bid");
$stmtP->execute(['bid' => $booking['id']]);
$passengers = $stmtP->fetchAll();

$pageTitle = "Electronic Reservation Slip (ERS) - PNR " . $booking['pnr_number'];
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-receipt text-warning me-2"></i> Electronic Reservation Slip (ERS)</h4>
            <span class="text-muted small">Indian Railways Official Booking Confirmation</span>
        </div>
        <div class="d-flex gap-2">
            <button onclick="downloadTicketPDF('<?= htmlspecialchars($booking['pnr_number']) ?>')" class="btn btn-warning rounded-pill px-4 fw-bold shadow-sm text-dark">
                <i class="fa-solid fa-file-pdf text-danger me-1"></i> Download PDF E-Ticket
            </button>
            <button onclick="window.print()" class="btn btn-outline-dark rounded-pill px-4 fw-semibold shadow-sm">
                <i class="fa-solid fa-print me-1"></i> Print Ticket
            </button>
            <a href="<?= BASE_URL ?>/my-bookings.php" class="btn btn-navy text-white rounded-pill px-4 fw-semibold shadow-sm">
                <i class="fa-solid fa-bars me-1"></i> My Bookings
            </a>
        </div>
    </div>

    <!-- Official Style E-Ticket Card -->
    <div class="ticket-container bg-white">
        <!-- Ticket Header -->
        <div class="ticket-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="bg-gradient-orange p-2.5 rounded-3 text-white">
                    <i class="fa-solid fa-train-subway fa-2x"></i>
                </div>
                <div>
                    <h3 class="fw-extrabold mb-0 text-white tracking-tight">Rail<span class="text-orange">Ease</span></h3>
                    <div class="text-xs text-warning tracking-wider fw-bold text-uppercase">INDIAN RAILWAYS PASSENGER RESERVATION SYSTEM</div>
                </div>
            </div>
            <div class="text-md-end">
                <div class="text-secondary small">PNR NUMBER</div>
                <div class="fs-4 fw-extrabold text-warning font-monospace"><?= htmlspecialchars($booking['pnr_number']) ?></div>
            </div>
        </div>

        <div class="p-4 p-md-5">
            <!-- Train Journey High-Level Grid -->
            <div class="row g-4 border-bottom pb-4 mb-4">
                <div class="col-md-3">
                    <span class="text-muted small">Train Number & Name</span>
                    <div class="fw-bold text-dark fs-5">#<?= htmlspecialchars($booking['train_number']) ?></div>
                    <div class="text-primary fw-semibold small"><?= htmlspecialchars($booking['train_name']) ?></div>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small">Booking Class & Date</span>
                    <div class="fw-bold text-dark fs-5"><?= $booking['travel_class'] ?> | <?= date('d M Y', strtotime($booking['journey_date'])) ?></div>
                    <span class="badge bg-success px-2 py-1">STATUS: <?= $booking['booking_status'] ?></span>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small">From Station</span>
                    <div class="fw-bold text-dark fs-5"><?= htmlspecialchars($booking['from_code']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($booking['from_name']) ?> (Dep: <?= date('H:i', strtotime($booking['departure_time'])) ?>)</div>
                </div>
                <div class="col-md-3">
                    <span class="text-muted small">To Station</span>
                    <div class="fw-bold text-dark fs-5"><?= htmlspecialchars($booking['to_code']) ?></div>
                    <div class="text-muted small"><?= htmlspecialchars($booking['to_name']) ?> (Arr: <?= date('H:i', strtotime($booking['arrival_time'])) ?>)</div>
                </div>
            </div>

            <!-- Passenger Details Table -->
            <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-users text-primary me-2"></i> Passenger & Seat Details</h5>
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-striped align-middle">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>Passenger Name</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Booking Status</th>
                            <th>Coach</th>
                            <th>Allocated Berth</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($passengers as $idx => $p): ?>
                            <tr>
                                <td class="fw-bold"><?= $idx + 1 ?></td>
                                <td class="fw-bold text-dark"><?= htmlspecialchars($p['fullname']) ?></td>
                                <td><?= $p['age'] ?> Yrs</td>
                                <td><?= $p['gender'] ?></td>
                                <td><span class="badge bg-success"><?= $p['current_status'] ?></span></td>
                                <td class="fw-bold text-primary"><?= htmlspecialchars($p['coach_number']) ?></td>
                                <td class="fw-bold text-success"><?= htmlspecialchars($p['allocated_berth']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Payment & Fare Breakdown -->
            <div class="row g-4 align-items-center">
                <div class="col-md-6">
                    <div class="bg-light p-3 rounded-3 border">
                        <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-credit-card text-warning me-1"></i> Transaction Verification</h6>
                        <div class="small text-muted"><strong>Txn ID:</strong> <code><?= $booking['transaction_id'] ?></code></div>
                        <div class="small text-muted"><strong>Payment Mode:</strong> <?= $booking['payment_method'] ?></div>
                        <div class="small text-muted"><strong>Booked At:</strong> <?= date('d M Y, h:i A', strtotime($booking['created_at'])) ?></div>
                        <div class="small text-muted"><strong>Booked By:</strong> <?= htmlspecialchars($booking['user_name']) ?> (<?= $booking['user_phone'] ?>)</div>
                    </div>
                </div>

                <div class="col-md-6 text-md-end">
                    <div class="d-inline-block text-start" style="min-width: 250px;">
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Base Ticket Fare:</span>
                            <span><?= formatINR($booking['base_fare']) ?></span>
                        </div>
                        <?php if ($booking['discount_amount'] > 0): ?>
                        <div class="d-flex justify-content-between small text-success fw-bold mb-1">
                            <span>Discount (<?= $booking['coupon_used'] ?>):</span>
                            <span>- <?= formatINR($booking['discount_amount']) ?></span>
                        </div>
                        <?php endif; ?>
                        <div class="d-flex justify-content-between small text-muted mb-1">
                            <span>Convenience Fee & GST:</span>
                            <span class="text-success fw-bold">₹0.00</span>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between fs-5 fw-bold text-dark">
                            <span>Total Paid:</span>
                            <span class="text-orange"><?= formatINR($booking['final_fare']) ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Important Instructions Footer -->
            <div class="alert alert-warning py-3 px-4 mt-4 small border-0 bg-warning-subtle text-dark">
                <strong><i class="fa-solid fa-circle-exclamation me-1"></i> Important Passenger Instructions:</strong>
                <ul class="mb-0 mt-1 ps-3">
                    <li>One of the passengers booked on this E-ticket must carry original Government Photo Identity Proof (Aadhaar Card / Voter ID / Passport / Driving License).</li>
                    <li>For cancellation and instant refund, visit your RailEase dashboard under <em>My Bookings</em>.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
function downloadTicketPDF(pnr) {
    const element = document.querySelector('.ticket-container');
    const opt = {
        margin:       [10, 10, 10, 10],
        filename:     `RailEase_Ticket_${pnr}.pdf`,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
    };

    const btn = event.currentTarget;
    const oldText = btn.innerHTML;
    btn.innerHTML = `<i class="fa-solid fa-spinner fa-spin me-1"></i> Generating PDF...`;
    btn.disabled = true;

    html2pdf().set(opt).from(element).save().then(() => {
        btn.innerHTML = oldText;
        btn.disabled = false;
    });
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
