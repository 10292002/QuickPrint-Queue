<?php
declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Invalid request token.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null) {
        $stmt = db()->prepare('SELECT id, name, email, role FROM users WHERE id = ?');
        $stmt->execute([$_SESSION['user_id']]);
        $user = $stmt->fetch() ?: null;
    }
    return $user;
}

function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Please log in first.');
        redirect(BASE_URL . '/auth/login.php');
    }
}

function require_role(string $role): void
{
    require_login();
    $user = current_user();
    if (!$user || $user['role'] !== $role) {
        http_response_code(403);
        exit('Forbidden');
    }
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function generate_queue_no(PDO $db): string
{
    $prefix = 'Q' . date('md') . '-';
    $stmt = $db->prepare("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(queue_no, '-', -1) AS UNSIGNED)), 0) FROM print_jobs WHERE queue_no LIKE ?");
    $stmt->execute([$prefix . '%']);
    $next = ((int) $stmt->fetchColumn()) + 1;
    return $prefix . str_pad((string) $next, 3, '0', STR_PAD_LEFT);
}

function estimate_ready(PDO $db, int $copies): string
{
    $stmt = $db->query("SELECT COALESCE(SUM(copies), 0) FROM print_jobs WHERE status IN ('queued','printing') AND DATE(created_at) = CURDATE()");
    $pending = (int) $stmt->fetchColumn() + $copies;
    $minutes = max(5, $pending * 3);
    return date('Y-m-d H:i:s', strtotime('+' . $minutes . ' minutes'));
}

function json_response(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data);
    exit;
}