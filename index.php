<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$pdo = db();
$query = trim((string) ($_GET['q'] ?? ''));
$category = trim((string) ($_GET['category'] ?? ''));
$events = upcoming_events($pdo, $query, $category);
$allUpcoming = upcoming_events($pdo);
$featured = $allUpcoming[0] ?? null;
$categoryList = categories($pdo);
$stats = [
    'events' => count($allUpcoming),
    'registrations' => (int) $pdo->query('SELECT COUNT(*) FROM registrations WHERE status = "registered"')->fetchColumn(),
    'categories' => (int) $pdo->query('SELECT COUNT(DISTINCT category) FROM events')->fetchColumn(),
];

$pageTitle = 'CampusPulse · Find your next campus moment';
$activeNav = 'home';
require __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="hero-glow hero-glow-one" aria-hidden="true"></div>
  <div class="hero-glow hero-glow-two" aria-hidden="true"></div>
  <div class="container hero-grid">
    <div class="hero-copy">
      <p class="eyebrow"><span class="eyebrow-dot"></span> Campus life, collected</p>
      <h1>Find your next <span class="accent-script">campus moment.</span></h1>
      <p class="hero-lead">
        Talks, cultural nights, career labs, matches, and workshops scattered across campus?
        Not anymore. Browse what is coming up, save your seat, and keep every ticket in one place.
      </p>
      <div class="hero-actions">
        <a class="btn btn-primary" href="#events">Browse events <span aria-hidden="true">→</span></a>
        <a class="btn btn-ghost" href="<?= e(url('my-registrations.php')) ?>">Find my tickets</a>
      </div>
      <dl class="hero-stats">
        <div><dt>Upcoming</dt><dd><?= e((string) $stats['events']) ?><span> events</span></dd></div>
        <div><dt>Seats claimed</dt><dd><?= e((string) $stats['registrations']) ?><span> registrations</span></dd></div>
        <div><dt>Variety</dt><dd><?= e((string) $stats['categories']) ?><span> categories</span></dd></div>
      </dl>
    </div>

    <div class="hero-visual">
      <?php if ($featured): ?>
        <a class="featured-card" href="<?= e(url('event.php?id=' . $featured['id'])) ?>">
          <span class="featured-label">Happening soon</span>
          <div class="featured-media">
            <img src="<?= e(cover_url($featured['cover_image'])) ?>" alt="Cover for <?= e($featured['title']) ?>">
          </div>
          <div class="featured-body">
            <p class="featured-date"><?= e(format_date($featured['event_date'])) ?> · <?= e(format_time($featured['start_time'])) ?></p>
            <h2><?= e($featured['title']) ?></h2>
            <p class="featured-location"><?= e($featured['location']) ?></p>
            <span class="featured-link">View event <span aria-hidden="true">↗</span></span>
          </div>
        </a>
        <div class="floating-tag floating-tag-top" aria-hidden="true">
          <span class="tag-icon">✦</span>
          <span>Open to all<br><strong>ULAB students</strong></span>
        </div>
        <div class="floating-tag floating-tag-bottom" aria-hidden="true">
          <span class="tag-number"><?= e((string) $featured['registered_count']) ?></span>
          <span>already<br><strong>registered</strong></span>
        </div>
      <?php else: ?>
        <div class="featured-card featured-empty">
          <span class="featured-label">Coming soon</span>
          <h2>New campus events are being planned.</h2>
          <p>Check back shortly, or sign in as an organizer to publish one.</p>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<section class="events-section" id="events">
  <div class="container">
    <div class="section-heading">
      <div>
        <p class="eyebrow">What's happening</p>
        <h2>Upcoming on campus</h2>
      </div>
      <p class="section-intro"></p>
    </div>

    <div class="event-toolbar">
      <form class="search-form" role="search" action="<?= e(url('index.php')) ?>#events" method="get">
        <label class="sr-only" for="event-search">Search events</label>
        <svg class="search-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
        <input id="event-search" type="search" name="q" value="<?= e($query) ?>" placeholder="Search by event, place, or topic…">
        <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
        <button class="btn btn-small btn-primary" type="submit">Search</button>
      </form>
      <?php if ($query !== '' || $category !== ''): ?>
        <a class="clear-filter" href="<?= e(url('index.php#events')) ?>">Clear filters</a>
      <?php endif; ?>
    </div>

    <div class="category-row" aria-label="Filter by category">
      <a class="category-chip <?= $category === '' ? 'is-active' : '' ?>" href="<?= e(url('index.php' . ($query !== '' ? '?q=' . urlencode($query) : '') . '#events')) ?>">All events</a>
      <?php foreach ($categoryList as $item): ?>
        <?php $chipQuery = array_filter(['category' => $item, 'q' => $query !== '' ? $query : null]); ?>
        <a class="category-chip <?= $category === $item ? 'is-active' : '' ?>" href="<?= e(url('index.php?' . http_build_query($chipQuery) . '#events')) ?>"><?= e($item) ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($events): ?>
      <div class="event-grid">
        <?php foreach ($events as $event): ?>
          <?php $left = spots_left($event); ?>
          <article class="event-card">
            <a class="event-card-media" href="<?= e(url('event.php?id=' . $event['id'])) ?>" tabindex="-1" aria-hidden="true">
              <img src="<?= e(cover_url($event['cover_image'])) ?>" alt="" loading="lazy">
              <span class="date-tile"><strong><?= e(date('d', strtotime($event['event_date']))) ?></strong><span><?= e(strtoupper(date('M', strtotime($event['event_date'])))) ?></span></span>
              <span class="category-pill"><?= e($event['category']) ?></span>
            </a>
            <div class="event-card-body">
              <p class="event-card-kicker"><?= e(format_date($event['event_date'])) ?> · <?= e(format_time($event['start_time'])) ?></p>
              <h3><a href="<?= e(url('event.php?id=' . $event['id'])) ?>"><?= e($event['title']) ?></a></h3>
              <p class="event-card-location">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
                <?= e($event['location']) ?>
              </p>
              <div class="event-card-footer">
                <?php if ($left > 0): ?>
                  <span class="seats-left"><span class="status-dot"></span><?= e((string) $left) ?> seats left</span>
                <?php else: ?>
                  <span class="seats-left is-full"><span class="status-dot"></span>Event full</span>
                <?php endif; ?>
                <a class="text-link" href="<?= e(url('event.php?id=' . $event['id'])) ?>">Details <span aria-hidden="true">→</span></a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <div class="empty-state">
        <span class="empty-mark" aria-hidden="true">✦</span>
        <h3>No events match that search.</h3>
        <p>Try a different keyword or clear the filters to see everything on the calendar.</p>
        <a class="btn btn-primary" href="<?= e(url('index.php#events')) ?>">See all events</a>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="organizer-band">
  <div class="container organizer-inner">
    <div>
      <p class="eyebrow eyebrow-light">For organizers</p>
      <h2>Put your event on the campus map.</h2>
      <p>Create an event, add the cover, and watch registrations arrive in one dashboard.</p>
    </div>
    <a class="btn btn-light" href="<?= e(url('admin/login.php')) ?>">Open admin <span aria-hidden="true">→</span></a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
