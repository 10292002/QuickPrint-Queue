<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/includes/bootstrap.php';

$email = $argv[1] ?? '';
$password = $argv[2] ?? '';

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
    exit("Usage: php backend/seed.php email password(12+ characters)\n");
}

$stmt = db()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES ('Print Shop Staff', ?, ?, 'staff') ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)");
$stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT)]);
echo "Staff account saved.\n";
