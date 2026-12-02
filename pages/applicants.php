<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Role.php';
require_once __DIR__ . '/../src/Application.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);
$roles  = new Role($db);
$apps   = new Application($db);

$roleId = (int)($_GET['role_id'] ?? 0);
$role = $roles->find($roleId);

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


$status = $_GET['status'] ?? '';
$allowedStatuses = ['pending', 'accepted', 'rejected', 'cancelled'];
$statusFilter = in_array($status, $allowedStatuses, true) ? $status : null;


$p = max(1, (int)($_GET['p'] ?? 1));
$countRes = $apps->listByRole($roleId, $statusFilter, 1, 0);
$pg = paginate($countRes['total'], 10, $p);

$res = $apps->listByRole($roleId, $statusFilter, $pg['perPage'], $pg['offset']);
$rows = $res['rows'];

$accepted = $apps->acceptedCount($roleId);
$slotsLeft = max(0, (int)$role['slots_needed'] - $accepted);

$pageTitle = 'Applicants — ' . $role['name'];
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
  <a href="/?page=event_detail&id=<?= (int)$event['id'] ?>" class="text-decoration-none">
    &larr; Back to <?= e($event['title']) ?>
  </a>
</div>

<h1 class="h3 mb-1">Applicants — <?= e($role['name']) ?></h1>
<p class="text-muted mb-3">
  <?= e($event['title']) ?>
  · Shift: <?= e(date('M j, g:i A', strtotime($role['shift_start']))) ?>
  – <?= e(date('g:i A', strtotime($role['shift_end']))) ?>
  · <strong><?= $accepted ?> / <?= (int)$role['slots_needed'] ?></strong> accepted
  (<span id="role-slots-left" class="<?= $slotsLeft === 0 ? 'text-danger' : 'text-success' ?>"><?= $slotsLeft ?> slot<?= $slotsLeft === 1 ? '' : 's' ?> left</span>)
</p>

<div class="mb-3 d-flex gap-2 flex-wrap">
  <?php
  $tabs = ['' => 'All'] + array_combine($allowedStatuses, array_map('ucfirst', $allowedStatuses));
  foreach ($tabs as $val => $label):
    $isActive = ($statusFilter ?? '') === $val;
    $qs = ['page' => 'applicants', 'role_id' => $roleId];
    if ($val !== '') $qs['status'] = $val;
  ?>
    <a class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-outline-secondary' ?>"
       href="/?<?= e(http_build_query($qs)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<?php if (!$rows): ?>
  <div class="alert alert-info">No applications<?= $statusFilter ? ' with status "' . e($statusFilter) . '"' : '' ?> yet.</div>
<?php else: ?>
  <p class="text-muted small">
    Showing <?= count($rows) ?> of <?= $pg['total'] ?> — page <?= $pg['page'] ?> of <?= $pg['pages'] ?>.
  </p>

  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Volunteer</th>
          <th>Email</th>
          <th>Applied</th>
          <th class="text-center">No-shows</th>
          <th>Status</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $a):
          $badge = match ($a['status']) {
              'accepted'  => 'success',
              'pending'   => 'warning text-dark',
              'rejected'  => 'danger',
              'cancelled' => 'secondary',
              default     => 'secondary',
          };
        ?>
          <tr>
            <td><?= e($a['volunteer_name']) ?></td>
            <td class="small text-muted"><?= e($a['volunteer_email']) ?></td>
            <td class="small"><?= e(date('M j, Y g:i A', strtotime($a['applied_at']))) ?></td>
            <td class="text-center">
              <?php if ((int)$a['no_show_count'] >= 3): ?>
                <span class="badge bg-danger"><?= (int)$a['no_show_count'] ?></span>
              <?php else: ?>
                <?= (int)$a['no_show_count'] ?>
              <?php endif; ?>
            </td>
            <td class="status-cell">
              <span class="badge bg-<?= $badge ?>"><?= e($a['status']) ?></span>
            </td>
            <td class="text-end action-cell">
              <?php if ($a['status'] === 'pending'): ?>
                <button type="button"
                        class="btn btn-sm btn-success"
                        data-decision="accept"
                        data-application-id="<?= (int)$a['id'] ?>">
                  Accept
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-danger"
                        data-decision="reject"
                        data-application-id="<?= (int)$a['id'] ?>">
                  Reject
                </button>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    <?= renderPagination('/?page=applicants&role_id=' . $roleId . ($statusFilter ? '&status=' . urlencode($statusFilter) : ''), $pg) ?>
  </div>
<?php endif; ?>

<script src="/assets/js/applicants.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>