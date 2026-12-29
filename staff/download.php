<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('staff');

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = db()->prepare('SELECT file_name, stored_name FROM print_jobs WHERE id = ?');
$stmt->execute([$id ?: 0]);
$job = $stmt->fetch();
$path = $job ? UPLOAD_DIR . '/' . basename($job['stored_name']) : '';

if (!$job || !is_file($path)) {
    http_response_code(404);
    exit('File not found.');
}

header('Content-Type: application/octet-stream');
header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($job['file_name']));
header('Content-Length: ' . filesize($path));
readfile($path);
