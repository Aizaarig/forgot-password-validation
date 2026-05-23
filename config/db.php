<?php
// config/db.php
// Database credentials are loaded from the .env file in the project root — never hardcoded.

// ─── Load .env (if not already loaded by mail.php) ────────────────────────────
$envPath = __DIR__ . '/.env';

if (!file_exists($envPath)) {
    die('Missing .env file. Copy .env.example to .env and fill in your credentials.');
}

if (empty($_ENV['DB_HOST'])) {
    foreach (file($envPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (!str_contains($line, '=')) continue;

        [$key, $val] = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($val);
    }
}
// ──────────────────────────────────────────────────────────────────────────────

define('DB_HOST', $_ENV['DB_HOST'] ?? '127.0.0.1');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');
define('DB_NAME', $_ENV['DB_NAME'] ?? '');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

if (DB_NAME === '') {
    die('DB_NAME is not set in your .env file.');
}

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die('<div style="font-family:monospace;padding:20px;background:#fee2e2;color:#b91c1c;border-radius:8px;margin:20px;">
                <strong>DB Connection Failed:</strong> ' . htmlspecialchars($e->getMessage()) . '<br><br>
                Check your .env credentials and that MariaDB is running in Termux.<br>
                Start MariaDB: <code>mysqld_safe --user=root &</code>
            </div>');
        }
    }
    return $pdo;
}
