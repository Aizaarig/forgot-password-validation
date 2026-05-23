<?php
// verify_otp.php — Step 2: Enter the 6-digit OTP
session_start();

if (empty($_SESSION['otp_email'])) {
    header('Location: forgot_password.php');
    exit;
}

$email     = $_SESSION['otp_email'];
$sentAt    = $_SESSION['otp_sent_at'] ?? time();
$resends   = (int)($_SESSION['otp_resend_count'] ?? 0);
$canResend = $resends < 3;

$error   = $_SESSION['otp_error']   ?? '';
$success = $_SESSION['otp_success'] ?? '';
unset($_SESSION['otp_error'], $_SESSION['otp_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Verify OTP — Auths</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Share+Tech+Mono&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">

        <div class="brand-header">
            <div class="wordmark">
                <span class="wordmark-dot"></span>
                <span class="wordmark-text">Auths</span>
            </div>
            <div class="brand-icon"><i class="fas fa-shield-halved"></i></div>
            <h1>Enter OTP</h1>
            <div class="subhead">Sent to <strong style="color:var(--terracotta);font-weight:700;"><?= htmlspecialchars($email) ?></strong></div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><i class="fas fa-circle-check"></i> <?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <form method="POST" action="verify_handler.php" id="otpForm">
            <input type="hidden" name="otp" id="otpHidden">

            <div class="otp-input-row">
                <?php for ($i = 1; $i <= 6; $i++): ?>
                <input type="text" inputmode="numeric" pattern="[0-9]"
                       maxlength="1" class="otp-digit" id="d<?= $i ?>"
                       autocomplete="off" aria-label="Digit <?= $i ?>">
                <?php endfor; ?>
            </div>

            <div class="countdown" id="expireCountdown"></div>

            <button type="submit" class="btn-primary" id="verifyBtn">
                <i class="fas fa-check-circle"></i> Verify OTP
            </button>
        </form>

        <hr>

        <div style="text-align:center;margin-top:.75rem;">
            <?php if ($canResend): ?>
                <div class="countdown" id="resendCountdown"></div>
                <form method="POST" action="send_otp.php" id="resendForm">
                    <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
                    <button type="submit" class="link-btn" id="resendBtn" disabled>
                        <i class="fas fa-rotate-right"></i> Resend OTP
                        <span style="color:var(--mist);font-size:.72rem;font-weight:500;">(<?= 3 - $resends ?> left)</span>
                    </button>
                </form>
            <?php else: ?>
                <p style="font-family:var(--font-sans);font-size:.77rem;color:var(--clay);font-weight:600;">Maximum resend attempts reached.</p>
            <?php endif; ?>
        </div>

        <div class="page-hint" style="margin-top:.75rem;">
            Wrong email? <a href="forgot_password.php">Start over</a>
        </div>

    </div>
</div>

<script>
// ── OTP digit navigation ────────────────────────────────────────────────────
const digits = document.querySelectorAll('.otp-digit');
const hidden  = document.getElementById('otpHidden');
const form    = document.getElementById('otpForm');

digits.forEach((el, idx) => {
    el.addEventListener('input', function () {
        this.value = this.value.replace(/[^0-9]/g, '').slice(-1);
        if (this.value && idx < 5) digits[idx + 1].focus();
        syncHidden();
        updateFilled();
    });
    el.addEventListener('keydown', function (e) {
        if (e.key === 'Backspace' && !this.value && idx > 0) {
            digits[idx - 1].focus();
        }
    });
    el.addEventListener('paste', function (e) {
        e.preventDefault();
        const pasted = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g, '');
        [...pasted.slice(0, 6)].forEach((ch, i) => {
            if (digits[i]) digits[i].value = ch;
        });
        syncHidden();
        updateFilled();
        const next = Math.min(pasted.length, 5);
        digits[next].focus();
    });
});

function syncHidden() {
    hidden.value = [...digits].map(d => d.value).join('');
}

function updateFilled() {
    digits.forEach(d => d.classList.toggle('filled', d.value !== ''));
}

form.addEventListener('submit', function (e) {
    syncHidden();
    if (hidden.value.length < 6) {
        e.preventDefault();
        alert('Please enter all 6 digits.');
    }
});

digits[0].focus();

// ── Expiry countdown (5 min) ────────────────────────────────────────────────
const sentAt   = <?= $sentAt ?>;
const expireAt = sentAt + 300;

function updateExpiry() {
    const left = expireAt - Math.floor(Date.now() / 1000);
    const el   = document.getElementById('expireCountdown');
    if (left <= 0) {
        el.innerHTML = '⏰ OTP expired. Please request a new one.';
        el.style.color = 'var(--clay)';
        document.getElementById('verifyBtn').disabled = true;
    } else {
        const m = Math.floor(left / 60);
        const s = left % 60;
        el.innerHTML = `OTP expires in <span>${m}:${String(s).padStart(2,'0')}</span>`;
    }
}
updateExpiry();
setInterval(updateExpiry, 1000);

// ── Resend cooldown (60 sec) ────────────────────────────────────────────────
<?php if ($canResend): ?>
const resendBtn = document.getElementById('resendBtn');
const resendCd  = document.getElementById('resendCountdown');
const COOLDOWN  = 60;
const elapsed   = Math.floor(Date.now() / 1000) - sentAt;
let remaining   = Math.max(0, COOLDOWN - elapsed);

function updateResend() {
    if (remaining <= 0) {
        resendBtn.disabled = false;
        resendCd.textContent = '';
    } else {
        resendBtn.disabled = true;
        resendCd.innerHTML = `Resend available in <span>${remaining}s</span>`;
        remaining--;
        setTimeout(updateResend, 1000);
    }
}
updateResend();
<?php endif; ?>
</script>
</body>
</html>
