<?php
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDBConnection();

$msg = '';
$error = '';
$activeTab = $_GET['tab'] ?? 'create';

// Handle Ticket Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_ticket'])) {
    $captcha = trim($_POST['captcha'] ?? '');
    $pnr = strtoupper(trim($_POST['pnr_number'] ?? ''));
    $category = $_POST['category'] ?? 'OTHER';
    $name = trim($_POST['passenger_name'] ?? '');
    $phone = trim($_POST['passenger_phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $userId = $_SESSION['user_id'] ?? null;

    if (!verifyCaptcha($captcha)) {
        $error = 'Security Captcha failed. Please try again.';
    } elseif (empty($name) || empty($phone) || empty($subject) || empty($description)) {
        $error = 'Please fill all required grievance fields.';
    } else {
        $ticketRef = 'RM-' . rand(10000, 99999);
        $stmt = $pdo->prepare("INSERT INTO `support_tickets` 
            (`ticket_ref`, `user_id`, `pnr_number`, `category`, `passenger_name`, `passenger_phone`, `subject`, `description`, `status`)
            VALUES (:ref, :uid, :pnr, :cat, :name, :phone, :sub, :desc, 'OPEN')");
        $stmt->execute([
            'ref' => $ticketRef,
            'uid' => $userId,
            'pnr' => !empty($pnr) ? $pnr : null,
            'cat' => $category,
            'name' => $name,
            'phone' => $phone,
            'sub' => $subject,
            'desc' => $description
        ]);

        $msg = "Complaint successfully registered! Your RailMadad Reference is: $ticketRef";
        $activeTab = 'track';
        $_GET['ref'] = $ticketRef;
    }
}

// Handle Ticket Tracking lookup
$searchedTicket = null;
$searchRef = trim($_GET['ref'] ?? '');
if (!empty($searchRef)) {
    $stmtT = $pdo->prepare("SELECT * FROM `support_tickets` WHERE `ticket_ref` = :ref LIMIT 1");
    $stmtT->execute(['ref' => $searchRef]);
    $searchedTicket = $stmtT->fetch();
}

$captchaQuestion = generateCaptcha();
$pageTitle = "RailMadad - 24x7 Customer Support & Grievance Redressal";
require_once __DIR__ . '/../includes/header.php';
?>

<!-- RailMadad Hero Header -->
<div class="bg-navy py-5 text-white">
    <div class="container text-center">
        <div class="bg-warning text-dark d-inline-block px-3 py-1 rounded-pill fw-bold text-xs mb-2">
            <i class="fa-solid fa-headset me-1"></i> OFFICIAL RAILWAY PASSENGER HELPLINE
        </div>
        <h2 class="fw-extrabold mb-1">RailMadad – 24x7 Customer Support</h2>
        <p class="text-light opacity-90 small max-w-xl mx-auto">
            Direct real-time redressal for medical assistance, coach cleanliness, refund status, security and catering.
        </p>
        <div class="d-flex justify-content-center gap-3 mt-3 flex-wrap">
            <span class="badge bg-danger fs-6 px-3 py-2"><i class="fa-solid fa-phone-volume me-1"></i> Emergency: 139</span>
            <span class="badge bg-secondary fs-6 px-3 py-2"><i class="fa-solid fa-shield-cat me-1"></i> Security: 182</span>
            <span class="badge bg-success fs-6 px-3 py-2"><i class="fa-solid fa-truck-medical me-1"></i> Medical Alert Active</span>
        </div>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <?php if ($msg): ?>
                <div class="alert alert-success py-3 px-4 rounded-3 d-flex align-items-center gap-2 mb-4 shadow-sm">
                    <i class="fa-solid fa-circle-check fa-lg"></i>
                    <div>
                        <strong>Success!</strong> <?= htmlspecialchars($msg) ?>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2.5 px-3 rounded-3 d-flex align-items-center gap-2 mb-4">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>

            <!-- Navigation Tabs -->
            <ul class="nav nav-pills nav-fill bg-white p-2 rounded-4 shadow-sm mb-4">
                <li class="nav-item">
                    <a class="nav-link fw-bold py-2.5 rounded-3 <?= ($activeTab !== 'track') ? 'active bg-warning text-dark' : 'text-muted' ?>" href="?tab=create">
                        <i class="fa-solid fa-pen-to-square me-1"></i> Register New Complaint
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link fw-bold py-2.5 rounded-3 <?= ($activeTab === 'track') ? 'active bg-warning text-dark' : 'text-muted' ?>" href="?tab=track">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Track Grievance Status
                    </a>
                </li>
            </ul>

            <?php if ($activeTab !== 'track'): ?>
                <!-- Form: Register Grievance -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div class="card-header bg-white py-3 border-bottom">
                        <h5 class="fw-bold mb-0 text-dark"><i class="fa-solid fa-paper-plane text-orange me-2"></i> Submit Passenger Assistance Request</h5>
                    </div>
                    <div class="card-body p-4 p-md-5">
                        <form action="" method="POST">
                            <input type="hidden" name="submit_ticket" value="1">

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Complaint Category</label>
                                    <select name="category" class="form-select" required>
                                        <option value="MEDICAL_EMERGENCY">🚨 Medical Emergency / Assistance</option>
                                        <option value="COACH_CLEANLINESS">🧹 Coach Cleanliness & Housekeeping</option>
                                        <option value="TICKET_REFUND">💳 Ticket Refund & Cancellation</option>
                                        <option value="TRAIN_DELAY">⏱️ Train Delay & Running Status</option>
                                        <option value="FOOD_CATERING">🍱 Food & Catering Quality</option>
                                        <option value="SECURITY">🛡️ Security & Passenger Safety</option>
                                        <option value="OTHER">ℹ️ Other Assistance</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">PNR Number (Optional if traveling)</label>
                                    <input type="text" name="pnr_number" class="form-control font-monospace text-uppercase" placeholder="e.g. 2458910482" maxlength="10">
                                </div>
                            </div>

                            <div class="row g-3 mb-3">
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Passenger Full Name</label>
                                    <input type="text" name="passenger_name" class="form-control" placeholder="e.g. Ankit Sharma" required value="<?= htmlspecialchars($_SESSION['user_name'] ?? '') ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Contact Mobile Number</label>
                                    <input type="tel" name="passenger_phone" class="form-control" placeholder="10-digit mobile" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Subject / Incident Summary</label>
                                <input type="text" name="subject" class="form-control" placeholder="e.g. Requesting clean bedroll in Coach B2 Berth 15" required>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-semibold">Detailed Description</label>
                                <textarea name="description" rows="4" class="form-control" placeholder="Describe the issue in detail with coach number, berth number, and station..." required></textarea>
                            </div>

                            <!-- Captcha -->
                            <div class="mb-4">
                                <label class="form-label small fw-semibold">Security Verification</label>
                                <div class="d-flex align-items-center gap-3">
                                    <span class="badge bg-dark fs-6 px-3 py-2 text-warning rounded-3">
                                        <?= $captchaQuestion ?>
                                    </span>
                                    <input type="number" name="captcha" class="form-control" style="max-width: 140px;" placeholder="Answer" required autocomplete="off">
                                </div>
                            </div>

                            <button type="submit" class="btn btn-warning w-100 py-2.5 fw-bold text-dark rounded-3 shadow">
                                <i class="fa-solid fa-headset me-1"></i> Submit Request to Railway Control Room
                            </button>
                        </form>
                    </div>
                </div>

            <?php else: ?>
                <!-- Track Existing Complaint -->
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4">
                    <div class="card-body p-4">
                        <form action="" method="GET">
                            <input type="hidden" name="tab" value="track">
                            <label class="form-label small fw-bold text-muted">Enter Complaint Reference (e.g. RM-89210)</label>
                            <div class="input-group input-group-lg">
                                <input type="text" name="ref" class="form-control font-monospace text-uppercase fw-bold" placeholder="RM-XXXXX" required value="<?= htmlspecialchars($searchRef) ?>">
                                <button type="submit" class="btn btn-warning fw-bold px-4">
                                    <i class="fa-solid fa-magnifying-glass me-1"></i> Track Ticket
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <?php if (!empty($searchRef)): ?>
                    <?php if ($searchedTicket): ?>
                        <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white">
                            <div class="p-4 bg-light border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <span class="badge bg-secondary">TICKET REFERENCE</span>
                                    <h4 class="fw-bold font-monospace text-navy mb-0"><?= htmlspecialchars($searchedTicket['ticket_ref']) ?></h4>
                                </div>
                                <div>
                                    <?php 
                                    $st = $searchedTicket['status'];
                                    $badgeColor = ($st === 'RESOLVED') ? 'bg-success' : (($st === 'IN_PROGRESS') ? 'bg-warning text-dark' : 'bg-primary');
                                    ?>
                                    <span class="badge <?= $badgeColor ?> fs-6 px-3 py-2 rounded-pill">
                                        STATUS: <?= $st ?>
                                    </span>
                                </div>
                            </div>

                            <div class="card-body p-4">
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <div class="text-muted small">Category</div>
                                        <div class="fw-bold text-dark"><?= str_replace('_', ' ', $searchedTicket['category']) ?></div>
                                    </div>
                                    <div class="col-md-6 text-md-end">
                                        <div class="text-muted small">Registered Date & Time</div>
                                        <div class="fw-semibold text-dark"><?= date('d M Y, h:i A', strtotime($searchedTicket['created_at'])) ?></div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="text-muted small">Passenger Details</div>
                                    <div class="fw-semibold"><?= htmlspecialchars($searchedTicket['passenger_name']) ?> (<?= htmlspecialchars($searchedTicket['passenger_phone']) ?>)</div>
                                    <?php if ($searchedTicket['pnr_number']): ?>
                                        <div class="text-xs text-muted">PNR: <code><?= htmlspecialchars($searchedTicket['pnr_number']) ?></code></div>
                                    <?php endif; ?>
                                </div>

                                <div class="bg-light p-3 rounded-3 border mb-3">
                                    <strong class="text-dark d-block mb-1">Subject: <?= htmlspecialchars($searchedTicket['subject']) ?></strong>
                                    <p class="text-muted small mb-0"><?= nl2br(htmlspecialchars($searchedTicket['description'])) ?></p>
                                </div>

                                <!-- Official Railway Control Reply -->
                                <div class="border rounded-3 p-3 bg-warning-subtle">
                                    <div class="fw-bold text-dark mb-1"><i class="fa-solid fa-user-shield text-warning me-1"></i> Railway Controller Resolution / Action Taken:</div>
                                    <?php if (!empty($searchedTicket['admin_reply'])): ?>
                                        <p class="text-dark small mb-0"><?= nl2br(htmlspecialchars($searchedTicket['admin_reply'])) ?></p>
                                        <div class="text-xs text-muted mt-2">Updated: <?= date('d M Y, h:i A', strtotime($searchedTicket['updated_at'])) ?></div>
                                    <?php else: ?>
                                        <p class="text-muted small mb-0">Your request has been routed to the concerned Division Controller / Station Master. Status will update shortly.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-danger p-4 rounded-4 shadow-sm text-center">
                            <i class="fa-solid fa-circle-xmark fa-2x mb-2 text-danger"></i>
                            <h5 class="fw-bold">No Grievance Ticket Found for "<?= htmlspecialchars($searchRef) ?>"</h5>
                            <p class="small mb-0">Please check your complaint reference code or register a new request above.</p>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
