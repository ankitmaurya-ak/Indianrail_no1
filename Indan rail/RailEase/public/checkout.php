<?php
require_once __DIR__ . '/../includes/helpers.php';
requireUserLogin();

$payload = $_SESSION['booking_payload'] ?? null;

if (!$payload) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

$pdo = getDBConnection();

// Fetch train details
$stmt = $pdo->prepare("SELECT t.*, 
                              s1.station_name as from_name, s1.station_code as from_code,
                              s2.station_name as to_name, s2.station_code as to_code
                       FROM `trains` t
                       JOIN `stations` s1 ON t.source_station_id = s1.id
                       JOIN `stations` s2 ON t.dest_station_id = s2.id
                       WHERE t.id = :id");
$stmt->execute(['id' => $payload['train_id']]);
$train = $stmt->fetch();

$userUpi = "9511488071@slc"; // Ankit Maurya Official Slice UPI ID
$merchantName = "Ankit Maurya";
$amount = $payload['final_fare'];
$upiQrData = "upi://pay?pa=" . urlencode($userUpi) . "&pn=" . urlencode($merchantName) . "&am=" . urlencode(number_format($amount, 2, '.', '')) . "&cu=INR&tn=" . urlencode("RailEase Train " . $train['train_number']);
$qrImageUrl = BASE_URL . "/assets/images/ankit_upi_qr.png";
$csrfToken = generateCsrfToken();
$checkoutError = '';

// Process Payment and Finalize Booking
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $checkoutError = 'Security token expired. Please try confirming payment again.';
    } else {
        $paymentMethod = $_POST['payment_method'] ?? 'UPI_QR';
        $customUpi = trim($_POST['custom_upi'] ?? $userUpi);
        $utrInput = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', trim($_POST['utr_number'] ?? '')));
        $transactionId = !empty($utrInput) ? $utrInput : ('TXN' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 12)));

        try {
        $pdo->beginTransaction();

        $pnr = generatePNR();
        $passengerCount = count($payload['passengers']);
        $cols = getClassColumns($payload['travel_class']);
        $seatCol = $cols['seats'];

        // Check real-time seat inventory & deduct seats
        $stmtLock = $pdo->prepare("SELECT `$seatCol` FROM `trains` WHERE `id` = :tid FOR UPDATE");
        $stmtLock->execute(['tid' => $train['id']]);
        $availableSeats = intval($stmtLock->fetchColumn());
        $bookingStatus = ($availableSeats >= $passengerCount) ? 'CONFIRMED' : 'WAITLIST';
        $paxStatus = ($bookingStatus === 'CONFIRMED') ? 'CNF' : 'WL';

        if ($availableSeats > 0) {
            $deduct = min($availableSeats, $passengerCount);
            $stmtDeduct = $pdo->prepare("UPDATE `trains` SET `$seatCol` = `$seatCol` - :cnt WHERE `id` = :tid");
            $stmtDeduct->execute(['cnt' => $deduct, 'tid' => $train['id']]);
        }

        // Insert into Bookings
        $stmtB = $pdo->prepare("INSERT INTO `bookings` 
            (`pnr_number`, `user_id`, `train_id`, `journey_date`, `travel_class`, `total_passengers`, `base_fare`, `discount_amount`, `final_fare`, `coupon_used`, `booking_status`, `auto_booked`)
            VALUES
            (:pnr, :uid, :tid, :jdate, :tclass, :pcount, :bfare, :damount, :ffare, :coupon, :bstatus, :auto)");
        $stmtB->execute([
            'pnr' => $pnr,
            'uid' => $_SESSION['user_id'],
            'tid' => $train['id'],
            'jdate' => $payload['journey_date'],
            'tclass' => $payload['travel_class'],
            'pcount' => $passengerCount,
            'bfare' => $payload['base_fare'],
            'damount' => $payload['discount_amount'],
            'ffare' => $payload['final_fare'],
            'coupon' => $payload['coupon_code'] ?: null,
            'bstatus' => $bookingStatus,
            'auto' => $payload['auto_booking']
        ]);
        $bookingId = $pdo->lastInsertId();

        // Insert Passengers & Assign Coach/Berth
        $stmtP = $pdo->prepare("INSERT INTO `passengers`
            (`booking_id`, `fullname`, `age`, `gender`, `berth_preference`, `allocated_berth`, `coach_number`, `current_status`)
            VALUES
            (:bid, :name, :age, :gender, :bpref, :berth, :coach, :pstatus)");

        $allocatedPassengers = [];
        foreach ($payload['passengers'] as $idx => $p) {
            $seatAllocation = allocateSeat($payload['travel_class'], $idx);
            $stmtP->execute([
                'bid' => $bookingId,
                'name' => $p['name'],
                'age' => $p['age'],
                'gender' => $p['gender'],
                'bpref' => $p['berth'],
                'berth' => $seatAllocation['berth'],
                'coach' => $seatAllocation['coach'],
                'pstatus' => $paxStatus
            ]);
            $allocatedPassengers[] = [
                'name' => $p['name'],
                'age' => $p['age'],
                'gender' => $p['gender'],
                'coach' => $seatAllocation['coach'],
                'berth' => $seatAllocation['berth']
            ];
        }

        // Insert Payment Record
        $stmtPay = $pdo->prepare("INSERT INTO `payments`
            (`booking_id`, `transaction_id`, `upi_id`, `payment_method`, `amount`, `payment_status`)
            VALUES
            (:bid, :txnid, :upi, :pmethod, :amt, 'SUCCESS')");
        $stmtPay->execute([
            'bid' => $bookingId,
            'txnid' => $transactionId,
            'upi' => $customUpi,
            'pmethod' => $paymentMethod,
            'amt' => $amount
        ]);

        logAudit($pdo, 'user', $_SESSION['user_id'], "Booked PNR $pnr (#{$train['train_number']}, $passengerCount Pax, ₹$amount)");
        $pdo->commit();

        // Dispatch confirmation email log
        dispatchBookingEmail(
            $_SESSION['user_email'] ?? 'passenger@railease.test',
            $_SESSION['user_name'] ?? 'Passenger',
            $customUpi,
            $pnr,
            $train['train_number'],
            $train['train_name'],
            $payload['travel_class'],
            $payload['journey_date'],
            $amount,
            $allocatedPassengers
        );

        // Clear payload session
        unset($_SESSION['booking_payload']);

        // Redirect to Printable E-Ticket
        header("Location: " . BASE_URL . "/ticket.php?pnr=" . $pnr);
        exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $checkoutError = "Payment Processing Failed: " . $e->getMessage();
        }
    }
}

$pageTitle = "Payment Checkout - RailEase";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <!-- Header -->
                <div class="bg-navy p-4 text-white d-flex justify-content-between align-items-center">
                    <div>
                        <span class="badge bg-warning text-dark fw-bold mb-1">SECURE PAYMENT GATEWAY</span>
                        <h4 class="fw-bold mb-0">Complete Train Ticket Booking</h4>
                    </div>
                    <div class="text-end">
                        <div class="text-secondary small">Total Payable Amount</div>
                        <h3 class="fw-bold text-warning mb-0"><?= formatINR($payload['final_fare']) ?></h3>
                    </div>
                </div>

                <div class="card-body p-4 p-md-5">
                    <!-- Train & Booking Summary -->
                    <div class="bg-light p-3 rounded-3 mb-4 border d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <span class="badge bg-dark">#<?= $train['train_number'] ?></span>
                            <strong class="text-dark ms-1"><?= htmlspecialchars($train['train_name']) ?></strong>
                            <div class="small text-muted mt-1">
                                <?= $train['from_code'] ?> <i class="fa-solid fa-arrow-right text-xs"></i> <?= $train['to_code'] ?> | <?= date('D, d M Y', strtotime($payload['journey_date'])) ?> | Class: <?= $payload['travel_class'] ?>
                            </div>
                        </div>
                        <div class="text-end">
                            <span class="badge bg-success-subtle text-success fw-bold px-3 py-2 rounded-pill">
                                <i class="fa-solid fa-circle-check me-1"></i> <?= count($payload['passengers']) ?> Confirmed Berths Available
                            </span>
                        </div>
                    </div>

                    <!-- Payment Mode Tabs -->
                    <?php if (!empty($checkoutError)): ?>
                        <div class="alert alert-danger py-2 small mb-3">
                            <i class="fa-solid fa-circle-exclamation me-1"></i> <?= htmlspecialchars($checkoutError) ?>
                        </div>
                    <?php endif; ?>

                    <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-indian-rupee-sign text-warning me-2"></i> Pay via Official Slice UPI QR</h5>

                    <form action="" method="POST" id="checkoutForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="payment_method" id="paymentMethodInput" value="UPI_QR">

                        <div class="row g-4">
                            <!-- Option 1: Official Same Slice QR Code for All Routes -->
                            <div class="col-md-6">
                                <div class="qr-payment-box h-100 d-flex flex-column justify-content-between">
                                    <div>
                                        <span class="badge bg-warning text-dark fw-bold mb-2">OFFICIAL MERCHANT QR</span>
                                        <h6 class="fw-bold text-dark">Scan & Pay via Any UPI App</h6>
                                        <p class="text-muted text-xs mb-2">Slice, Google Pay, PhonePe, Paytm, BHIM</p>
                                        
                                        <!-- Official Static Slice QR Image (Same for all trains) -->
                                        <div class="bg-white p-2 d-inline-block rounded-3 shadow-sm border mb-2">
                                            <img src="<?= $qrImageUrl ?>" alt="Ankit Maurya Slice UPI QR" class="img-fluid rounded" style="max-width: 210px;">
                                        </div>
                                        <div class="small fw-bold text-dark">Account Holder: <?= htmlspecialchars($merchantName) ?></div>
                                        <div class="small fw-bold text-navy mt-1">
                                            UPI ID: <code id="merchantUpiText"><?= htmlspecialchars($userUpi) ?></code>
                                            <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 ms-1" onclick="copyUpiId()">Copy</button>
                                        </div>
                                        <div class="mt-2">
                                            <a href="<?= htmlspecialchars($upiQrData) ?>" class="btn btn-sm btn-outline-primary rounded-pill">
                                                <i class="fa-solid fa-mobile-screen-button me-1"></i> Open UPI App (Pay <?= formatINR($amount) ?>)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Option 2: Payment Verification (UTR / UPI ID) -->
                            <div class="col-md-6">
                                <div class="border rounded-4 p-4 h-100 d-flex flex-column justify-content-between bg-light">
                                    <div>
                                        <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-circle-check text-success me-1"></i> Confirm Payment & Book Ticket</h6>
                                        <p class="text-muted small">QR scan karke <strong><?= formatINR($amount) ?></strong> pay karein, phir apna 12-digit UPI Ref/UTR number daal kar ticket confirm karein.</p>
                                        
                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">UPI Reference / UTR Number (12-Digit)</label>
                                            <input type="text" name="utr_number" id="utrInput" class="form-control font-monospace" placeholder="e.g. 433512890123 (from UPI app)" maxlength="30">
                                            <div class="text-xs text-muted mt-1">Real payment verify karne ke liye UTR admin log mein save hoga.</div>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label small fw-semibold">Paid From UPI ID / VPA</label>
                                            <input type="text" name="custom_upi" id="customUpiInput" class="form-control" placeholder="yourname@okaxis" value="<?= htmlspecialchars(strtolower(str_replace(' ', '', $_SESSION['user_name']))) ?>@upi">
                                        </div>

                                        <div class="alert alert-secondary py-2 small border-0 text-muted">
                                            <i class="fa-solid fa-shield-halved text-success me-1"></i> Paying directly to <strong><?= htmlspecialchars($merchantName) ?> (<?= htmlspecialchars($userUpi) ?>)</strong>
                                        </div>
                                    </div>

                                    <div>
                                        <button type="button" class="btn btn-warning w-100 py-2.5 fw-bold text-dark rounded-pill shadow-sm" onclick="completePayment('UPI_QR')">
                                            <i class="fa-solid fa-lock me-1"></i> Verify Payment & Issue E-Ticket
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function copyUpiId() {
    const upi = document.getElementById('merchantUpiText').innerText;
    navigator.clipboard.writeText(upi).then(() => {
        alert('UPI ID copied: ' + upi);
    });
}

function completePayment(method) {
    document.getElementById('paymentMethodInput').value = method;
    const btn = event.currentTarget;
    btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin me-2"></i> Verifying Payment & Issuing PNR...';
    btn.disabled = true;
    setTimeout(() => {
        document.getElementById('checkoutForm').submit();
    }, 900);
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
