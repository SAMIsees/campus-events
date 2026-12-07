<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_super_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}
verify_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    flash('error', 'Missing admin reference.');
    redirect('admin/users.php');
}
if ((int) $id === (int) ($_SESSION['admin_id'] ?? 0)) {
    flash('error', 'You cannot delete the account you are signed in with.');
    redirect('admin/users.php');
}

$pdo = db();
$stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
$stmt->execute([$id]);
$admin = $stmt->fetch();
if (!$admin) {
    flash('error', 'That admin account no longer exists.');
    redirect('admin/users.php');
}
if ($admin['role'] === 'super_admin' && $admin['status'] === 'approved') {
    $superCount = (int) $pdo->query(
        "SELECT COUNT(*) FROM admins WHERE role = 'super_admin' AND status = 'approved'"
    )->fetchColumn();
    if ($superCount <= 1) {
        flash('error', 'At least one approved super admin must remain.');
        redirect('admin/users.php');
    }
}

$delete = $pdo->prepare('DELETE FROM admins WHERE id = ?');
$delete->execute([$id]);
flash('success', 'Admin “' . $admin['name'] . '” removed.');
redirect('admin/users.php');
