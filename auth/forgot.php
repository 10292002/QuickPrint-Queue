<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/mailer.php';

$reset = $_SESSION['reset'] ?? null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $self = BASE_URL . '/auth/forgot.php';
    if (isset($_POST['restart'])) {
        unset($_SESSION['reset']);
    } elseif (!$reset) {
        $email = trim((string) ($_POST['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || register_blocked()) {
            flash('error', 'Enter a valid email or try again later.');
        } else {
            $stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $id = $stmt->fetchColumn();
            $code = (string) random_int(100000, 999999);
            if ($id) {
                send_otp($email, $code);
            }
            $_SESSION['reset'] = ['id' => $id, 'email' => $email, 'code' => password_hash($code, PASSWORD_DEFAULT), 'sent' => time(), 'tries' => 0];
            flash('success', 'If the email is registered, a code was sent.');
        }
    } else {
        $password = (string) ($_POST['password'] ?? '');
        $_SESSION['reset']['tries']++;
        if ($reset['tries'] >= 5 || time() - $reset['sent'] > 600) {
            unset($_SESSION['reset']);
            flash('error', 'The code expired. Request a new one.');
        } elseif (!password_verify(trim((string) ($_POST['code'] ?? '')), $reset['code']) || !$reset['id']) {
            flash('error', 'Incorrect code.');
        } elseif (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            flash('error', 'Password must be 8 to 72 characters with a letter and a number.');
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($password, PASSWORD_DEFAULT), $reset['id']]);
            unset($_SESSION['reset']);
            flash('success', 'Password changed. Log in with the new password.');
            $self = BASE_URL . '/auth/login.php';
        }
    }
    redirect($self);
}

$pageTitle = 'Forgot password';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post">
      <h1 class="auth-title">Forgot password</h1>
      <?= csrf_field() ?>
      <?php if (!$reset): ?>
        <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" autocomplete="email" required></div>
        <button class="btn btn-primary btn-block" type="submit">Send code</button>
      <?php else: ?>
        <p class="auth-subtitle">Enter the code sent to <?= e($reset['email']) ?>.</p>
        <div class="field"><label for="code">6-digit code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></div>
        <div class="field"><label for="password">New password</label><input type="password" id="password" name="password" autocomplete="new-password"></div>
        <button class="btn btn-primary btn-block" type="submit">Change password</button>
        <button class="btn btn-outline btn-block" type="submit" name="restart" value="1">Start again</button>
      <?php endif; ?>
      <p class="auth-alt"><a href="<?= e(BASE_URL) ?>/auth/login.php">Back to log in</a></p>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
