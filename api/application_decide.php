<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Role.php';
require_once __DIR__ . '/../src/Application.php';

requireRole(['organizer', 'admin']);

header('Content-Type: application/json');


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}
verifyCsrf();

set_exception_handler(function (Throwable $e) {
    error_log('[api:application_decide] ' . $e->getMessage()
        . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
    }
    echo json_encode(['ok' => false, 'error' => 'Something went wrong, try again.']);
    exit;
});

$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Invalid JSON body.']);
    exit;
}

$applicationId = (int)($body['application_id'] ?? 0);
$decision      = (string)($body['decision'] ?? '');

if ($applicationId <= 0 || !in_array($decision, ['accept', 'reject'], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Missing or invalid parameters.']);
    exit;
}

$db   = (new Database())->pdo();
$apps = new Application($db);


$stmt = $db->prepare(
    "SELECT a.id, a.role_id, a.status,
            r.id AS role_id, r.name AS role_name, r.slots_needed,
            e.id AS event_id, e.organizer_id
     FROM applications a
     JOIN roles r  ON r.id = a.role_id
     JOIN events e ON e.id = r.event_id
     WHERE a.id = :id LIMIT 1"
);
$stmt->execute([':id' => $applicationId]);
$row = $stmt->fetch();

if (!$row) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Application not found.']);
    exit;
}

$isOwner = (int)$row['organizer_id'] === (int)$_SESSION['user_id'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (!$isOwner && !$isAdmin) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'You do not own this event.']);
    exit;
}

$result = $apps->decide($applicationId, $decision);

if (!$result['ok']) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => $result['error']]);
    exit;
}


$accepted = $apps->acceptedCount((int)$row['role_id']);
echo json_encode([
    'ok'          => true,
    'application_id' => $applicationId,
    'status'      => $result['status'],
    'accepted'    => $accepted,
    'slots_needed'=> (int)$row['slots_needed'],
    'slots_left'  => max(0, (int)$row['slots_needed'] - $accepted),
]);