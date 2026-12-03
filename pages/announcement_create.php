<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Role.php';
require_once __DIR__ . '/../src/Announcement.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);
$roles  = new Role($db);
$anns   = new Announcement($db);

$eventId = (int)($_GET['event_id'] ?? 0);
$event = $events->find($eventId);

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

$eventRoles = $roles->listByEvent($eventId);

$errors = [];
$values = ['audience' => 'crew', 'role_id' => '', 'title' => '', 'body' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $values['audience'] = $_POST['audience'] ?? 'crew';
    $values['role_id']  = $_POST['role_id'] ?? '';
    $values['title']    = trim($_POST['title'] ?? '');
    $values['body']     = trim($_POST['body'] ?? '');

    if (!in_array($values['audience'], ['crew', 'role'], true)) {
        $values['audience'] = 'crew';
    }
    $roleId = ($values['audience'] === 'role' && $values['role_id'] !== '')
        ? (int)$values['role_id'] : null;

    $result = $anns->create(
        $eventId,
        (int)$_SESSION['user_id'],
        $values['audience'],
        $roleId,
        $values['title'],
        $values['body']
    );

    if ($result['ok']) {
        flash('success', 'Announcement posted.');
        redirect('/?page=event_detail&id=' . $eventId);
    } else {
        $errors['general'] = $result['error'];
    }
}

$pageTitle = 'Post announcement';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
  <a href="/?page=event_detail&id=<?= (int)$event['id'] ?>" class="text-decoration-none">
    &larr; Back to <?= e($event['title']) ?>
  </a>
</div>

<div class="row justify-content-center">
  <div class="col-md-7">
    <h1 class="h3 mb-3">Post announcement — <?= e($event['title']) ?></h1>

    <?php if (isset($errors['general'])): ?>
      <div class="alert alert-danger"><?= e($errors['general']) ?></div>
    <?php endif; ?>

    <form method="post" novalidate id="post-form">
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label">Audience</label>
        <div class="form-check">
          <input class="form-check-input" type="radio" id="aud_crew" name="audience"
                 value="crew" <?= $values['audience'] === 'crew' ? 'checked' : '' ?>>
          <label class="form-check-label" for="aud_crew">Whole crew</label>
        </div>
        <div class="form-check">
          <input class="form-check-input" type="radio" id="aud_role" name="audience"
                 value="role" <?= $values['audience'] === 'role' ? 'checked' : '' ?>>
          <label class="form-check-label" for="aud_role">One role</label>
        </div>
      </div>

      <div class="mb-3" id="role-select-wrap"
           style="<?= $values['audience'] === 'role' ? '' : 'display:none;' ?>">
        <label class="form-label" for="role_id">Role</label>
        <select class="form-select" id="role_id" name="role_id">
          <option value="">— Select role —</option>
          <?php foreach ($eventRoles as $r): ?>
            <option value="<?= (int)$r['id'] ?>"
                    <?= (string)$values['role_id'] === (string)$r['id'] ? 'selected' : '' ?>>
              <?= e($r['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="mb-3">
        <label class="form-label" for="title">Title</label>
        <input class="form-control" id="title" name="title" value="<?= e($values['title']) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="body">Body</label>
        <textarea class="form-control" id="body" name="body" rows="5"><?= e($values['body']) ?></textarea>
      </div>
      <button class="btn btn-primary" type="submit">Post announcement</button>
      <a class="btn btn-link" href="/?page=event_detail&id=<?= (int)$event['id'] ?>">Cancel</a>
    </form>
  </div>
</div>

<script>
document.querySelectorAll('input[name="audience"]').forEach(function (el) {
  el.addEventListener('change', function () {
    document.getElementById('role-select-wrap').style.display =
      this.value === 'role' ? '' : 'none';
  });
});

document.getElementById('post-form').addEventListener('submit', async (e) => {
  e.preventDefault();
  const f = e.target;
  const btn = f.querySelector('button[type="submit"]');
  const orig = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Posting…';

  const payload = {
    action: 'post',
    event_id: <?= (int)$eventId ?>,
    audience: f.audience.value,
    role_id: f.role_id.value,
    title: f.title.value,
    body: f.body.value
  };
  try {
    const res = await fetch('/api/announcement_action.php', {
      method: 'POST',
      headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': window.CSRF_TOKEN
        },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!res.ok || !data.ok) throw new Error(data.error || 'Failed');
    window.location = '/?page=event_detail&id=' + <?= (int)$eventId ?>;
  } catch (err) {
    btn.disabled = false;
    btn.innerHTML = orig;
    alert(err.message);
  }
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>