<?php
require_once __DIR__ . '/../includes/helpers.php';
date_default_timezone_set('Asia/Kolkata');

$pdo = getDBConnection();

$trainNumber = trim($_GET['train_number'] ?? '');
$train = null;
$routeStops = [];
$searched = false;

if (!empty($trainNumber)) {
    $searched = true;
    $stmt = $pdo->prepare("SELECT t.*, 
                                  s1.station_name as from_name, s1.station_code as from_code, s1.city as from_city,
                                  s2.station_name as to_name, s2.station_code as to_code, s2.city as to_city
                           FROM `trains` t
                           JOIN `stations` s1 ON t.source_station_id = s1.id
                           JOIN `stations` s2 ON t.dest_station_id = s2.id
                           WHERE t.train_number = :tnum LIMIT 1");
    $stmt->execute(['tnum' => $trainNumber]);
    $train = $stmt->fetch();

    if ($train) {
        $stmtRt = $pdo->prepare("SELECT tr.*, s.station_code, s.station_name, s.city, s.state
                                 FROM `train_routes` tr
                                 JOIN `stations` s ON tr.station_id = s.id
                                 WHERE tr.train_id = :tid
                                 ORDER BY tr.stop_order ASC");
        $stmtRt->execute(['tid' => $train['id']]);
        $routeStops = $stmtRt->fetchAll();

        // Fallback 2-stop route if newly added train doesn't have entries in train_routes
        if (empty($routeStops)) {
            $routeStops = [
                [
                    'station_code' => $train['from_code'],
                    'station_name' => $train['from_name'],
                    'city' => $train['from_city'],
                    'state' => 'India',
                    'stop_order' => 1,
                    'arrival_time' => null,
                    'departure_time' => $train['departure_time'],
                    'day_number' => 1,
                    'distance_km' => 0,
                    'platform_number' => '1'
                ],
                [
                    'station_code' => $train['to_code'],
                    'station_name' => $train['to_name'],
                    'city' => $train['to_city'],
                    'state' => 'India',
                    'stop_order' => 2,
                    'arrival_time' => $train['arrival_time'],
                    'departure_time' => null,
                    'day_number' => 2,
                    'distance_km' => 650,
                    'platform_number' => '2'
                ]
            ];
        }
    }
}

// Compute real-time live position along the route based on current IST time
$liveSummary = '';
$currentStopIdx = 0;
if ($train && !empty($routeStops)) {
    $nowMinutes = (intval(date('H')) * 60) + intval(date('i'));
    $depParts = explode(':', $routeStops[0]['departure_time'] ?? $train['departure_time']);
    $originDepMin = (intval($depParts[0]) * 60) + intval($depParts[1] ?? 0);

    // Normalize elapsed minutes since train origin departure (supports overnight trains)
    $elapsedMin = $nowMinutes - $originDepMin;
    if ($elapsedMin < 0) {
        $elapsedMin += 1440;
    }

    $lastPassedIdx = 0;
    $nextStopIdx = count($routeStops) - 1;

    foreach ($routeStops as $idx => $stop) {
        $timeStr = $stop['departure_time'] ?? $stop['arrival_time'] ?? '00:00:00';
        $parts = explode(':', $timeStr);
        $stopMin = (intval($parts[0]) * 60) + intval($parts[1] ?? 0);
        $dayOffset = max(0, intval($stop['day_number'] ?? 1) - 1) * 1440;
        $relStopMin = ($stopMin - $originDepMin) + $dayOffset;
        if ($relStopMin < 0 && $idx > 0) {
            $relStopMin += 1440;
        }
        $routeStops[$idx]['rel_min'] = $relStopMin;
        if ($elapsedMin >= $relStopMin) {
            $lastPassedIdx = $idx;
        }
    }

    $currentStopIdx = $lastPassedIdx;
    $nextStopIdx = min(count($routeStops) - 1, $lastPassedIdx + 1);
    $curStop = $routeStops[$lastPassedIdx];
    $nxtStop = $routeStops[$nextStopIdx];

    if ($lastPassedIdx === count($routeStops) - 1) {
        $liveSummary = "Arrived at Destination: {$curStop['city']} ({$curStop['station_code']}) • Platform {$curStop['platform_number']}";
    } else {
        $liveSummary = "Crossed {$curStop['city']} ({$curStop['station_code']}) • Heading towards {$nxtStop['city']} ({$nxtStop['station_code']}) • Speed ~108 km/h";
    }
}

// Fetch popular trains across India for quick selection
$allTrains = $pdo->query("SELECT train_number, train_name FROM `trains` ORDER BY train_number ASC LIMIT 12")->fetchAll();

$pageTitle = "Live Train Running Status & Route Map - RailEase";
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Header -->
<div class="bg-navy py-5 text-white">
    <div class="container text-center">
        <span class="badge bg-warning text-dark px-3 py-1.5 rounded-pill fw-bold text-xs mb-2">
            <i class="fa-solid fa-satellite me-1"></i> LIVE RUNNING STATUS • IST <?= date('h:i A') ?>
        </span>
        <h2 class="fw-extrabold mb-1">Spot Your Train - Live Route &amp; Station Tracker</h2>
        <p class="text-light opacity-90 small max-w-xl mx-auto">
            Dekhein aapki train kahan se chali hai, kin-kin stations se hoke guzregi, aur abhi live kahan pahunchi hai.
        </p>
    </div>
</div>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-9">
            <!-- Search Train Number -->
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden mb-4">
                <div class="card-body p-4 p-md-5">
                    <form action="" method="GET">
                        <label class="form-label small fw-bold text-muted">Select or Enter Train Number</label>
                        <div class="input-group input-group-lg shadow-sm">
                            <span class="input-group-text bg-light"><i class="fa-solid fa-train-subway text-warning"></i></span>
                            <input type="text" name="train_number" class="form-control font-monospace fw-bold text-uppercase" placeholder="e.g. 12301, 12951, 22436, 12626" required value="<?= htmlspecialchars($trainNumber) ?>">
                            <button type="submit" class="btn btn-warning fw-bold px-4">
                                <i class="fa-solid fa-location-crosshairs me-1"></i> Spot Train Live
                            </button>
                        </div>
                    </form>

                    <!-- Quick Suggestions -->
                    <div class="mt-3 small text-muted">
                        <strong>Popular Trains:</strong>
                        <div class="d-flex flex-wrap gap-1 mt-2">
                            <?php foreach ($allTrains as $at): ?>
                                <a href="?train_number=<?= urlencode($at['train_number']) ?>" class="badge <?= ($trainNumber === $at['train_number']) ? 'bg-dark text-warning' : 'bg-light text-dark border' ?> text-decoration-none py-1.5 px-2.5">
                                    #<?= htmlspecialchars($at['train_number']) ?> <?= htmlspecialchars($at['train_name']) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live Status Results -->
            <?php if ($searched): ?>
                <?php if ($train): ?>
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden bg-white mb-4">
                        <div class="p-4 bg-navy text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-warning text-dark fw-bold">#<?= htmlspecialchars($train['train_number']) ?></span>
                                    <span class="badge bg-info text-dark"><?= htmlspecialchars($train['category'] ?? 'Express') ?></span>
                                </div>
                                <h4 class="fw-bold mb-0 text-white"><?= htmlspecialchars($train['train_name']) ?></h4>
                                <div class="text-xs text-secondary mt-1">
                                    <?= htmlspecialchars($train['from_name']) ?> (<?= $train['from_code'] ?>) → <?= htmlspecialchars($train['to_name']) ?> (<?= $train['to_code'] ?>)
                                </div>
                            </div>
                            <div class="text-end">
                                <?php if ($train['status'] === 'delayed'): ?>
                                    <span class="badge bg-danger fs-6 px-3 py-2 rounded-pill shadow-sm">
                                        <i class="fa-solid fa-clock me-1"></i> RUNNING LATE (25m)
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success fs-6 px-3 py-2 rounded-pill shadow-sm">
                                        <i class="fa-solid fa-circle-dot text-light fa-fade me-1"></i> RUNNING ON TIME
                                    </span>
                                <?php endif; ?>
                                <div class="text-xs text-secondary mt-1">Live Synced • IST <?= date('H:i:s') ?></div>
                            </div>
                        </div>

                        <!-- Live Timeline Stepper -->
                        <div class="card-body p-4 p-md-5">
                            <div class="alert alert-info py-3 px-4 rounded-3 small border-0 mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2">
                                    <i class="fa-solid fa-train fa-xl text-primary"></i>
                                    <div>
                                        <strong>Live GPS Status:</strong> <?= htmlspecialchars($liveSummary) ?>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" onclick="window.location.reload()">
                                    <i class="fa-solid fa-rotate me-1"></i> Refresh Live
                                </button>
                            </div>

                            <h6 class="fw-bold text-dark mb-4">
                                <i class="fa-solid fa-route text-warning me-2"></i> Full Route Stations ("Kahan Hoke Ja Rahi Hai") — <?= count($routeStops) ?> Stops
                            </h6>

                            <div class="timeline position-relative ps-4 border-start border-3 border-warning ms-3">
                                <?php foreach ($routeStops as $idx => $stop):
                                    $isPassed = ($idx < $currentStopIdx);
                                    $isCurrent = ($idx === $currentStopIdx);
                                    $dotClass = $isCurrent ? 'bg-danger' : ($isPassed ? 'bg-success' : 'bg-primary');
                                ?>
                                    <div class="mb-4 position-relative <?= $isCurrent ? 'p-3 rounded-3 bg-warning-subtle border border-warning' : '' ?>">
                                        <div class="position-absolute rounded-circle <?= $dotClass ?> border border-2 border-white shadow-sm" style="width: 18px; height: 18px; left: <?= $isCurrent ? '-49px' : '-34px' ?>; top: <?= $isCurrent ? '18px' : '4px' ?>;"></div>
                                        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                                            <div>
                                                <div class="d-flex align-items-center gap-2">
                                                    <strong class="text-dark fs-6"><?= htmlspecialchars($stop['city']) ?> - <?= htmlspecialchars($stop['station_name']) ?> (<?= htmlspecialchars($stop['station_code']) ?>)</strong>
                                                    <?php if ($isCurrent): ?>
                                                        <span class="badge bg-danger fa-fade">LIVE LOCATION</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="text-muted text-xs mt-1">
                                                    <?= htmlspecialchars($stop['state']) ?> • Day <?= intval($stop['day_number']) ?> • Distance: <?= intval($stop['distance_km']) ?> km • Platform <?= htmlspecialchars($stop['platform_number']) ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="fw-bold text-dark small">
                                                    <?php if (!empty($stop['arrival_time'])): ?>
                                                        Arr: <?= date('H:i', strtotime($stop['arrival_time'])) ?>
                                                    <?php endif; ?>
                                                    <?php if (!empty($stop['arrival_time']) && !empty($stop['departure_time'])): ?> | <?php endif; ?>
                                                    <?php if (!empty($stop['departure_time'])): ?>
                                                        Dep: <?= date('H:i', strtotime($stop['departure_time'])) ?>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if ($isCurrent): ?>
                                                    <span class="badge bg-danger text-white">Train Passing / Here Now</span>
                                                <?php elseif ($isPassed): ?>
                                                    <span class="badge bg-success-subtle text-success">Departed / Crossed</span>
                                                <?php else: ?>
                                                    <span class="badge bg-info-subtle text-primary">Upcoming Stop</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php
                            $defaultBookClass = ($train['fare_sleeper'] > 0) ? 'SL' : (($train['fare_3ac'] > 0) ? '3A' : (($train['fare_2ac'] > 0) ? '2A' : '1A'));
                            ?>
                            <div class="text-center mt-5">
                                <a href="<?= BASE_URL ?>/book.php?train_id=<?= $train['id'] ?>&class=<?= $defaultBookClass ?>" class="btn btn-warning rounded-pill px-4 py-2.5 fw-bold shadow text-dark">
                                    <i class="fa-solid fa-ticket me-1"></i> Book Ticket on #<?= htmlspecialchars($train['train_number']) ?> (Slice QR Ready)
                                </a>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger p-4 rounded-4 shadow-sm text-center">
                        <i class="fa-solid fa-circle-xmark fa-2x mb-2 text-danger"></i>
                        <h5 class="fw-bold">Train Number "<?= htmlspecialchars($trainNumber) ?>" Not Found</h5>
                        <p class="small mb-0">Upar diye gaye popular trains mein se koi train number select karein (e.g. 12301, 12951, 22436, 12626).</p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
