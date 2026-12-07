<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    abort_page(404, 'We could not find that event.');
}
$event = get_event($pdo, $id);
if (!$event) {
    abort_page(404, 'We could not find that event.');
}
$left = spots_left($event);
$isPast = event_is_past($event);
$pageTitle = $event['title'] . ' · CampusPulse';
require __DIR__ . '/includes/header.php';
?>
<section class="detail-shell">
  <div class="container">
    <nav class="breadcrumbs" aria-label="Breadcrumb">
      <a href="<?= e(url('index.php')) ?>">Home</a><span aria-hidden="true">/</span>
      <a href="<?= e(url('index.php#events')) ?>">Events</a><span aria-hidden="true">/</span>
      <span><?= e($event['title']) ?></span>
    </nav>

    <div class="detail-hero">
      <div class="detail-media">
        <img src="<?= e(cover_url($event['cover_image'])) ?>" alt="Cover for <?= e($event['title']) ?>">
        <span class="category-pill category-pill-float"><?= e($event['category']) ?></span>
      </div>
      <div class="detail-intro">
        <p class="eyebrow"><?= e(format_date($event['event_date'])) ?></p>
        <h1><?= e($event['title']) ?></h1>
        <p class="detail-deck"><?= e(explode('.', $event['description'])[0]) ?>.</p>
        <div class="detail-meta">
          <div class="meta-block">
            <span class="meta-label">When</span>
            <strong><?= e(format_time($event['start_time'])) ?><?= $event['end_time'] ? ' – ' . e(format_time($event['end_time'])) : '' ?></strong>
            <span><?= e(format_date($event['event_date'])) ?></span>
          </div>
          <div class="meta-block">
            <span class="meta-label">Where</span>
            <strong><?= e($event['location']) ?></strong>
            <span>Campus event</span>
          </div>
        </div>
      </div>
    </div>

    <div class="detail-grid">
      <article class="detail-content">
        <h2>About this event</h2>
        <p class="long-copy"><?= e($event['description']) ?></p>

        <div class="detail-info-grid">
          <div class="info-tile"><span class="info-icon" aria-hidden="true">◷</span><div><span>Time</span><strong><?= e(format_time($event['start_time'])) ?><?= $event['end_time'] ? ' – ' . e(format_time($event['end_time'])) : '' ?></strong></div></div>
          <div class="info-tile"><span class="info-icon" aria-hidden="true">⌖</span><div><span>Location</span><strong><?= e($event['location']) ?></strong></div></div>
          <div class="info-tile"><span class="info-icon" aria-hidden="true">◇</span><div><span>Category</span><strong><?= e($event['category']) ?></strong></div></div>
          <div class="info-tile"><span class="info-icon" aria-hidden="true">#</span><div><span>Event reference</span><strong>EVT-<?= e(sprintf('%03d', $event['id'])) ?></strong></div></div>
        </div>

        <div class="good-to-know">
          <h2>Good to know</h2>
          <ul>
            <li>Bring your student ID and your ticket code.</li>
            <li>Registration is free unless the organizer says otherwise.</li>
            <li>Need to change plans? You can cancel from your ticket page.</li>
          </ul>
        </div>
      </article>

      <aside class="detail-sidebar">
        <div class="register-card">
          <?php if ($isPast): ?>
            <span class="status-badge status-muted">Event ended</span>
            <h2>Registration closed</h2>
            <p>This event has already started. Browse the calendar for something else coming up.</p>
            <a class="btn btn-primary btn-block" href="<?= e(url('index.php#events')) ?>">Find another event</a>
          <?php elseif ($left === 0): ?>
            <span class="status-badge status-full">Full house</span>
            <h2>This event is full</h2>
            <p>All seats are claimed. Check the calendar for another event with open registration.</p>
            <a class="btn btn-primary btn-block" href="<?= e(url('index.php#events')) ?>">Browse events</a>
          <?php else: ?>
            <span class="status-badge status-open"><span class="status-dot"></span>Registration open</span>
            <h2>Save your seat</h2>
            <p>Register in under a minute. You will get a ticket code to show at the door.</p>
            <div class="seat-progress">
              <div class="seat-progress-head"><span><?= e((string) $event['registered_count']) ?> registered</span><span><?= e((string) $left) ?> left</span></div>
              <div class="progress-track" role="img" aria-label="<?= e((string) $event['registered_count']) ?> of <?= e((string) $event['capacity']) ?> seats filled">
                <span style="width: <?= e((string) round(((int) $event['registered_count'] / (int) $event['capacity']) * 100, 1)) ?>%"></span>
              </div>
            </div>
            <a class="btn btn-primary btn-block" href="<?= e(url('register.php?event_id=' . $event['id'])) ?>">Register now <span aria-hidden="true">→</span></a>
          <?php endif; ?>
          <p class="fine-print">Free for ULAB students · Ticket delivered instantly</p>
        </div>

        <div class="share-card">
          <span class="share-mark" aria-hidden="true">✦</span>
          <div><strong>Bring a friend?</strong><p>Share this event with your class group.</p></div>
          <button class="share-button" type="button" data-copy-link>Copy link</button>
        </div>
      </aside>
    </div>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
