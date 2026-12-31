<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/payments.php';
require_role('student');
$id = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ref = preg_replace('/\s+/', '', (string) ($_POST['pay_ref'] ?? ''));
    $used = db()->prepare('SELECT COUNT(*) FROM print_jobs WHERE pay_ref = ?');
    $used->execute([$ref]);
    if (!preg_match('/^\d{8,20}$/', $ref) || $used->fetchColumn()) {
        flash('error', 'Enter a valid, unused GCash reference number.');
    } else {
        $save = db()->prepare("UPDATE print_jobs SET pay_ref = ?, pay_status = 'submitted' WHERE user_id = ? AND status = 'queued' AND pay_status = 'none'");
        $save->execute([$ref, $id]);
        flash($save->rowCount() ? 'success' : 'error', $save->rowCount() ? 'Reference sent. Wait for the shop to verify it.' : 'No queued job needs a reference.');
    }
    redirect(BASE_URL . '/student/payment.php');
}

$pageTitle = 'Down payment';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post">
      <h1 class="auth-title">Down payment</h1>
      <p class="auth-subtitle"><?= needs_payment($id) ? 'Your active order needs a down payment.' : 'Your active order does not need a down payment.' ?> Limit: <?= down_payment_copies() ?> copies.</p>
      <?= csrf_field() ?>
      <div class="field"><label for="pay_ref">GCash reference number</label><input id="pay_ref" name="pay_ref" inputmode="numeric" maxlength="24" required></div>
      <button class="btn btn-primary btn-block" type="submit">Send reference</button>
      <p class="auth-alt"><a href="<?= e(BASE_URL) ?>/student/dashboard.php">Back to my queue</a></p>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
