<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Application.php';

requireRole('volunteer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    verifyCsrf();
    redirect('/?page=events');
}

$roleId = (int)($_POST['role_id'] ?? 0);
$db = (new Database())->pdo();
$apps = new Application($db);

$result = $apps->apply($roleId, (int)$_SESSION['user_id']);

if ($result['ok']) {
    flash('success', 'Applied — waiting for the organizer to decide.');
} else {
    flash('danger', $result['error']);
}


$redirect = $_SERVER['HTTP_REFERER'] ?? '/?page=events';
redirect($redirect);