<?php
declare(strict_types=1);

const MIME_MAP = [
    'pdf' => ['application/pdf'],
    'doc' => ['application/msword', 'application/CDFV2', 'application/x-ole-storage'],
    'xls' => ['application/vnd.ms-excel', 'application/CDFV2', 'application/x-ole-storage'],
    'ppt' => ['application/vnd.ms-powerpoint', 'application/CDFV2', 'application/x-ole-storage'],
    'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
    'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
    'jpg' => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'png' => ['image/png'],
    'txt' => ['text/plain'],
];

function send_security_headers(): void
{
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header('Cache-Control: no-store');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function login_blocked(string $email): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE');
    $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    if ((int) $stmt->fetchColumn() >= 5) {
        return true;
    }
    return ip_attempts() >= 20;
}

function record_failed_login(string $email): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([mb_substr($email, 0, 150), $_SERVER['REMOTE_ADDR'] ?? '']);
}

function ip_attempts(): int
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE');
    $stmt->execute([$_SERVER['REMOTE_ADDR'] ?? '']);
    return (int) $stmt->fetchColumn();
}

function register_blocked(): bool
{
    if (ip_attempts() >= 20) {
        return true;
    }
    record_failed_login('@register');
    return false;
}

function enforce_session_lifetime(): void
{
    if (empty($_SESSION['user_id'])) {
        return;
    }
    $_SESSION['login_at'] ??= time();
    if (time() - $_SESSION['login_at'] > 28800) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}

function purge_old_records(): void
{
    if (time() - ($_SESSION['purged_at'] ?? 0) < 3600) {
        return;
    }
    $_SESSION['purged_at'] = time();
    $old = db()->query("SELECT stored_name FROM print_jobs WHERE status = 'completed' AND updated_at < NOW() - INTERVAL 1 MONTH");
    foreach ($old->fetchAll() as $job) {
        delete_job_file($job['stored_name']);
    }
    db()->exec("DELETE FROM print_jobs WHERE status = 'completed' AND updated_at < NOW() - INTERVAL 1 MONTH");
    db()->exec('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
}

function delete_job_file(string $storedName): void
{
    $path = UPLOAD_DIR . '/' . basename($storedName);
    if (is_file($path)) {
        unlink($path);
    }
}
