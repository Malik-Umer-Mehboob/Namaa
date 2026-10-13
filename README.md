# Mash POS — Authentication & Organization Management

PHP 8.2 + MySQL/MariaDB module for company sign-up, secure login, and bilingual (EN/AR) organization profiles targeting KSA.

## Setup

1. Apache + MySQL running in XAMPP.
2. Copy `.env.example` to `.env` and set `APP_KEY` (32+ hex chars) plus database credentials.
3. Create the database:

```sql
CREATE DATABASE pos_saas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

4. Open `http://localhost/Pos/` — migrations run automatically on first request.

Optional CLI migrate:

```
C:\xampp\php\php.exe database\migrate.php
```

If logo uploads fail at 2 MB, raise `upload_max_filesize` and `post_max_size` in `php.ini` (the app still enforces a 5 MB application limit).

## Password policy

At least 8 characters, including one letter and one number. Passwords are hashed with `password_hash()`.

## Tests

```
C:\xampp\php\php.exe tests\run.php
C:\xampp\php\php.exe tests\http_flow.php
```
