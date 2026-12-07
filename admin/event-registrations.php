<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$pdo = db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    abort_page(404, 'We could not find that event.');
}
$event = get_event($pdo, (int) $id);
if (!$event) {
    abort_page(404, 'We could not find that event.');
}
$stmt = $pdo->prepare(
    'SELECT * FROM registrations
      WHERE event_id = ?
      ORDER BY CASE status WHEN "registered" THEN 0 ELSE 1 END, registered_at DESC'
);
$stmt->execute([$event['id']]);
$registrations = $stmt->fetchAll();
$activeCount = count(array_filter($registrations, fn ($row) => $row['status'] === 'registered'));
$cancelledCount = count($registrations) - $activeCount;

$pageTitle = 'Attendees · ' . $event['title'] . ' · CampusPulse Admin';
$adminActive = 'registrations';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<header class="admin-page-head">
  <div>
    <p class="eyebrow">Attendees</p>
    <h1><?= e($event['title']) ?></h1>
    <p><?= e(format_date($event['event_date'])) ?> · <?= e(format_time($event['start_time'])) ?> · <?= e($event['location']) ?></p>
  </div>
  <div class="head-actions">
    <a class="btn btn-ghost" href="<?= e(url('admin/index.php')) ?>">← Dashboard</a>
    <a class="btn btn-ghost" href="<?= e(url('admin/event-form.php?id=' . $event['id'])) ?>">Edit event</a>
    <a class="btn btn-primary" href="<?= e(url('admin/export.php?id=' . $event['id'])) ?>">Download CSV</a>
  </div>
</header>

<div class="stat-grid stat-grid-three">
  <article class="stat-card"><span class="stat-label">Confirmed seats</span><strong><?= e((string) $activeCount) ?></strong><span class="stat-note">of <?= e((string) $event['capacity']) ?> capacity</span></article>
  <article class="stat-card"><span class="stat-label">Cancelled</span><strong><?= e((string) $cancelledCount) ?></strong><span class="stat-note">released registrations</span></article>
  <article class="stat-card stat-card-orange"><span class="stat-label">Seats available</span><strong><?= e((string) max((int) $event['capacity'] - $activeCount, 0)) ?></strong><span class="stat-note">still open to students</span></article>
</div>

<section class="admin-section">
  <div class="admin-section-head"><div><h2>Registration list</h2><p>Attendee contact details and ticket codes.</p></div></div>
  <?php if ($registrations): ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Attendee</th><th>Contact</th><th>Ticket</th><th>Status</th><th>Registered</th><th class="align-right">Action</th></tr></thead>
        <tbody>
        <?php foreach ($registrations as $reg): ?>
          <tr>
            <td><strong><?= e($reg['name']) ?></strong></td>
            <td><span><?= e($reg['email']) ?></span><span class="table-sub"><?= e($reg['phone']) ?></span></td>
            <td><code class="ticket-code-small"><?= e($reg['ticket_code']) ?></code></td>
            <td><span class="status-badge <?= $reg['status'] === 'registered' ? 'status-open' : 'status-muted' ?>"><?= e(ucfirst($reg['status'])) ?></span></td>
            <td><span class="table-sub"><?= e(format_datetime($reg['registered_at'])) ?></span></td>
            <td class="align-right">
              <?php if ($reg['status'] === 'registered'): ?>
                <form action="<?= e(url('cancel.php')) ?>" method="post" data-confirm="Cancel <?= e($reg['name']) ?>'s registration?">
                  <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="ticket_code" value="<?= e($reg['ticket_code']) ?>">
                  <input type="hidden" name="return_to" value="admin_event">
                  <button class="btn btn-danger-ghost btn-small" type="submit">Cancel</button>
                </form>
              <?php else: ?>
                <span class="table-sub">No action</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state empty-state-compact"><span class="empty-mark" aria-hidden="true">◇</span><h3>No registrations yet.</h3><p>Share the event page and seats will start filling up.</p></div>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>
