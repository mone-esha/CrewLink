<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);
$errors = [];
$values = ['title' => '', 'location' => '', 'event_date' => '', 'description' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $values['title']       = trim($_POST['title']       ?? '');
    $values['location']    = trim($_POST['location']    ?? '');
    $values['event_date']  = trim($_POST['event_date']  ?? '');
    $values['description'] = trim($_POST['description'] ?? '');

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

    if (!$errors) {
        $id = $events->create(
            (int)$_SESSION['user_id'],
            $values['title'],
            $values['location'] ?: null,
            $values['event_date'],
            $values['description'] ?: null
        );
        flash('success', 'Event created.');
        redirect('/?page=events');
    }
}

$pageTitle = 'Create event';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-7">
    <h1 class="h3 mb-3">Create event</h1>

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
      <button class="btn btn-primary" type="submit">Create event</button>
      <a class="btn btn-link" href="/?page=events">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>