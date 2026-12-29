<?php
require_once __DIR__ . '/backend/includes/bootstrap.php';
if (current_user()) {
    redirect(current_user()['role'] === 'staff' ? BASE_URL . '/staff/dashboard.php' : BASE_URL . '/student/dashboard.php');
}
$pageTitle = 'Skip the print queue';
require_once __DIR__ . '/components/header.php';
?>
<div class="loader" id="page-loader" role="status"><svg viewBox="0 0 48 48" aria-hidden="true"><path d="M14 18V6h20v12"/><path class="loader-sheet" d="M14 26h20v16H14z"/><path d="M6 18h36v16h-8v-8H14v8H6z"/></svg><p>QuickPrint Queue</p><span class="loader-bar"></span></div>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <p class="eyebrow">For students, teachers, and print shops</p>
      <h1 class="hero-title">Send your files early.<br><span class="text-accent">Skip the long line.</span></h1>
      <p class="hero-text">Upload your document, get a queue number and an estimated pickup time, then walk in only when your print is ready.</p>
      <div class="hero-actions">
        <a class="btn btn-primary btn-lg" href="<?= e(BASE_URL) ?>/auth/register.php">Get started<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
        <a class="btn btn-outline btn-lg" href="<?= e(BASE_URL) ?>/auth/login.php">Log in</a>
      </div>
    </div>
    <div class="hero-card" aria-hidden="true">
      <div class="hero-card-header">
        <svg class="icon" ><use href="#i-logo"/></svg>
        <span>Now serving</span>
      </div>
      <p class="hero-queue">Q1222-014</p>
      <div class="hero-steps-mini">
        <span class="dot dot-active"></span><span class="dot dot-active"></span><span class="dot"></span><span class="dot"></span>
      </div>
      <p class="hero-status">Printing&hellip; ready by 10:30 AM</p>
    </div>
  </div>
</section>
<section class="section" id="how">
  <div class="container">
    <h2 class="section-title">How it works</h2>
    <div class="steps-grid">
      <article class="step-card">
        <span class="step-number">1</span>
        <svg class="icon icon-xl icon-accent" aria-hidden="true"><use href="#i-upload"/></svg>
        <h3>Upload your file</h3>
        <p>Send your document from your phone or laptop with your print settings: copies, paper size, color, and sides.</p>
      </article>
      <article class="step-card">
        <span class="step-number">2</span>
        <svg class="icon icon-xl icon-accent" aria-hidden="true"><use href="#i-list"/></svg>
        <h3>Get your queue number</h3>
        <p>Receive a queue number and an estimated pickup time computed from the live shop queue.</p>
      </article>
      <article class="step-card">
        <span class="step-number">3</span>
        <svg class="icon icon-xl icon-accent" aria-hidden="true"><use href="#i-bell"/></svg>
        <h3>Pick up when ready</h3>
        <p>Follow your status from queued to ready, then show your queue number at the counter and go.</p>
      </article>
    </div>
  </div>
</section>
<section class="section section-alt">
  <div class="container">
    <h2 class="section-title">Why QuickPrint Queue</h2>
    <div class="features-grid">
      <article class="feature-card">
        <svg class="icon icon-lg icon-accent" aria-hidden="true"><use href="#i-clock"/></svg>
        <h3>Real-time queue tracking</h3>
        <p>Watch your job move from queued, printing, to ready without leaving your seat.</p>
      </article>
      <article class="feature-card">
        <svg class="icon icon-lg icon-accent" aria-hidden="true"><use href="#i-bell"/></svg>
        <h3>Pickup alerts</h3>
        <p>Get alerted the moment your document is ready for pickup.</p>
      </article>
      <article class="feature-card">
        <svg class="icon icon-lg icon-accent" aria-hidden="true"><use href="#i-file"/></svg>
        <h3>Secure uploads</h3>
        <p>Files are validated, renamed, and stored safely for shop staff only.</p>
      </article>
      <article class="feature-card">
        <svg class="icon icon-lg icon-accent" aria-hidden="true"><use href="#i-check"/></svg>
        <h3>Less crowding</h3>
        <p>Students send files ahead, so the shop serves more people with shorter lines.</p>
      </article>
    </div>
  </div>
</section>
<section class="section cta-section">
  <div class="container cta-card">
    <h2>Ready to skip the line?</h2>
    <p>Create a free account and queue your first print in under a minute.</p>
    <a class="btn btn-primary btn-lg" href="<?= e(BASE_URL) ?>/auth/register.php">Create account<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
  </div>
</section>
<?php require_once __DIR__ . '/components/footer.php'; ?>