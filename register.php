<?php
// register.php — Registration page
session_start();
require_once __DIR__ . '/config/db.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error   = '';
$success = '';
$fields  = ['username' => '', 'email' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    $fields['username'] = $username;
    $fields['email']    = $email;

    if (!$username || !$email || !$password || !$confirm) {
        $error = 'All fields are required.';
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = 'Username must be 3–50 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $pdo = getDB();

        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $stmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'This username is already taken.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $pdo->prepare(
                    'INSERT INTO users (username, email, password) VALUES (?, ?, ?)'
                );
                $stmt->execute([$username, $email, $hash]);
                header('Location: index.php?msg=' . urlencode('Account created! Please sign in.'));
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Create Account — Auths</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Share+Tech+Mono&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="auth-container">
    <div class="auth-card">

        <div class="brand-header">
         
            <div class="brand-icon"><i class="fas fa-user-plus"></i></div>
            <h1>Create account</h1>
            <div class="subhead">Get started for free</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="input-group">
                <label for="username">Username</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-at"></i>
                    <input type="text" id="username" name="username"
                           placeholder="yourname"
                           value="<?= htmlspecialchars($fields['username']) ?>"
                           autocomplete="username" required>
                </div>
            </div>

            <div class="input-group">
                <label for="email">Email address</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-envelope"></i>
                    <input type="email" id="email" name="email"
                           placeholder="hello@gmail.com"
                           value="<?= htmlspecialchars($fields['email']) ?>"
                           autocomplete="email" required>
                </div>
            </div>

            <div class="input-group">
                <label for="password">
                    Password
                    <span style="color:var(--mist);font-size:.7rem;font-weight:500;text-transform:none;letter-spacing:0;">(min. 8 chars)</span>
                </label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-key"></i>
                    <input type="password" id="password" name="password"
                           placeholder="••••••••" autocomplete="new-password" required>
                    <button type="button" class="toggle-password" id="togglePass" aria-label="Show password">
                        <i class="far fa-eye-slash" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="input-group">
                <label for="confirm_password">Confirm password</label>
                <div class="input-icon-wrapper">
                    <i class="fas fa-shield-halved"></i>
                    <input type="password" id="confirm_password" name="confirm_password"
                           placeholder="••••••••" autocomplete="new-password" required>
                </div>
            </div>

            <button type="submit" class="btn-primary" style="margin-top:.4rem;">
                <i class="fas fa-user-plus"></i> Create account
            </button>
        </form>

        <div class="page-hint">
            Already have an account? <a href="index.php">Sign in</a>
        </div>

    </div>
</div>

<script>
document.getElementById('togglePass').addEventListener('click', function () {
    const pw = document.getElementById('password');
    const ic = document.getElementById('eyeIcon');
    if (pw.type === 'password') {
        pw.type = 'text';
        ic.classList.replace('fa-eye-slash', 'fa-eye');
    } else {
        pw.type = 'password';
        ic.classList.replace('fa-eye', 'fa-eye-slash');
    }
});
</script>
</body>
</html>
