<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$status = trim((string) ($_GET['status'] ?? ''));
if (!in_array($status, ['registered', 'cancelled'], true)) {
    $status = '';
}
$sql = 'SELECT r.*, e.title, e.event_date, e.start_time
          FROM registrations r
          JOIN events e ON e.id = r.event_id';
$params = [];
if ($status !== '') {
    $sql .= ' WHERE r.status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY r.registered_at DESC, r.id DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$registrations = $stmt->fetchAll();

$pageTitle = 'Registrations · CampusPulse Admin';
$adminActive = 'registrations';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<header class="admin-page-head">
  <div><p class="eyebrow">Across all events</p><h1>Registrations</h1><p>Every seat claimed, cancelled, or waiting at the door.</p></div>
  <a class="btn btn-primary" href="<?= e(url('admin/event-form.php')) ?>">＋ New event</a>
</header>

<div class="filter-tabs" role="tablist" aria-label="Registration status">
  <a class="<?= $status === '' ? 'is-active' : '' ?>" href="<?= e(url('admin/registrations.php')) ?>">All</a>
  <a class="<?= $status === 'registered' ? 'is-active' : '' ?>" href="<?= e(url('admin/registrations.php?status=registered')) ?>">Registered</a>
  <a class="<?= $status === 'cancelled' ? 'is-active' : '' ?>" href="<?= e(url('admin/registrations.php?status=cancelled')) ?>">Cancelled</a>
</div>

<section class="admin-section">
  <?php if ($registrations): ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Attendee</th><th>Event</th><th>Ticket</th><th>Status</th><th>Registered</th><th class="align-right">Action</th></tr></thead>
        <tbody>
        <?php foreach ($registrations as $reg): ?>
          <tr>
            <td><strong><?= e($reg['name']) ?></strong><span class="table-sub"><?= e($reg['email']) ?></span></td>
            <td><a class="table-link" href="<?= e(url('admin/event-registrations.php?id=' . $reg['event_id'])) ?>"><?= e($reg['title']) ?></a><span class="table-sub"><?= e(format_date($reg['event_date'])) ?></span></td>
            <td><code class="ticket-code-small"><?= e($reg['ticket_code']) ?></code></td>
            <td><span class="status-badge <?= $reg['status'] === 'registered' ? 'status-open' : 'status-muted' ?>"><?= e(ucfirst($reg['status'])) ?></span></td>
            <td><span class="table-sub"><?= e(format_datetime($reg['registered_at'])) ?></span></td>
            <td class="align-right">
              <?php if ($reg['status'] === 'registered'): ?>
                <form action="<?= e(url('cancel.php')) ?>" method="post" data-confirm="Cancel <?= e($reg['name']) ?>'s registration?">
                  <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="ticket_code" value="<?= e($reg['ticket_code']) ?>">
                  <input type="hidden" name="return_to" value="admin_registrations">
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
    <div class="empty-state empty-state-compact"><span class="empty-mark" aria-hidden="true">◇</span><h3>No registrations here.</h3><p>Try another filter or create an event to start collecting attendees.</p></div>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>
