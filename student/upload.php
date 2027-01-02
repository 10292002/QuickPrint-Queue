<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'errors' => ['Invalid request.']], 405);
}
verify_csrf();
if (empty(current_user()['rules_accepted_at'])) {
    json_response(['ok' => false, 'errors' => ['Accept the shop rules first.']], 403);
}
$ban = db()->prepare('SELECT 1 FROM users WHERE id = ? AND banned_until > NOW()');
$ban->execute([current_user()['id']]);
if ($ban->fetch()) {
    json_response(['ok' => false, 'errors' => ['Uploading is disabled on your account. Check Notifications.']], 403);
}

$errors = [];
$copies = filter_input(INPUT_POST, 'copies', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
$paperSize = (string) ($_POST['paper_size'] ?? '');
$printColor = (string) ($_POST['print_color'] ?? '');
$sides = (string) ($_POST['sides'] ?? '');
$notes = trim((string) ($_POST['notes'] ?? ''));
$file = $_FILES['file'] ?? null;

if (!$copies) {
    $errors[] = 'Copies must be a number from 1 to 100.';
}
if (!in_array($paperSize, ['A4', 'Short', 'Long'], true) || !in_array($printColor, ['bw', 'color'], true) || !in_array($sides, ['single', 'double'], true)) {
    $errors[] = 'Invalid print settings.';
}
if (mb_strlen($notes) > 200) {
    $errors[] = 'Notes must be 200 characters or less.';
}
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'Please choose a file of 10 MB or less.';
}

$storedName = '';
if (!$errors) {
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        $errors[] = 'File exceeds the 10 MB limit.';
    } elseif (!in_array($ext, explode(',', ALLOWED_EXTENSIONS), true)) {
        $errors[] = 'File type not allowed.';
    } elseif (!in_array((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']), MIME_MAP[$ext] ?? [], true) || !is_safe_office($file['tmp_name'], $ext)) {
        $errors[] = 'File content is invalid or contains macros.';
    } else {
        if (!is_dir(UPLOAD_DIR)) {
            mkdir(UPLOAD_DIR, 0750, true);
        }
        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . '/' . $storedName)) {
            $errors[] = 'Upload failed. Please try again.';
        }
    }
}
if ($errors) {
    json_response(['ok' => false, 'errors' => $errors], 422);
}

$db = db();
if ((int) $db->query("SELECT GET_LOCK('qp_queue', 5)")->fetchColumn() !== 1) {
    delete_job_file($storedName);
    json_response(['ok' => false, 'errors' => ['The queue is busy. Please try again.']], 503);
}
$active = $db->prepare("SELECT COUNT(*) FROM print_jobs WHERE user_id = ? AND status IN ('queued','printing')");
$active->execute([current_user()['id']]);
if ((int) $active->fetchColumn() >= 5) {
    $db->query("SELECT RELEASE_LOCK('qp_queue')");
    delete_job_file($storedName);
    json_response(['ok' => false, 'errors' => ['You already have 5 active print jobs.']], 422);
}
$queueNo = generate_queue_no($db);
$estimated = estimate_ready($db, (int) $copies);
$db->prepare('INSERT INTO print_jobs (queue_no, user_id, file_name, stored_name, file_size, copies, paper_size, print_color, sides, notes, estimated_ready) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)')
    ->execute([$queueNo, current_user()['id'], mb_substr((string) $file['name'], 0, 200), $storedName, (int) $file['size'], (int) $copies, $paperSize, $printColor, $sides, $notes !== '' ? $notes : null, $estimated]);
$db->query("SELECT RELEASE_LOCK('qp_queue')");

json_response(['ok' => true, 'queue_no' => $queueNo, 'estimated' => $estimated]);
