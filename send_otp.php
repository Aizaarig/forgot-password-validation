<?php
// send_otp.php — Generates OTP, stores in DB, sends email
session_start();
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/mail.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: forgot_password.php');
    exit;
}

$email = trim($_POST['email'] ?? '');

if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['fp_error'] = 'Please enter a valid email address.';
    header('Location: forgot_password.php');
    exit;
}

$pdo = getDB();

// ── Check user exists ──────────────────────────────────────────────────────
$stmt = $pdo->prepare('SELECT id, username FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user) {
    // Don't reveal whether email exists (security best practice)
    // But for local testing, we show a gentle error
    $_SESSION['fp_error'] = 'No account found with that email address.';
    $_SESSION['fp_email'] = $email;
    header('Location: forgot_password.php');
    exit;
}

// ── Resend cooldown & limit ────────────────────────────────────────────────
$stmt = $pdo->prepare(
    'SELECT resend_count, last_sent_at FROM password_resets
     WHERE email = ?
     ORDER BY created_at DESC
     LIMIT 1'
);
$stmt->execute([$email]);
$existing = $stmt->fetch();

if ($existing) {
    $resendCount = (int)$existing['resend_count'];
    $lastSent    = $existing['last_sent_at'] ? strtotime($existing['last_sent_at']) : 0;
    $secondsSince = time() - $lastSent;

    // Max 3 resends total
    if ($resendCount >= 3) {
        $_SESSION['fp_error'] = 'Maximum OTP resend limit reached. Please try again later.';
        header('Location: forgot_password.php');
        exit;
    }

    // 60-second cooldown
    if ($lastSent && $secondsSince < 60) {
        $wait = 60 - $secondsSince;
        $_SESSION['fp_error'] = "Please wait {$wait} seconds before requesting a new OTP.";
        $_SESSION['fp_email'] = $email;
        header('Location: forgot_password.php');
        exit;
    }
}

// ── Generate OTP ───────────────────────────────────────────────────────────
$otp       = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
$expiresAt = date('Y-m-d H:i:s', time() + 300); // 5 minutes
$now       = date('Y-m-d H:i:s');

// Delete old OTPs for this email, insert fresh one
$pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);

$newResendCount = ($existing['resend_count'] ?? 0);
// If re-sending (came back from verify_otp), increment resend count
if (!empty($_SESSION['otp_email']) && $_SESSION['otp_email'] === $email) {
    $newResendCount++;
}

$stmt = $pdo->prepare(
    'INSERT INTO password_resets (email, otp_code, expires_at, attempts, resend_count, last_sent_at)
     VALUES (?, ?, ?, 0, ?, ?)'
);
$stmt->execute([$email, $otp, $expiresAt, $newResendCount, $now]);

// ── Send email ─────────────────────────────────────────────────────────────
try {
    sendOtpEmail($email, $user['username'], $otp);
} catch (Exception $e) {
    // Roll back the DB record so user can retry
    $pdo->prepare('DELETE FROM password_resets WHERE email = ?')->execute([$email]);
    $_SESSION['fp_error'] = 'Failed to send OTP email. Error: ' . $e->getMessage();
    $_SESSION['fp_email'] = $email;
    header('Location: forgot_password.php');
    exit;
}

// ── Save to session and redirect ───────────────────────────────────────────
$_SESSION['otp_email']        = $email;
$_SESSION['otp_sent_at']      = time();
$_SESSION['otp_resend_count'] = $newResendCount;

$_SESSION['fp_success'] = 'OTP sent! Check your Gmail inbox.';
header('Location: verify_otp.php');
exit;
