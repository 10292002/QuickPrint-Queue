<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/notify.php';
require_role('staff');
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $id = (int) filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $action = (string) ($_POST['action'] ?? '');
    $check = $db->prepare("SELECT id FROM users WHERE id = ? AND role = 'student'");
    $check->execute([$id]);
    $message = 'Action not completed.';
    $done = false;
    if ($check->fetch()) {
        if ($action === 'noshow') {
            $stmt = $db->prepare("SELECT stored_name FROM print_jobs WHERE user_id = ? AND status = 'ready'");
            $stmt->execute([$id]);
            $files = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if ($files) {
                $db->prepare("UPDATE print_jobs SET status = 'cancelled' WHERE user_id = ? AND status = 'ready'")->execute([$id]);
                array_map('delete_job_file', $files);
                $db->prepare('UPDATE users SET no_shows = no_shows + 1 WHERE id = ?')->execute([$id]);
                notify($id, 'You were marked as no-show. Your unclaimed ready jobs were cancelled.');
                [$done, $message] = [true, 'No-show recorded.'];
            } else {
                $message = 'This user has no unclaimed ready job.';
            }
        } elseif ($action === 'ban' || $action === 'unban') {
            $value = $action === 'ban' ? 'NOW() + INTERVAL 7 DAY' : 'NULL';
            $db->prepare("UPDATE users SET banned_until = $value WHERE id = ?")->execute([$id]);
            notify($id, $action === 'ban' ? 'Uploading is disabled on your account for 1 week.' : 'Your upload ban was lifted.');
            [$done, $message] = [true, $action === 'ban' ? 'User banned for 1 week.' : 'Ban lifted.'];
        } elseif ($action === 'delete') {
            $stmt = $db->prepare('SELECT stored_name FROM print_jobs WHERE user_id = ?');
            $stmt->execute([$id]);
            $files = $stmt->fetchAll(PDO::FETCH_COLUMN);
            $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            array_map('delete_job_file', $files);
            [$done, $message] = [true, 'User deleted. Claimed history was kept.'];
        }
    }
    flash($done ? 'success' : 'error', $message);
    redirect(BASE_URL . '/staff/users.php');
}

$users = $db->query('SELECT id, name, email, role, printed_copies, no_shows, IF(banned_until > NOW(), banned_until, NULL) AS banned FROM users ORDER BY role, name')->fetchAll();
$pageTitle = 'Users';
require_once dirname(__DIR__) . '/components/header.php';
?>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/users.css">
<script src="<?= e(BASE_URL) ?>/assets/js/confirm.js" defer></script>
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
      <?= $icon('user', 'icon icon-lg icon-accent') ?>
      <div class="user-main">
        <strong><?= e($row['name']) ?></strong><br>
        <span class="field-hint"><?= e($row['email']) ?></span><br>
        <span class="field-hint"><?= e(ucfirst($row['role'])) ?>, <?= (int) $row['printed_copies'] ?> copies printed, <?= (int) $row['no_shows'] ?> no-show</span>
        <?php if ($row['banned']): ?><p class="field-hint">Banned until <?= e(date('M j, g:i A', strtotime($row['banned']))) ?></p><?php endif; ?>
      </div>
      <form class="user-tools" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
        <button class="btn btn-outline" type="button" data-details="<?= (int) $row['id'] ?>"><?= $icon('user') ?>Details</button>
        <?php if ($row['role'] === 'student'): ?>
          <button class="btn btn-outline" name="action" value="noshow" data-confirm="Record a no-show and cancel ready jobs?"><?= $icon('clock') ?>No show</button>
          <button class="btn btn-outline" name="action" value="<?= $row['banned'] ? 'unban' : 'ban' ?>" data-confirm="Change the ban status of this user?"><?= $icon('close') ?><?= $row['banned'] ? 'Lift ban' : 'Ban 1 week' ?></button>
          <button class="btn btn-danger" name="action" value="delete" data-confirm="Delete this user permanently?"><?= $icon('close') ?>Delete</button>
        <?php endif; ?>
      </form>
    </li>
  <?php endforeach; ?>
</ul>
<dialog class="popup" id="details-modal" aria-labelledby="details-title">
  <button class="popup-x" type="button" data-close aria-label="Close"><?= $icon('close') ?></button>
  <h2 id="details-title">User details</h2>
  <div id="details-body" aria-live="polite"></div>
</dialog>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
