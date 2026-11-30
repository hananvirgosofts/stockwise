<?php

// Local MySQL stays the default: port 3306, user root, empty password.
// Vercel sets DB_DRIVER=sqlite and serves the bundled demo database.

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $driver = getenv('DB_DRIVER');
        if ($driver === 'sqlite') {
            $pdo = sqlite_connection();
        } else {
            $pdo = mysql_connection();
        }
    } catch (PDOException $exception) {
        database_failure($exception->getMessage());
    }

    return $pdo;
}

function mysql_connection(): PDO
{
    $host = env_or('DB_HOST', '127.0.0.1');
    $port = env_or('DB_PORT', '3306');
    $name = env_or('DB_NAME', 'stockwise');
    $user = env_or('DB_USER', 'root');
    $pass = getenv('DB_PASS');
    if ($pass === false) {
        $pass = '';
    }

    $pdo = new PDO(
        'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4',
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}

function sqlite_connection(): PDO
{
    $path = getenv('DB_PATH');
    if ($path === false || $path === '') {
        $path = sys_get_temp_dir() . '/stockwise.sqlite';
    }

    if (!is_file($path)) {
        $seed = dirname(__DIR__) . '/sql/stockwise.sqlite';
        if (!is_file($seed)) {
            throw new PDOException('The bundled demo database is missing.');
        }
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new PDOException('The demo database folder could not be created.');
        }
        if (!copy($seed, $path)) {
            throw new PDOException('The demo database could not be prepared.');
        }
    }

    $pdo = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');

    return $pdo;
}

function env_or(string $key, string $default): string
{
    $value = getenv($key);
    if ($value === false || $value === '') {
        return $default;
    }

    return $value;
}

function database_failure(string $message): void
{
    http_response_code(500);
    $detail = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<title>StockWise database</title></head>';
    echo '<body style="margin:0;font-family:Segoe UI,sans-serif;background:#f4f7fb;color:#102a43;">';
    echo '<main style="max-width:640px;margin:4rem auto;padding:2rem;background:#fff;border:1px solid #e4e7eb;border-radius:12px;">';
    echo '<h1 style="margin-top:0;">StockWise cannot reach the database</h1>';
    echo '<p>On your computer, start MySQL, import <code>sql/stockwise.sql</code>, then check <code>config/db.php</code>.</p>';
    echo '<p style="color:#627d98;">' . $detail . '</p>';
    echo '</main></body></html>';
    exit;
}
