<?php
// reset_password.php — Step 3: Choose new password (gated by session token)
session_start();

if (empty($_SESSION['reset_verified']) || empty($_SESSION['reset_email'])) {
    header('Location: forgot_password.php');
    exit;
}

$error = $_SESSION['reset_error'] ?? '';
unset($_SESSION['reset_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>New Password — Auths</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Share+Tech+Mono&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">

        <div class="brand-header">
          
            <div class="brand-icon"><i class="fas fa-lock-open"></i></div>
            <h1>New password</h1>
            <div class="subhead">Choose something strong and memorable</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="update_password.php">
            <div class="input-group">
                <label for="password">
                    New password
                    <span style="color:var(--mist);font-size:.7rem;font-weight:500;text-transform:none;letter-spacing:0;">(min. 8 chars)</span>
                </label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-key"></i>
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" autocomplete="new-password" required>
                    <button type="button" class="toggle-password" id="togglePass">
                        <i class="far fa-eye-slash" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="strength-wrap">
                <div id="strengthBar"><div id="strengthFill"></div></div>
                <div id="strengthLabel"></div>
            </div>

            <div class="input-group">
                <label for="confirm_password">Confirm new password</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-shield-halved"></i>
                    <input type="password" id="confirm_password" name="confirm_password"
                           placeholder="••••••••" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn-primary">
                <i class="fas fa-floppy-disk"></i> Save new password
            </button>
        </form>

    </div>
</div>

<script>
document.getElementById('togglePass').addEventListener('click', function () {
    const pw = document.getElementById('password');
    const ic = document.getElementById('eyeIcon');
    if (pw.type === 'password') { pw.type = 'text'; ic.classList.replace('fa-eye-slash','fa-eye'); }
    else { pw.type = 'password'; ic.classList.replace('fa-eye','fa-eye-slash'); }
});

document.getElementById('password').addEventListener('input', function () {
    const v = this.value;
    let score = 0;
    if (v.length >= 8)  score++;
    if (v.length >= 12) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;

    const fill  = document.getElementById('strengthFill');
    const label = document.getElementById('strengthLabel');
    const levels = [
        {pct:'0%',  bg:'transparent',  txt:''},
        {pct:'25%', bg:'#b85c3a',      txt:'Weak'},
        {pct:'50%', bg:'#c49a3c',      txt:'Fair'},
        {pct:'75%', bg:'#a89078',      txt:'Good'},
        {pct:'90%', bg:'#6b8c6e',      txt:'Strong'},
        {pct:'100%',bg:'#6b8c6e',      txt:'Very strong'},
    ];
    const lvl = levels[Math.min(score, 5)];
    fill.style.width      = v.length ? lvl.pct : '0';
    fill.style.background = lvl.bg;
    label.textContent     = lvl.txt;
    label.style.color     = lvl.bg;
});
</script>
</body>
</html>
