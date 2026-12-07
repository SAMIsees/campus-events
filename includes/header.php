<?php
$pageTitle = $pageTitle ?? 'CampusPulse · Campus events, all in one place';
$bodyClass = $bodyClass ?? '';
$activeNav = $activeNav ?? '';
$messages = flashes();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="CampusPulse brings campus events, registration, and tickets into one place.">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" href="<?= e(asset('images/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
  <a class="skip-link" href="#main-content">Skip to content</a>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="<?= e(url('index.php')) ?>" aria-label="CampusPulse home">
        <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
        <span class="brand-name">Campus<span>Pulse</span></span>
      </a>

      <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-nav">
        <span class="sr-only">Toggle navigation</span>
        <span></span><span></span><span></span>
      </button>

      <nav class="site-nav" id="primary-nav" aria-label="Main navigation">
        <a href="<?= e(url('index.php')) ?>" class="<?= $activeNav === 'home' ? 'is-active' : '' ?>">Home</a>
        <a href="<?= e(url('index.php#events')) ?>">Events</a>
        <a href="<?= e(url('my-registrations.php')) ?>" class="<?= $activeNav === 'tickets' ? 'is-active' : '' ?>">My tickets</a>
        <?php if (is_admin()): ?>
          <a href="<?= e(url('admin/index.php')) ?>" class="<?= $activeNav === 'admin' ? 'is-active' : '' ?>">Dashboard</a>
          <form action="<?= e(url('admin/logout.php')) ?>" method="post" class="nav-form">
            <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
            <button type="submit" class="nav-link-button">Sign out</button>
          </form>
        <?php else: ?>
          <a href="<?= e(url('admin/login.php')) ?>" class="nav-admin <?= $activeNav === 'login' ? 'is-active' : '' ?>">Admin login</a>
        <?php endif; ?>
      </nav>
    </div>
  </header>

  <div class="flash-region" aria-live="polite">
    <div class="container">
      <?php foreach ($messages as $message): ?>
        <div class="flash flash-<?= e($message['type']) ?>" role="status">
          <span><?= e($message['message']) ?></span>
          <button type="button" class="flash-close" aria-label="Dismiss notification">×</button>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <main id="main-content">
