<?php
require_once __DIR__ . '/includes/bootstrap.php';

$email = 'staff@quickprint.local';
$password = 'staff123';

$stmt = db()->prepare("SELECT id FROM users WHERE email = ?");
$stmt->execute([$email]);

if ($stmt->fetch()) {
    $message = 'Staff account already exists. Delete this file after use.';
} else {
    $stmt = db()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'staff')");
    $stmt->execute(['Print Shop Staff', $email, password_hash($password, PASSWORD_DEFAULT)]);
    $message = 'Staff account created: ' . $email . ' / ' . $password . ' — delete this file now.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>QuickPrint Queue · Seed</title>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/style.css">
</head>
<body>
<main class="container" style="padding:3rem 1rem">
  <h1>Seeder</h1>
  <p><?= e($message) ?></p>
  <p><a href="<?= e(BASE_URL) ?>/index.php">Go to home</a></p>
</main>
</body>
</html>