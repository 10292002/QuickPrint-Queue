<dialog class="rules" id="rules-modal" aria-labelledby="rules-title">
  <form method="post" action="<?= e(BASE_URL) ?>/student/accept-rules.php">
    <?= csrf_field() ?>
    <h2 id="rules-title"><svg class="icon icon-lg" aria-hidden="true"><use href="#i-file"/></svg>Rules and Regulations</h2>
    <?php require __DIR__ . '/rules-list.php'; ?>
    <label class="rules-check"><input type="checkbox" name="agree" value="1" id="rules-agree" required><span>I have read and agree to the rules, and I consent to the use of my name, email, and files for printing.</span></label>
    <button class="btn btn-primary btn-block" type="submit" id="rules-submit"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>Agree and continue</button>
  </form>
</dialog>
