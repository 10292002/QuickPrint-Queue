<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/payments.php';
require_role('staff');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $limit = filter_input(INPUT_POST, 'limit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
    $ref = (string) ($_POST['ref'] ?? '');
    if ($limit) {
        db()->prepare("REPLACE INTO settings (name, value) VALUES ('down_payment_copies', ?)")->execute([$limit]);
    } elseif ($ref !== '') {
        $status = ($_POST['decision'] ?? '') === 'verify' ? 'verified' : 'none';
        db()->prepare("UPDATE print_jobs SET pay_status = ?, pay_ref = IF(? = 'none', '', pay_ref) WHERE pay_ref = ? AND pay_status = 'submitted'")->execute([$status, $status, $ref]);
    }
    flash('success', 'Saved.');
    redirect(BASE_URL . '/staff/payments.php');
}

$rows = db()->query("SELECT p.pay_ref, u.name, SUM(p.copies) AS copies FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.pay_status = 'submitted' AND p.status = 'queued' GROUP BY p.pay_ref, u.name")->fetchAll();
$pageTitle = 'Payments';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="page-head">
  <div class="container">
    <h1>Payments</h1>
    <p class="page-subtitle">Check each reference in your GCash app before verifying.</p>
    <form method="post" class="user-search">
      <?= csrf_field() ?>
      <div class="field"><label for="limit">Copies that require a down payment</label><input id="limit" type="number" name="limit" min="1" max="500" value="<?= down_payment_copies() ?>"></div>
      <button class="btn btn-primary" type="submit">Save limit</button>
    </form>
  </div>
</section>
<ul class="container user-list">
  <?php foreach ($rows as $row): ?>
    <li class="user-row">
      <div class="user-main"><strong><?= e($row['name']) ?></strong> <span class="field-hint">Ref <?= e($row['pay_ref']) ?>, <?= (int) $row['copies'] ?> copies</span></div>
      <form method="post" class="job-actions">
        <?= csrf_field() ?>
        <input type="hidden" name="ref" value="<?= e($row['pay_ref']) ?>">
        <button class="btn btn-success" name="decision" value="verify">Verify</button>
        <button class="btn btn-danger" name="decision" value="reject">Reject</button>
      </form>
    </li>
  <?php endforeach; ?>
  <?php if (!$rows): ?><li class="empty-state">No references waiting.</li><?php endif; ?>
</ul>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
