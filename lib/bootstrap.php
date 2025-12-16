<?php

declare(strict_types=1);

const DB_PATH = __DIR__ . '/../storage/app.sqlite';

/**
 * Shared PDO connection with basic pragmas.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!is_dir(dirname(DB_PATH))) {
        mkdir(dirname(DB_PATH), 0775, true);
    }

    $pdo = new PDO('sqlite:' . DB_PATH);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA journal_mode=WAL;');
    $pdo->exec('PRAGMA foreign_keys=ON;');

    migrate($pdo);

    return $pdo;
}

/**
 * Run lightweight migrations if needed.
 */
function migrate(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            code TEXT UNIQUE NOT NULL,
            host_name TEXT NOT NULL,
            guest_name TEXT,
            host_token TEXT NOT NULL,
            guest_token TEXT,
            host_symbol TEXT NOT NULL DEFAULT "X",
            guest_symbol TEXT NOT NULL DEFAULT "O",
            board TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT "waiting",
            next_player TEXT NOT NULL DEFAULT "host",
            winner TEXT,
            created_at INTEGER NOT NULL,
            updated_at INTEGER NOT NULL
        )'
    );
}

/**
 * Return standardized JSON response and exit.
 */
function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

/**
 * Generate a short human-friendly join code.
 */
function random_code(int $length = 6): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $chars = [];
    for ($i = 0; $i < $length; $i++) {
        $chars[] = $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return implode('', $chars);
}

/**
 * Generate a private token stored on the client.
 */
function player_token(): string
{
    return bin2hex(random_bytes(16));
}

/**
 * Current unix time seconds.
 */
function now(): int
{
    return (int) floor(microtime(true));
}

/**
 * Small helper to decode JSON body safely.
 */
function read_json(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '[]', true);
    return is_array($data) ? $data : [];
}

