</main>
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <span class="brand brand-footer"><svg class="icon icon-lg" aria-hidden="true"><use href="#i-logo"/></svg><span>QuickPrint<span class="brand-accent">Queue</span></span></span>
      <p class="footer-text">Online file upload, queue numbers, and pickup alerts for campus printing shops.</p>
    </div>
    <div>
      <h2 class="footer-heading">System</h2>
      <a class="footer-link" href="<?= e(BASE_URL) ?>/index.php#how">How it works</a>
      <a class="footer-link" href="<?= e(BASE_URL) ?>/auth/register.php">Create an account</a>
      <button class="footer-link link-button" type="button" data-open="rules-view">Rules and Regulations</button>
    </div>
    <div>
      <h2 class="footer-heading">Contact</h2>
      <p class="footer-text">Campus Print Shop, Ground Floor</p>
      <p class="footer-text">Mon–Sat, 8:00 AM to 6:00 PM</p>
    </div>
  </div>
  <p class="footer-note">&copy; <?= date('Y') ?> QuickPrint Queue. A technopreneurship project.</p>
</footer>
<?php require __DIR__ . '/popups.php'; ?>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
</body>
</html>
