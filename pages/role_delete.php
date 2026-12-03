<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Role.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);
$roles  = new Role($db);

$id = (int)($_GET['id'] ?? 0);
$role = $roles->find($id);

if (!$role) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

$event = $events->find((int)$role['event_id']);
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
    $roles->delete($id);
    flash('success', 'Role deleted.');
    redirect('/?page=event_detail&id=' . (int)$event['id']);
}

$accepted = $roles->acceptedCount($id);

$pageTitle = 'Delete role';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-3">Delete role?</h1>
    <p>You are about to delete <strong><?= e($role['name']) ?></strong> from <em><?= e($event['title']) ?></em>.</p>
    <?php if ($accepted > 0): ?>
      <div class="alert alert-warning">
        This role has <strong><?= $accepted ?></strong> accepted application(s). Deleting it also removes them and their check-ins.
      </div>
    <?php endif; ?>
    <form method="post" class="d-flex gap-2">
      <?= csrfField() ?>
      <button class="btn btn-danger" type="submit">Yes, delete it</button>
      <a class="btn btn-secondary" href="/?page=event_detail&id=<?= (int)$event['id'] ?>">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>