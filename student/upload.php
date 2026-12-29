<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'errors' => ['Invalid request.']], 405);
}

verify_csrf();

$errors = [];

$copies = filter_input(INPUT_POST, 'copies', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
$paperSize = (string) ($_POST['paper_size'] ?? '');
$printColor = (string) ($_POST['print_color'] ?? '');
$sides = (string) ($_POST['sides'] ?? '');
$notes = trim((string) ($_POST['notes'] ?? ''));

if (!$copies) {
    $errors[] = 'Copies must be a number from 1 to 100.';
}
if (!in_array($paperSize, ['A4', 'Short', 'Long'], true)) {
    $errors[] = 'Invalid paper size.';
}
if (!in_array($printColor, ['bw', 'color'], true)) {
    $errors[] = 'Invalid print type.';
}
if (!in_array($sides, ['single', 'double'], true)) {
    $errors[] = 'Invalid sides option.';
}
if (mb_strlen($notes) > 200) {
    $errors[] = 'Notes must be 200 characters or less.';
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    $errors[] = 'Please choose a file to upload.';
}

$file = $_FILES['file'] ?? null;
$ext = '';
$storedName = '';

if (!$errors && $file) {
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        $errors[] = 'File exceeds the 10 MB limit.';
    }
    $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    $allowed = explode(',', ALLOWED_EXTENSIONS);
    if (!in_array($ext, $allowed, true)) {
        $errors[] = 'File type not allowed.';
    }
    if (!$errors) {
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, MIME_MAP[$ext] ?? [], true)) {
            $errors[] = 'File content does not match its type.';
        }
        $active = db()->prepare("SELECT COUNT(*) FROM print_jobs WHERE user_id = ? AND status IN ('queued','printing')");
        $active->execute([current_user()['id']]);
        if ((int) $active->fetchColumn() >= 5) {
            $errors[] = 'You already have 5 active print jobs.';
        }
        if (!is_string($mime) || strpos($mime, 'application/octet-stream') === false && !preg_match('#^(application/|image/|text/)#', $mime)) {
            $errors[] = 'File content is not a valid document.';
        }
    }
    if (!$errors) {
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
$queueNo = generate_queue_no($db);
$estimated = estimate_ready($db, (int) $copies);

$stmt = $db->prepare('INSERT INTO print_jobs (queue_no, user_id, file_name, stored_name, file_size, copies, paper_size, print_color, sides, notes, estimated_ready) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([
    $queueNo,
    current_user()['id'],
    mb_substr((string) $file['name'], 0, 200),
    $storedName,
    (int) $file['size'],
    (int) $copies,
    $paperSize,
    $printColor,
    $sides,
    $notes !== '' ? $notes : null,
    $estimated,
]);

$db->query("SELECT RELEASE_LOCK('qp_queue')");

json_response([
    'ok' => true,
    'queue_no' => $queueNo,
    'estimated' => $estimated,
]);