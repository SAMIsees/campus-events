<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$email = strtolower(trim((string) ($_GET['email'] ?? '')));
$registrations = [];
if ($email !== '') {
    $stmt = db()->prepare(
        'SELECT r.*, e.title, e.event_date, e.start_time, e.location, e.category
           FROM registrations r
           JOIN events e ON e.id = r.event_id
          WHERE LOWER(r.email) = ?
          ORDER BY e.event_date DESC, r.registered_at DESC'
    );
    $stmt->execute([$email]);
    $registrations = $stmt->fetchAll();
}

$pageTitle = 'My tickets · CampusPulse';
$activeNav = 'tickets';
require __DIR__ . '/includes/header.php';
?>
<section class="lookup-shell">
  <div class="container">
    <div class="lookup-heading">
      <p class="eyebrow">Your registrations</p>
      <h1>Find my tickets</h1>
      <p>Enter the email you used when registering. We will show every ticket linked to it, including cancelled ones.</p>
    </div>

    <form class="lookup-form" method="get" action="<?= e(url('my-registrations.php')) ?>">
      <label class="sr-only" for="lookup-email">Email address</label>
      <input id="lookup-email" type="email" name="email" value="<?= e($email) ?>" placeholder="you@example.edu" required>
      <button class="btn btn-primary" type="submit">Find tickets</button>
    </form>

    <?php if ($email !== ''): ?>
      <div class="lookup-results">
        <div class="results-heading">
          <h2><?= e((string) count($registrations)) ?> ticket<?= count($registrations) === 1 ? '' : 's' ?> for <?= e($email) ?></h2>
          <a class="text-link" href="<?= e(url('index.php#events')) ?>">Browse events →</a>
        </div>

        <?php if ($registrations): ?>
          <div class="ticket-list">
            <?php foreach ($registrations as $reg): ?>
              <article class="ticket-row <?= $reg['status'] === 'cancelled' ? 'is-cancelled' : '' ?>">
                <div class="ticket-date">
                  <strong><?= e(date('d', strtotime($reg['event_date']))) ?></strong>
                  <span><?= e(strtoupper(date('M', strtotime($reg['event_date'])))) ?></span>
                </div>
                <div class="ticket-row-main">
                  <span class="status-badge <?= $reg['status'] === 'registered' ? 'status-open' : 'status-muted' ?>">
                    <?php if ($reg['status'] === 'registered'): ?><span class="status-dot"></span><?php endif; ?>
                    <?= $reg['status'] === 'registered' ? 'Confirmed' : 'Cancelled' ?>
                  </span>
                  <h3><a href="<?= e(url('event.php?id=' . $reg['event_id'])) ?>"><?= e($reg['title']) ?></a></h3>
                  <p><?= e(format_date($reg['event_date'])) ?> · <?= e(format_time($reg['start_time'])) ?> · <?= e($reg['location']) ?></p>
                  <p class="ticket-row-code">Ticket <strong><?= e($reg['ticket_code']) ?></strong></p>
                </div>
                <div class="ticket-row-actions">
                  <a class="btn btn-ghost btn-small" href="<?= e(url('ticket.php?code=' . urlencode($reg['ticket_code']))) ?>">View ticket</a>
                  <?php if ($reg['status'] === 'registered'): ?>
                    <form action="<?= e(url('cancel.php')) ?>" method="post" data-confirm="Cancel this registration? Your seat will be released.">
                      <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="ticket_code" value="<?= e($reg['ticket_code']) ?>">
                      <input type="hidden" name="return_to" value="my">
                      <button class="btn btn-danger-ghost btn-small" type="submit">Cancel</button>
                    </form>
                  <?php endif; ?>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="empty-state empty-state-compact">
            <span class="empty-mark" aria-hidden="true">◇</span>
            <h3>No tickets found for that email.</h3>
            <p>Check the spelling, or register for an event first.</p>
            <a class="btn btn-primary" href="<?= e(url('index.php#events')) ?>">Browse events</a>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
