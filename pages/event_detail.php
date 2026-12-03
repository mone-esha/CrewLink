<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Application.php';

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
      <a class="btn btn-sm btn-outline-primary" href="/?page=announcements&event_id=<?= (int)$event['id'] ?>">View announcements</a>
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
      <div class="mb-3 d-flex gap-2 flex-wrap">
        <a class="btn btn-sm btn-outline-info"      href="/?page=attendance&event_id=<?= (int)$event['id'] ?>">Attendance</a>
        <a class="btn btn-sm btn-outline-primary"   href="/?page=announcement_create&event_id=<?= (int)$event['id'] ?>">Post announcement</a>
        <a class="btn btn-sm btn-outline-secondary" href="/?page=event_edit&id=<?= (int)$event['id'] ?>">Edit</a>
        <a class="btn btn-sm btn-outline-danger"    href="/?page=event_delete&id=<?= (int)$event['id'] ?>">Delete</a>
      </div>
    <?php endif; ?>

    <?php if (!empty($event['description'])): ?>
      <p><?= nl2br(e($event['description'])) ?></p>
    <?php endif; ?>
  </div>
</div>

<hr class="my-4">
<h2 class="h5 mb-3">Roles</h2>

<?php
require_once __DIR__ . '/../src/Role.php';
$roles = new Role($db);

$roleErrors = [];
$roleValues = ['name' => '', 'slots_needed' => '', 'shift_start' => '', 'shift_end' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_role'])) {
    verifyCsrf();
    if (!$canManage) {
        http_response_code(403);
        require __DIR__ . '/../403.php';
        exit;
    }
    $roleValues['name']         = trim($_POST['name']         ?? '');
    $roleValues['slots_needed'] = trim($_POST['slots_needed'] ?? '');
    $roleValues['shift_start']  = trim($_POST['shift_start']  ?? '');
    $roleValues['shift_end']    = trim($_POST['shift_end']    ?? '');

    if ($roleValues['name'] === '') {
        $roleErrors['name'] = "Role name can't be empty.";
    }
    if (!ctype_digit($roleValues['slots_needed']) || (int)$roleValues['slots_needed'] < 1) {
        $roleErrors['slots_needed'] = "Slots must be a whole number of 1 or more.";
    }
    $startTs = strtotime($roleValues['shift_start']);
    $endTs   = strtotime($roleValues['shift_end']);
    if ($startTs === false) {
        $roleErrors['shift_start'] = "Shift start is required.";
    }
    if ($endTs === false) {
        $roleErrors['shift_end'] = "Shift end is required.";
    }
    if ($startTs !== false && $endTs !== false && $endTs <= $startTs) {
        $roleErrors['shift_end'] = "Shift end must be after shift start.";
    }

    if (!$roleErrors) {
        $roles->create(
            (int)$event['id'],
            $roleValues['name'],
            (int)$roleValues['slots_needed'],
            date('Y-m-d H:i:s', $startTs),
            date('Y-m-d H:i:s', $endTs)
        );
        flash('success', 'Role added.');
        redirect('/?page=event_detail&id=' . (int)$event['id']);
    }
}

$apps = new Application($db);

$isVolunteer = isLoggedIn() && ($_SESSION['role'] ?? '') === 'volunteer';
$myApplications = [];
if ($isVolunteer) {
    foreach ($apps->listByVolunteer((int)$_SESSION['user_id']) as $a) {
        if ($a['status'] !== 'cancelled') {
            $myApplications[(int)$a['role_id']] = $a;
        }
    }
}

$eventRoles = $roles->listByEvent((int)$event['id']);
?>
<?php if ($isVolunteer && $apps->noShowCount((int)$_SESSION['user_id']) >= 3): ?>
  <div class="alert alert-warning">
    Your account is blocked from applying due to 3+ no-shows. Contact an organizer.
  </div>
<?php endif; ?>

<?php if (!$eventRoles): ?>
  <p class="text-muted">No roles yet.</p>
