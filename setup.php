<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

$isCli = PHP_SAPI === 'cli';
$messages = [];
$error = null;

try {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, null, (int) DB_PORT);
    $mysqli->set_charset('utf8mb4');
    $mysqli->query(
        'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci'
    );
    $mysqli->select_db(DB_NAME);

    $schema = file_get_contents(__DIR__ . '/database.sql');
    if ($schema === false) {
        throw new RuntimeException('Could not read database.sql.');
    }
    $mysqli->multi_query($schema);
    while ($mysqli->more_results() && $mysqli->next_result()) {
        // Drain the result sets from the schema import.
    }
    $messages[] = 'Database and tables are ready.';

    // Small, safe migration for databases created before admin approval existed.
    $columns = [];
    $columnResult = $mysqli->query('SHOW COLUMNS FROM admins');
    while ($column = $columnResult->fetch_assoc()) {
        $columns[] = $column['Field'];
    }
    $migrations = [
        'email' => "ALTER TABLE admins ADD COLUMN email VARCHAR(120) NULL UNIQUE AFTER name",
        'role' => "ALTER TABLE admins ADD COLUMN role ENUM('super_admin','admin') NOT NULL DEFAULT 'admin' AFTER password_hash",
        'status' => "ALTER TABLE admins ADD COLUMN status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'approved' AFTER role",
        'request_note' => "ALTER TABLE admins ADD COLUMN request_note TEXT NULL AFTER status",
        'reviewed_by' => "ALTER TABLE admins ADD COLUMN reviewed_by INT UNSIGNED NULL AFTER request_note",
        'reviewed_at' => "ALTER TABLE admins ADD COLUMN reviewed_at TIMESTAMP NULL AFTER reviewed_by",
    ];
    foreach ($migrations as $column => $sql) {
        if (!in_array($column, $columns, true)) {
            $mysqli->query($sql);
        }
    }

    $adminCount = (int) $mysqli->query('SELECT COUNT(*) AS c FROM admins')->fetch_assoc()['c'];
    if ($adminCount === 0) {
        $stmt = $mysqli->prepare("INSERT INTO admins (name, password_hash, role, status) VALUES (?, ?, 'super_admin', 'approved')");
        $name = 'admin';
        $hash = password_hash('Campus@123', PASSWORD_DEFAULT);
        $stmt->bind_param('ss', $name, $hash);
        $stmt->execute();
        $stmt->close();
        $messages[] = 'Demo super admin account created: admin / Campus@123';
    }
    if ((int) $mysqli->query("SELECT COUNT(*) AS c FROM admins WHERE role = 'super_admin' AND status = 'approved'")->fetch_assoc()['c'] === 0) {
        $mysqli->query("UPDATE admins SET role = 'super_admin', status = 'approved' ORDER BY id LIMIT 1");
        $messages[] = 'A super admin was selected to approve future admin requests.';
    }

    $eventCount = (int) $mysqli->query('SELECT COUNT(*) AS c FROM events')->fetch_assoc()['c'];
    if ($eventCount === 0) {
        $events = [
            [
                'ULAB Tech Summit 2026',
                'A full-day campus technology summit bringing together student developers, researchers, and industry mentors. Expect lightning talks, a project showcase, and hands-on sessions on web development, AI, and open-source collaboration.',
                3, '10:00', '16:30', 'Auditorium, Campus A', 'Technology', 180, 'images/event-tech.svg',
            ],
            [
                'Cultural Night: Rhythm of Home',
                'An evening of music, dance, poetry, and food celebrating the many cultures that make up our campus. Student performers take the stage alongside the ULAB music club. Bring a friend and come hungry.',
                8, '17:30', '21:00', 'Open Amphitheatre', 'Culture', 250, 'images/event-culture.svg',
            ],
            [
                'Career Lab: Portfolio Review',
                'Bring your portfolio, CV, or GitHub profile for a friendly review with alumni and career-services staff. Small-group feedback starts every 30 minutes. Laptops are welcome but not required.',
                14, '14:00', '17:00', 'Career Centre, Room 204', 'Career', 60, 'images/event-career.svg',
            ],
            [
                'Interdepartmental Football Cup',
                'Cheer for your department in the annual seven-a-side football cup. Matches run throughout the afternoon, with a short awards ceremony after the final whistle. Spectators are free.',
                21, '09:00', '13:00', 'Main Sports Ground', 'Sports', 300, 'images/event-sports.svg',
            ],
            [
                'Creative Coding Workshop',
                'A beginner-friendly workshop on making interactive art with the web. We will cover HTML canvas, animation basics, and sharing your work online. Seats are limited so everyone gets a laptop station.',
                30, '11:00', '14:00', 'Computer Lab 3', 'Workshop', 40, 'images/event-workshop.svg',
            ],
        ];
        $stmt = $mysqli->prepare(
            'INSERT INTO events (title, description, event_date, start_time, end_time, location, category, capacity, cover_image)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach ($events as [$title, $description, $days, $start, $end, $location, $category, $capacity, $cover]) {
            $eventDate = date('Y-m-d', strtotime('+' . $days . ' days'));
            $stmt->bind_param(
                'sssssssis',
                $title,
                $description,
                $eventDate,
                $start,
                $end,
                $location,
                $category,
                $capacity,
                $cover
            );
            $stmt->execute();
        }
        $stmt->close();
        $messages[] = 'Five demo events added.';
    }

    $registrationCount = (int) $mysqli->query('SELECT COUNT(*) AS c FROM registrations')->fetch_assoc()['c'];
    if ($registrationCount === 0) {
        $ids = $mysqli->query('SELECT id FROM events ORDER BY id LIMIT 2')->fetch_all(MYSQLI_ASSOC);
        if (count($ids) >= 2) {
            $first = (int) $ids[0]['id'];
            $second = (int) $ids[1]['id'];
            $samples = [
                [$first, 'Ayesha Rahman', 'ayesha@example.edu', '+880 1712 345678', 'CP-001-A1B2', 'registered'],
                [$first, 'Tanvir Hasan', 'tanvir@example.edu', '+880 1812 998877', 'CP-001-C3D4', 'registered'],
                [$second, 'Maya Chowdhury', 'maya@example.edu', '+880 1911 223344', 'CP-002-E5F6', 'registered'],
                [$second, 'Rafi Ahmed', 'rafi@example.edu', '+880 1610 445566', 'CP-002-G7H8', 'cancelled'],
            ];
            $stmt = $mysqli->prepare(
                'INSERT INTO registrations (event_id, name, email, phone, ticket_code, status, cancelled_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($samples as [$eventId, $name, $email, $phone, $ticket, $status]) {
                $cancelledAt = $status === 'cancelled' ? date('Y-m-d H:i:s') : null;
                $stmt->bind_param('issssss', $eventId, $name, $email, $phone, $ticket, $status, $cancelledAt);
                $stmt->execute();
            }
            $stmt->close();
            $messages[] = 'Sample registrations added.';
        }
    }

    $mysqli->close();
} catch (Throwable $exception) {
    $error = $exception->getMessage();
}

