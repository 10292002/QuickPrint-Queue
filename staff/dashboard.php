<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/includes/payments.php';
require_role('staff');
$pageTitle = 'Queue Board';
require_once dirname(__DIR__) . '/components/header.php';
?>
<link rel="stylesheet" href="<?= e(BASE_URL) ?>/assets/css/board.css">
<script src="<?= e(BASE_URL) ?>/assets/js/board.js" defer></script>
<section class="page-head">
  <div class="container">
    <h1>Queue Board</h1>
    <p class="page-subtitle">Manage print jobs and payments.</p>
  </div>
</section>
<div class="container staff-grid">
  <section aria-label="Queue">
    <div class="stats-grid" id="queue-stats"></div>
    <div class="jobs-panel-head board-head">
      <h2><svg class="icon" aria-hidden="true"><use href="#i-list"/></svg>Active jobs</h2>
      <span class="live-badge"><span class="live-dot" aria-hidden="true"></span>Live</span>
    </div>
    <input type="search" id="job-search" placeholder="Search queue number, name, or file" aria-label="Search active jobs">
    <div id="queue-board" class="board" aria-live="polite">
      <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
      <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    </div>
    <p id="queue-empty" class="empty-state hidden">No matching active jobs.</p>
  </section>
  <aside class="card pay-panel">
    <h2><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>Payments</h2>
    <p class="field-hint">Check each reference in your GCash app before verifying.</p>
    <form id="limit-form">
      <label for="limit">Copies that require a down payment</label>
      <div class="pay-limit">
        <input type="number" id="limit" name="limit" min="1" max="500" value="<?= down_payment_copies() ?>" required>
        <button class="btn btn-primary" type="submit">Save</button>
      </div>
    </form>
    <ul id="pay-list" class="pay-list"><li class="sk sk-line"></li><li class="sk sk-line short"></li></ul>
  </aside>
</div>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
