<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Checkin.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);
$checkins = new Checkin($db);

$eventId = (int)($_GET['event_id'] ?? 0);
$event = $events->find($eventId);

if (!$event) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

$isOwner = (int)$event['organizer_id'] === (int)$_SESSION['user_id'];
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';
if (!$isOwner && !$isAdmin) {
    http_response_code(403);
    require __DIR__ . '/../403.php';
    exit;
}

$rows = $checkins->attendanceForEvent($eventId);


$slug = preg_replace('/[^A-Za-z0-9]+/', '-', $event['title']);
$slug = trim($slug, '-');
$filename = 'attendance-' . ($slug !== '' ? $slug : 'event-' . $eventId) . '-' . date('Ymd') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');


fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Role',
    'Shift start',
    'Shift end',
    'Volunteer',
    'Email',
    'Check-in',
    'Check-out',
    'Status',
]);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['role_name'],
        $r['shift_start'],
        $r['shift_end'],
        $r['volunteer_name'],
        $r['volunteer_email'],
        $r['checked_in_at'] ?? '',
        $r['checked_out_at'] ?? '',
        $r['attendance'],   
    ]);
}

fclose($out);
exit;