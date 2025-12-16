<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

const BOARD_SIZE = 9;

/**
 * Create a new session for the host player.
 */
function create_session(string $hostName): array
{
    $pdo = db();

    $code = random_code();
    $hostToken = player_token();
    $board = json_encode(array_fill(0, BOARD_SIZE, ''));
    $timestamp = now();

    $stmt = $pdo->prepare(
        'INSERT INTO sessions (code, host_name, host_token, board, created_at, updated_at)
         VALUES (:code, :host_name, :host_token, :board, :created_at, :updated_at)'
    );

    $stmt->execute([
        ':code' => $code,
        ':host_name' => $hostName,
        ':host_token' => $hostToken,
        ':board' => $board,
        ':created_at' => $timestamp,
        ':updated_at' => $timestamp,
    ]);

    return [
        'code' => $code,
        'playerToken' => $hostToken,
        'role' => 'host',
        'symbol' => 'X',
    ];
}

/**
 * List sessions waiting for an opponent.
 */
function list_open_sessions(): array
{
    $pdo = db();
    $rows = $pdo->query(
        'SELECT code, host_name, created_at FROM sessions WHERE status = "waiting" ORDER BY created_at DESC LIMIT 25'
    )->fetchAll(PDO::FETCH_ASSOC);

    return array_map(static function ($row) {
        return [
            'code' => $row['code'],
            'hostName' => $row['host_name'],
            'age' => now() - (int) $row['created_at'],
        ];
    }, $rows);
}

/**
 * Join as the guest if the session is open.
 */
function join_session(string $code, string $guestName): array
{
    $pdo = db();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare('SELECT * FROM sessions WHERE code = :code');
    $stmt->execute([':code' => $code]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session) {
        $pdo->rollBack();
        respond(['error' => 'Session not found'], 404);
    }

    if ($session['status'] !== 'waiting' || !empty($session['guest_name'])) {
        $pdo->rollBack();
        respond(['error' => 'Session already taken'], 409);
    }

    $guestToken = player_token();
    $timestamp = now();

    $update = $pdo->prepare(
        'UPDATE sessions
         SET guest_name = :guest_name,
             guest_token = :guest_token,
             status = "in_progress",
             updated_at = :updated_at,
             next_player = "host"
         WHERE code = :code'
    );

    $update->execute([
        ':guest_name' => $guestName,
        ':guest_token' => $guestToken,
        ':updated_at' => $timestamp,
        ':code' => $code,
    ]);

    $pdo->commit();

    return [
        'code' => $code,
        'playerToken' => $guestToken,
        'role' => 'guest',
        'symbol' => 'O',
    ];
}

/**
 * Verify session and optional player token.
 */
function fetch_session(string $code): ?array
{
    $stmt = db()->prepare('SELECT * FROM sessions WHERE code = :code');
    $stmt->execute([':code' => $code]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    return $session ?: null;
}

function guard_session(array $session = null): array
{
    if (!$session) {
        respond(['error' => 'Session not found'], 404);
    }
    return $session;
}

/**
 * Identify role for a given token.
 */
function role_for_token(array $session, string $token): ?string
{
    if ($session['host_token'] === $token) {
        return 'host';
    }
    if (!empty($session['guest_token']) && $session['guest_token'] === $token) {
        return 'guest';
    }
    return null;
}

/**
 * Evaluate if someone won the game.
 */
function evaluate_winner(array $board): ?string
{
    $lines = [
        [0, 1, 2],
        [3, 4, 5],
        [6, 7, 8],
        [0, 3, 6],
        [1, 4, 7],
        [2, 5, 8],
        [0, 4, 8],
        [2, 4, 6],
    ];

    foreach ($lines as [$a, $b, $c]) {
        if ($board[$a] !== '' && $board[$a] === $board[$b] && $board[$b] === $board[$c]) {
            return $board[$a];
        }
    }

    if (!in_array('', $board, true)) {
        return 'draw';
    }

    return null;
}

/**
 * Persist move and return updated session snapshot.
 */
function make_move(array $session, string $role, int $cell): array
{
    if ($session['status'] !== 'in_progress') {
        respond(['error' => 'Game is not active'], 422);
    }

    if ($session['next_player'] !== $role) {
        respond(['error' => 'Not your turn'], 403);
    }

    if ($cell < 0 || $cell >= BOARD_SIZE) {
        respond(['error' => 'Invalid move'], 422);
    }

    $board = json_decode($session['board'], true) ?: array_fill(0, BOARD_SIZE, '');

    if ($board[$cell] !== '') {
        respond(['error' => 'Cell already taken'], 409);
    }

    $symbol = $role === 'host' ? $session['host_symbol'] : $session['guest_symbol'];
    $board[$cell] = $symbol;
    $winner = evaluate_winner($board);

    $status = $session['status'];
    $nextPlayer = $role === 'host' ? 'guest' : 'host';
    $winnerRole = null;

    if ($winner === 'draw') {
        $status = 'finished';
        $nextPlayer = 'none';
        $winnerRole = 'draw';
    } elseif ($winner === $session['host_symbol']) {
        $status = 'finished';
        $nextPlayer = 'none';
        $winnerRole = 'host';
    } elseif ($winner === $session['guest_symbol']) {
        $status = 'finished';
        $nextPlayer = 'none';
        $winnerRole = 'guest';
    }

    $stmt = db()->prepare(
        'UPDATE sessions
         SET board = :board,
             status = :status,
             next_player = :next_player,
             winner = :winner,
             updated_at = :updated_at
         WHERE code = :code'
    );

    $stmt->execute([
        ':board' => json_encode($board),
        ':status' => $status,
        ':next_player' => $nextPlayer,
        ':winner' => $winnerRole,
        ':updated_at' => now(),
        ':code' => $session['code'],
    ]);

    return guard_session(fetch_session($session['code']));
}

/**
 * Serialize session for client.
 */
function session_payload(array $session, ?string $token = null): array
{
    $role = $token ? role_for_token($session, $token) : null;
    return [
        'code' => $session['code'],
        'hostName' => $session['host_name'],
        'guestName' => $session['guest_name'],
        'status' => $session['status'],
        'board' => json_decode($session['board'], true) ?: array_fill(0, BOARD_SIZE, ''),
        'nextPlayer' => $session['next_player'],
        'winner' => $session['winner'],
        'role' => $role,
        'symbols' => [
            'host' => $session['host_symbol'],
            'guest' => $session['guest_symbol'],
        ],
    ];
}

