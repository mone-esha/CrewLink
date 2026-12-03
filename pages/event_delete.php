<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);

$id = (int)($_GET['id'] ?? 0);
$event = $events->find($id);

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


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $events->delete($id);
    flash('success', 'Event deleted.');
    redirect('/?page=events');
}

$pageTitle = 'Delete event';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-3">Delete event?</h1>
    <p>You are about to delete <strong><?= e($event['title']) ?></strong>.</p>
    <p class="text-muted">This also removes its roles, applications, check-ins, and announcements. This cannot be undone.</p>
    <form method="post" class="d-flex gap-2">
      <?= csrfField() ?>
      <button class="btn btn-danger" type="submit">Yes, delete it</button>
      <a class="btn btn-secondary" href="/?page=event_detail&id=<?= $id ?>">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>