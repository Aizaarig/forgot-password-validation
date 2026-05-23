<?php
// verify_handler.php — Validates the submitted OTP
session_start();
require_once __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_SESSION['otp_email'])) {
    header('Location: forgot_password.php');
    exit;
}

$email = $_SESSION['otp_email'];
$otp   = trim($_POST['otp'] ?? '');

if (!$otp || strlen($otp) !== 6 || !ctype_digit($otp)) {
    $_SESSION['otp_error'] = 'Please enter a valid 6-digit OTP.';
    header('Location: verify_otp.php');
    exit;
}

$pdo = getDB();

// Fetch the latest OTP record for this email
$stmt = $pdo->prepare(
    'SELECT id, otp_code, expires_at, attempts
     FROM password_resets
     WHERE email = ?
     ORDER BY created_at DESC
     LIMIT 1'
);
$stmt->execute([$email]);
$record = $stmt->fetch();

if (!$record) {
    $_SESSION['otp_error'] = 'No OTP found. Please request a new one.';
    header('Location: forgot_password.php');
    exit;
}

// ── Check expiry ───────────────────────────────────────────────────────────
if (strtotime($record['expires_at']) < time()) {
    $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
    unset($_SESSION['otp_email'], $_SESSION['otp_sent_at']);
    $_SESSION['fp_error'] = 'OTP expired. Please request a new one.';
    header('Location: forgot_password.php');
    exit;
}

// ── Check attempt limit ────────────────────────────────────────────────────
$attempts = (int)$record['attempts'];
if ($attempts >= 3) {
    $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
    unset($_SESSION['otp_email'], $_SESSION['otp_sent_at']);
    $_SESSION['fp_error'] = 'Too many incorrect attempts. Please request a new OTP.';
    header('Location: forgot_password.php');
    exit;
}

// ── Validate OTP ───────────────────────────────────────────────────────────
if (!hash_equals($record['otp_code'], $otp)) {
    // Increment attempts
    $pdo->prepare('UPDATE password_resets SET attempts = attempts + 1 WHERE id = ?')
        ->execute([$record['id']]);

    $left = 2 - $attempts; // attempts was before this one
    $_SESSION['otp_error'] = "Incorrect OTP. {$left} attempt(s) remaining.";
    header('Location: verify_otp.php');
    exit;
}

// ── OTP is valid ───────────────────────────────────────────────────────────
// Grant access to the password reset form (token stored in session)
$_SESSION['reset_verified'] = true;
$_SESSION['reset_email']    = $email;

// Clean up OTP record
$pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
unset($_SESSION['otp_email'], $_SESSION['otp_sent_at'], $_SESSION['otp_resend_count']);

header('Location: reset_password.php');
exit;
