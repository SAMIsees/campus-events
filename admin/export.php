<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_admin();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    abort_page(404, 'We could not find that event.');
}
$pdo = db();
$event = get_event($pdo, (int) $id);
if (!$event) {
    abort_page(404, 'We could not find that event.');
}
$stmt = $pdo->prepare(
    'SELECT name, email, phone, ticket_code, status, registered_at, cancelled_at
       FROM registrations WHERE event_id = ? ORDER BY registered_at'
);
$stmt->execute([$event['id']]);
$rows = $stmt->fetchAll();

$slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($event['title'])) ?? '', '-') ?: 'event';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $slug . '-registrations.csv"');

$output = fopen('php://output', 'w');
fwrite($output, "\xEF\xBB\xBF");
fputcsv($output, ['Name', 'Email', 'Phone', 'Ticket', 'Status', 'Registered at', 'Cancelled at']);
foreach ($rows as $row) {
    fputcsv($output, [
        $row['name'], $row['email'], $row['phone'], $row['ticket_code'],
        $row['status'], $row['registered_at'], $row['cancelled_at'] ?? '',
    ]);
}
fclose($output);
exit;
