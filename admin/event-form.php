<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$pdo = db();
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: null;
$event = $id ? get_event($pdo, (int) $id) : null;
if ($id && !$event) {
    abort_page(404, 'We could not find that event.');
}
$editing = $event !== null;
$errors = [];
$form = $event ? [
    'title' => $event['title'],
    'description' => $event['description'],
    'event_date' => $event['event_date'],
    'start_time' => substr((string) $event['start_time'], 0, 5),
    'end_time' => $event['end_time'] ? substr((string) $event['end_time'], 0, 5) : '',
    'location' => $event['location'],
    'category' => $event['category'],
    'capacity' => (string) $event['capacity'],
    'cover_image' => $event['cover_image'] ?? '',
] : [
    'title' => '', 'description' => '', 'event_date' => date('Y-m-d'),
    'start_time' => '10:00', 'end_time' => '', 'location' => '',
    'category' => 'Campus', 'capacity' => '100', 'cover_image' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    foreach (['title', 'description', 'event_date', 'start_time', 'end_time', 'location', 'category', 'capacity'] as $key) {
        $form[$key] = trim((string) ($_POST[$key] ?? ''));
    }
    $form['category'] = $form['category'] !== '' ? $form['category'] : 'Campus';

    if ($form['title'] === '') {
        $errors[] = 'Event name is required.';
    } elseif (mb_strlen($form['title']) > 120) {
        $errors[] = 'Event name must be 120 characters or fewer.';
    }
    if ($form['description'] === '') {
        $errors[] = 'A short description is required.';
    }
    if ($form['location'] === '') {
        $errors[] = 'Location is required.';
    }
    if (mb_strlen($form['category']) > 40) {
        $errors[] = 'Category must be 40 characters or fewer.';
    }

    $dateObject = DateTimeImmutable::createFromFormat('!Y-m-d', $form['event_date']);
    if (!$dateObject || $dateObject->format('Y-m-d') !== $form['event_date']) {
        $errors[] = 'Pick a valid event date.';
    }
    $startObject = DateTimeImmutable::createFromFormat('!H:i', $form['start_time']);
    if (!$startObject || $startObject->format('H:i') !== $form['start_time']) {
        $errors[] = 'Pick a valid start time.';
        $startObject = null;
    }
    if ($form['end_time'] !== '') {
        $endObject = DateTimeImmutable::createFromFormat('!H:i', $form['end_time']);
        if (!$endObject || $endObject->format('H:i') !== $form['end_time']) {
            $errors[] = 'Pick a valid end time.';
        } elseif ($startObject && $endObject <= $startObject) {
            $errors[] = 'End time must be after the start time.';
        }
    }

    $capacity = filter_var($form['capacity'], FILTER_VALIDATE_INT);
    if ($capacity === false || $capacity < 1 || $capacity > 10000) {
        $errors[] = 'Capacity must be a whole number between 1 and 10,000.';
    }

    $coverPath = $event['cover_image'] ?? null;
    $coverFile = $_FILES['cover'] ?? null;
    $hasNewCover = $coverFile && ($coverFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if (!$errors && $hasNewCover) {
        try {
            $coverPath = save_cover($coverFile);
        } catch (RuntimeException $exception) {
            $errors[] = $exception->getMessage();
        }
    }

    if (!$errors) {
        if ($editing) {
            $oldCover = $event['cover_image'];
            $stmt = $pdo->prepare(
                'UPDATE events SET title = ?, description = ?, event_date = ?, start_time = ?,
                        end_time = ?, location = ?, category = ?, capacity = ?, cover_image = ?
                  WHERE id = ?'
            );
            $stmt->execute([
                $form['title'], $form['description'], $form['event_date'], $form['start_time'],
                $form['end_time'] !== '' ? $form['end_time'] : null, $form['location'],
                $form['category'], $capacity, $coverPath, $event['id'],
            ]);
            if ($oldCover && $oldCover !== $coverPath) {
                delete_uploaded_cover($oldCover);
            }
            flash('success', 'Event updated successfully.');
            redirect('admin/event-registrations.php?id=' . $event['id']);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO events (title, description, event_date, start_time, end_time, location, category, capacity, cover_image)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $form['title'], $form['description'], $form['event_date'], $form['start_time'],
            $form['end_time'] !== '' ? $form['end_time'] : null, $form['location'],
            $form['category'], $capacity, $coverPath,
        ]);
        flash('success', 'Event created successfully.');
        redirect('admin/index.php');
    }

    foreach ($errors as $error) {
        flash('error', $error);
    }
    $form['cover_image'] = $coverPath ?? '';
}

$pageTitle = ($editing ? 'Edit event' : 'New event') . ' · CampusPulse Admin';
$adminActive = 'event-form';
require dirname(__DIR__) . '/includes/admin_header.php';
?>
<header class="admin-page-head">
  <div>
    <p class="eyebrow"><?= $editing ? 'Update details' : 'Publish something new' ?></p>
    <h1><?= $editing ? 'Edit event' : 'Create an event' ?></h1>
    <p><?= $editing ? 'Changes go live on the public calendar immediately.' : 'Fill in the details students need to decide and register.' ?></p>
  </div>
  <a class="btn btn-ghost" href="<?= e(url('admin/index.php')) ?>">← Back to dashboard</a>
