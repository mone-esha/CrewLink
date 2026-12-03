<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Application.php';

requireRole('volunteer');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    verifyCsrf();
    redirect('/?page=my_applications');
}

$id = (int)($_POST['application_id'] ?? 0);
$db = (new Database())->pdo();
$apps = new Application($db);

if ($apps->cancel($id, (int)$_SESSION['user_id'])) {
    flash('success', 'Application cancelled.');
} else {
    flash('danger', 'Could not cancel — it may no longer be pending.');
}

redirect('/?page=my_applications');