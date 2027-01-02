<?php
$user = function_exists('current_user') ? current_user() : null;
$base = BASE_URL;
$icons = [
  'logo' => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>',
  'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M17 8l-5-5-5 5M12 3v12"/>',
  'bell' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
  'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
  'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
  'check' => '<path d="M20 6L9 17l-5-5"/>',
  'sun' => '<circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/>',
  'moon' => '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>',
  'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
  'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
  'user' => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
  'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
  'list' => '<path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>',
  'arrow' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
  'globe' => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2c3 3 4 6 4 10s-1 7-4 10c-3-3-4-6-4-10s1-7 4-10z"/>',
];
$icon = static fn(string $name, string $class = 'icon'): string => '<svg class="' . $class . '" aria-hidden="true"><use href="#i-' . $name . '"/></svg>';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="color-scheme" content="light dark">
  <title><?= e($pageTitle ?? 'Home') ?> · QuickPrint Queue</title>
  <link rel="icon" type="image/svg+xml" href="<?= e($base) ?>/assets/img/favicon.svg">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/app.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/features.css">
  <link rel="stylesheet" href="<?= e($base) ?>/assets/css/auth.css">
  <script src="<?= e($base) ?>/assets/js/app.js" defer></script>
  <script src="<?= e($base) ?>/assets/js/features.js" defer></script>
  <?php if ($user && $user['role'] === 'staff'): ?>
    <link rel="stylesheet" href="<?= e($base) ?>/assets/css/history.css">
    <script src="<?= e($base) ?>/assets/js/history.js" defer></script>
  <?php endif; ?>
  <?php if ($user): ?>
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
  <?php endif; ?>
</head>
<body data-base="<?= e($base) ?>">
  <a class="skip-link" href="#main">Skip to content</a>
  <svg xmlns="http://www.w3.org/2000/svg" class="hidden">
    <?php foreach ($icons as $name => $shape): ?>
      <symbol id="i-<?= $name ?>" viewBox="0 0 24 24"><?= $shape ?></symbol>
    <?php endforeach; ?>
  </svg>
  <header class="site-header">
    <nav class="nav container" aria-label="Main navigation">
      <a class="brand" href="<?= e($base) ?>/index.php"><?= $icon('logo', 'icon icon-lg') ?><span>QuickPrint<span
        class="brand-accent">Queue</span></span></a>
      <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="nav-links"
        aria-label="Toggle menu">
        <?= $icon('menu', 'icon icon-open') ?><?= $icon('close', 'icon icon-close') ?>
      </button>
      <div class="nav-links" id="nav-links">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'staff'): ?>
            <button class="nav-user" type="button" data-history><?= $icon('list') ?>Claimed History</button>
            <a class="nav-link" href="<?= e($base) ?>/staff/users.php"><?= $icon('user') ?>Users</a>
          <?php endif; ?>
          <a class="nav-link" href="<?= e($base) ?>/account/notifications.php"><?= $icon('bell') ?>Notifications</a>
          <button class="nav-user" type="button"
            data-open="profile-modal"><?= $icon('user') ?><?= e($user['name']) ?></button>
          <form method="post" action="<?= e($base) ?>/auth/logout.php">
          <?= csrf_field() ?>
            <button class="btn btn-ghost" type="submit"><?= $icon('logout') ?>Log out</button>
          </form>
        <?php else: ?>
          <a class="nav-link" href="<?= e($base) ?>/index.php#how">How it works</a>
          <a class="nav-link" href="<?= e($base) ?>/auth/login.php">Log in</a>
          <a class="btn btn-primary" href="<?= e($base) ?>/auth/register.php">Get started</a>
        <?php endif; ?>
        <button class="theme-toggle" type="button" data-theme-toggle aria-label="Toggle dark mode" aria-pressed="false">
          <?= $icon('sun', 'icon icon-sun') ?><?= $icon('moon', 'icon icon-moon hidden') ?>
        </button>
      </div>
    </nav>
  </header>
  <main id="main">
    <?php foreach (flashes() as $f): ?>
      <div class="flash flash-<?= e($f['type']) ?> container" role="status"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
