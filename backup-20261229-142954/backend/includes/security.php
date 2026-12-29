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
}

function login_blocked(string $email): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip = ? AND created_at > NOW() - INTERVAL 15 MINUTE');
    $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    return (int) $stmt->fetchColumn() >= 5;
}

function record_failed_login(string $email): void
{
    db()->prepare('INSERT INTO login_attempts (email, ip) VALUES (?, ?)')->execute([mb_substr($email, 0, 150), $_SERVER['REMOTE_ADDR'] ?? '']);
}

function delete_job_file(string $storedName): void
{
    $path = UPLOAD_DIR . '/' . basename($storedName);
    if (is_file($path)) {
        unlink($path);
    }
}
