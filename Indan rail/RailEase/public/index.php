<?php
require_once __DIR__ . '/../includes/helpers.php';

$pdo = getDBConnection();

// Handle explicit reset (clears saved search cookie cleanly)
if (isset($_GET['reset'])) {
    clearAppCookie('railease_last_search');
    header("Location: " . BASE_URL . "/index.php");
    exit();
}

// Handle 1-Click Special Express creation for ANY two stations in India
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['book_special_route'])) {
    $fromId = intval($_POST['from_id'] ?? 0);
    $toId = intval($_POST['to_id'] ?? 0);
    $spClass = $_POST['special_class'] ?? '3A';
    $spDate = $_POST['special_date'] ?? date('Y-m-d');

    if ($fromId > 0 && $toId > 0 && $fromId !== $toId) {
        // Reuse if a special train for this exact route already exists
        $stmtChk = $pdo->prepare("SELECT id FROM `trains` WHERE `source_station_id` = :f AND `dest_station_id` = :t AND `status` != 'cancelled' LIMIT 1");
        $stmtChk->execute(['f' => $fromId, 't' => $toId]);
        $existingId = $stmtChk->fetchColumn();

        if ($existingId) {
            header("Location: " . BASE_URL . "/book.php?train_id=" . $existingId . "&class=" . urlencode($spClass) . "&date=" . urlencode($spDate));
            exit();
        }

        $stmtStns = $pdo->prepare("SELECT id, city, station_code FROM `stations` WHERE `id` IN (:f, :t)");
        $stmtStns->execute(['f' => $fromId, 't' => $toId]);
        $stnRows = $stmtStns->fetchAll();
        $stnMap = [];
        foreach ($stnRows as $sr) {
            $stnMap[$sr['id']] = $sr;
        }

        if (isset($stnMap[$fromId]) && isset($stnMap[$toId])) {
            $tnum = (string)rand(20100, 29999);
            $tname = $stnMap[$fromId]['city'] . ' - ' . $stnMap[$toId]['city'] . ' Superfast Special';
            $stmtIns = $pdo->prepare("INSERT INTO `trains`
                (`train_number`, `train_name`, `category`, `source_station_id`, `dest_station_id`, `departure_time`, `arrival_time`, `total_seats_sleeper`, `total_seats_3ac`, `total_seats_2ac`, `total_seats_1ac`, `fare_sleeper`, `fare_3ac`, `fare_2ac`, `fare_1ac`)
                VALUES (:tnum, :tname, 'Superfast', :f, :t, '18:30:00', '08:45:00', 220, 120, 60, 24, 480.00, 1290.00, 1850.00, 2950.00)");
            $stmtIns->execute(['tnum' => $tnum, 'tname' => $tname, 'f' => $fromId, 't' => $toId]);
            $newTrainId = $pdo->lastInsertId();

            // Add route stops for live tracking
            $stmtRt = $pdo->prepare("INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`) VALUES
                (:tid1, :f, 1, NULL, '18:30:00', 1, 0, '2'),
                (:tid2, :t, 2, '08:45:00', NULL, 2, 740, '4')");
            $stmtRt->execute(['tid1' => $newTrainId, 'f' => $fromId, 'tid2' => $newTrainId, 't' => $toId]);

            header("Location: " . BASE_URL . "/book.php?train_id=" . $newTrainId . "&class=" . urlencode($spClass) . "&date=" . urlencode($spDate));
            exit();
        }
    }
}

// Fetch ALL Indian stations for search dropdowns
$stmt = $pdo->query("SELECT * FROM `stations` ORDER BY `city` ASC");
$stations = $stmt->fetchAll();
$stationsById = [];
foreach ($stations as $stn) {
    $stationsById[$stn['id']] = $stn;
}

// Handle search filters & save last search preference in PHP Cookie
$fromStation = $_GET['from'] ?? '';
$toStation = $_GET['to'] ?? '';
$journeyDate = $_GET['date'] ?? date('Y-m-d');
$travelClass = $_GET['class'] ?? 'ALL';
$categoryFilter = $_GET['category'] ?? 'ALL';
$keyword = trim($_GET['q'] ?? '');

$hasQuery = isset($_GET['from']) || isset($_GET['to']) || isset($_GET['q']) || isset($_GET['category']) || isset($_GET['class']);

if ($hasQuery) {
    if (!empty($fromStation) || !empty($toStation) || !empty($keyword)) {
        setcookie('railease_last_search', json_encode([
            'from' => $fromStation,
            'to' => $toStation,
            'date' => $journeyDate,
            'class' => $travelClass,
            'category' => $categoryFilter
        ]), time() + (30 * 86400), '/');
    }
} elseif (!empty($_COOKIE['railease_last_search'])) {
    $lastSearch = json_decode($_COOKIE['railease_last_search'], true);
    if (is_array($lastSearch)) {
        $fromStation = $lastSearch['from'] ?? '';
        $toStation = $lastSearch['to'] ?? '';
        $travelClass = $lastSearch['class'] ?? 'ALL';
    }
}

$searched = !empty($fromStation) || !empty($toStation) || !empty($keyword) || ($categoryFilter !== 'ALL') || ($travelClass !== 'ALL');

// Search BOTH direct trains AND trains passing through From -> To via train_routes
$sql = "SELECT DISTINCT t.*,
               s1.station_name as from_name, s1.station_code as from_code, s1.city as from_city,
               s2.station_name as to_name, s2.station_code as to_code, s2.city as to_city
        FROM `trains` t
        JOIN `stations` s1 ON t.source_station_id = s1.id
        JOIN `stations` s2 ON t.dest_station_id = s2.id
        WHERE t.status != 'cancelled'";
$params = [];

if (!empty($fromStation) && !empty($toStation)) {
    $sql .= " AND (
        (t.source_station_id = :from_id1 AND t.dest_station_id = :to_id1)
        OR EXISTS (
            SELECT 1 FROM `train_routes` r1
            JOIN `train_routes` r2 ON r1.train_id = r2.train_id
            WHERE r1.train_id = t.id AND r1.station_id = :from_id2 AND r2.station_id = :to_id2 AND r1.stop_order < r2.stop_order
        )
    )";
    $params['from_id1'] = intval($fromStation);
    $params['to_id1'] = intval($toStation);
    $params['from_id2'] = intval($fromStation);
    $params['to_id2'] = intval($toStation);
} elseif (!empty($fromStation)) {
    $sql .= " AND (t.source_station_id = :from_id1 OR EXISTS (SELECT 1 FROM `train_routes` r WHERE r.train_id = t.id AND r.station_id = :from_id2))";
    $params['from_id1'] = intval($fromStation);
    $params['from_id2'] = intval($fromStation);
} elseif (!empty($toStation)) {
    $sql .= " AND (t.dest_station_id = :to_id1 OR EXISTS (SELECT 1 FROM `train_routes` r WHERE r.train_id = t.id AND r.station_id = :to_id2))";
    $params['to_id1'] = intval($toStation);
    $params['to_id2'] = intval($toStation);
}

if ($categoryFilter !== 'ALL') {
    $sql .= " AND t.category = :cat";
    $params['cat'] = $categoryFilter;
}
if (!empty($keyword)) {
    $sql .= " AND (t.train_number LIKE :q1 OR t.train_name LIKE :q2 OR t.category LIKE :q3 OR s1.station_name LIKE :q4 OR s2.station_name LIKE :q5 OR s1.city LIKE :q6 OR s2.city LIKE :q7)";
    $like = '%' . $keyword . '%';
    $params['q1'] = $like;
    $params['q2'] = $like;
    $params['q3'] = $like;
    $params['q4'] = $like;
    $params['q5'] = $like;
    $params['q6'] = $like;
    $params['q7'] = $like;
}
if ($travelClass !== 'ALL') {
    $cols = getClassColumns($travelClass);
    $sql .= " AND t.`{$cols['fare']}` > 0";
}

$sql .= " ORDER BY t.train_number ASC LIMIT 30";
$stmtT = $pdo->prepare($sql);
$stmtT->execute($params);
$trains = $stmtT->fetchAll();

// Fetch intermediate stops for displayed trains so user sees "kahan hoke ja rahi hai"
$trainRoutesMap = [];
if (!empty($trains)) {
    $trainIds = array_column($trains, 'id');
    $placeholders = implode(',', array_fill(0, count($trainIds), '?'));
    $stmtRoutes = $pdo->prepare("SELECT tr.train_id, s.station_code, s.city, tr.stop_order
                                 FROM `train_routes` tr
                                 JOIN `stations` s ON tr.station_id = s.id
                                 WHERE tr.train_id IN ($placeholders)
                                 ORDER BY tr.train_id ASC, tr.stop_order ASC");
    $stmtRoutes->execute($trainIds);
    foreach ($stmtRoutes->fetchAll() as $rt) {
        $trainRoutesMap[$rt['train_id']][] = $rt['city'] . ' (' . $rt['station_code'] . ')';
    }
}

$pageTitle = "RailEase - Book Train Tickets Across All India & Live Running Status";
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Hero Banner & Search Bar Section -->
<div class="hero-section">
    <div class="container text-center pb-5">
        <span class="badge bg-warning text-dark px-3 py-1.5 rounded-pill fw-bold mb-3 shadow-sm">
            <i class="fa-solid fa-bolt me-1"></i> ALL INDIA <?= count($stations) ?>+ STATIONS • LIVE ROUTE TRACKING
        </span>
        <h1 class="display-4 fw-extrabold text-white mb-2">Book Train Tickets Smarter &amp; Faster</h1>
        <p class="lead text-light opacity-90 max-w-2xl mx-auto">
            Pan-India Express Routes, Live "Via" Station Tracking, Official Slice UPI QR Payment &amp; Instant PNR Generation.
        </p>
    </div>
</div>

<div class="container">
    <!-- Advanced Train Search Card -->
    <div class="search-box-card">
        <form action="" method="GET" class="row g-3 align-items-end">
            <input type="hidden" name="category" value="<?= htmlspecialchars($categoryFilter) ?>">
            <div class="col-lg-2 col-md-6">
                <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-magnifying-glass text-primary me-1"></i> KEYWORD</label>
                <input type="text" name="q" class="form-control py-2.5 rounded-3 fw-semibold" placeholder="Train # / City" value="<?= htmlspecialchars($keyword) ?>">
            </div>

            <div class="col-lg-5 col-md-12">
                <div class="row g-2 align-items-end">
                    <div class="col-5">
                        <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-location-dot text-danger me-1"></i> FROM (ALL INDIA)</label>
                        <select name="from" id="fromStationSelect" class="form-select py-2.5 rounded-3 fw-semibold">
                            <option value="">All Stations (<?= count($stations) ?>)</option>
                            <?php foreach ($stations as $stn): ?>
                                <option value="<?= $stn['id'] ?>" <?= ($fromStation == $stn['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($stn['city']) ?> (<?= $stn['station_code'] ?>) - <?= htmlspecialchars($stn['state']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-2 text-center">
                        <button type="button" class="btn btn-light border rounded-circle shadow-sm" onclick="swapStations()" title="Swap From & To">
                            <i class="fa-solid fa-right-left text-orange"></i>
                        </button>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-flag-checkered text-success me-1"></i> TO (ALL INDIA)</label>
                        <select name="to" id="toStationSelect" class="form-select py-2.5 rounded-3 fw-semibold">
                            <option value="">All Stations (<?= count($stations) ?>)</option>
                            <?php foreach ($stations as $stn): ?>
                                <option value="<?= $stn['id'] ?>" <?= ($toStation == $stn['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($stn['city']) ?> (<?= $stn['station_code'] ?>) - <?= htmlspecialchars($stn['state']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <label class="form-label small fw-bold text-muted"><i class="fa-regular fa-calendar-days text-primary me-1"></i> JOURNEY DATE</label>
                <input type="date" name="date" class="form-control py-2.5 rounded-3 fw-semibold" value="<?= htmlspecialchars($journeyDate) ?>" min="<?= date('Y-m-d') ?>" required>
            </div>

            <div class="col-lg-2 col-md-6">
                <label class="form-label small fw-bold text-muted"><i class="fa-solid fa-couch text-warning me-1"></i> CLASS</label>
                <select name="class" class="form-select py-2.5 rounded-3 fw-semibold">
                    <option value="ALL" <?= ($travelClass === 'ALL') ? 'selected' : '' ?>>All Classes</option>
                    <option value="SL" <?= ($travelClass === 'SL') ? 'selected' : '' ?>>Sleeper (SL)</option>
                    <option value="3A" <?= ($travelClass === '3A') ? 'selected' : '' ?>>AC 3 Tier (3A)</option>
                    <option value="2A" <?= ($travelClass === '2A') ? 'selected' : '' ?>>AC 2 Tier (2A)</option>
                    <option value="1A" <?= ($travelClass === '1A') ? 'selected' : '' ?>>AC 1st Class (1A)</option>
                </select>
            </div>

            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2 pt-2 border-top mt-3">
                <!-- Category Filter Pills -->
                <div class="d-flex flex-wrap gap-2 align-items-center">
                    <span class="small fw-bold text-muted me-1">Train Category:</span>
                    <?php foreach (['ALL', 'Rajdhani', 'Vande Bharat', 'Tejas', 'Superfast', 'Express'] as $cat): ?>
                        <a href="?category=<?= urlencode($cat) ?>&from=<?= urlencode($fromStation) ?>&to=<?= urlencode($toStation) ?>&date=<?= urlencode($journeyDate) ?>&class=<?= urlencode($travelClass) ?>&q=<?= urlencode($keyword) ?>"
                           class="btn btn-sm rounded-pill <?= ($categoryFilter === $cat) ? 'btn-dark fw-bold' : 'btn-outline-secondary' ?>">
                            <?= htmlspecialchars($cat) ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div class="d-flex gap-2">
                    <?php if ($searched): ?>
                        <a href="<?= BASE_URL ?>/index.php?reset=1" class="btn btn-outline-secondary px-3 rounded-3">
                            <i class="fa-solid fa-rotate-left me-1"></i> Reset
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-warning px-4 py-2 fw-bold rounded-3 shadow">
                        <i class="fa-solid fa-magnifying-glass me-1"></i> Find Trains
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Live Available Trains Listing -->
    <div class="my-5">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
            <div>
                <h3 class="fw-bold mb-1">
                    <?= $searched ? 'Available Trains &amp; Live Routes' : 'Featured Indian Railway Express Trains' ?>
                </h3>
                <p class="text-muted small mb-0">Har train ka full route ("kahan hoke ja rahi hai") aur live seat availability</p>
            </div>
            <span class="badge bg-navy px-3 py-2 text-warning fs-6 rounded-pill">
                <i class="fa-solid fa-train me-1"></i> <?= count($trains) ?> Trains Found
            </span>
        </div>

        <?php if (empty($trains)): ?>
            <?php if (!empty($fromStation) && !empty($toStation) && $fromStation != $toStation && isset($stationsById[$fromStation], $stationsById[$toStation])): ?>
                <!-- Instant Special Express Booking Card for ANY two Indian stations -->
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-8">
                            <span class="badge bg-warning text-dark fw-bold mb-2">ON-DEMAND SPECIAL EXPRESS AVAILABLE</span>
                            <h4 class="fw-bold text-dark mb-1">
                                <?= htmlspecialchars($stationsById[$fromStation]['city']) ?> (<?= $stationsById[$fromStation]['station_code'] ?>)
                                <i class="fa-solid fa-arrow-right text-orange mx-2"></i>
                                <?= htmlspecialchars($stationsById[$toStation]['city']) ?> (<?= $stationsById[$toStation]['station_code'] ?>)
                            </h4>
                            <p class="text-muted small mb-2">
                                Is route par RailEase Special Superfast Express available hai! Neeche class choose karke turant Slice UPI QR se ticket book karein.
                            </p>
                            <div class="small text-success fw-semibold">
                                <i class="fa-solid fa-circle-check me-1"></i> Confirmed Berths Available • Departs 18:30 → Arrives 08:45
                            </div>
                        </div>
                        <div class="col-lg-4 text-lg-end">
                            <form action="" method="POST" class="d-flex flex-column gap-2">
                                <input type="hidden" name="book_special_route" value="1">
                                <input type="hidden" name="from_id" value="<?= intval($fromStation) ?>">
                                <input type="hidden" name="to_id" value="<?= intval($toStation) ?>">
                                <input type="hidden" name="special_date" value="<?= htmlspecialchars($journeyDate) ?>">
                                <select name="special_class" class="form-select fw-semibold">
                                    <option value="SL">Sleeper (SL) - ₹480</option>
                                    <option value="3A" selected>AC 3 Tier (3A) - ₹1290</option>
                                    <option value="2A">AC 2 Tier (2A) - ₹1850</option>
                                    <option value="1A">AC 1st Class (1A) - ₹2950</option>
                                </select>
                                <button type="submit" class="btn btn-warning fw-bold py-2.5 rounded-pill shadow-sm text-dark">
                                    <i class="fa-solid fa-ticket me-1"></i> Book Special Express Now
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="card border-0 shadow-sm rounded-4 p-5 text-center bg-white">
                    <i class="fa-solid fa-train-subway fa-3x text-muted mb-3"></i>
                    <h5 class="fw-bold">No Trains Matched Selected Filter</h5>
                    <p class="text-muted small">Click below to view all <?= count($stations) ?> stations &amp; active trains across India.</p>
                    <div>
                        <a href="<?= BASE_URL ?>/index.php?reset=1" class="btn btn-warning fw-bold rounded-pill px-4">View All Trains</a>
                    </div>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($trains as $train): ?>
                    <div class="col-12">
                        <div class="train-card p-4">
                            <div class="row align-items-center g-3">
                                <div class="col-lg-4 d-flex align-items-center gap-3">
                                    <?php if (!empty($train['image_path'])): ?>
                                        <img src="<?= BASE_URL ?>/<?= htmlspecialchars($train['image_path']) ?>" alt="<?= htmlspecialchars($train['train_name']) ?>" class="rounded-3 border object-fit-cover shadow-sm" style="width: 82px; height: 64px;">
                                    <?php else: ?>
                                        <div class="bg-navy text-warning rounded-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 72px; height: 60px; flex-shrink: 0;">
                                            <i class="fa-solid fa-train-subway fa-xl"></i>
                                        </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                            <span class="badge bg-warning text-dark fw-bold px-2 py-1">#<?= htmlspecialchars($train['train_number']) ?></span>
                                            <span class="badge bg-primary-subtle text-primary"><?= htmlspecialchars($train['category'] ?? 'Superfast') ?></span>
                                            <?php if ($train['status'] === 'delayed'): ?>
                                                <span class="badge bg-danger">DELAYED</span>
                                            <?php endif; ?>
                                        </div>
                                        <h5 class="fw-bold mb-0 text-dark"><?= htmlspecialchars($train['train_name']) ?></h5>
                                        <div class="mt-1">
                                            <a href="<?= BASE_URL ?>/live-status.php?train_number=<?= urlencode($train['train_number']) ?>" class="text-decoration-none small fw-semibold text-primary">
                                                <i class="fa-solid fa-satellite-dish text-danger fa-fade me-1"></i> Live Running Status &amp; Route
                                            </a>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <div class="d-flex align-items-center justify-content-between text-center">
                                        <div>
                                            <div class="fw-bold fs-5 text-dark"><?= date('H:i', strtotime($train['departure_time'])) ?></div>
                                            <div class="small fw-semibold text-primary"><?= htmlspecialchars($train['from_code']) ?></div>
                                            <div class="text-muted text-xs"><?= htmlspecialchars($train['from_name']) ?></div>
                                        </div>
                                        <div class="px-3">
                                            <div class="text-muted text-xs fw-semibold"><i class="fa-solid fa-clock"></i> Express</div>
                                            <div class="border-top border-2 border-warning my-1" style="width: 70px;"></div>
                                            <i class="fa-solid fa-train-tram text-orange"></i>
                                        </div>
                                        <div>
                                            <div class="fw-bold fs-5 text-dark"><?= date('H:i', strtotime($train['arrival_time'])) ?></div>
                                            <div class="small fw-semibold text-primary"><?= htmlspecialchars($train['to_code']) ?></div>
                                            <div class="text-muted text-xs"><?= htmlspecialchars($train['to_name']) ?></div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-lg-4">
                                    <!-- Class Selection Cards -->
                                    <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                                        <?php
                                        $classes = [
                                            'SL' => ['label' => 'Sleeper', 'seats' => $train['total_seats_sleeper'], 'fare' => $train['fare_sleeper']],
                                            '3A' => ['label' => 'AC 3 Tier', 'seats' => $train['total_seats_3ac'], 'fare' => $train['fare_3ac']],
                                            '2A' => ['label' => 'AC 2 Tier', 'seats' => $train['total_seats_2ac'], 'fare' => $train['fare_2ac']],
                                            '1A' => ['label' => 'AC 1st Class', 'seats' => $train['total_seats_1ac'], 'fare' => $train['fare_1ac']],
                                        ];
                                        foreach ($classes as $code => $info):
                                            if ($info['fare'] <= 0) continue;
                                            if ($travelClass !== 'ALL' && $travelClass !== $code) continue;
                                            $availText = ($info['seats'] > 0) ? "AVL {$info['seats']}" : 'WL / RAC';
                                            $availColor = ($info['seats'] > 0) ? 'text-success' : 'text-danger';
                                        ?>
                                            <a href="<?= BASE_URL ?>/book.php?train_id=<?= $train['id'] ?>&class=<?= $code ?>&date=<?= urlencode($journeyDate) ?>" class="class-badge text-decoration-none <?= ($travelClass === $code) ? 'selected' : '' ?>">
                                                <div class="fw-bold text-dark"><?= $info['label'] ?></div>
                                                <div class="<?= $availColor ?> small fw-bold"><?= $availText ?></div>
                                                <div class="fw-bold text-orange">₹<?= intval($info['fare']) ?></div>
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <?php if (!empty($trainRoutesMap[$train['id']])): ?>
                                <div class="mt-3 pt-2 border-top d-flex justify-content-between align-items-center flex-wrap gap-2 text-xs">
                                    <div class="text-muted">
                                        <i class="fa-solid fa-route text-orange me-1"></i>
                                        <strong>Route Via:</strong>
                                        <?= htmlspecialchars(implode(' → ', $trainRoutesMap[$train['id']])) ?>
                                    </div>
                                    <a href="<?= BASE_URL ?>/live-status.php?train_number=<?= urlencode($train['train_number']) ?>" class="badge bg-light text-dark border text-decoration-none">
                                        <i class="fa-solid fa-location-crosshairs text-danger me-1"></i> Track Live Position
                                    </a>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function swapStations() {
    const f = document.getElementById('fromStationSelect');
    const t = document.getElementById('toStationSelect');
    const temp = f.value;
    f.value = t.value;
    t.value = temp;
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
