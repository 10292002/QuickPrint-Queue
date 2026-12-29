<?php
$user = function_exists('current_user') ? current_user() : null;
$base = BASE_URL;
?>
<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light dark">
  <title><?= e($pageTitle ?? 'Home') ?> · QuickPrint Queue</title>
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/style.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/enhance.css">
  <script src="<?= e($base) ?>/assets/js/ux.js" defer></script>
  <script src="<?= e($base) ?>/assets/js/theme.js" defer></script>
  <?php if ($user): ?>
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <?php endif; ?>
</head>

<body data-base="<?= e($base) ?>">
  <a class="skip-link" href="#main">Skip to content</a>
  <svg xmlns="http://www.w3.org/2000/svg" style="display:none">
    <symbol id="i-logo" viewBox="0 0 24 24">
      <path d="M6 9V2h12v7" />
      <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
      <rect x="6" y="14" width="12" height="8" />
    </symbol>
    <symbol id="i-upload" viewBox="0 0 24 24">
      <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
      <polyline points="17 8 12 3 7 8" />
      <line x1="12" y1="3" x2="12" y2="15" />
    </symbol>
    <symbol id="i-bell" viewBox="0 0 24 24">
      <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9" />
      <path d="M13.73 21a2 2 0 0 1-3.46 0" />
    </symbol>
    <symbol id="i-clock" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="10" />
      <polyline points="12 6 12 12 16 14" />
    </symbol>
    <symbol id="i-file" viewBox="0 0 24 24">
      <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
      <polyline points="14 2 14 8 20 8" />
    </symbol>
    <symbol id="i-check" viewBox="0 0 24 24">
      <polyline points="20 6 9 17 4 12" />
    </symbol>
    <symbol id="i-sun" viewBox="0 0 24 24">
      <circle cx="12" cy="12" r="5" />
      <line x1="12" y1="1" x2="12" y2="3" />
      <line x1="12" y1="21" x2="12" y2="23" />
      <line x1="4.22" y1="4.22" x2="5.64" y2="5.64" />
      <line x1="18.36" y1="18.36" x2="19.78" y2="19.78" />
      <line x1="1" y1="12" x2="3" y2="12" />
      <line x1="21" y1="12" x2="23" y2="12" />
      <line x1="4.22" y1="19.78" x2="5.64" y2="18.36" />
      <line x1="18.36" y1="5.64" x2="19.78" y2="4.22" />
    </symbol>
    <symbol id="i-moon" viewBox="0 0 24 24">
      <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
    </symbol>
    <symbol id="i-menu" viewBox="0 0 24 24">
      <line x1="3" y1="6" x2="21" y2="6" />
      <line x1="3" y1="12" x2="21" y2="12" />
      <line x1="3" y1="18" x2="21" y2="18" />
    </symbol>
    <symbol id="i-user" viewBox="0 0 24 24">
      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" />
      <circle cx="12" cy="7" r="4" />
    </symbol>
    <symbol id="i-logout" viewBox="0 0 24 24">
      <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
      <polyline points="16 17 21 12 16 7" />
      <line x1="21" y1="12" x2="9" y2="12" />
    </symbol>
    <symbol id="i-list" viewBox="0 0 24 24">
      <line x1="8" y1="6" x2="21" y2="6" />
      <line x1="8" y1="12" x2="21" y2="12" />
      <line x1="8" y1="18" x2="21" y2="18" />
      <line x1="3" y1="6" x2="3.01" y2="6" />
      <line x1="3" y1="12" x2="3.01" y2="12" />
      <line x1="3" y1="18" x2="3.01" y2="18" />
    </symbol>
    <symbol id="i-arrow" viewBox="0 0 24 24">
      <line x1="5" y1="12" x2="19" y2="12" />
      <polyline points="12 5 19 12 12 19" />
    </symbol>
  </svg>
  <header class="site-header">
    <nav class="nav container" aria-label="Main navigation">
      <a class="brand" href="<?= e($base) ?>/index.php">
        <svg class="icon icon-lg" aria-hidden="true">
          <use href="#i-logo" />
        </svg>
        <span>QuickPrint<span class="brand-accent">Queue</span></span>
      </a>
      <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="nav-links"
        aria-label="Toggle menu">
        <svg class="icon" aria-hidden="true">
          <use href="#i-menu" />
        </svg>
      </button>
      <div class="nav-links" id="nav-links">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'staff'): ?>
            <a class="nav-link" href="<?= e($base) ?>/staff/dashboard.php"><svg class="icon" aria-hidden="true">
                <use href="#i-list" />
              </svg>Queue Board</a>
          <?php else: ?>
            <a class="nav-link" href="<?= e($base) ?>/student/dashboard.php"><svg class="icon" aria-hidden="true">
                <use href="#i-file" />
              </svg>My Prints</a>
          <?php endif; ?>
          <span class="nav-user"><svg class="icon" aria-hidden="true">
              <use href="#i-user" />
            </svg><?= e($user['name']) ?></span>
          <form method="post" action="<?= e($base) ?>/auth/logout.php">
            <?= csrf_field() ?>
            <button class="btn btn-ghost" type="submit"><svg class="icon" aria-hidden="true">
                <use href="#i-logout" />
              </svg>Log out</button>
          </form>
        <?php else: ?>
          <a class="nav-link" href="<?= e($base) ?>/index.php#how">How it works</a>
          <a class="nav-link" href="<?= e($base) ?>/auth/login.php">Log in</a>
          <a class="btn btn-primary" href="<?= e($base) ?>/auth/register.php">Get started</a>
        <?php endif; ?>
        <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false">
          <svg class="icon icon-sun" aria-hidden="true">
            <use href="#i-sun" />
          </svg>
          <svg class="icon icon-moon hidden" aria-hidden="true">
            <use href="#i-moon" />
          </svg>
        </button>
      </div>
    </nav>
  </header>
  <main id="main">
    <?php foreach (flashes() as $f): ?>
      <div class="flash flash-<?= e($f['type']) ?> container" role="status"><?= e($f['message']) ?></div>
    <?php endforeach; ?>