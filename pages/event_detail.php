<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';

$db = (new Database())->pdo();
$events = new Event($db);

$id = (int)($_GET['id'] ?? 0);
$event = $events->find($id);

if (!$event) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

$pageTitle = $event['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
  <a href="/?page=events" class="text-decoration-none">&larr; Back to events</a>
</div>

<div class="row">
  <div class="col-md-8">
    <h1 class="h3 mb-2"><?= e($event['title']) ?></h1>
    <p class="text-muted mb-1">
      <?= e(date('D, M j, Y g:i A', strtotime($event['event_date']))) ?>
    </p>
    <?php if (!empty($event['location'])): ?>
      <p class="mb-2"><strong>Location:</strong> <?= e($event['location']) ?></p>
    <?php endif; ?>
    <p class="mb-3">
      <span class="badge bg-<?= $event['status'] === 'open' ? 'success' : 'secondary' ?>">
        <?= e($event['status']) ?>
      </span>
    </p>
    <?php
    $canManage = isLoggedIn() && (
    ($_SESSION['role'] ?? '') === 'admin'
    || (int)$event['organizer_id'] === (int)($_SESSION['user_id'] ?? 0)
    );
    ?>
    <?php if ($canManage): ?>
        <div class="mb-3 d-flex gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="/?page=event_edit&id=<?= (int)$event['id'] ?>">Edit</a>
             <a class="btn btn-sm btn-outline-danger"  href="/?page=event_delete&id=<?= (int)$event['id'] ?>">Delete</a>
        </div>
    <?php endif; ?>
        <?php if (!empty($event['description'])): ?>
      <p><?= nl2br(e($event['description'])) ?></p>
            <?php endif; ?>
        </div>
    </div>

<hr class="my-4">

<h2 class="h5 mb-3">Roles</h2>
<div class="alert alert-secondary">
  Roles for this event will appear here soon.
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>