if ($isCli) {
    foreach ($messages as $message) {
        echo "[ok] {$message}\n";
    }
    if ($error !== null) {
        fwrite(STDERR, "[error] {$error}\n");
        exit(1);
    }
    echo 'Open http://localhost/' . basename(__DIR__) . "/ in your browser.\n";
    exit(0);
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Setup · CampusPulse</title>
  <link rel="icon" href="<?= htmlspecialchars(asset('images/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/styles.css')) ?>">
</head>
<body>
  <main class="form-shell">
    <div class="container" style="max-width:760px">
      <div class="form-card" style="margin-top:3rem">
        <p class="eyebrow">One-time setup</p>
        <h1 style="color:var(--wine-950);font-size:clamp(2.2rem,5vw,3.5rem)">CampusPulse setup</h1>
        <?php if ($error !== null): ?>
          <div class="form-errors" role="alert">
            <strong>Setup could not finish:</strong>
            <p><?= htmlspecialchars($error) ?></p>
            <p>Make sure MySQL is running in XAMPP and the credentials in <code>includes/config.php</code> are correct.</p>
          </div>
        <?php else: ?>
          <div class="form-errors" style="border-left-color:var(--orange-500);background:rgba(232,135,78,.08)">
            <strong>Setup complete.</strong>
            <ul>
              <?php foreach ($messages as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?>
            </ul>
          </div>
          <p class="form-lead">Demo admin login: <strong>admin</strong> / <strong>Campus@123</strong>. Change it by creating a new admin account and removing the demo one.</p>
          <div class="hero-actions">
            <a class="btn btn-primary" href="<?= htmlspecialchars(url('index.php')) ?>">Open CampusPulse →</a>
            <a class="btn btn-ghost" href="<?= htmlspecialchars(url('admin/login.php')) ?>">Admin login</a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</body>
</html>
