<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Checkin.php';

requireRole('volunteer');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'Method not allowed.']);
    exit;
}
verifyCsrf();

set_exception_handler(function (Throwable $e) {
    error_log('[api:checkin] ' . $e->getMessage()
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
$action        = (string)($body['action'] ?? '');
if ($applicationId <= 0 || !in_array($action, ['checkin', 'checkout'], true)) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'Missing or invalid parameters.']);
    exit;
}

$db = (new Database())->pdo();
$checkins = new Checkin($db);
$vid = (int)$_SESSION['user_id'];

$result = $action === 'checkin'
    ? $checkins->checkIn($applicationId, $vid)
    : $checkins->checkOut($applicationId, $vid);

if (!$result['ok']) {
    http_response_code(409);
    echo json_encode(['ok' => false, 'error' => $result['error']]);
    exit;
}

$row = $checkins->loadForVolunteer($applicationId, $vid);
echo json_encode([
    'ok'            => true,
    'application_id'=> $applicationId,
    'checked_in_at' => $row['checked_in_at'],
    'checked_out_at'=> $row['checked_out_at'],
]);