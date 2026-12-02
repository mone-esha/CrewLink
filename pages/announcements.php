<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Announcement.php';

requireLogin();

$db = (new Database())->pdo();
$events = new Event($db);
$anns   = new Announcement($db);

$eventId = (int)($_GET['event_id'] ?? 0);
$event = $events->find($eventId);

if (!$event) {
    http_response_code(404);
    require __DIR__ . '/../404.php';
    exit;
}

$viewerRole = $_SESSION['role'] ?? '';
$viewerId   = (int)$_SESSION['user_id'];

if ($viewerRole === 'organizer' && (int)$event['organizer_id'] !== $viewerId) {
    http_response_code(403);
    require __DIR__ . '/../403.php';
    exit;
}

$canManage = isLoggedIn() && (
    $viewerRole === 'admin'
    || (int)$event['organizer_id'] === $viewerId
);

$p = max(1, (int)($_GET['p'] ?? 1));
$countRes = $anns->listForViewer($eventId, $viewerId, $viewerRole, 1, 0);
$pg = paginate($countRes['total'], 10, $p);

$res  = $anns->listForViewer($eventId, $viewerId, $viewerRole, $pg['perPage'], $pg['offset']);
$rows = $res['rows'];

$pageTitle = 'Announcements — ' . $event['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
  <a href="/?page=event_detail&id=<?= (int)$event['id'] ?>" class="text-decoration-none">
    &larr; Back to <?= e($event['title']) ?>
  </a>
</div>

<h1 class="h3 mb-1">Announcements — <?= e($event['title']) ?></h1>
<p class="text-muted mb-3"><?= count($rows) ?> of <?= $pg['total'] ?> · page <?= $pg['page'] ?> of <?= $pg['pages'] ?></p>

<?php if (!$rows): ?>
  <div class="alert alert-info">No announcements yet.</div>
<?php else: ?>
  <?php foreach ($rows as $a): ?>
    <div class="card mb-3" data-ann-id="<?= (int)$a['id'] ?>" data-pinned="<?= $a['is_pinned'] ? '1' : '0' ?>">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-start mb-2">
          <h2 class="h5 mb-0">
            <span class="badge bg-warning text-dark me-1 pinned-badge" style="<?= $a['is_pinned'] ? '' : 'display:none;' ?>">Pinned</span>
            <span class="ann-title"><?= e($a['title']) ?></span>
          </h2>
          <div class="d-flex gap-2 align-items-center">
            <?php if ($a['audience'] === 'role'): ?>
              <span class="badge bg-info text-dark">Role: <?= e($a['role_name'] ?? '(deleted)') ?></span>
            <?php else: ?>
              <span class="badge bg-secondary">Crew</span>
            <?php endif; ?>
            <?php if ($canManage): ?>
              <button type="button" class="btn btn-sm btn-outline-secondary" data-action="pin" data-id="<?= (int)$a['id'] ?>">
                <?= $a['is_pinned'] ? 'Unpin' : 'Pin' ?>
              </button>
              <button type="button" class="btn btn-sm btn-outline-primary" data-action="edit" data-id="<?= (int)$a['id'] ?>">Edit</button>
              <button type="button" class="btn btn-sm btn-outline-danger" data-action="delete" data-id="<?= (int)$a['id'] ?>">Delete</button>
            <?php endif; ?>
          </div>
        </div>
        <p class="mb-2 ann-body"><?= nl2br(e($a['body'])) ?></p>
        <p class="text-muted small mb-0">
          By <?= e($a['author_name']) ?> · <?= e(date('M j, Y g:i A', strtotime($a['created_at']))) ?>
        </p>
      </div>
    </div>
  <?php endforeach; ?>

  <?php if ($pg['pages'] > 1): ?>
    <div class="mt-3">
      <?= renderPagination('/?page=announcements&event_id=' . $eventId, $pg) ?>
    </div>
  <?php endif; ?>
<?php endif; ?>

<template id="edit-tpl">
  <form class="ann-edit-form mt-2">
    <input class="form-control form-control-sm mb-2 ann-edit-title">
    <textarea class="form-control form-control-sm mb-2 ann-edit-body" rows="3"></textarea>
    <button class="btn btn-sm btn-primary" type="submit">Save</button>
    <button class="btn btn-sm btn-link" type="button" data-cancel>Cancel</button>
  </form>
</template>

<script src="/assets/js/announcements.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>