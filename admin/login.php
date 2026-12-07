<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (is_admin()) {
    redirect('admin/index.php');
}

$name = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $name = trim((string) ($_POST['name'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $stmt = db()->prepare('SELECT * FROM admins WHERE name = ?');
    $stmt->execute([$name]);
    $admin = $stmt->fetch();
    if ($admin && password_verify($password, $admin['password_hash'])) {
        if ($admin['status'] === 'pending') {
            flash('error', 'Your admin request is still waiting for a super admin to approve it.');
        } elseif ($admin['status'] === 'rejected') {
            flash('error', 'Your admin request was not approved. Contact the organizer who manages admin access.');
        } else {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = (int) $admin['id'];
            $_SESSION['admin_name'] = $admin['name'];
            $_SESSION['admin_role'] = $admin['role'];
            flash('success', 'Welcome back, ' . $admin['name'] . '.');
            redirect('admin/index.php');
        }
    } else {
        flash('error', 'Incorrect admin name or password.');
    }
}

$pageTitle = 'Admin login · CampusPulse';
$bodyClass = 'auth-page';
$activeNav = 'login';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="auth-shell">
  <div class="auth-art" aria-hidden="true">
    <div class="auth-art-inner">
      <span class="auth-mark"><span></span><span></span><span></span></span>
      <p class="eyebrow eyebrow-light">Organizer access</p>
      <h1>Keep the campus calendar moving.</h1>
      <p>Publish events, manage seats, and see who is coming.</p>
      <div class="auth-art-card">
        <span>Next up</span>
        <strong>Cultural Night</strong>
        <span>250 seats · Open amphitheatre</span>
      </div>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-card">
      <p class="eyebrow">Admin login</p>
      <h2>Welcome back</h2>
      <p class="form-lead">Sign in with your organizer account to manage campus events.</p>

      <form method="post" action="<?= e(url('admin/login.php')) ?>" class="stack-form">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field">
          <label for="admin-name">Admin name</label>
          <input id="admin-name" name="name" type="text" autocomplete="username" required placeholder="admin" value="<?= e($name) ?>">
        </div>
        <div class="field">
          <label for="admin-password">Password</label>
          <input id="admin-password" name="password" type="password" autocomplete="current-password" required placeholder="••••••••">
        </div>
        <button class="btn btn-primary btn-block" type="submit">Sign in <span aria-hidden="true">→</span></button>
      </form>

      <p class="auth-footnote">Students do not need an account to register for events. <a href="<?= e(url('index.php#events')) ?>">Go to events</a>.</p>
      <p class="auth-footnote">Need organizer access? <a href="<?= e(url('admin/signup.php')) ?>">Request an admin account</a>.</p>    </div>
  </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
