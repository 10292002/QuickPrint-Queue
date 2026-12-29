<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('staff');
$pageTitle = 'Queue Board';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="page-head">
  <div class="container">
    <h1>Queue Board</h1>
    <p class="page-subtitle">Manage incoming print jobs and move each one through the queue.</p>
  </div>
</section>
<section class="container">
  <div class="stats-grid" id="stats">
    <div class="skeleton-card"><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    <div class="skeleton-card"><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    <div class="skeleton-card"><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    <div class="skeleton-card"><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
  </div>
  <div class="jobs-panel-head board-head">
    <h2><svg class="icon" aria-hidden="true"><use href="#i-list"/></svg>Active jobs</h2>
    <span class="live-badge"><span class="live-dot" aria-hidden="true"></span>Live</span>
  </div>
  <div id="board" class="board" aria-live="polite">
    <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
  </div>
  <p id="board-empty" class="empty-state hidden">No active jobs. New uploads from students will appear here in real time.</p>
</section>
<script src="<?= e(BASE_URL) ?>/assets/js/staff.js" defer></script>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>