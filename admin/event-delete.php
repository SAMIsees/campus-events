<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abort_page(405, 'Use the delete button in the admin dashboard.');
}
verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    abort_page(400, 'Missing event reference.');
}
$pdo = db();
$event = get_event($pdo, (int) $id);
if (!$event) {
    abort_page(404, 'We could not find that event.');
}

$stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
$stmt->execute([$event['id']]);
delete_uploaded_cover($event['cover_image']);
flash('success', '“' . $event['title'] . '” and its registrations were deleted.');
redirect('admin/index.php');
