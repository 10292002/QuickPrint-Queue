<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('staff');
$users = db()->query('SELECT id, name, email, role, printed_copies FROM users ORDER BY role, name')->fetchAll();
$pageTitle = 'Users';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="page-head">
  <div class="container">
    <h1>Users</h1>
    <p class="page-subtitle"><?= count($users) ?> registered accounts</p>
    <input type="search" id="user-search" class="user-search" placeholder="Search name or email" aria-label="Search users">
  </div>
</section>
<ul class="container user-list">
  <?php foreach ($users as $row): ?>
    <li class="user-row">
      <svg class="icon icon-lg icon-accent" aria-hidden="true"><use href="#i-user"/></svg>
      <div class="user-main">
        <div class="user-name">
          <strong><?= e($row['name']) ?></strong>
          <button class="btn btn-outline" type="button" data-details="<?= (int) $row['id'] ?>">Details</button>
        </div>
        <span class="field-hint"><?= e($row['email']) ?></span>
      </div>
      <span class="field-hint"><?= e(ucfirst($row['role'])) ?>, <?= (int) $row['printed_copies'] ?> copies printed</span>
    </li>
  <?php endforeach; ?>
</ul>
<dialog class="popup" id="details-modal" aria-labelledby="details-title">
  <button class="popup-x" type="button" data-close aria-label="Close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
  <h2 id="details-title">User details</h2>
  <div id="details-body" aria-live="polite"></div>
</dialog>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
