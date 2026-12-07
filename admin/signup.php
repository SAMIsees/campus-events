<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';

if (is_admin()) {
    redirect('admin/index.php');
}

$errors = [];
$form = ['name' => '', 'email' => '', 'note' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'note' => trim((string) ($_POST['note'] ?? '')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['password_confirm'] ?? '');

    if (mb_strlen($form['name']) < 3 || mb_strlen($form['name']) > 40) {
        $errors[] = 'Admin name must be 3–40 characters.';
    }
    if (!valid_email($form['email'])) {
        $errors[] = 'Enter a valid email address.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The password confirmation does not match.';
    }
    if (mb_strlen($form['note']) > 500) {
        $errors[] = 'The reason must be 500 characters or fewer.';
    }

    if (!$errors) {
        $check = db()->prepare('SELECT id FROM admins WHERE name = ? OR email = ?');
        $check->execute([$form['name'], $form['email']]);
        if ($check->fetch()) {
            $errors[] = 'That admin name or email is already in use.';
        }
    }

    if (!$errors) {
        try {
            $stmt = db()->prepare(
                "INSERT INTO admins (name, email, password_hash, role, status, request_note)
                 VALUES (?, ?, ?, 'admin', 'pending', ?)"
            );
            $stmt->execute([
                $form['name'],
                $form['email'],
                password_hash($password, PASSWORD_DEFAULT),
                $form['note'] !== '' ? $form['note'] : null,
            ]);
            flash('success', 'Your admin request was submitted. A super admin must approve it before you can sign in.');
            redirect('admin/login.php');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                $errors[] = 'That admin name or email is already in use.';
            } else {
                throw $exception;
            }
        }
    }
}

$pageTitle = 'Request admin access · CampusPulse';
$bodyClass = 'auth-page';
$activeNav = 'login';
require dirname(__DIR__) . '/includes/header.php';
?>
<section class="auth-shell">
  <div class="auth-art" aria-hidden="true">
    <div class="auth-art-inner">
      <span class="auth-mark"><span></span><span></span><span></span></span>
      <p class="eyebrow eyebrow-light">Supervised access</p>
      <h1>Admin access should be earned, not assumed.</h1>
      <p>Submit a request. A super admin reviews it before the account can sign in.</p>
      <div class="auth-art-card">
        <span>Approval flow</span>
        <strong>Request → Review → Approve</strong>
        <span>Only trusted organizers receive access.</span>
      </div>
    </div>
  </div>

  <div class="auth-panel">
    <div class="auth-card">
      <p class="eyebrow">Admin request</p>
      <h2>Request admin access</h2>
      <p class="form-lead">Your account stays pending until a higher authority approves it.</p>

      <?php if ($errors): ?>
        <div class="form-errors" role="alert">
          <strong>Please check the following:</strong>
          <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('admin/signup.php')) ?>" class="stack-form">
        <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
        <div class="field">
          <label for="signup-name">Admin name</label>
          <input id="signup-name" name="name" type="text" minlength="3" maxlength="40" required value="<?= e($form['name']) ?>" placeholder="e.g. samira">
        </div>
        <div class="field">
          <label for="signup-email">Email address</label>
          <input id="signup-email" name="email" type="email" maxlength="120" required value="<?= e($form['email']) ?>" placeholder="you@ulab.edu.bd">
          <p class="field-hint">Use the email your supervisor can recognize.</p>
        </div>
        <div class="field-row">
          <div class="field">
            <label for="signup-password">Password</label>
            <input id="signup-password" name="password" type="password" minlength="8" required placeholder="At least 8 characters">
          </div>
          <div class="field">
            <label for="signup-confirm">Confirm password</label>
            <input id="signup-confirm" name="password_confirm" type="password" minlength="8" required placeholder="Repeat password">
          </div>
        </div>
        <div class="field">
          <label for="signup-note">Why do you need admin access? <span class="label-optional">optional</span></label>
          <textarea id="signup-note" name="note" rows="3" maxlength="500" placeholder="e.g. I am helping the CSE department run its events."><?= e($form['note']) ?></textarea>
        </div>
        <button class="btn btn-primary btn-block" type="submit">Submit request <span aria-hidden="true">→</span></button>
      </form>

      <p class="auth-footnote">Already approved? <a href="<?= e(url('admin/login.php')) ?>">Sign in</a>.</p>
    </div>
  </div>
</section>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
