<?php
// Database Configuration (Auto-detects Localhost XAMPP vs InfinityFree Cloud)
$httpHost = $_SERVER['HTTP_HOST'] ?? 'localhost';
$isLocal = (strpos($httpHost, 'localhost') !== false || strpos($httpHost, '127.0.0.1') !== false || php_sapi_name() === 'cli');

if ($isLocal) {
    define('DB_HOST', getenv('RAIL_DB_HOST') ?: 'localhost');
    define('DB_USER', getenv('RAIL_DB_USER') ?: 'root');
    define('DB_PASS', getenv('RAIL_DB_PASS') ?: '');
    define('DB_NAME', getenv('RAIL_DB_NAME') ?: 'railease');
} else {
    define('DB_HOST', 'sql103.infinityfree.com');
    define('DB_USER', 'if0_43586920');
    define('DB_PASS', 'qSsvjBEu5WsV7');
    define('DB_NAME', 'if0_43586920_anki');
}

// Auto-detect BASE_URL dynamically for both XAMPP (/RailEase/public) and Cloud Root (/public)
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
if (preg_match('#^(.*?/public)(?:/|$)#', $scriptName, $matches)) {
    define('BASE_URL', $matches[1]);
} else {
    define('BASE_URL', '/RailEase/public');
}

function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die("<h3>Database Connection Error</h3><p>Could not connect to MySQL database <strong>" . htmlspecialchars(DB_NAME) . "</strong>. Check <code>config/database.php</code> credentials and verify SQL import.</p><p>Error: " . htmlspecialchars($e->getMessage()) . "</p>");
        }
    }
    return $pdo;
}
