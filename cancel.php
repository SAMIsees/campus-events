<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    abort_page(405, 'Use the cancel button on your ticket page.');
}
verify_csrf();

$ticketCode = strtoupper(trim((string) ($_POST['ticket_code'] ?? '')));
$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM registrations WHERE ticket_code = ?');
$stmt->execute([$ticketCode]);
$registration = $stmt->fetch();
if (!$registration) {
    abort_page(404, 'We could not find that ticket.');
}

if ($registration['status'] === 'registered') {
    $update = $pdo->prepare(
        'UPDATE registrations SET status = "cancelled", cancelled_at = NOW() WHERE id = ?'
    );
    $update->execute([$registration['id']]);
    flash('success', 'Your registration has been cancelled.');
} else {
    flash('info', 'That registration was already cancelled.');
}

$destination = (string) ($_POST['return_to'] ?? '');
if ($destination === 'my') {
    redirect('my-registrations.php?email=' . urlencode($registration['email']));
}
if ($destination === 'admin_event' && is_admin()) {
    redirect('admin/event-registrations.php?id=' . $registration['event_id']);
}
if ($destination === 'admin_registrations' && is_admin()) {
    redirect('admin/registrations.php');
}
redirect('ticket.php?code=' . urlencode($registration['ticket_code']));
