<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/database_session_handler.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    $forwardedProto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || $forwardedProto === 'https',
    ]);
    if (!session_set_save_handler(new DatabaseSessionHandler(), true)) {
        throw new RuntimeException('Unable to configure database-backed sessions.');
    }
    session_start();
}

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    while ($base !== '' && preg_match('~/(admin|faculty|student|auth)$~', $base)) {
        $base = dirname($base);
    }
    return ($base === '/' ? '' : $base) . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    if (!hash_equals(csrf_token(), $submitted)) {
        http_response_code(400);
        exit('Invalid form token. Please go back, refresh, and try again.');
    }
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        redirect('auth/login.php');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(current_user()['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to access this page.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function log_activity(string $action, string $details = ''): void
{
    $user = current_user();
    if (!$user) {
        return;
    }
    $statement = db()->prepare('INSERT INTO activity_logs (user_id, action, details) VALUES (?, ?, ?)');
    $statement->execute([$user['id'], $action, $details]);
}

function dashboard_path(): string
{
    return match (current_user()['role'] ?? '') {
        'admin' => 'admin/dashboard.php',
        'faculty' => 'faculty/dashboard.php',
        'student' => 'student/dashboard.php',
        default => 'auth/login.php',
    };
}

function valid_time_range(string $start, string $end): bool
{
    $valid = static function (string $time): bool {
        $parsed = DateTime::createFromFormat('!H:i', $time);
        return $parsed !== false && $parsed->format('H:i') === $time;
    };
    return $valid($start) && $valid($end) && $end > $start;
}