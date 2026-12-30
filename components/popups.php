<dialog class="popup" id="rules-view" aria-labelledby="rules-view-title">
  <button class="popup-x" type="button" data-close aria-label="Close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
  <h2 id="rules-view-title">Rules and Regulations</h2>
  <ol class="rules-list">
    <li>Upload only documents that you have the right to print. Illegal or offensive content is prohibited.</li>
    <li>Allowed files: PDF, Office files, JPG, PNG, and TXT, up to 10 MB each.</li>
    <li>Maximum of 5 queued or printing jobs at one time.</li>
    <li>Check copies, paper size, color, and sides before uploading.</li>
    <li>Cancellation is allowed only while a job is queued.</li>
    <li>Show your queue number at the counter. Do not share it.</li>
    <li>Shop staff open your file to print it. Files are deleted after claiming or cancellation.</li>
    <li>Claimed records are removed after one month.</li>
  </ol>
</dialog>
<?php if (current_user()): ?>
<dialog class="popup" id="profile-modal" aria-labelledby="profile-title">
  <button class="popup-x" type="button" data-close aria-label="Close"><svg class="icon" aria-hidden="true"><use href="#i-close"/></svg></button>
  <h2 id="profile-title">Edit profile</h2>
  <form id="profile-form" action="<?= e(BASE_URL) ?>/backend/api/users.php" method="post">
    <p class="form-errors hidden" role="alert"></p>
    <div class="field"><label for="p-name">Full name</label><input id="p-name" name="name" maxlength="100" required></div>
    <div class="field"><label for="p-email">Email</label><input id="p-email" type="email" name="email" maxlength="150" required></div>
    <div class="field"><label for="p-gender">Gender</label><select id="p-gender" name="gender"><option value="unspecified">Prefer not to say</option><option value="female">Female</option><option value="male">Male</option><option value="other">Other</option></select></div>
    <div class="field"><label for="p-contact">Contact number</label><input id="p-contact" type="tel" name="contact_no" placeholder="09XXXXXXXXX" maxlength="13"></div>
    <div class="field"><label for="p-course">Course and section</label><input id="p-course" name="course_section" maxlength="80"></div>
    <div class="field"><label for="p-current">Current password</label><input id="p-current" type="password" name="current_password" autocomplete="current-password"><span class="field-hint">Required to change email or password.</span></div>
    <div class="field"><label for="p-new">New password</label><input id="p-new" type="password" name="new_password" autocomplete="new-password" minlength="8"></div>
    <button class="btn btn-primary btn-block" type="submit">Save changes</button>
  </form>
</dialog>
<?php endif; ?>
