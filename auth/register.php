<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/mailer.php';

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

    if ($old['name'] === '' || mb_strlen($old['name']) > 100) {
        $errors[] = 'Please enter your name (max 100 characters).';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
        $errors[] = 'Please enter a valid email address.';
    }
    if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password must be 8 to 72 characters with a letter and a number.';
    }
    if ($password !== (string) ($_POST['confirm'] ?? '')) {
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
        if (start_otp(['name' => $old['name'], 'email' => $old['email'], 'hash' => password_hash($password, PASSWORD_DEFAULT)])) {
            redirect(BASE_URL . '/auth/verify.php');
        }
        $errors[] = 'The verification email was not sent. Try again later.';
    }
}

$pageTitle = 'Register';
require_once dirname(__DIR__) . '/components/header.php';
$fields = [
    ['name', 'Full name', 'text', 'name', $old['name']],
    ['email', 'Email', 'email', 'email', $old['email']],
    ['password', 'Password', 'password', 'new-password', ''],
    ['confirm', 'Confirm password', 'password', 'new-password', ''],
];
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post" novalidate>
      <h1 class="auth-title">Create account</h1>
      <p class="auth-subtitle">We will send a verification code to your email.</p>
      <?php if ($errors): ?>
        <div class="form-errors" role="alert">
          <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?= csrf_field() ?>
      <?php foreach ($fields as [$key, $label, $type, $auto, $value]): ?>
        <div class="field">
          <label for="<?= $key ?>"><?= $label ?></label>
          <input type="<?= $type ?>" id="<?= $key ?>" name="<?= $key ?>" value="<?= e($value) ?>" autocomplete="<?= $auto ?>" required>
        </div>
      <?php endforeach; ?>
      <button class="btn btn-primary btn-block" type="submit">Send code</button>
      <p class="auth-alt">Already registered? <a href="<?= e(BASE_URL) ?>/auth/login.php">Log in</a></p>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
