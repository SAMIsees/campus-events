<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_super_admin();

$pdo = db();
$pending = $pdo->query("SELECT * FROM admins WHERE status = 'pending' ORDER BY created_at")->fetchAll();
$approved = $pdo->query("SELECT * FROM admins WHERE status = 'approved' ORDER BY role DESC, name")->fetchAll();
$rejected = $pdo->query("SELECT * FROM admins WHERE status = 'rejected' ORDER BY reviewed_at DESC, id DESC")->fetchAll();

$pageTitle = 'Admin users · CampusPulse Admin';
$adminActive = 'users';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<header class="admin-page-head">
  <div>
    <p class="eyebrow">Access control</p>
    <h1>Admin users</h1>
    <p>Review access requests and decide who is trusted to manage campus events.</p>
  </div>
  <span class="status-badge status-open"><span class="status-dot"></span>You are a super admin</span>
</header>

<section class="admin-section admin-section-card">
  <div class="admin-section-head">
    <div>
      <h2>Requests waiting for approval</h2>
      <p>Only a super admin can approve or reject these accounts.</p>
    </div>
    <span class="status-badge <?= $pending ? 'status-full' : 'status-muted' ?>"><?= e((string) count($pending)) ?> pending</span>
  </div>

  <?php if ($pending): ?>
    <div class="admin-user-list">
      <?php foreach ($pending as $admin): ?>
        <div class="admin-user-row admin-request-row">
          <span class="admin-avatar"><?= e(strtoupper(substr($admin['name'], 0, 1))) ?></span>
          <div class="admin-user-main">
            <strong><?= e($admin['name']) ?> <span class="status-badge status-full">Pending</span></strong>
            <span><?= e($admin['email'] ?: 'No email provided') ?> · requested <?= e(format_datetime($admin['created_at'])) ?></span>
            <?php if ($admin['request_note']): ?><span class="request-note">“<?= e($admin['request_note']) ?>”</span><?php endif; ?>
          </div>
          <div class="request-actions">
            <form action="<?= e(url('admin/user-review.php')) ?>" method="post">
              <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= e((string) $admin['id']) ?>">
              <input type="hidden" name="decision" value="approved">
              <button class="btn btn-primary btn-small" type="submit">Approve</button>
            </form>
            <form action="<?= e(url('admin/user-review.php')) ?>" method="post" data-confirm="Reject this admin request?">
              <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= e((string) $admin['id']) ?>">
              <input type="hidden" name="decision" value="rejected">
              <button class="btn btn-danger-ghost btn-small" type="submit">Reject</button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="muted-copy">No pending requests. New requests appear here after someone submits the admin request form.</p>
  <?php endif; ?>
</section>

<div class="split-grid admin-users-grid">
  <section class="admin-section admin-section-card">
    <div class="admin-section-head">
      <div>
        <h2>Approved administrators</h2>
        <p><?= e((string) count($approved)) ?> account<?= count($approved) === 1 ? '' : 's' ?> can sign in.</p>
      </div>
    </div>
    <div class="admin-user-list">
      <?php foreach ($approved as $admin): ?>
        <div class="admin-user-row">
          <span class="admin-avatar"><?= e(strtoupper(substr($admin['name'], 0, 1))) ?></span>
          <div class="admin-user-main">
            <strong><?= e($admin['name']) ?></strong>
            <span><?= e($admin['email'] ?: 'No email on file') ?> · added <?= e(format_datetime($admin['created_at'])) ?></span>
          </div>
          <?php if ($admin['role'] === 'super_admin'): ?>
            <span class="status-badge status-open">Super admin</span>
          <?php else: ?>
            <span class="status-badge status-muted">Admin</span>
          <?php endif; ?>
          <?php if ((int) $admin['id'] === (int) ($_SESSION['admin_id'] ?? 0)): ?>
            <span class="status-badge status-open">You</span>
          <?php else: ?>
            <form action="<?= e(url('admin/user-delete.php')) ?>" method="post" data-confirm="Remove admin <?= e($admin['name']) ?>?">
              <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="id" value="<?= e((string) $admin['id']) ?>">
              <button class="btn btn-danger-ghost btn-small" type="submit">Remove</button>
            </form>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <aside class="form-card form-card-flat">
    <p class="eyebrow">Direct appointment</p>
    <h2>Add a trusted admin</h2>
    <p class="form-lead">This immediately creates an approved admin. Use it only when you have verified the person outside the site.</p>
    <form class="stack-form" method="post" action="<?= e(url('admin/user-create.php')) ?>">
      <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
      <div class="field"><label for="admin-user-name">Name</label><input id="admin-user-name" name="name" type="text" minlength="3" maxlength="40" required placeholder="e.g. samira"></div>
      <div class="field"><label for="admin-user-email">Email <span class="label-optional">optional</span></label><input id="admin-user-email" name="email" type="email" maxlength="120" placeholder="samira@ulab.edu.bd"></div>
      <div class="field"><label for="admin-user-password">Temporary password</label><input id="admin-user-password" name="password" type="password" minlength="8" required placeholder="At least 8 characters"></div>
      <button class="btn btn-primary btn-block" type="submit">Create approved admin</button>
    </form>
    <div class="security-note"><strong>Keep it safe</strong><p>Admin accounts can see attendee names, emails, and phone numbers. Only add people who need that access.</p></div>
  </aside>
</div>

<?php if ($rejected): ?>
  <section class="admin-section admin-section-card">
    <div class="admin-section-head"><div><h2>Rejected requests</h2><p>These accounts cannot sign in. Remove them if you want to allow a new request later.</p></div></div>
    <div class="admin-user-list">
      <?php foreach ($rejected as $admin): ?>
        <div class="admin-user-row">
          <span class="admin-avatar"><?= e(strtoupper(substr($admin['name'], 0, 1))) ?></span>
          <div class="admin-user-main"><strong><?= e($admin['name']) ?></strong><span><?= e($admin['email'] ?: 'No email') ?> · reviewed <?= e(format_datetime($admin['reviewed_at'])) ?></span></div>
          <span class="status-badge status-muted">Rejected</span>
          <form action="<?= e(url('admin/user-delete.php')) ?>" method="post" data-confirm="Delete this rejected request?">
            <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= e((string) $admin['id']) ?>">
            <button class="btn btn-danger-ghost btn-small" type="submit">Delete</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>
