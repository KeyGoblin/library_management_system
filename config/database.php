<?php
// config/database.php
define('DB_HOST', 'localhost');
define('DB_NAME', 'library_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('FINE_PER_DAY', 0.06);       // €лей/день просрочки
define('MAX_BOOKS_PER_READER', 5);   // максимум книг на руках
define('LOAN_DAYS_DEFAULT', 14);     // срок займа по умолчанию
define('SESSION_TIMEOUT', 1800);     // 30 минут бездействия
define('MAX_LOGIN_ATTEMPTS', 5);
define('BLOCK_DURATION_MINUTES', 15);
define('SITE_NAME', 'Library management system');
define('BASE_URL', '/library_system');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Error.']));
        }
    }
    return $pdo;
}

function clean(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

function generateCSRF(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCSRF(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function auditLog(string $action, ?int $userId = null): void {
    try {
        $db = getDB();
        $stmt = $db->prepare("INSERT INTO AUDIT_LOG (polzovatel_id, login, deystvie, ip_adres) VALUES (?, ?, ?, ?)");
        $stmt->execute([
            $userId ?? ($_SESSION['user_id'] ?? null),
            $_SESSION['login'] ?? 'anonymous',
            $action,
            $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'
        ]);
    } catch (PDOException $e) { /* silent */ }
}

function requireAuth(array $allowedRoles = []): void {
    if (session_status() === PHP_SESSION_NONE) session_start();

    // Таймаут сессии
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_destroy();
        header('Location: /index.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();

    if (!isset($_SESSION['user_id'])) {
        header('Location: /index.php?denied=1');
        exit;
    }
    if (!empty($allowedRoles) && !in_array($_SESSION['role'], $allowedRoles)) {
        header('Location: /dashboard.php?denied=1');
        exit;
    }
}

function isOverdue(string $planDate): bool {
    return strtotime($planDate) < strtotime('today');
}

function overdueDays(string $planDate): int {
    $diff = strtotime('today') - strtotime($planDate);
    return max(0, (int)($diff / 86400));
}

function overdueColor(int $days): string {
    if ($days <= 0)  return '';
    if ($days <= 7)  return 'status-warning';
    if ($days <= 30) return 'status-orange';
    return 'status-danger';
}
