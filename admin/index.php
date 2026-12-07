<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$pdo = db();
$today = date('Y-m-d');
$stats = [
    'upcoming' => (int) $pdo->query("SELECT COUNT(*) FROM events WHERE event_date >= CURDATE()")->fetchColumn(),
    'registrations' => (int) $pdo->query("SELECT COUNT(*) FROM registrations WHERE status = 'registered'")->fetchColumn(),
    'seats' => (int) $pdo->query("SELECT COALESCE(SUM(capacity), 0) FROM events WHERE event_date >= CURDATE()")->fetchColumn(),
    'admins' => (int) $pdo->query('SELECT COUNT(*) FROM admins')->fetchColumn(),
];
$events = $pdo->query(
    'SELECT e.*,
            (SELECT COUNT(*) FROM registrations r
              WHERE r.event_id = e.id AND r.status = "registered") AS registered_count
       FROM events e
      WHERE e.event_date >= CURDATE()
      ORDER BY e.event_date, e.start_time'
)->fetchAll();
$recent = $pdo->query(
    'SELECT r.*, e.title
       FROM registrations r
       JOIN events e ON e.id = r.event_id
      ORDER BY r.registered_at DESC, r.id DESC
      LIMIT 8'
)->fetchAll();

$pageTitle = 'Dashboard · CampusPulse Admin';
$adminActive = 'dashboard';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<header class="admin-page-head">
  <div>
    <p class="eyebrow">Overview</p>
    <h1>Dashboard</h1>
    <p>Everything happening across the campus calendar, at a glance.</p>
  </div>
  <a class="btn btn-primary" href="<?= e(url('admin/event-form.php')) ?>">＋ New event</a>
</header>

<div class="stat-grid">
  <article class="stat-card stat-card-dark"><span class="stat-label">Upcoming events</span><strong><?= e((string) $stats['upcoming']) ?></strong><span class="stat-note">on the public calendar</span></article>
  <article class="stat-card"><span class="stat-label">Active registrations</span><strong><?= e((string) $stats['registrations']) ?></strong><span class="stat-note">seats currently claimed</span></article>
  <article class="stat-card"><span class="stat-label">Total capacity</span><strong><?= e((string) $stats['seats']) ?></strong><span class="stat-note">across upcoming events</span></article>
  <article class="stat-card stat-card-orange"><span class="stat-label">Admin accounts</span><strong><?= e((string) $stats['admins']) ?></strong><span class="stat-note">people who can publish</span></article>
</div>

<section class="admin-section">
  <div class="admin-section-head">
    <div><h2>Upcoming events</h2><p>Edit details, check attendees, or remove an event.</p></div>
    <a class="text-link" href="<?= e(url('index.php#events')) ?>">View public page →</a>
  </div>
  <?php if ($events): ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Event</th><th>Date &amp; time</th><th>Seats</th><th class="align-right">Actions</th></tr></thead>
        <tbody>
        <?php foreach ($events as $event): ?>
          <tr>
            <td>
              <div class="table-event">
                <img src="<?= e(cover_url($event['cover_image'])) ?>" alt="">
                <div><strong><?= e($event['title']) ?></strong><span><?= e($event['location']) ?> · <?= e($event['category']) ?></span></div>
              </div>
            </td>
            <td><strong><?= e(format_date($event['event_date'])) ?></strong><span class="table-sub"><?= e(format_time($event['start_time'])) ?></span></td>
            <td>
              <div class="mini-progress">
                <span><?= e((string) $event['registered_count']) ?> / <?= e((string) $event['capacity']) ?></span>
                <div class="progress-track"><span style="width: <?= e((string) round(((int) $event['registered_count'] / (int) $event['capacity']) * 100, 1)) ?>%"></span></div>
              </div>
            </td>
            <td class="align-right">
              <div class="table-actions">
                <a class="icon-button" href="<?= e(url('admin/event-registrations.php?id=' . $event['id'])) ?>" title="View attendees">◇</a>
                <a class="icon-button" href="<?= e(url('admin/event-form.php?id=' . $event['id'])) ?>" title="Edit event">✎</a>
                <a class="icon-button" href="<?= e(url('event.php?id=' . $event['id'])) ?>" title="View public page">↗</a>
                <form action="<?= e(url('admin/event-delete.php')) ?>" method="post" data-confirm="Delete this event and all of its registrations?">
                  <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
                  <input type="hidden" name="id" value="<?= e((string) $event['id']) ?>">
                  <button class="icon-button icon-button-danger" type="submit" title="Delete event">×</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?>
    <div class="empty-state empty-state-compact"><span class="empty-mark" aria-hidden="true">◇</span><h3>No upcoming events yet.</h3><p>Create the first event and it will appear on the public calendar.</p><a class="btn btn-primary" href="<?= e(url('admin/event-form.php')) ?>">Add an event</a></div>
  <?php endif; ?>
</section>

<section class="admin-section">
  <div class="admin-section-head">
    <div><h2>Recent registrations</h2><p>The latest attendees across every event.</p></div>
    <a class="text-link" href="<?= e(url('admin/registrations.php')) ?>">All registrations →</a>
  </div>
  <?php if ($recent): ?>
    <div class="activity-list">
      <?php foreach ($recent as $reg): ?>
        <div class="activity-item">
          <span class="activity-avatar"><?= e(strtoupper(substr($reg['name'], 0, 1))) ?></span>
          <div class="activity-main"><strong><?= e($reg['name']) ?></strong><span><?= e($reg['title']) ?></span></div>
          <span class="status-badge <?= $reg['status'] === 'registered' ? 'status-open' : 'status-muted' ?>"><?= $reg['status'] === 'registered' ? 'Registered' : 'Cancelled' ?></span>
          <span class="activity-time"><?= e(format_datetime($reg['registered_at'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <p class="muted-copy">No registrations yet.</p>
  <?php endif; ?>
</section>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>
