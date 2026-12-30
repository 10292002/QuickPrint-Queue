<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$me = current_user();
if (!$me) {
    json_response(['ok' => false, 'error' => 'Please log in again.'], 401);
}
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: (int) $me['id'];
    if ($id !== (int) $me['id'] && $me['role'] !== 'staff') {
        json_response(['ok' => false, 'error' => 'Access denied.'], 403);
    }
    $stmt = $db->prepare("SELECT name, email, gender, contact_no, course_section, role, printed_jobs, printed_copies, created_at, rules_accepted_at,
        (SELECT COUNT(*) FROM print_jobs p WHERE p.user_id = users.id AND p.status IN ('queued','printing','ready')) AS active_jobs,
        (SELECT COUNT(*) FROM print_jobs p WHERE p.user_id = users.id AND p.status = 'cancelled') AS cancelled_jobs
        FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();
    json_response($user ? ['ok' => true, 'user' => $user] : ['ok' => false, 'error' => 'User not found.'], $user ? 200 : 404);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid request.'], 405);
}
verify_csrf();

$field = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
$name = $field('name');
$email = $field('email');
$gender = $field('gender');
$contact = $field('contact_no');
$course = $field('course_section');
$current = (string) ($_POST['current_password'] ?? '');
$new = (string) ($_POST['new_password'] ?? '');

$stmt = $db->prepare('SELECT email, password_hash FROM users WHERE id = ?');
$stmt->execute([$me['id']]);
$account = $stmt->fetch();

$error = '';
if ($name === '' || mb_strlen($name) > 100) {
    $error = 'Enter your full name (100 characters maximum).';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
    $error = 'Enter a valid email address.';
} elseif (!in_array($gender, ['female', 'male', 'other', 'unspecified'], true)) {
    $error = 'Select a valid gender.';
} elseif ($contact !== '' && !preg_match('/^(09\d{9}|\+639\d{9})$/', $contact)) {
    $error = 'Use the format 09XXXXXXXXX for the contact number.';
} elseif (mb_strlen($course) > 80) {
    $error = 'Course and section: 80 characters maximum.';
} elseif (($new !== '' || $email !== $account['email']) && !password_verify($current, $account['password_hash'])) {
    $error = 'Enter your correct current password to change email or password.';
} elseif ($new !== '' && (strlen($new) < 8 || strlen($new) > 72 || !preg_match('/[A-Za-z]/', $new) || !preg_match('/\d/', $new))) {
    $error = 'New password: 8 to 72 characters with a letter and a number.';
}
if ($error) {
    json_response(['ok' => false, 'error' => $error], 422);
}

try {
    $db->prepare('UPDATE users SET name = ?, email = ?, gender = ?, contact_no = ?, course_section = ?, password_hash = ? WHERE id = ?')
        ->execute([$name, $email, $gender, $contact, $course, $new !== '' ? password_hash($new, PASSWORD_DEFAULT) : $account['password_hash'], $me['id']]);
} catch (PDOException $ex) {
    if ($ex->getCode() !== '23000') {
        throw $ex;
    }
    json_response(['ok' => false, 'error' => 'That email is already registered.'], 422);
}
session_regenerate_id(true);
json_response(['ok' => true]);
