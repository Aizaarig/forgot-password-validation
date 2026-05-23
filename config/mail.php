<?php
// config/mail.php
// Uses PHPMailer with Gmail SMTP App Password
// Credentials are loaded from the .env file in the project root — never hardcoded.

// ─── Load .env ────────────────────────────────────────────────────────────────
$envPath = __DIR__ . '/.env';

if (!file_exists($envPath)) {
    die('Missing .env file. Copy .env.example to .env and fill in your credentials.');
}

foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
    $line = trim($line);
    // Skip comments and empty lines
    if ($line === '' || str_starts_with($line, '#')) continue;
    if (!str_contains($line, '=')) continue;

    [$key, $val] = explode('=', $line, 2);
    $_ENV[trim($key)] = trim($val);
}
// ──────────────────────────────────────────────────────────────────────────────

define('MAIL_FROM',      $_ENV['MAIL_FROM']      ?? '');
define('MAIL_FROM_NAME', $_ENV['MAIL_FROM_NAME'] ?? 'PHPMailer');
define('MAIL_APP_PASS',  $_ENV['MAIL_APP_PASS']  ?? '');
define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);

// Bail early if credentials are missing
if (MAIL_FROM === '' || MAIL_APP_PASS === '') {
    die('MAIL_FROM or MAIL_APP_PASS is not set in your .env file.');
}

/**
 * Sends an OTP email via PHPMailer + Gmail SMTP.
 * Returns true on success, or throws an exception on failure.
 */
function sendOtpEmail(string $toEmail, string $toName, string $otp): bool {
    require_once __DIR__ . '/../vendor/autoload.php';

    $mail = new PHPMailer\PHPMailer\PHPMailer(true);

    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_FROM;
    $mail->Password   = MAIL_APP_PASS;
    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;

    $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
    $mail->addAddress($toEmail, $toName);

    $mail->isHTML(true);
    $mail->Subject = 'Your Password Reset OTP';
    $mail->Body    = otpEmailBody($otp);
    $mail->AltBody = "Your OTP is: $otp — It expires in 5 minutes.";

    $mail->send();
    return true;
}

function otpEmailBody(string $otp): string {
    return <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:sans-serif;">
  <div style="max-width:480px;margin:40px auto;background:#fff;border-radius:16px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,.08);">
    <div style="background:linear-gradient(135deg,#4f46e5,#7c3aed);padding:32px;text-align:center;">
      <div style="font-size:32px;margin-bottom:8px;">🔐</div>
      <h1 style="color:#fff;margin:0;font-size:22px;font-weight:700;">Password Reset OTP</h1>
    </div>
    <div style="padding:32px;text-align:center;">
      <p style="color:#475569;margin:0 0 24px;">Use the code below to reset your password. It expires in <strong>5 minutes</strong>.</p>
      <div style="background:#eef2ff;border-radius:12px;padding:20px 32px;display:inline-block;margin-bottom:24px;">
        <span style="font-size:42px;font-weight:800;letter-spacing:10px;color:#4f46e5;">$otp</span>
      </div>
      <p style="color:#94a3b8;font-size:13px;margin:0;">If you didn't request this, ignore this email.</p>
    </div>
    <div style="background:#f8fafc;padding:16px;text-align:center;font-size:12px;color:#94a3b8;">
      Auth Test App — Local Testing Only
    </div>
  </div>
</body>
</html>
HTML;
}
