<?php

declare(strict_types=1);

require_once __DIR__ . '/../lib/game.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$action = $_GET['action'] ?? '';
$input = read_json();

switch ($action) {
    case 'create':
        $name = trim($input['name'] ?? '');
        if ($name === '') {
            respond(['error' => 'Name is required'], 422);
        }
        $result = create_session($name);
        $session = guard_session(fetch_session($result['code']));
        respond([
            'session' => session_payload($session, $result['playerToken']),
            'player' => $result,
        ]);
        break;

    case 'list':
        respond(['sessions' => list_open_sessions()]);
        break;

    case 'join':
        $code = strtoupper(trim($input['code'] ?? ''));
        $name = trim($input['name'] ?? '');
        if ($code === '' || $name === '') {
            respond(['error' => 'Code and name required'], 422);
        }
        $join = join_session($code, $name);
        $session = guard_session(fetch_session($code));
        respond([
            'session' => session_payload($session, $join['playerToken']),
            'player' => $join,
        ]);
        break;

    case 'resume':
        $code = strtoupper(trim($input['code'] ?? ''));
        $token = $input['playerToken'] ?? '';
        $session = guard_session(fetch_session($code));
        $role = role_for_token($session, $token);
        if (!$role) {
            respond(['error' => 'Not part of this game'], 403);
        }
        respond([
            'session' => session_payload($session, $token),
            'player' => [
                'code' => $code,
                'playerToken' => $token,
                'role' => $role,
                'symbol' => $role === 'host' ? $session['host_symbol'] : $session['guest_symbol'],
            ],
        ]);
        break;

    case 'poll':
        $code = strtoupper(trim($_GET['code'] ?? ''));
        $token = $_GET['playerToken'] ?? '';
        $since = (int) ($_GET['since'] ?? 0);
        $session = guard_session(fetch_session($code));
        $role = role_for_token($session, $token);
        if (!$role) {
            respond(['error' => 'Not part of this game'], 403);
        }
        if ((int) $session['updated_at'] <= $since) {
            respond(['stale' => true]);
        }
        respond(['session' => session_payload($session, $token), 'timestamp' => now()]);
        break;

    case 'move':
        $code = strtoupper(trim($input['code'] ?? ''));
        $token = $input['playerToken'] ?? '';
        $cell = (int) ($input['cell'] ?? -1);

        $session = guard_session(fetch_session($code));
        $role = role_for_token($session, $token);
        if (!$role) {
            respond(['error' => 'Not part of this game'], 403);
        }

        $updated = make_move($session, $role, $cell);
        respond(['session' => session_payload($updated, $token)]);
        break;

    default:
        respond(['error' => 'Unknown action'], 404);
}

