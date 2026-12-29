<dialog class="rules" id="rules-modal" aria-labelledby="rules-title">
  <form method="post" action="<?= e(BASE_URL) ?>/student/accept-rules.php">
    <?= csrf_field() ?>
    <h2 id="rules-title"><svg class="icon icon-lg" aria-hidden="true"><use href="#i-file"/></svg>Rules and Regulations</h2>
    <ol class="rules-list">
      <li>Upload only school, work, or personal documents that you have the right to print. Illegal or offensive content is prohibited.</li>
      <li>Allowed files: PDF, Office files, JPG, PNG, and TXT, up to 10 MB each.</li>
      <li>You are allowed a maximum of 5 queued or printing jobs at one time.</li>
      <li>Check copies, paper size, color, and sides before uploading.</li>
      <li>Cancellation is allowed only while a job is still queued.</li>
      <li>Show your queue number at the counter when claiming. Do not share it.</li>
      <li>Shop staff open your file to print it. Files are deleted after claiming or cancellation.</li>
      <li>Claimed records are removed after one month.</li>
    </ol>
    <label class="rules-check"><input type="checkbox" name="agree" value="1" id="rules-agree" required><span>I have read and agree to the rules, and I consent to the use of my name, email, and files for printing.</span></label>
    <button class="btn btn-primary btn-block" type="submit" id="rules-submit"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>Agree and continue</button>
  </form>
</dialog>