</header>

<?php if ($errors): ?>
  <div class="form-errors" role="alert">
    <strong>Please fix these before saving:</strong>
    <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
  </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="event-form" action="<?= e(url('admin/event-form.php' . ($editing ? '?id=' . $event['id'] : ''))) ?>">
  <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
  <div class="event-form-main">
    <section class="form-card form-card-flat">
      <div class="form-section-head"><span class="form-section-number">01</span><div><h2>The basics</h2><p>What is happening, and why should students come?</p></div></div>
      <div class="field">
        <label for="title">Event name</label>
        <input id="title" name="title" type="text" maxlength="120" required value="<?= e($form['title']) ?>" placeholder="e.g. ULAB Tech Summit 2026">
      </div>
      <div class="field">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="6" required placeholder="Tell students what to expect, who it is for, and what to bring…"><?= e($form['description']) ?></textarea>
      </div>
      <div class="field-row">
        <div class="field">
          <label for="category">Category</label>
          <input id="category" name="category" type="text" maxlength="40" list="category-list" value="<?= e($form['category']) ?>" placeholder="Technology">
          <datalist id="category-list"><option value="Technology"><option value="Culture"><option value="Career"><option value="Sports"><option value="Workshop"><option value="Campus"></datalist>
        </div>
        <div class="field">
          <label for="capacity">Capacity</label>
          <input id="capacity" name="capacity" type="number" min="1" max="10000" required value="<?= e($form['capacity']) ?>">
        </div>
      </div>
    </section>

    <section class="form-card form-card-flat">
      <div class="form-section-head"><span class="form-section-number">02</span><div><h2>When and where</h2><p>Students see this on the card and the event page.</p></div></div>
      <div class="field-row field-row-three">
        <div class="field"><label for="event_date">Date</label><input id="event_date" name="event_date" type="date" required value="<?= e($form['event_date']) ?>"></div>
        <div class="field"><label for="start_time">Start time</label><input id="start_time" name="start_time" type="time" required value="<?= e($form['start_time']) ?>"></div>
        <div class="field"><label for="end_time">End time <span class="label-optional">optional</span></label><input id="end_time" name="end_time" type="time" value="<?= e($form['end_time']) ?>"></div>
      </div>
      <div class="field"><label for="location">Location</label><input id="location" name="location" type="text" required value="<?= e($form['location']) ?>" placeholder="e.g. Auditorium, Campus A"></div>
    </section>

    <section class="form-card form-card-flat">
      <div class="form-section-head"><span class="form-section-number">03</span><div><h2>Cover image</h2><p>PNG, JPG, WEBP, or GIF. Maximum 4 MB.</p></div></div>
      <div class="cover-upload">
        <div class="cover-preview" data-cover-preview>
          <?php if ($form['cover_image']): ?><img src="<?= e(cover_url($form['cover_image'])) ?>" alt="Current cover"><?php else: ?><span>No cover selected yet</span><?php endif; ?>
        </div>
        <div class="cover-upload-controls">
          <label class="file-input-label" for="cover">Choose an image</label>
          <input id="cover" name="cover" type="file" accept="image/png,image/jpeg,image/webp,image/gif" data-cover-input>
          <p>Wide images (16:9) look best. If you skip this, CampusPulse uses a fallback cover.</p>
        </div>
      </div>
    </section>
  </div>

  <aside class="event-form-side">
    <div class="form-card form-card-sticky">
      <h2><?= $editing ? 'Save changes' : 'Ready to publish?' ?></h2>
      <p class="muted-copy">Double-check the date, time, and capacity before saving.</p>
      <button class="btn btn-primary btn-block" type="submit"><?= $editing ? 'Update event' : 'Create event' ?> <span aria-hidden="true">→</span></button>
      <a class="btn btn-ghost btn-block" href="<?= e(url('admin/index.php')) ?>">Cancel</a>
      <?php if ($editing): ?>
        <div class="danger-zone">
          <strong>Danger zone</strong>
          <p>Deleting the event also deletes every registration.</p>
          <button class="btn btn-danger-ghost btn-block" type="submit" form="delete-event-form">Delete event</button>
        </div>
      <?php endif; ?>
    </div>
  </aside>
</form>

<?php if ($editing): ?>
  <form id="delete-event-form" action="<?= e(url('admin/event-delete.php')) ?>" method="post" data-confirm="Delete this event and every registration attached to it?" hidden>
    <input type="hidden" name="_csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="id" value="<?= e((string) $event['id']) ?>">
  </form>
<?php endif; ?>
<?php require dirname(__DIR__) . '/includes/admin_footer.php'; ?>
