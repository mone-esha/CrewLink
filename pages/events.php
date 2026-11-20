<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';

$db = (new Database())->pdo();
$events = new Event($db);


$res = $events->list(
    ['date_from' => date('Y-m-d H:i:s')],
    50,
    0
);
$rows = $res['rows'];

$pageTitle = 'Events';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Upcoming events</h1>
  <?php if (isLoggedIn() && in_array($_SESSION['role'] ?? '', ['organizer', 'admin'], true)): ?>
    <a class="btn btn-primary" href="/?page=event_create">Create event</a>
  <?php endif; ?>
</div>

<?php if (!$rows): ?>
  <div class="alert alert-info">No events yet.</div>
<?php else: ?>
  <div class="row g-3">
    <?php foreach ($rows as $ev): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100">
          <div class="card-body d-flex flex-column">
            <h5 class="card-title"><?= e($ev['title']) ?></h5>
            <p class="card-text text-muted mb-1">
              <?= e(date('D, M j, Y g:i A', strtotime($ev['event_date']))) ?>
            </p>
            <?php if (!empty($ev['location'])): ?>
              <p class="card-text mb-2"><?= e($ev['location']) ?></p>
            <?php endif; ?>
            <?php if (!empty($ev['description'])): ?>
              <p class="card-text small"><?= e(mb_substr($ev['description'], 0, 120)) ?><?= mb_strlen($ev['description']) > 120 ? '…' : '' ?></p>
            <?php endif; ?>
            <a class="btn btn-outline-primary mt-auto" href="/?page=event_detail&id=<?= (int)$ev['id'] ?>">View details</a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>