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

$accepted = $roles->acceptedCount($id);
$errors = [];
$values = [
    'name'         => $role['name'],
    'slots_needed' => (string)$role['slots_needed'],
    'shift_start'  => $role['shift_start'],
    'shift_end'    => $role['shift_end'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $values['name']         = trim($_POST['name']         ?? '');
    $values['slots_needed'] = trim($_POST['slots_needed'] ?? '');
    $values['shift_start']  = trim($_POST['shift_start']  ?? '');
    $values['shift_end']    = trim($_POST['shift_end']    ?? '');

    if ($values['name'] === '') {
        $errors['name'] = "Role name can't be empty.";
    }
    if (!ctype_digit($values['slots_needed']) || (int)$values['slots_needed'] < 1) {
        $errors['slots_needed'] = "Slots must be a whole number of 1 or more.";
    } elseif ((int)$values['slots_needed'] < $accepted) {
        $errors['slots_needed'] = "Cannot set slots below {$accepted} — {$accepted} already accepted.";
    }

    $startTs = strtotime($values['shift_start']);
    $endTs   = strtotime($values['shift_end']);
    if ($startTs === false) $errors['shift_start'] = "Shift start is required.";
    if ($endTs   === false) $errors['shift_end']   = "Shift end is required.";
    if ($startTs !== false && $endTs !== false && $endTs <= $startTs) {
        $errors['shift_end'] = "Shift end must be after shift start.";
    }

    if (!$errors) {
        $roles->update($id, [
            'name'         => $values['name'],
            'slots_needed' => (int)$values['slots_needed'],
            'shift_start'  => date('Y-m-d H:i:s', $startTs),
            'shift_end'    => date('Y-m-d H:i:s', $endTs),
        ]);
        flash('success', 'Role updated.');
        redirect('/?page=event_detail&id=' . (int)$event['id']);
    }
}

$pageTitle = 'Edit role';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7">
    <h1 class="h3 mb-3">Edit role</h1>
    <p class="text-muted">Event: <?= e($event['title']) ?> · <?= $accepted ?> accepted</p>

    <?php if ($errors): ?>
      <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label" for="name">Role name</label>
        <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
               id="name" name="name" value="<?= e($values['name']) ?>">
        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="slots_needed">Slots needed</label>
        <input class="form-control <?= isset($errors['slots_needed']) ? 'is-invalid' : '' ?>"
               id="slots_needed" name="slots_needed" type="number" min="1"
               value="<?= e($values['slots_needed']) ?>">
        <?php if (isset($errors['slots_needed'])): ?><div class="invalid-feedback"><?= e($errors['slots_needed']) ?></div><?php endif; ?>
      </div>
      <div class="row g-2 mb-3">
        <div class="col-md-6">
          <label class="form-label" for="shift_start">Shift start</label>
          <input class="form-control <?= isset($errors['shift_start']) ? 'is-invalid' : '' ?>"
                 id="shift_start" name="shift_start" type="datetime-local"
                 value="<?= e($values['shift_start'] ? date('Y-m-d\TH:i', strtotime($values['shift_start'])) : '') ?>">
          <?php if (isset($errors['shift_start'])): ?><div class="invalid-feedback"><?= e($errors['shift_start']) ?></div><?php endif; ?>
        </div>
        <div class="col-md-6">
          <label class="form-label" for="shift_end">Shift end</label>
          <input class="form-control <?= isset($errors['shift_end']) ? 'is-invalid' : '' ?>"
                 id="shift_end" name="shift_end" type="datetime-local"
                 value="<?= e($values['shift_end'] ? date('Y-m-d\TH:i', strtotime($values['shift_end'])) : '') ?>">
          <?php if (isset($errors['shift_end'])): ?><div class="invalid-feedback"><?= e($errors['shift_end']) ?></div><?php endif; ?>
        </div>
      </div>
      <button class="btn btn-primary" type="submit">Save changes</button>
      <a class="btn btn-link" href="/?page=event_detail&id=<?= (int)$event['id'] ?>">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>