<?php
require_once __DIR__ . '/../includes/helpers.php';
requireUserLogin();

$pdo = getDBConnection();

$trainId = intval($_GET['train_id'] ?? 0);
$travelClass = $_GET['class'] ?? 'SL';
$journeyDate = $_GET['date'] ?? date('Y-m-d');

// Fetch train details
$stmt = $pdo->prepare("SELECT t.*, 
                              s1.station_name as from_name, s1.station_code as from_code,
                              s2.station_name as to_name, s2.station_code as to_code
                       FROM `trains` t
                       JOIN `stations` s1 ON t.source_station_id = s1.id
                       JOIN `stations` s2 ON t.dest_station_id = s2.id
                       WHERE t.id = :id AND t.status != 'cancelled' LIMIT 1");
$stmt->execute(['id' => $trainId]);
$train = $stmt->fetch();

if (!$train) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

// Calculate base ticket fare
$cols = getClassColumns($travelClass);
$fareColumn = $cols['fare'];
$baseFare = floatval($train[$fareColumn] ?? 0);
if ($baseFare <= 0) {
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

$error = '';

// Handle passenger form submission BEFORE generating a new captcha
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $captcha = trim($_POST['captcha'] ?? '');
    $names = $_POST['passenger_name'] ?? [];
    $ages = $_POST['passenger_age'] ?? [];
    $genders = $_POST['passenger_gender'] ?? [];
    $berths = $_POST['passenger_berth'] ?? [];
    $couponCode = strtoupper(trim($_POST['coupon_code'] ?? ''));
    $autoBooking = isset($_POST['auto_booking']) ? 1 : 0;

    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Security token expired. Please submit the form again.';
    } elseif (!verifyCaptcha($captcha)) {
        $error = 'Captcha verification failed. Please enter the correct math answer shown below.';
    } else {
        $passengers = [];
        for ($i = 0; $i < count($names); $i++) {
            $pName = trim($names[$i] ?? '');
            $pAge = intval($ages[$i] ?? 0);
            if (!empty($pName) && $pAge > 0 && $pAge <= 120) {
                $passengers[] = [
                    'name' => $pName,
                    'age' => $pAge,
                    'gender' => $genders[$i] ?? 'M',
                    'berth' => $berths[$i] ?? 'NO_PREF'
                ];
            }
        }

        if (empty($passengers)) {
            $error = 'Please enter valid Name and Age for at least one passenger.';
        } else {
            // Apply discount coupon if entered
            $discountAmount = 0.00;
            $totalBaseFare = $baseFare * count($passengers);

            if (!empty($couponCode)) {
                $stmtC = $pdo->prepare("SELECT * FROM `coupons` WHERE `code` = :code AND `status` = 'active' AND `valid_until` >= CURDATE() LIMIT 1");
                $stmtC->execute(['code' => $couponCode]);
                $coupon = $stmtC->fetch();

                if ($coupon) {
                    $discountAmount = ($totalBaseFare * $coupon['discount_percent']) / 100;
                    if ($discountAmount > $coupon['max_discount']) {
                        $discountAmount = $coupon['max_discount'];
                    }
                }
            }

            $finalFare = max(0, $totalBaseFare - $discountAmount);

            // Store in temporary session for checkout & payment
            $_SESSION['booking_payload'] = [
                'train_id' => $train['id'],
                'travel_class' => $travelClass,
                'journey_date' => $journeyDate,
                'passengers' => $passengers,
                'base_fare' => $totalBaseFare,
                'discount_amount' => $discountAmount,
                'final_fare' => $finalFare,
                'coupon_code' => $couponCode,
                'auto_booking' => $autoBooking
            ];

            header("Location: " . BASE_URL . "/checkout.php");
            exit();
        }
    }
}

