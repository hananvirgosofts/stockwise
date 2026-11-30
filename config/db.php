<?php

// Local MySQL on this Mac: port 3306, user root, empty password.
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'stockwise';
const DB_USER = 'root';
const DB_PASS = '';

function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    try {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    } catch (PDOException $exception) {
        http_response_code(500);
        $detail = htmlspecialchars($exception->getMessage(), ENT_QUOTES, 'UTF-8');
        echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>StockWise database</title></head>';
        echo '<body style="margin:0;font-family:Segoe UI,sans-serif;background:#f4f7fb;color:#102a43;">';
        echo '<main style="max-width:640px;margin:4rem auto;padding:2rem;background:#fff;border:1px solid #e4e7eb;border-radius:12px;">';
        echo '<h1 style="margin-top:0;">StockWise cannot reach MySQL</h1>';
        echo '<p>Start MySQL, import <code>sql/stockwise.sql</code>, then check the user and password in <code>config/db.php</code>.</p>';
        echo '<p style="color:#627d98;">' . $detail . '</p>';
        echo '</main></body></html>';
        exit;
    }

    return $pdo;
}
