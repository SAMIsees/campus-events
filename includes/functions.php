<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return BASE_URL . ($path === '' ? '/' : '/' . $path);
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(20));
    }
    return $_SESSION['_csrf_token'];
}

function verify_csrf(): void
{
    $supplied = $_POST['_csrf_token'] ?? '';
    $expected = $_SESSION['_csrf_token'] ?? '';
    if ($expected === '' || !hash_equals($expected, (string) $supplied)) {
        abort_page(400, 'The form expired or was invalid. Please go back and try again.');
    }
}

function abort_page(int $code, string $message): never
{
    http_response_code($code);
    $pageTitle = $code . ' · CampusPulse';
    require __DIR__ . '/header.php';
    ?>
    <section class="error-shell">
      <div class="container error-inner">
        <span class="error-code"><?= e((string) $code) ?></span>
        <p class="eyebrow">A small detour</p>
        <h1><?= $code === 404 ? 'Page not found' : 'Something went wrong' ?></h1>
        <p><?= e($message) ?></p>
        <div class="hero-actions">
          <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">Back to home</a>
          <a class="btn btn-ghost" href="<?= e(url('index.php#events')) ?>">Browse events</a>
        </div>
      </div>
    </section>
    <?php
    require __DIR__ . '/footer.php';
    exit;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException) {
        http_response_code(500);
        ?>
        <!doctype html>
        <html lang="en">
        <head><meta charset="utf-8"><title>Database not ready · CampusPulse</title>
        <link rel="stylesheet" href="<?= e(asset('css/styles.css')) ?>"></head>
        <body>
        <main class="error-shell"><div class="container error-inner">
          <span class="error-code">DB</span>
          <h1>Database not ready</h1>
          <p>Start MySQL in XAMPP, then open <a href="<?= e(url('setup.php')) ?>">setup.php</a> once to create and seed the database.</p>
          <p>Default XAMPP credentials are user <code>root</code> with an empty password. You can change them in <code>includes/config.php</code>.</p>
        </div></main>
        </body></html>
        <?php
        exit;
    }
    return $pdo;
}

function current_admin(): ?array
{
    static $loaded = false;
    static $admin = null;
    if ($loaded) {
        return $admin;
    }
    $loaded = true;
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    $stmt = db()->prepare(
        "SELECT id, name, email, role, status FROM admins WHERE id = ? AND status = 'approved'"
    );
    $stmt->execute([$_SESSION['admin_id']]);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role']);
        return null;
    }
    $_SESSION['admin_name'] = $row['name'];
    $_SESSION['admin_role'] = $row['role'];
    $admin = $row;
    return $admin;
}

function is_admin(): bool
{
    return current_admin() !== null;
}

function admin_name(): string
{
    return (string) (current_admin()['name'] ?? 'Admin');
}

function require_admin(): void
{
    if (!current_admin()) {
        flash('error', 'Please sign in to open the admin area.');
        redirect('admin/login.php');
    }
}

function admin_role(): string
{
    return (string) (current_admin()['role'] ?? '');
}

function is_super_admin(): bool
{
    return admin_role() === 'super_admin';
}

function require_super_admin(): void
{
    require_admin();
    if (!is_super_admin()) {
        flash('error', 'Only a super admin can manage admin accounts.');
        redirect('admin/index.php');
    }
}

function format_date(?string $date): string
{
    if (!$date) {
        return '';
    }
    $time = strtotime($date);
    return $time ? date('D, M j, Y', $time) : $date;
}

function format_time(?string $time): string
{
    if (!$time) {
        return '';
    }
    $stamp = strtotime($time);
    return $stamp ? date('g:i A', $stamp) : $time;
}

function format_datetime(?string $value): string
{
    if (!$value) {
        return '';
    }
    $stamp = strtotime($value);
    return $stamp ? date('M j, Y · g:i A', $stamp) : $value;
}

function cover_url(?string $path): string
{
    if (!$path) {
        return asset('images/event-default.svg');
    }
    return url('assets/' . ltrim($path, '/'));
}

function event_datetime(array $event): DateTimeImmutable
{
    try {
        return new DateTimeImmutable($event['event_date'] . ' ' . $event['start_time']);
    } catch (Throwable) {
        return new DateTimeImmutable('9999-12-31 23:59:59');
    }
}

function event_is_past(array $event): bool
{
    return event_datetime($event) < new DateTimeImmutable();
}

function get_event(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare(
        'SELECT e.*,
                (SELECT COUNT(*) FROM registrations r
                  WHERE r.event_id = e.id AND r.status = "registered") AS registered_count
           FROM events e
          WHERE e.id = ?'
    );
    $stmt->execute([$id]);
    $event = $stmt->fetch();
    return $event ?: null;
}

function upcoming_events(PDO $pdo, string $query = '', string $category = ''): array
{
    $sql = 'SELECT e.*,
                   (SELECT COUNT(*) FROM registrations r
                     WHERE r.event_id = e.id AND r.status = "registered") AS registered_count
              FROM events e
             WHERE CONCAT(e.event_date, " ", e.start_time) >= NOW()';
    $params = [];
    if ($query !== '') {
        $sql .= ' AND (e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)';
        $term = '%' . $query . '%';
        array_push($params, $term, $term, $term);
    }
    if ($category !== '') {
        $sql .= ' AND e.category = ?';
        $params[] = $category;
    }
    $sql .= ' ORDER BY e.event_date, e.start_time, e.id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function categories(PDO $pdo): array
{
    return $pdo->query('SELECT DISTINCT category FROM events ORDER BY category')
        ->fetchAll(PDO::FETCH_COLUMN);
}

function spots_left(array $event): int
{
    return max((int) $event['capacity'] - (int) $event['registered_count'], 0);
}

function new_ticket_code(int $eventId): string
{
    return sprintf('CP-%03d-%s', $eventId, strtoupper(bin2hex(random_bytes(3))));
}

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 120;
}

function normalize_phone(string $phone): string
{
    return trim(preg_replace('/\s+/', ' ', $phone) ?? $phone);
}

function valid_phone(string $phone): bool
{
    if (!preg_match('/^[0-9+()\-.\s]{7,24}$/', $phone)) {
        return false;
    }
    $digits = preg_replace('/\D/', '', $phone) ?? '';
    return strlen($digits) >= 7 && strlen($digits) <= 15;
}

/**
 * Validate and move an uploaded cover. Returns a path relative to assets/.
 */
function save_cover(?array $file): ?string
{
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The cover upload failed. Please try again.');
    }
    if (($file['size'] ?? 0) > MAX_COVER_BYTES) {
        throw new RuntimeException('Cover images must be under 4 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
    $extensions = [
        'image/png' => 'png',
        'image/jpeg' => 'jpg',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Cover must be a PNG, JPG, WEBP, or GIF image.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $destination = dirname(__DIR__) . '/assets/uploads/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Could not save the cover image.');
    }
    return 'uploads/' . $filename;
}

function delete_uploaded_cover(?string $path): void
{
    if ($path && str_starts_with($path, 'uploads/')) {
        $target = dirname(__DIR__) . '/assets/' . $path;
        if (is_file($target)) {
            @unlink($target);
        }
    }
}
