<?php
$pageTitle = $pageTitle ?? 'Admin · CampusPulse';
$adminActive = $adminActive ?? '';
$activeNav = 'admin';
require __DIR__ . '/header.php';
?>
<div class="admin-shell container-wide">
  <aside class="admin-sidebar">
    <div class="admin-side-head"><span class="status-dot"></span> Organizer workspace</div>
    <div class="admin-profile">
      <span class="admin-avatar"><?= e(strtoupper(substr(admin_name(), 0, 1))) ?></span>
      <div>
        <strong><?= e(admin_name()) ?></strong>
        <span><?= is_super_admin() ? 'Super administrator' : 'Administrator' ?></span>
      </div>
    </div>
    <nav class="admin-nav" aria-label="Admin navigation">
      <a href="<?= e(url('admin/index.php')) ?>" class="<?= $adminActive === 'dashboard' ? 'is-active' : '' ?>"><span aria-hidden="true">▦</span> Dashboard</a>
      <a href="<?= e(url('admin/event-form.php')) ?>" class="<?= $adminActive === 'event-form' ? 'is-active' : '' ?>"><span aria-hidden="true">＋</span> Add event</a>
      <a href="<?= e(url('admin/registrations.php')) ?>" class="<?= $adminActive === 'registrations' ? 'is-active' : '' ?>"><span aria-hidden="true">◇</span> Registrations</a>
      <?php if (is_super_admin()): ?>
        <a href="<?= e(url('admin/users.php')) ?>" class="<?= $adminActive === 'users' ? 'is-active' : '' ?>"><span aria-hidden="true">◉</span> Admin users</a>
      <?php endif; ?>
    </nav>
    <div class="admin-side-foot">
      <a href="<?= e(url('index.php')) ?>">↗ View public site</a>
      <form action="<?= e(url('admin/logout.php')) ?>" method="post">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <button type="submit">Sign out</button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
