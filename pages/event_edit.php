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

$errors = [];
$values = [
    'title'       => $event['title'],
    'location'    => $event['location'] ?? '',
    'event_date'  => $event['event_date'],
    'description' => $event['description'] ?? '',
    'status'      => $event['status'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $values['title']       = trim($_POST['title']       ?? '');
    $values['location']    = trim($_POST['location']    ?? '');
    $values['event_date']  = trim($_POST['event_date']  ?? '');
    $values['description'] = trim($_POST['description'] ?? '');
    $values['status']      = $_POST['status'] ?? 'open';

    if ($values['title'] === '') {
        $errors['title'] = "Title can't be empty.";
    }
    if ($values['event_date'] === '') {
        $errors['event_date'] = "Event date is required.";
    } else {
        $ts = strtotime($values['event_date']);
        if ($ts === false) {
            $errors['event_date'] = "That doesn't look like a valid date.";
        } else {
            $values['event_date'] = date('Y-m-d H:i:s', $ts);
        }
    }
    if (!in_array($values['status'], ['open', 'closed', 'cancelled'], true)) {
        $values['status'] = 'open';
    }

    if (!$errors) {
        $events->update($id, [
            'title'       => $values['title'],
            'location'    => $values['location'] ?: null,
            'event_date'  => $values['event_date'],
            'description' => $values['description'] ?: null,
            'status'      => $values['status'],
        ]);
        flash('success', 'Event updated.');
        redirect('/?page=event_detail&id=' . $id);
    }
}

$pageTitle = 'Edit event';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7">
    <h1 class="h3 mb-3">Edit event</h1>

    <?php if ($errors): ?>
      <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label" for="title">Title</label>
        <input class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
               id="title" name="title" value="<?= e($values['title']) ?>">
        <?php if (isset($errors['title'])): ?><div class="invalid-feedback"><?= e($errors['title']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="location">Location</label>
        <input class="form-control" id="location" name="location" value="<?= e($values['location']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="event_date">Event date &amp; time</label>
        <input class="form-control <?= isset($errors['event_date']) ? 'is-invalid' : '' ?>"
               id="event_date" name="event_date" type="datetime-local"
               value="<?= e($values['event_date'] ? date('Y-m-d\TH:i', strtotime($values['event_date'])) : '') ?>">
        <?php if (isset($errors['event_date'])): ?><div class="invalid-feedback"><?= e($errors['event_date']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="description">Description</label>
        <textarea class="form-control" id="description" name="description" rows="4"><?= e($values['description']) ?></textarea>
      </div>
      <div class="mb-3">
        <label class="form-label" for="status">Status</label>
        <select class="form-select" id="status" name="status">
          <?php foreach (['open', 'closed', 'cancelled'] as $s): ?>
            <option value="<?= e($s) ?>" <?= $values['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <button class="btn btn-primary" type="submit">Save changes</button>
      <a class="btn btn-link" href="/?page=event_detail&id=<?= $id ?>">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>