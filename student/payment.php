<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/payments.php';
require_role('student');
$id = (int) current_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $ref = preg_replace('/\s+/', '', (string) ($_POST['pay_ref'] ?? ''));
    $jobs = array_values(array_filter(array_map('intval', (array) ($_POST['jobs'] ?? []))));
    $used = db()->prepare('SELECT COUNT(*) FROM print_jobs WHERE pay_ref = ?');
    $used->execute([$ref]);
    if (!preg_match('/^\d{8,20}$/', $ref) || $used->fetchColumn()) {
        flash('error', 'Enter a valid, unused GCash reference number.');
    } elseif (!$jobs) {
        flash('error', 'Select at least one queue number.');
    } else {
        $marks = implode(',', array_fill(0, count($jobs), '?'));
        $save = db()->prepare("UPDATE print_jobs SET pay_ref = ?, pay_status = 'submitted' WHERE user_id = ? AND status = 'queued' AND pay_status = 'none' AND id IN ($marks)");
        $save->execute([$ref, $id, ...$jobs]);
        flash($save->rowCount() ? 'success' : 'error', $save->rowCount() ? 'Reference sent. Wait for the shop to verify it.' : 'No selected job needs a reference.');
    }
    redirect(BASE_URL . '/student/payment.php');
}

$stmt = db()->prepare("SELECT id, queue_no, file_name, copies FROM print_jobs WHERE user_id = ? AND status = 'queued' AND pay_status = 'none' ORDER BY created_at");
$stmt->execute([$id]);
$open = $stmt->fetchAll();
$pageTitle = 'Down payment';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="auth-section">
  <div class="container auth-wrap">
    <form class="card auth-card" method="post">
      <h1 class="auth-title">Down payment</h1>
      <p class="auth-subtitle"><?= needs_payment($id) ? 'Your active order needs a down payment.' : 'Your active order does not need a down payment.' ?> Limit: <?= down_payment_copies() ?> copies.</p>
      <?= csrf_field() ?>
      <div>
        <p>Queue numbers to pay</p>
        <?php foreach ($open as $job): ?>
          <label class="rules-check"><input type="checkbox" name="jobs[]" value="<?= (int) $job['id'] ?>"><span><?= e($job['queue_no']) ?>: <?= e($job['file_name']) ?> (<?= (int) $job['copies'] ?> copies)</span></label>
        <?php endforeach; ?>
        <?php if (!$open): ?><p class="field-hint">No queued jobs waiting for payment.</p><?php endif; ?>
      </div>
      <div class="field"><label for="pay_ref">GCash reference number</label><input id="pay_ref" name="pay_ref" inputmode="numeric" maxlength="24" required></div>
      <button class="btn btn-primary btn-block" type="submit">Send reference</button>
      <p class="auth-alt"><a href="<?= e(BASE_URL) ?>/student/dashboard.php">Back to my queue</a></p>
    </form>
  </div>
</section>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
