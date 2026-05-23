# Auth Test System — Termux Setup Guide

Local-only PHP + MariaDB + PHPMailer authentication system.

---

## Folder Structure

```
auth_system/
├── config/
│   ├── db.php          ← Database credentials
│   └── mail.php        ← Gmail SMTP + PHPMailer config
├── assets/
│   └── style.css       ← Shared CSS for all pages
├── vendor/             ← Auto-created by Composer
├── index.php           ← Login page
├── register.php        ← Registration page
├── forgot_password.php ← Step 1: Enter email
├── send_otp.php        ← Generates & sends OTP
├── verify_otp.php      ← Step 2: Enter OTP
├── verify_handler.php  ← Validates OTP
├── reset_password.php  ← Step 3: New password form
├── update_password.php ← Saves new hashed password
├── dashboard.php       ← Protected page (after login)
├── logout.php          ← Destroys session
├── setup.sql           ← Database + table creation
├── composer.json       ← PHPMailer dependency
└── README.md
```

---

## Step 1 — Install packages in Termux

```bash
pkg update && pkg upgrade -y
pkg install php mariadb composer -y
```

---

## Step 2 — Start MariaDB

```bash
# First time only — initialize database
mysql_install_db

# Start the server (run in background)
mysqld_safe --user=$(whoami) &

# Wait a few seconds, then secure it
mysql_secure_installation
# (Set a root password, answer Y to the rest)
```

---

## Step 3 — Create the database

```bash
mysql -u root -p < setup.sql
```

Or manually:
```bash
mysql -u root -p
# Then paste the contents of setup.sql
```

---

## Step 4 — Update config/db.php

Open `config/db.php` in Acode and set:

```php
define('DB_PASS', 'your_mariadb_root_password');
```

---

## Step 5 — Set up Gmail App Password

1. Go to: https://myaccount.google.com/security
2. Enable **2-Step Verification** if not already on
3. Go to: https://myaccount.google.com/apppasswords
4. App name: `Auth Test` → Generate
5. Copy the 16-character password (e.g. `abcd efgh ijkl mnop`)

Open `config/mail.php` in Acode and fill in:

```php
define('MAIL_FROM',    'your_gmail@gmail.com');
define('MAIL_APP_PASS','abcd efgh ijkl mnop');
```

---

## Step 6 — Install PHPMailer via Composer

```bash
cd ~/auth_system   # or wherever you put the project
composer install
```

This creates the `vendor/` folder automatically.

---

## Step 7 — Run the PHP dev server

```bash
cd ~/auth_system
php -S 0.0.0.0:8000
```

Then open your phone browser and go to:
```
http://localhost:8000
```

Or from another device on the same Wi-Fi:
```
http://<your-phone-ip>:8000
```

Find your IP with: `ip addr show wlan0`

---

## Usage Flow

### Register
1. Go to `http://localhost:8000/register.php`
2. Fill in username, email, password
3. Redirected to login on success

### Login
1. Go to `http://localhost:8000`
2. Enter email + password
3. Redirected to dashboard

### Forgot Password
1. Click "Forgot password?" on login page
2. Enter your email → OTP sent to Gmail
3. Check Gmail notification → enter 6-digit OTP
4. Set new password
5. Redirected to login

---

## OTP Rules

| Rule              | Value     |
|-------------------|-----------|
| OTP digits        | 6         |
| Expires in        | 5 minutes |
| Max verify tries  | 3         |
| Max resends       | 3         |
| Resend cooldown   | 60 seconds|

---

## Troubleshooting

**MariaDB won't start:**
```bash
# Kill any leftover process
pkill mysqld
sleep 2
mysqld_safe --user=$(whoami) &
```

**Composer not found:**
```bash
pkg install composer
# or
pkg install php-composer
```

**OTP email not arriving:**
- Check `config/mail.php` credentials
- Make sure Gmail 2FA is on and App Password is correct
- Check Termux output for PHPMailer error messages
- Try: `php -r "require 'config/mail.php'; sendOtpEmail('test@example.com','Test','123456');"`

**"Access denied" from MariaDB:**
- Double-check `DB_PASS` in `config/db.php`
- Try logging in manually: `mysql -u root -p`

---

## Notes

- This is **local testing only** — no HTTPS, no production hardening
- Sessions use PHP's default file-based storage (fine for Termux)
- Passwords hashed with `PASSWORD_BCRYPT` via `password_hash()`
- All DB queries use PDO prepared statements
- OTPs use `random_int()` (cryptographically secure)
