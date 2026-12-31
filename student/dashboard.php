<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_once dirname(__DIR__) . '/backend/config/payment.php';
require_role('student');
$user = current_user();
$shop = db()->query("SELECT COUNT(*) AS jobs, COALESCE(SUM(copies), 0) AS copies FROM print_jobs WHERE status IN ('queued','printing')")->fetch();
$pageTitle = 'My Prints';
require_once dirname(__DIR__) . '/components/header.php';
$icon = static fn (string $name): string => '<svg class="icon" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
$selects = [
  'paper_size' => ['Paper size', ['A4' => 'A4', 'Short' => 'Short', 'Long' => 'Long']],
  'print_color' => ['Print type', ['bw' => 'Black & white', 'color' => 'Colored']],
  'sides' => ['Sides', ['single' => 'Single-sided', 'double' => 'Double-sided']],
];
?>
<section class="page-head">
  <div class="container">
    <h1>My Prints</h1>
    <p class="page-subtitle">Hi <?= e($user['name']) ?>, upload your files and track your queue.</p>
  </div>
</section>
<section class="container dash-grid" id="upload">
  <form class="card upload-card" id="batch-form" method="post" action="<?= e(BASE_URL) ?>/student/upload.php" enctype="multipart/form-data" novalidate>
    <h2><?= $icon('upload') ?>New print job</h2>
    <div id="upload-errors" class="form-errors hidden" role="alert"></div>
    <div id="upload-success" class="upload-success hidden" role="status"></div>
    <div class="field">
      <label for="file">Documents</label>
      <input type="file" id="file" name="file" multiple accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.txt" required>
      <p class="field-hint">Select one or more files. 10 MB maximum each.</p>
    </div>
    <div class="field">
      <label for="copies">Copies per file</label>
      <input type="number" id="copies" name="copies" min="1" max="100" value="1" required>
    </div>
    <?php foreach ($selects as $key => [$label, $options]): ?>
      <div class="field">
        <label for="<?= $key ?>"><?= $label ?></label>
        <select id="<?= $key ?>" name="<?= $key ?>">
          <?php foreach ($options as $value => $text): ?>
            <option value="<?= $value ?>"><?= e($text) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endforeach; ?>
    <div class="field">
      <label for="notes">Notes for the shop <span class="label-optional">(optional)</span></label>
      <input type="text" id="notes" name="notes" maxlength="200">
    </div>
    <button class="btn btn-primary btn-block" type="submit" id="upload-btn">Upload and get queue numbers</button>
  </form>
  <div class="jobs-panel">
    <div class="jobs-panel-head">
      <h2><?= $icon('list') ?>My queue</h2>
      <span class="live-badge"><span class="live-dot" aria-hidden="true"></span>Live</span>
    </div>
    <div id="jobs-list" class="jobs-list" aria-live="polite">
      <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
      <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    </div>
    <p id="jobs-empty" class="empty-state hidden">No print jobs yet. Upload your first file to get a queue number.</p>
  </div>
  <aside class="side-panel">
    <div class="card side-card">
      <h2><?= $icon('clock') ?>Shop load</h2>
      <p class="stat-value"><?= (int) $shop['jobs'] ?></p>
      <p class="field-hint">jobs waiting or printing, <?= (int) $shop['copies'] ?> copies total, as of page load</p>
    </div>
    <div class="card side-card">
      <h2><?= $icon('check') ?>GCash payment</h2>
      <p><a class="btn btn-outline btn-block" href="<?= e(BASE_URL) ?>/student/payment.php">Send reference number</a></p>
      <?php if (GCASH_NUMBER !== ''): ?>
        <?php if (is_file(dirname(__DIR__) . '/' . GCASH_QR)): ?>
          <img src="<?= e(BASE_URL . '/' . GCASH_QR) ?>" alt="GCash QR code">
        <?php endif; ?>
        <p><strong><?= e(GCASH_NUMBER) ?></strong></p>
        <p class="field-hint"><?= e(GCASH_NAME) ?></p>
      <?php else: ?>
        <p class="field-hint">The shop has not set up GCash payment yet.</p>
      <?php endif; ?>
    </div>
  </aside>
</section>
<?php if (empty($user['rules_accepted_at'])) { require dirname(__DIR__) . '/components/rules-modal.php'; } ?>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>
