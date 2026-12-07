<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = db();
$eventId = filter_input(INPUT_GET, 'event_id', FILTER_VALIDATE_INT);
if (!$eventId) {
    $eventId = filter_input(INPUT_POST, 'event_id', FILTER_VALIDATE_INT);
}
if (!$eventId) {
    abort_page(404, 'We could not find that event.');
}
$event = get_event($pdo, (int) $eventId);
if (!$event) {
    abort_page(404, 'We could not find that event.');
}
$left = spots_left($event);
if (event_is_past($event)) {
    flash('error', 'Registration is closed because this event has already started.');
    redirect('event.php?id=' . $event['id']);
}
if ($left === 0) {
    flash('error', 'This event is full. Please choose another event.');
    redirect('event.php?id=' . $event['id']);
}

$errors = [];
$form = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'event_id' => (string) $event['id'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $form = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
        'phone' => normalize_phone((string) ($_POST['phone'] ?? '')),
        'event_id' => (string) ($_POST['event_id'] ?? ''),
    ];
    $consent = isset($_POST['consent']);

    if (mb_strlen($form['name']) < 2 || mb_strlen($form['name']) > 80) {
        $errors[] = 'Enter your full name (2–80 characters).';
    }
    if (!valid_email($form['email'])) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!valid_phone($form['phone'])) {
        $errors[] = 'Enter a valid phone number (7–15 digits).';
    }
    if ($form['event_id'] !== (string) $event['id']) {
        $errors[] = 'The event reference was invalid. Please try again.';
    }
    if (!$consent) {
        $errors[] = 'Please acknowledge how your details will be used.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $lock = $pdo->prepare('SELECT capacity FROM events WHERE id = ? FOR UPDATE');
            $lock->execute([$event['id']]);
            $capacity = (int) $lock->fetchColumn();
            $countStmt = $pdo->prepare('SELECT COUNT(*) FROM registrations WHERE event_id = ? AND status = "registered"');
            $countStmt->execute([$event['id']]);
            if ((int) $countStmt->fetchColumn() >= $capacity) {
                $pdo->rollBack();
                flash('error', 'The last seats were taken while you were registering.');
                redirect('event.php?id=' . $event['id']);
            }

            $ticket = new_ticket_code((int) $event['id']);
            $insert = $pdo->prepare(
                'INSERT INTO registrations (event_id, name, email, phone, ticket_code)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $insert->execute([$event['id'], $form['name'], $form['email'], $form['phone'], $ticket]);
            $pdo->commit();
            flash('success', 'You are registered! Keep your ticket code handy.');
            redirect('ticket.php?code=' . urlencode($ticket));
        } catch (PDOException $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                flash('error', 'That email is already registered for this event.');
                redirect('event.php?id=' . $event['id']);
            }
            throw $exception;
        }
    }
}

$pageTitle = 'Register · ' . $event['title'] . ' · CampusPulse';
require __DIR__ . '/includes/header.php';
?>
<section class="form-shell">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a><span aria-hidden="true">/</span>
      <a href="<?= e(url('event.php?id=' . $event['id'])) ?>"><?= e($event['title']) ?></a><span aria-hidden="true">/</span>
      <span>Register</span>
    </nav>

    <div class="register-layout">
      <aside class="register-summary">
        <div class="summary-media"><img src="<?= e(cover_url($event['cover_image'])) ?>" alt="Cover for <?= e($event['title']) ?>"></div>
        <span class="category-pill"><?= e($event['category']) ?></span>
        <h1><?= e($event['title']) ?></h1>
        <dl class="summary-list">
          <div><dt>Date</dt><dd><?= e(format_date($event['event_date'])) ?></dd></div>
          <div><dt>Time</dt><dd><?= e(format_time($event['start_time'])) ?><?= $event['end_time'] ? ' – ' . e(format_time($event['end_time'])) : '' ?></dd></div>
          <div><dt>Location</dt><dd><?= e($event['location']) ?></dd></div>
          <div><dt>Seats left</dt><dd><?= e((string) $left) ?> of <?= e((string) $event['capacity']) ?></dd></div>
        </dl>
        <a class="text-link text-link-light" href="<?= e(url('event.php?id=' . $event['id'])) ?>">← Back to event details</a>
      </aside>

      <div class="form-card">
        <p class="eyebrow">One quick step</p>
        <h2>Register for this event</h2>
        <p class="form-lead">We only ask for what the organizer needs at check-in. Your details are not shown publicly.</p>

        <?php if ($errors): ?>
          <div class="form-errors" role="alert">
            <strong>Please check the following:</strong>
            <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
          </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('register.php?event_id=' . $event['id'])) ?>" class="stack-form">
          <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="event_id" value="<?= e((string) $event['id']) ?>">

          <div class="field">
            <label for="name">Full name</label>
            <input id="name" name="name" type="text" autocomplete="name" maxlength="80" required value="<?= e($form['name']) ?>" placeholder="e.g. Ayesha Rahman">
          </div>
          <div class="field">
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" autocomplete="email" maxlength="120" required value="<?= e($form['email']) ?>" placeholder="you@example.edu">
            <p class="field-hint">Use the same email later to find or cancel your ticket.</p>
          </div>
          <div class="field">
            <label for="phone">Phone number</label>
            <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="24" required value="<?= e($form['phone']) ?>" placeholder="+880 17XX XXXXXX">
          </div>
          <label class="check-row">
            <input type="checkbox" name="consent" required>
            <span>I understand that my name, email, and phone will be shared with the event organizer for check-in.</span>
          </label>
          <button class="btn btn-primary btn-block" type="submit">Confirm registration <span aria-hidden="true">→</span></button>
          <p class="fine-print">You can cancel anytime from your ticket page.</p>
        </form>
      </div>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
