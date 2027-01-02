<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_login();
db()->exec('DELETE FROM notifications WHERE created_at < NOW() - INTERVAL 7 DAY');
$stmt = db()->prepare('SELECT message, created_at FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50');
$stmt->execute([current_user()['id']]);
$items = $stmt->fetchAll();
$pageTitle = 'Notifications';
require_once dirname(__DIR__) . '/components/header.php';
?>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/users.css">
<section class="page-head">
  <div class="container">
    <h1>Notifications</h1>
    <p class="page-subtitle">Deleted automatically after 1 week.</p>
  </div>
</section>
<ul class="container notice-list">
  <?php foreach ($items as $item): ?>
    <li><p><?= e($item['message']) ?></p><span class="field-hint"><?= e(date('M j, g:i A', strtotime($item['created_at']))) ?></span></li>
  <?php endforeach; ?>
  <?php if (!$items): ?><li><?= $icon('bell', 'icon icon-xl icon-accent') ?>No notifications yet.</li><?php endif; ?>
</ul>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
