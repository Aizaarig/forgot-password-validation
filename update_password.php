<?php
// update_password.php — Saves the new hashed password
session_start();
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || empty($_SESSION['reset_verified'])
    || empty($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit;
}

$email    = $_SESSION['reset_email'];
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';

if (strlen($password) < 8) {
    $_SESSION['reset_error'] = 'Password must be at least 8 characters.';
    header('Location: reset_password.php');
    exit;
}

if ($password !== $confirm) {
    $_SESSION['reset_error'] = 'Passwords do not match.';
    header('Location: reset_password.php');
    exit;
}

$pdo  = getDB();
$hash = password_hash($password, PASSWORD_BCRYPT);

$stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
$stmt->execute([$hash, $email]);

if ($stmt->rowCount() === 0) {
    $_SESSION['reset_error'] = 'Account not found. Please try again.';
    header('Location: reset_password.php');
    exit;
}

// Clear reset session data
unset($_SESSION['reset_verified'], $_SESSION['reset_email']);

// Also clean up any leftover OTP records
$pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);

header('Location: index.php?msg=' . urlencode('Password updated! Please sign in with your new password.'));
exit;
