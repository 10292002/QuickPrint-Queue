<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';

if (current_user()) {
  redirect(current_user()['role'] === 'staff' ? BASE_URL . '/staff/dashboard.php' : BASE_URL . '/student/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  verify_csrf();
  $email = trim((string) ($_POST['email'] ?? ''));
  $password = (string) ($_POST['password'] ?? '');
  if (login_blocked($email)) {
    flash('error', 'Too many attempts. Try again after 15 minutes.');
    redirect(BASE_URL . '/auth/login.php');
  }
  $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
  $stmt->execute([$email]);
  $user = $stmt->fetch();
  if ($user && password_verify($password, $user['password_hash'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['login_at'] = time();
    require_once dirname(__DIR__) . '/backend/includes/notify.php';
    login_alert($user);
    flash('success', 'Welcome back, ' . $user['name'] . '!');
    redirect($user['role'] === 'staff' ? BASE_URL . '/staff/dashboard.php' : BASE_URL . '/student/dashboard.php');
  }
  if (!$user) {
    password_hash($password, PASSWORD_DEFAULT);
  }
  record_failed_login($email);
  flash('error', 'Invalid email or password.');
}

$pageTitle = 'Log in';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post" action="<?= e(BASE_URL) ?>/auth/login.php" novalidate>
      <h1 class="auth-title">Log in</h1>
      <p class="auth-subtitle">Access your print queue dashboard.</p>
      <?= csrf_field() ?>
      <div class="field">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" required>
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
        <p><a href="<?= e(BASE_URL) ?>/auth/forgot.php">Forgot password?</a></p>
      </div>
      <button class="btn btn-primary btn-block" type="submit">Log in</button>
      <p class="auth-alt">No account yet? <a href="<?= e(BASE_URL) ?>/auth/register.php">Register</a></p>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>