<?php else: ?>
  <table class="table align-middle">
    <thead>
      <tr>
        <th>Role</th>
        <th>Shift</th>
        <th class="text-center">Slots</th>
        <th class="text-end">Open</th>
        <?php if ($isVolunteer): ?><th class="text-end">Apply</th><?php endif; ?>
        <?php if ($canManage): ?><th class="text-end">Actions</th><?php endif; ?>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($eventRoles as $r):
        $needed   = (int)$r['slots_needed'];
        $accepted = (int)$r['accepted'];
        $left     = max(0, $needed - $accepted);
        $full     = $left === 0;
      ?>
        <tr>
          <td><?= e($r['name']) ?></td>
          <td class="small">
            <?= e(date('M j, g:i A', strtotime($r['shift_start']))) ?>
            – <?= e(date('g:i A', strtotime($r['shift_end']))) ?>
          </td>
          <td class="text-center small text-muted"><?= $accepted ?> / <?= $needed ?></td>
          <td class="text-end">
            <?php if ($full): ?>
              <span class="badge bg-danger">Full</span>
            <?php else: ?>
              <span class="badge bg-success"><?= $left ?> slot<?= $left === 1 ? '' : 's' ?> left</span>
            <?php endif; ?>
          </td>

          <?php if ($isVolunteer): ?>
            <td class="text-end">
              <?php
              $mine = $myApplications[(int)$r['id']] ?? null;
              if ($mine):
              ?>
                <span class="badge bg-<?=
                  $mine['status'] === 'accepted' ? 'success'
                  : ($mine['status'] === 'pending' ? 'warning text-dark' : 'secondary')
                ?>"><?= e($mine['status']) ?></span>
              <?php elseif ($full): ?>
                <span class="text-muted small">Full</span>
              <?php elseif ($event['status'] !== 'open'): ?>
                <span class="text-muted small">Closed</span>
              <?php else: ?>
                <form method="post" action="/?page=apply" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="role_id" value="<?= (int)$r['id'] ?>">
                  <button class="btn btn-sm btn-primary" type="submit">Apply</button>
                </form>
              <?php endif; ?>
            </td>
          <?php endif; ?>

          <?php if ($canManage): ?>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-primary" href="/?page=applicants&role_id=<?= (int)$r['id'] ?>">Applicants</a>
              <a class="btn btn-sm btn-outline-secondary" href="/?page=role_edit&id=<?= (int)$r['id'] ?>">Edit</a>
              <a class="btn btn-sm btn-outline-danger"  href="/?page=role_delete&id=<?= (int)$r['id'] ?>">Delete</a>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
<?php endif; ?>

<?php if ($canManage): ?>
  <div class="card mt-3">
    <div class="card-body">
      <h3 class="h6 mb-3">Add a role</h3>
      <?php if ($roleErrors): ?>
        <div class="alert alert-danger">Please fix the errors below.</div>
      <?php endif; ?>
      <form method="post" novalidate>
        <?= csrfField() ?>
        <input type="hidden" name="add_role" value="1">
        <div class="row g-2">
          <div class="col-md-4">
            <label class="form-label" for="role_name">Role name</label>
            <input class="form-control <?= isset($roleErrors['name']) ? 'is-invalid' : '' ?>"
                   id="role_name" name="name" value="<?= e($roleValues['name']) ?>">
            <?php if (isset($roleErrors['name'])): ?><div class="invalid-feedback"><?= e($roleErrors['name']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-2">
            <label class="form-label" for="slots_needed">Slots</label>
            <input class="form-control <?= isset($roleErrors['slots_needed']) ? 'is-invalid' : '' ?>"
                   id="slots_needed" name="slots_needed" type="number" min="1"
                   value="<?= e($roleValues['slots_needed']) ?>">
            <?php if (isset($roleErrors['slots_needed'])): ?><div class="invalid-feedback"><?= e($roleErrors['slots_needed']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="shift_start">Shift start</label>
            <input class="form-control <?= isset($roleErrors['shift_start']) ? 'is-invalid' : '' ?>"
                   id="shift_start" name="shift_start" type="datetime-local"
                   value="<?= e($roleValues['shift_start'] ? date('Y-m-d\TH:i', strtotime($roleValues['shift_start'])) : '') ?>">
            <?php if (isset($roleErrors['shift_start'])): ?><div class="invalid-feedback"><?= e($roleErrors['shift_start']) ?></div><?php endif; ?>
          </div>
          <div class="col-md-3">
            <label class="form-label" for="shift_end">Shift end</label>
            <input class="form-control <?= isset($roleErrors['shift_end']) ? 'is-invalid' : '' ?>"
                   id="shift_end" name="shift_end" type="datetime-local"
                   value="<?= e($roleValues['shift_end'] ? date('Y-m-d\TH:i', strtotime($roleValues['shift_end'])) : '') ?>">
            <?php if (isset($roleErrors['shift_end'])): ?><div class="invalid-feedback"><?= e($roleErrors['shift_end']) ?></div><?php endif; ?>
          </div>
        </div>
        <button class="btn btn-primary mt-3" type="submit">Add role</button>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>