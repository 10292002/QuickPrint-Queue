<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/mailer.php';

$pending = $_SESSION['pending'] ?? null;
if (!$pending) {
    redirect(BASE_URL . '/auth/register.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (isset($_POST['resend'])) {
        if (time() - $pending['sent'] < 60 || register_blocked()) {
            flash('error', 'Please wait before requesting another code.');
        } else {
            flash(start_otp($pending) ? 'success' : 'error', 'Code request processed. Check your inbox and spam folder.');
        }
        redirect(BASE_URL . '/auth/verify.php');
    }
    $_SESSION['pending']['tries']++;
    if ($pending['tries'] >= 5 || time() - $pending['sent'] > 600) {
        unset($_SESSION['pending']);
        flash('error', 'The code expired. Register again.');
        redirect(BASE_URL . '/auth/register.php');
    }
    if (password_verify(trim((string) ($_POST['code'] ?? '')), $pending['code'])) {
        unset($_SESSION['pending']);
        try {
            db()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'student')")
                ->execute([$pending['name'], $pending['email'], $pending['hash']]);
            flash('success', 'Email verified. You can now log in.');
        } catch (PDOException $ex) {
            flash('error', 'That email is already registered.');
        }
        redirect(BASE_URL . '/auth/login.php');
    }
    flash('error', 'Incorrect code.');
    redirect(BASE_URL . '/auth/verify.php');
}

$pageTitle = 'Verify email';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post">
      <h1 class="auth-title">Verify your email</h1>
      <p class="auth-subtitle">Enter the 6-digit code sent to <?= e($pending['email']) ?>.</p>
      <?= csrf_field() ?>
      <div class="field"><label for="code">Verification code</label><input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6"></div>
      <button class="btn btn-primary btn-block" type="submit">Verify</button>
      <button class="btn btn-outline btn-block" type="submit" name="resend" value="1">Resend code</button>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
