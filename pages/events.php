<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';

$db = (new Database())->pdo();
$events = new Event($db);

$title     = trim($_GET['title']     ?? '');
$location  = trim($_GET['location']  ?? '');
$date_from = trim($_GET['date_from'] ?? '');
$date_to   = trim($_GET['date_to']   ?? '');
$p         = max(1, (int)($_GET['p'] ?? 1));

$filters = [];
if ($title     !== '') $filters['title']     = $title;
if ($location  !== '') $filters['location']  = $location;
if ($date_from !== '') $filters['date_from'] = $date_from . ' 00:00:00';
if ($date_to   !== '') $filters['date_to']   = $date_to   . ' 23:59:59';
if ($date_from === '' && $date_to === '') {
    $filters['date_from'] = date('Y-m-d H:i:s');
}

$countRes  = $events->list($filters, 1, 0);
$total     = $countRes['total'];

$pg = paginate($total, 10, $p);

$res  = $events->list($filters, $pg['perPage'], $pg['offset']);
$rows = $res['rows'];

$pageTitle = 'Events';
require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">Events</h1>
  <?php if (isLoggedIn() && in_array($_SESSION['role'] ?? '', ['organizer', 'admin'], true)): ?>
    <a class="btn btn-primary" href="/?page=event_create">Create event</a>
  <?php endif; ?>
</div>

<form class="row g-2 mb-4" method="get" action="/">
  <input type="hidden" name="page" value="events">
  <div class="col-md-3">
    <input class="form-control" name="title" placeholder="Search title" value="<?= e($title) ?>">
  </div>
  <div class="col-md-3">
    <input class="form-control" name="location" placeholder="Location" value="<?= e($location) ?>">
  </div>
  <div class="col-md-2">
    <input class="form-control" name="date_from" type="date" value="<?= e($date_from) ?>">
  </div>
  <div class="col-md-2">
    <input class="form-control" name="date_to" type="date" value="<?= e($date_to) ?>">
  </div>
  <div class="col-md-2 d-flex gap-2">
    <button class="btn btn-primary flex-fill" type="submit">Filter</button>
    <a class="btn btn-outline-secondary" href="/?page=events">Reset</a>
  </div>
</form>

<?php if (!$rows): ?>
  <div class="alert alert-info">No events match your search.</div>
<?php else: ?>
  <p class="text-muted small">
    Showing <?= count($rows) ?> of <?= $pg['total'] ?> event(s) —
    page <?= $pg['page'] ?> of <?= $pg['pages'] ?>.
  </p>
  
  <div class="row g-3">
    <?php foreach ($rows as $ev): ?>
      <div class="col-md-6 col-lg-4">
        <div class="card h-100 shadow-sm border-0">
          <div class="card-body d-flex flex-column">
            <!-- Title -->
            <h5 class="card-title fw-bold text-primary mb-2"><?= e($ev['title']) ?></h5>
            
            <!-- Date -->
            <p class="card-text text-muted mb-1 small">
              <i class="bi bi-calendar-event"></i> <?= e(date('D, M j, Y g:i A', strtotime($ev['event_date']))) ?>
            </p>
            
            <!-- Location -->
            <?php if (!empty($ev['location'])): ?>
              <p class="card-text mb-2 small">
                <i class="bi bi-geo-alt"></i> <?= e($ev['location']) ?>
              </p>
            <?php endif; ?>
            
            <!-- Description -->
            <?php if (!empty($ev['description'])): ?>
              <p class="card-text small text-secondary">
                <?= e(mb_substr($ev['description'], 0, 120)) ?><?= mb_strlen($ev['description']) > 120 ? '…' : '' ?>
              </p>
            <?php endif; ?>
            
            <!-- Button -->
            <a class="btn btn-outline-primary mt-auto btn-sm" href="/?page=event_detail&id=<?= (int)$ev['id'] ?>">
              View details
            </a>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="mt-4">
    <?= renderPagination('/?page=events', $pg) ?>
  </div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>