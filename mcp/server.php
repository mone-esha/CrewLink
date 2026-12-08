<?php
ini_set('display_errors', 'stderr');

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Role.php';
require_once __DIR__ . '/../src/Stats.php';

function send(array $m): void {
    echo json_encode(['jsonrpc' => '2.0'] + $m), "\n";
    fflush(STDOUT);
}

$tools = [
    ['name' => 'list_events',
     'description' => 'List volunteer events, soonest first. Optional filters: title, location, date_from, date_to (YYYY-MM-DD).',
     'inputSchema' => ['type' => 'object', 'properties' => [
        'title' => ['type' => 'string'], 'location' => ['type' => 'string'],
        'date_from' => ['type' => 'string'], 'date_to' => ['type' => 'string'],
        'limit' => ['type' => 'integer', 'description' => '1-50, default 10'],
     ]]],
    ['name' => 'get_event',
     'description' => 'Get one event with its volunteer roles and how many slots are filled.',
     'inputSchema' => ['type' => 'object', 'properties' => ['event_id' => ['type' => 'integer']], 'required' => ['event_id']]],
    ['name' => 'get_stats',
     'description' => 'Totals: users (by role), events, upcoming events.',
     'inputSchema' => ['type' => 'object', 'properties' => new stdClass()]],
];

function callTool(string $name, array $a): ?array {
    $pdo = (new Database())->pdo();
    switch ($name) {
        case 'list_events':
            $f = array_intersect_key($a, array_flip(['title', 'location', 'date_from', 'date_to']));
            return (new Event($pdo))->list($f, max(1, min(50, (int)($a['limit'] ?? 10))), 0);
        case 'get_event':
            $event = (new Event($pdo))->find((int)($a['event_id'] ?? 0));
            if (!$event) return ['error' => 'Event not found'];
            $event['roles'] = (new Role($pdo))->listByEvent((int)$event['id']);
            return $event;
        case 'get_stats':
            $s = new Stats($pdo);
            return ['total_users' => $s->totalUsers(), 'users_by_role' => $s->usersByRole(),
                    'total_events' => $s->totalEvents(), 'upcoming_events' => $s->upcomingEvents()];
    }
    return null;
}

while (($line = fgets(STDIN)) !== false) {
    $req = json_decode($line, true);
    if (!is_array($req) || !isset($req['id'], $req['method'])) continue; // notifications need no reply
    $id = $req['id'];
    switch ($req['method']) {
        case 'initialize':
            send(['id' => $id, 'result' => [
                'protocolVersion' => '2025-06-18',
                'capabilities' => ['tools' => new stdClass()],
                'serverInfo' => ['name' => 'crewlink', 'version' => '1.0.0']]]);
            break;
        case 'ping':
            send(['id' => $id, 'result' => new stdClass()]);
            break;
        case 'tools/list':
            send(['id' => $id, 'result' => ['tools' => $tools]]);
            break;
        case 'tools/call':
            $p = $req['params'] ?? [];
            try {
                $data = callTool($p['name'] ?? '', $p['arguments'] ?? []);
                if ($data === null) { send(['id' => $id, 'error' => ['code' => -32602, 'message' => 'Unknown tool']]); break; }
                send(['id' => $id, 'result' => ['content' => [['type' => 'text', 'text' => json_encode($data)]]]]);
            } catch (Throwable $e) {
                error_log($e->getMessage());
                send(['id' => $id, 'result' => ['isError' => true,
                    'content' => [['type' => 'text', 'text' => 'Database query failed. Is MySQL running and config/database.php correct?']]]]);
            }
            break;
        default:
            send(['id' => $id, 'error' => ['code' => -32601, 'message' => 'Method not found']]);
    }
}