$captchaQuestion = generateCaptcha();
$csrfToken = generateCsrfToken();
$pageTitle = "Passenger Details - RailEase";
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container py-4">
    <!-- Breadcrumb -->
    <div class="d-flex align-items-center gap-2 text-muted small mb-3">
        <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none text-muted">Home</a>
        <span>/</span>
        <span class="text-dark fw-semibold">Passenger Details & Reservation</span>
    </div>

    <!-- Train Journey Summary Ribbon -->
    <div class="card border-0 bg-navy text-white rounded-4 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-warning text-dark fw-bold">#<?= htmlspecialchars($train['train_number']) ?></span>
                        <h4 class="fw-bold mb-0 text-white"><?= htmlspecialchars($train['train_name']) ?></h4>
                    </div>
                    <div class="text-secondary small mt-1">
                        Class: <span class="badge bg-light text-dark fw-bold"><?= $travelClass ?></span> |
                        Journey Date: <span class="text-warning fw-semibold"><?= date('D, d M Y', strtotime($journeyDate)) ?></span>
                    </div>
                </div>

                <div class="col-md-6 text-md-end">
                    <div class="text-secondary small">Route Journey</div>
                    <div class="fs-5 fw-bold text-white">
                        <?= htmlspecialchars($train['from_name']) ?> (<?= $train['from_code'] ?>) 
                        <i class="fa-solid fa-arrow-right text-warning mx-2"></i> 
                        <?= htmlspecialchars($train['to_name']) ?> (<?= $train['to_code'] ?>)
                    </div>
                    <div class="text-warning fw-bold fs-5 mt-1">Base Fare: <?= formatINR($baseFare) ?> / passenger</div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 small d-flex align-items-center gap-2">
            <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form action="" method="POST" id="bookingForm">
        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
        <div class="row g-4">
            <!-- Left: Passengers Input -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm rounded-4 mb-4">
                    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-users text-primary me-2"></i> Passenger Details</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="addPassengerRow()">
                            <i class="fa-solid fa-plus me-1"></i> Add Passenger
                        </button>
                    </div>

                    <div class="card-body p-4" id="passengersContainer">
                        <!-- Passenger 1 (Default) -->
                        <div class="passenger-row border rounded-3 p-3 mb-3 bg-light position-relative">
                            <span class="badge bg-secondary mb-2">Passenger 1</span>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold">Full Name (as per Govt ID)</label>
                                    <input type="text" name="passenger_name[]" class="form-control" placeholder="e.g. Ramesh Kumar" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Age</label>
                                    <input type="number" name="passenger_age[]" class="form-control" placeholder="Age" min="1" max="110" required>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold">Gender</label>
                                    <select name="passenger_gender[]" class="form-select" required>
                                        <option value="M">Male</option>
                                        <option value="F">Female</option>
                                        <option value="O">Other</option>
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold">Berth Preference</label>
                                    <select name="passenger_berth[]" class="form-select">
                                        <option value="NO_PREF">No Preference</option>
                                        <option value="LOWER">Lower Berth</option>
                                        <option value="MIDDLE">Middle Berth</option>
                                        <option value="UPPER">Upper Berth</option>
                                        <option value="SIDE_LOWER">Side Lower</option>
                                        <option value="SIDE_UPPER">Side Upper</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Auto-Booking & Special Preferences -->
                <div class="card border-0 shadow-sm rounded-4 p-4 mb-4">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-sliders text-warning me-2"></i> Auto-Confirm Preferences</h6>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="auto_booking" id="autoBookingSwitch" checked value="1">
                        <label class="form-check-label fw-semibold" for="autoBookingSwitch">
                            Book only if confirmed berths are allocated (Auto-Booking / Tatkal mode)
                        </label>
                        <div class="text-muted small">System will automatically prioritize confirmed CNF coach allocation.</div>
                    </div>
                </div>

                <!-- Captcha Verification Card -->
                <div class="card border-0 shadow-sm rounded-4 p-4">
                    <h6 class="fw-bold text-dark mb-2"><i class="fa-solid fa-robot text-danger me-2"></i> Bot Protection & Captcha</h6>
                    <p class="text-muted small mb-3">Solve the security equation to proceed with ticket checkout</p>
                    <div class="d-flex align-items-center gap-3">
                        <span class="badge bg-dark fs-5 px-3 py-2 text-warning rounded-3 user-select-none">
                            <?= $captchaQuestion ?>
                        </span>
                        <input type="number" name="captcha" class="form-control" style="max-width: 150px;" placeholder="Answer" required autocomplete="off">
                    </div>
                </div>
            </div>

            <!-- Right: Discount & Fare Summary -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 sticky-top" style="top: 90px;">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-tags text-success me-2"></i> Offers & Discount</h5>
                    </div>

                    <div class="card-body p-4">
                        <label class="form-label small fw-semibold">Have a Railway Coupon?</label>
                        <div class="input-group mb-2">
                            <input type="text" name="coupon_code" id="couponInput" class="form-control text-uppercase" placeholder="e.g. RAIL10">
                            <button type="button" class="btn btn-outline-dark" onclick="applyDemoCoupon()">Apply</button>
                        </div>
                        <div class="small text-muted mb-3">
                            Try demo coupons: <span class="badge bg-light text-dark border pointer" onclick="setCoupon('RAIL10')">RAIL10 (10% OFF)</span>
                            <span class="badge bg-light text-dark border pointer" onclick="setCoupon('FESTIVE20')">FESTIVE20</span>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between mb-2 small text-muted">
                            <span>Ticket Base Fare (per pass.)</span>
                            <span><?= formatINR($baseFare) ?></span>
                        </div>
                        <div class="d-flex justify-content-between mb-2 small text-muted">
                            <span>Convenience Fee & GST</span>
                            <span class="text-success fw-bold">FREE (₹0.00)</span>
                        </div>

                        <div class="alert alert-warning py-2 small border-0 mt-3 mb-4">
                            <i class="fa-solid fa-qrcode text-dark me-1"></i> Real dynamic UPI & Instant QR code generated at checkout.
                        </div>

                        <button type="submit" class="btn btn-warning w-100 py-3 fw-bold text-dark rounded-3 shadow">
                            Proceed to Payment <i class="fa-solid fa-arrow-right ms-1"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
