<?php
define('ROOT', dirname(__DIR__));

require_once ROOT . '/vendor/autoload.php';

$dotenv = Dotenv\Dotenv::createImmutable(ROOT);
$dotenv->safeLoad();

date_default_timezone_set($_ENV['TIMEZONE'] ?? 'Asia/Dubai');

if (($_ENV['APP_DEBUG'] ?? 'false') === 'true') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// ── Session ─────────────────────────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) ? 1 : 0);
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', $_ENV['SESSION_LIFETIME'] ?? 7200);
    session_start();
}

// ── Database (singleton) ────────────────────────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $_ENV['DB_HOST'] ?? 'localhost',
            $_ENV['DB_PORT'] ?? '3306',
            $_ENV['DB_DATABASE'] ?? 'invoicepro'
        );
        $pdo = new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// ── Settings cache ───────────────────────────────────────────────────────────
function setting(string $key, $default = null) {
    static $cache = [];
    if (!array_key_exists($key, $cache)) {
        try {
            $stmt = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
            $stmt->execute([$key]);
            $row = $stmt->fetch();
            $cache[$key] = $row !== false ? $row['setting_value'] : $default;
        } catch (\Throwable $e) {
            $cache[$key] = $default;
        }
    }
    return $cache[$key] ?? $default;
}

function settingClear(): void { /* for post-save */ }

// ── Auth helpers ─────────────────────────────────────────────────────────────
function currentUser(): ?array {
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool {
    return isset($_SESSION['user']['id']);
}

function hasRole(string ...$roles): bool {
    $user = currentUser();
    return $user && in_array($user['role'], $roles, true);
}

function isAdmin(): bool         { return hasRole('admin'); }
function isFinanceManager(): bool { return hasRole('finance_manager'); }
function isConsultant(): bool    { return hasRole('finance_consultant'); }

function requireLogin(): void {
    if (!isLoggedIn()) {
        $_SESSION['intended'] = $_SERVER['REQUEST_URI'];
        header('Location: /auth/login');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!hasRole(...$roles)) {
        http_response_code(403);
        include ROOT . '/src/Views/errors/403.php';
        exit;
    }
}

// ── CSRF ─────────────────────────────────────────────────────────────────────
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): void {
    $token = $_POST['_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(419);
        exit(json_encode(['success' => false, 'message' => 'CSRF token mismatch.']));
    }
}

// ── Flash messages ────────────────────────────────────────────────────────────
function flash(string $key, string $message = null, string $type = 'success'): ?array {
    if ($message !== null) {
        $_SESSION['flash'][$key] = ['message' => $message, 'type' => $type];
        return null;
    }
    $msg = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $msg;
}

// ── Utilities ─────────────────────────────────────────────────────────────────
function redirect(string $url): void {
    header("Location: $url");
    exit;
}

function e(string $val): string {
    return htmlspecialchars($val, ENT_QUOTES, 'UTF-8');
}

function formatCurrency(float $amount, string $currency = null): string {
    $currency = $currency ?? setting('default_currency', 'AED');
    return $currency . number_format($amount, 2);
}

function formatDate(string $date): string {
    return date('j M Y', strtotime($date));
}

function generateInvoiceNumber(): string {
    $prefix = setting('invoice_prefix', 'INV-');
    $len = strlen($prefix);
    $stmt = db()->prepare(
        "SELECT MAX(CAST(SUBSTRING(invoice_number, ?) AS UNSIGNED)) AS max_n FROM invoices"
    );
    $stmt->execute([$len + 1]);
    $row = $stmt->fetch();
    $next = ($row['max_n'] ?? ((int)setting('invoice_start_number', 1000) - 1)) + 1;
    return $prefix . $next;
}

function generateReceiptNumber(): string {
    $stmt = db()->query("SELECT COUNT(*)+1 AS n FROM payments");
    $n    = $stmt->fetch()['n'];
    return 'RCP-' . str_pad($n, 5, '0', STR_PAD_LEFT);
}

function createNotification(int $userId, string $type, string $title, string $message, string $link = ''): void {
    try {
        $stmt = db()->prepare(
            "INSERT INTO notifications (user_id, type, title, message, link) VALUES (?,?,?,?,?)"
        );
        $stmt->execute([$userId, $type, $title, $message, $link]);
    } catch (\Throwable $e) { /* non-fatal */ }
}

function unreadNotificationCount(): int {
    $user = currentUser();
    if (!$user) return 0;
    $stmt = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id=? AND read_at IS NULL");
    $stmt->execute([$user['id']]);
    return (int)$stmt->fetchColumn();
}

function auditLog(string $action, string $entity, int $entityId, string $desc): void {
    try {
        $user = currentUser();
        $stmt = db()->prepare(
            "INSERT INTO audit_logs (user_id, action, entity_type, entity_id, description, ip_address)
             VALUES (?,?,?,?,?,?)"
        );
        $stmt->execute([$user['id'] ?? null, $action, $entity, $entityId, $desc, $_SERVER['REMOTE_ADDR'] ?? '']);
    } catch (\Throwable $e) { /* non-fatal */ }
}
