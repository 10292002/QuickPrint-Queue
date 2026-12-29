<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';

if (current_user()) {
  redirect(BASE_URL . (current_user()['role'] === 'staff' ? '/staff' : '/student') . '/dashboard.php');
}

$errors = [];
$old = ['name' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  if (register_blocked()) {
    flash('error', 'Too many attempts. Try again after 15 minutes.');
    redirect(BASE_URL . '/auth/register.php');
  }
  $old['name'] = trim((string) ($_POST['name'] ?? ''));
  $old['email'] = trim((string) ($_POST['email'] ?? ''));
  $password = (string) ($_POST['password'] ?? '');
  $confirm = (string) ($_POST['confirm'] ?? '');

  if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
    $errors[] = 'Please enter your name (max 100 characters).';
  }
  if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
    $errors[] = 'Please enter a valid email address.';
  }
  if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
    $errors[] = 'Password must be 8 to 72 characters with a letter and a number.';
  }
  if ($password !== $confirm) {
    $errors[] = 'Passwords do not match.';
  }
  if (!$errors) {
    $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$old['email']]);
    if ($stmt->fetch()) {
      $errors[] = 'That email is already registered.';
    }
  }
  if (!$errors) {
    $stmt = db()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'student')");
    $stmt->execute([$old['name'], $old['email'], password_hash($password, PASSWORD_DEFAULT)]);
    flash('success', 'Account created. You can now log in.');
    redirect(BASE_URL . '/auth/login.php');
  }
}

$pageTitle = 'Register';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post" action="<?= e(BASE_URL) ?>/auth/register.php" novalidate>
      <h1 class="auth-title">Create account</h1>
      <p class="auth-subtitle">Queue your prints online and skip the line.</p>
      <?php if ($errors): ?>
        <div class="form-errors" role="alert">
          <?php foreach ($errors as $err): ?>
            <p><?= e($err) ?></p>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?= csrf_field() ?>
      <div class="field">
        <label for="name">Full name</label>
        <input type="text" id="name" name="name" value="<?= e($old['name']) ?>" autocomplete="name" required>
      </div>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" autocomplete="email" required>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
      </div>
      <div class="field">
        <label for="confirm">Confirm password</label>
        <input type="password" id="confirm" name="confirm" autocomplete="new-password" minlength="8" required>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Create account</button>
      <p class="auth-alt">Already registered? <a href="<?= e(BASE_URL) ?>/auth/login.php">Log in</a></p>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>