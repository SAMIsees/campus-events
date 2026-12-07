<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_super_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}
verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$decision = (string) ($_POST['decision'] ?? '');
if (!$id || !in_array($decision, ['approved', 'rejected'], true)) {
    flash('error', 'Invalid admin request decision.');
    redirect('admin/users.php');
}

$pdo = db();
$stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ? AND status = 'pending'");
$stmt->execute([$id]);
$request = $stmt->fetch();
if (!$request) {
    flash('error', 'That request is no longer pending.');
    redirect('admin/users.php');
}

$update = $pdo->prepare(
    'UPDATE admins SET status = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ?'
);
$update->execute([$decision, $_SESSION['admin_id'], $id]);
flash(
    'success',
    $decision === 'approved'
        ? 'Admin request for “' . $request['name'] . '” approved.'
        : 'Admin request for “' . $request['name'] . '” rejected.'
);
redirect('admin/users.php');
