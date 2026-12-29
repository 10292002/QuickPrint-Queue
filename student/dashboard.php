<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('student');
$user = current_user();
$pageTitle = 'My Prints';
require_once dirname(__DIR__) . '/components/header.php';
?>
<section class="page-head">
  <div class="container page-head-grid">
    <div>
      <h1>My Prints</h1>
      <p class="page-subtitle">Hi <?= e($user['name']) ?>, upload a file and track your queue in real time.</p>
    </div>
    <a class="btn btn-outline" href="#upload"><svg class="icon" aria-hidden="true"><use href="#i-upload"/></svg>New print job</a>
  </div>
</section>
<section class="container dash-grid" id="upload">
  <form class="card upload-card" id="upload-form" method="post" action="<?= e(BASE_URL) ?>/student/upload.php" enctype="multipart/form-data" novalidate>
    <h2><svg class="icon" aria-hidden="true"><use href="#i-upload"/></svg>New print job</h2>
    <div id="upload-errors" class="form-errors hidden" role="alert"></div>
    <div id="upload-success" class="upload-success hidden"></div>
    <div class="field">
      <label for="file">Document</label>
      <input type="file" id="file" name="file" accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.jpg,.jpeg,.png,.txt" required>
      <p class="field-hint">PDF, Office files, images, or TXT. Max 10 MB.</p>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="copies">Copies</label>
        <input type="number" id="copies" name="copies" min="1" max="100" value="1" required>
      </div>
      <div class="field">
        <label for="paper_size">Paper size</label>
        <select id="paper_size" name="paper_size">
          <option value="A4">A4</option>
          <option value="Short">Short</option>
          <option value="Long">Long</option>
        </select>
      </div>
    </div>
    <div class="field-row">
      <div class="field">
        <label for="print_color">Print type</label>
        <select id="print_color" name="print_color">
          <option value="bw">Black &amp; white</option>
          <option value="color">Colored</option>
        </select>
      </div>
      <div class="field">
        <label for="sides">Sides</label>
        <select id="sides" name="sides">
          <option value="single">Single-sided</option>
          <option value="double">Double-sided</option>
        </select>
      </div>
    </div>
    <div class="field">
      <label for="notes">Notes for the shop <span class="label-optional">(optional)</span></label>
      <input type="text" id="notes" name="notes" maxlength="200" placeholder="e.g., Bind on the left side">
    </div>
    <button class="btn btn-primary btn-block" type="submit" id="upload-btn">
      <span class="btn-label">Upload &amp; get queue number</span>
      <span class="btn-spinner hidden" aria-hidden="true"></span>
    </button>
  </form>
  <div class="jobs-panel">
    <div class="jobs-panel-head">
      <h2><svg class="icon" aria-hidden="true"><use href="#i-list"/></svg>My queue</h2>
      <span class="live-badge"><span class="live-dot" aria-hidden="true"></span>Live</span>
    </div>
    <div id="jobs-list" class="jobs-list" aria-live="polite">
      <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
      <div class="skeleton-card"><div class="sk sk-title"></div><div class="sk sk-line"></div><div class="sk sk-line short"></div></div>
    </div>
    <p id="jobs-empty" class="empty-state hidden">No print jobs yet. Upload your first file to get a queue number.</p>
  </div>
</section>
<script src="<?= e(BASE_URL) ?>/assets/js/student.js" defer></script>
<?php require_once dirname(__DIR__) . '/components/footer.php'; ?>