let passengerCount = 1;

function addPassengerRow() {
    if (passengerCount >= 6) {
        alert("Maximum 6 passengers allowed per booking as per Indian Railway rules.");
        return;
    }
    passengerCount++;
    const container = document.getElementById('passengersContainer');
    const div = document.createElement('div');
    div.className = 'passenger-row border rounded-3 p-3 mb-3 bg-light position-relative';
    div.innerHTML = `
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-secondary">Passenger ${passengerCount}</span>
            <button type="button" class="btn btn-sm btn-link text-danger p-0" onclick="this.closest('.passenger-row').remove(); passengerCount--;">Remove</button>
        </div>
        <div class="row g-3">
            <div class="col-md-5">
                <label class="form-label small fw-semibold">Full Name (as per Govt ID)</label>
                <input type="text" name="passenger_name[]" class="form-control" placeholder="Passenger Full Name" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Age</label>
                <input type="number" name="passenger_age[]" class="form-control" placeholder="Age" min="1" max="110" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Gender</label>
                <select name="passenger_gender[]" class="form-select" required>
                    <option value="M">Male</option>
                    <option value="F">Female</option>
                    <option value="O">Other</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Berth Preference</label>
                <select name="passenger_berth[]" class="form-select">
                    <option value="NO_PREF">No Preference</option>
                    <option value="LOWER">Lower Berth</option>
                    <option value="MIDDLE">Middle Berth</option>
                    <option value="UPPER">Upper Berth</option>
                    <option value="SIDE_LOWER">Side Lower</option>
                    <option value="SIDE_UPPER">Side Upper</option>
                </select>
            </div>
        </div>
    `;
    container.appendChild(div);
}

function setCoupon(code) {
    document.getElementById('couponInput').value = code;
}

function applyDemoCoupon() {
    alert("Coupon will be automatically computed and subtracted on the checkout screen!");
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
