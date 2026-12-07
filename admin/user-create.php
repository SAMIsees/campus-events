<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/functions.php';
require_super_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}
verify_csrf();

$name = trim((string) ($_POST['name'] ?? ''));
$email = strtolower(trim((string) ($_POST['email'] ?? '')));
$password = (string) ($_POST['password'] ?? '');
if (mb_strlen($name) < 3 || mb_strlen($name) > 40) {
    flash('error', 'Admin name must be 3–40 characters.');
} elseif ($email !== '' && !valid_email($email)) {
    flash('error', 'Enter a valid email address or leave it blank.');
} elseif (strlen($password) < 8) {
    flash('error', 'Password must be at least 8 characters.');
} else {
    try {
        $stmt = db()->prepare(
            "INSERT INTO admins (name, email, password_hash, role, status)
             VALUES (?, ?, ?, 'admin', 'approved')"
        );
        $stmt->execute([$name, $email !== '' ? $email : null, password_hash($password, PASSWORD_DEFAULT)]);
        flash('success', 'Admin account “' . $name . '” created and approved.');
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000') {
            flash('error', 'An admin with that name or email already exists.');
        } else {
            throw $exception;
        }
    }
}
redirect('admin/users.php');
