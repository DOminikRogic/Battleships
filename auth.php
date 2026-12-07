<?php

declare(strict_types=1);

function startAuthSession(): void
{
    // Every authentication endpoint uses the same server-side session and browser cookie.
    session_name('battleships_session');
    $started = session_start([
        'use_strict_mode' => 1,
        'use_only_cookies' => 1,
        'cookie_lifetime' => 0,
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Lax',
    ]);
    // Profile and session responses can contain user data or form tokens.
    header('Cache-Control: no-store');

    if (!$started) {
        http_response_code(500);
        exit('Could not start your session. Please try again later.');
    }
}

function csrfToken(): string
{
    // Forms share one token per session so multiple tabs can submit them.
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

function formValue(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

function validCsrfToken(): bool
{
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], formValue('csrf_token'));
}

function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirectTo(string $page): void
{
    header('Location: ' . $page, true, 303);
    exit;
}

function signIn(string $username, string $createdAt): void
{
    // Replace the guest session ID before granting access to the account.
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Could not renew the session ID.');
    }

    $_SESSION = ['user' => ['username' => $username, 'created_at' => $createdAt]];
    redirectTo('index.html');
}

function userDatabase(): PDO
{
    // The default location sits outside the web root so requests cannot download the database.
    $documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? __DIR__) ?: __DIR__;
    $path = getenv('BATTLESHIPS_DB_PATH') ?: dirname($documentRoot) . '/Battleships-data/users.sqlite';
    $directory = dirname($path);

    if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the Battleships data directory.');
    }

    $database = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    // The database enforces account uniqueness even during simultaneous registrations.
    $database->exec(
        'CREATE TABLE IF NOT EXISTS users (
            username TEXT NOT NULL COLLATE NOCASE PRIMARY KEY,
            email TEXT NOT NULL COLLATE NOCASE UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL
        )'
    );

    return $database;
}
