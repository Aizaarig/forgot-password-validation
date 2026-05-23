<?php
// dashboard.php — Protected page (requires login)
session_start();
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pdo  = getDB();
$stmt = $pdo->prepare('SELECT username, email, created_at FROM users WHERE id = ? LIMIT 1');
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$initial = strtoupper(substr($user['username'], 0, 1));
$joined  = date('M j, Y', strtotime($user['created_at']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title>Dashboard — Auths</title>
    <link href="https://fonts.googleapis.com/css2?family=Orbitron:wght@400;500;600;700;800;900&family=Share+Tech+Mono&family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div class="user-avatar"><?= htmlspecialchars($initial) ?></div>
        <div>
            <div class="dashboard-user-name">Hi, <?= htmlspecialchars($user['username']) ?> 👋</div>
            <div class="dashboard-user-sub">Session active · Authenticated</div>
        </div>
        <span class="badge badge-success" style="margin-left:auto;">
            <span class="badge-dot"></span> Active
        </span>
    </div>

    <div class="dashboard-body">

        <div class="section-label">
            <span class="section-title">Your Profile</span>
        </div>

        <div class="info-card">
            <div class="info-card-icon"><i class="fas fa-at"></i></div>
            <div>
                <div class="label">Username</div>
                <div class="value"><?= htmlspecialchars($user['username']) ?></div>
            </div>
        </div>

        <div class="info-card">
            <div class="info-card-icon"><i class="fas fa-envelope"></i></div>
            <div>
                <div class="label">Email</div>
                <div class="value"><?= htmlspecialchars($user['email']) ?></div>
            </div>
        </div>

        <div class="info-card">
            <div class="info-card-icon"><i class="fas fa-calendar-days"></i></div>
            <div>
                <div class="label">Joined</div>
                <div class="value"><?= $joined ?></div>
            </div>
        </div>

        <div class="info-card env">
            <div class="info-card-icon" style="background:var(--terra-bg);"><i class="fas fa-flask"></i></div>
            <div>
                <div class="label">Environment</div>
                <div class="value">Local / Termux Testing</div>
            </div>
        </div>

        <hr>

        <a href="logout.php" class="btn-primary" style="display:flex;text-align:center;text-decoration:none;">
            <i class="fas fa-right-from-bracket"></i> Sign out
        </a>

    </div>
</div>

</body>
</html>
