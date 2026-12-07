<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
$stmt = db()->prepare(
    'SELECT r.*, e.title, e.event_date, e.start_time, e.end_time, e.location, e.category, e.cover_image
       FROM registrations r
       JOIN events e ON e.id = r.event_id
      WHERE r.ticket_code = ?'
);
$stmt->execute([$code]);
$registration = $stmt->fetch();
if (!$registration) {
    abort_page(404, 'We could not find that ticket.');
}

$pageTitle = 'Your ticket · ' . $registration['title'] . ' · CampusPulse';
require __DIR__ . '/includes/header.php';
?>
<section class="ticket-shell">
  <div class="container ticket-container">
    <div class="ticket-heading">
      <div>
        <p class="eyebrow">Your ticket</p>
        <h1><?= $registration['status'] === 'registered' ? 'You are in.' : 'This ticket was cancelled.' ?></h1>
        <p class="ticket-sub">Keep this page handy at check-in. Your ticket code is the fastest way in.</p>
      </div>
      <div class="ticket-actions">
        <button class="btn btn-ghost btn-small" type="button" data-print>Print ticket</button>
        <a class="btn btn-ghost btn-small" href="<?= e(url('index.php#events')) ?>">Browse events</a>
      </div>
    </div>

    <article class="ticket <?= $registration['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
      <div class="ticket-main">
        <div class="ticket-topline">
          <span class="brand-name brand-name-dark">Campus<span>Pulse</span></span>
          <span class="status-badge <?= $registration['status'] === 'registered' ? 'status-open' : 'status-muted' ?>">
            <?php if ($registration['status'] === 'registered'): ?><span class="status-dot"></span><?php endif; ?>
            <?= $registration['status'] === 'registered' ? 'Confirmed' : 'Cancelled' ?>
          </span>
        </div>
        <p class="ticket-kicker"><?= e(format_date($registration['event_date'])) ?> · <?= e(format_time($registration['start_time'])) ?></p>
        <h2><?= e($registration['title']) ?></h2>
        <p class="ticket-location"><?= e($registration['location']) ?></p>
        <div class="ticket-details">
          <div><span>Attendee</span><strong><?= e($registration['name']) ?></strong></div>
          <div><span>Email</span><strong><?= e($registration['email']) ?></strong></div>
          <div><span>Phone</span><strong><?= e($registration['phone']) ?></strong></div>
          <div><span>Registered</span><strong><?= e(format_datetime($registration['registered_at'])) ?></strong></div>
        </div>
      </div>

      <div class="ticket-stub">
        <span class="stub-label">Ticket code</span>
        <strong class="ticket-code"><?= e($registration['ticket_code']) ?></strong>
        <div class="stub-rule"></div>
        <span class="stub-label">Seat</span>
        <strong>General admission</strong>
        <div class="stub-mark" aria-hidden="true"><span></span><span></span><span></span></div>
        <p class="stub-note">Show this code at the entrance.</p>
      </div>
    </article>

    <div class="ticket-below">
      <div class="ticket-note-card">
        <span aria-hidden="true">✦</span>
        <div><strong>Before you go</strong><p>Arrive a few minutes early with your student ID. If the event changes, the organizer will contact the email on this ticket.</p></div>
      </div>

      <?php if ($registration['status'] === 'registered'): ?>
        <form action="<?= e(url('cancel.php')) ?>" method="post" class="cancel-form" data-confirm="Cancel this registration? Your seat will be released.">
          <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="ticket_code" value="<?= e($registration['ticket_code']) ?>">
          <input type="hidden" name="return_to" value="ticket">
          <button class="btn btn-danger-ghost" type="submit">Cancel registration</button>
        </form>
      <?php else: ?>
        <div class="cancelled-note">
          <p>Seat released<?= $registration['cancelled_at'] ? ' on ' . e(format_datetime($registration['cancelled_at'])) : '' ?>.</p>
          <a class="btn btn-primary btn-small" href="<?= e(url('register.php?event_id=' . $registration['event_id'])) ?>">Register again</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
