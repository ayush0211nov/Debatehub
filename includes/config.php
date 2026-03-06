<?php
// ============================================================
//  DebateHub — Database Configuration
// ============================================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'debatehub');
define('BASE_URL', 'http://localhost/debatehub');
define('SITE_NAME', 'DebateHub');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Set session cookie parameters for better compatibility
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

function requireRole($role) {
    requireLogin();
    if ($_SESSION['role'] !== $role && $_SESSION['role'] !== 'admin') {
        header("Location: index.php?error=unauthorized");
        exit;
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isModerator() {
    return isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'moderator']);
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function generateCSRF() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRF($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function redirect($url, $message = null, $type = 'success') {
    if ($message) {
        $_SESSION['flash'] = ['msg' => $message, 'type' => $type];
    }
    session_write_close();
    header("Location: $url");
    exit;
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function timeAgo($datetime) {
    $time = time() - strtotime($datetime);
    if ($time < 60)        return $time . 's ago';
    if ($time < 3600)      return floor($time/60) . 'm ago';
    if ($time < 86400)     return floor($time/3600) . 'h ago';
    return floor($time/86400) . 'd ago';
}

function statusBadge($status) {
    $map = [
        'pending'   => ['class' => 'status-pending',   'label' => '⏳ Pending'],
        'scheduled' => ['class' => 'status-scheduled', 'label' => '📅 Scheduled'],
        'live'      => ['class' => 'status-live',      'label' => '🔴 LIVE'],
        'completed' => ['class' => 'status-completed', 'label' => '✅ Completed'],
        'cancelled' => ['class' => 'status-cancelled', 'label' => '❌ Cancelled'],
    ];
    $s = $map[$status] ?? $map['pending'];
    return '<span class="status-badge ' . $s['class'] . '">' . $s['label'] . '</span>';
}
?>
