<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Announcement.php';

requireRole(['organizer', 'admin']);
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}
verifyCsrf();

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON body.']);
    exit;
}

$action = (string)($body['action'] ?? '');
$db = (new Database())->pdo();
$anns = new Announcement($db);
$events = new Event($db);

$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
$uid = (int)$_SESSION['user_id'];


$ownsEvent = function (int $eventId) use ($events, $uid, $isAdmin): bool {
    $e = $events->find($eventId);
    if (!$e) return false;
    return $isAdmin || (int)$e['organizer_id'] === $uid;
};

switch ($action) {
    case 'post': {
        $eventId  = (int)($body['event_id'] ?? 0);
        $audience = (string)($body['audience'] ?? 'crew');
        $roleId   = isset($body['role_id']) && $body['role_id'] !== '' ? (int)$body['role_id'] : null;
        $title    = trim((string)($body['title'] ?? ''));
        $text     = trim((string)($body['body'] ?? ''));

        if (!$ownsEvent($eventId)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'You do not own this event.']);
            exit;
        }
        $r = $anns->create($eventId, $uid, $audience, $roleId, $title, $text);
        if (!$r['ok']) {
            http_response_code(422);
            echo json_encode($r);
            exit;
        }
        echo json_encode(['ok' => true, 'id' => $r['id']]);
        exit;
    }

    case 'pin': {
        $id = (int)($body['announcement_id'] ?? 0);
        $row = $anns->find($id);
        if (!$row) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Not found.']); exit; }
        if (!$ownsEvent((int)$row['event_id'])) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Forbidden.']); exit; }
        $r = $anns->togglePin($id);
        if (!$r['ok']) { http_response_code(422); echo json_encode($r); exit; }
        echo json_encode($r);
        exit;
    }

    case 'edit': {
        $id    = (int)($body['announcement_id'] ?? 0);
        $title = trim((string)($body['title'] ?? ''));
        $text  = trim((string)($body['body'] ?? ''));
        $row = $anns->find($id);
        if (!$row) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Not found.']); exit; }
        if (!$ownsEvent((int)$row['event_id'])) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Forbidden.']); exit; }
        $r = $anns->update($id, $title, $text);
        if (!$r['ok']) { http_response_code(422); echo json_encode($r); exit; }
        echo json_encode($r);
        exit;
    }

    case 'delete': {
        $id = (int)($body['announcement_id'] ?? 0);
        $row = $anns->find($id);
        if (!$row) { http_response_code(404); echo json_encode(['ok'=>false,'error'=>'Not found.']); exit; }
        if (!$ownsEvent((int)$row['event_id'])) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Forbidden.']); exit; }
        $ok = $anns->delete($id);
        echo json_encode(['ok' => $ok, 'error' => $ok ? null : 'Delete failed.']);
        exit;
    }
}

http_response_code(422);
echo json_encode(['ok' => false, 'error' => 'Unknown action.']);