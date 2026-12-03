<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/User.php';

requireRole('admin');

$db = (new Database())->pdo();
$users = new User($db);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $targetId = (int)($_POST['user_id'] ?? 0);
    $selfId = (int)$_SESSION['user_id'];
    $target = $users->find($targetId);

    if (!$target) {
        flash('danger', 'User not found.');
        redirect('/?page=admin_users');
    }

    if ($action === 'set_role') {
        $newRole = $_POST['role'] ?? '';
        if (!in_array($newRole, ['admin','organizer','volunteer'], true)) {
            flash('danger', 'Invalid role.');
            redirect('/?page=admin_users');
        }
        if ($targetId === $selfId && $newRole !== 'admin') {
            flash('danger', "You can't demote yourself.");
            redirect('/?page=admin_users');
        }
        if ($target['role'] === 'admin' && $newRole !== 'admin' && $users->countByRole('admin') <= 1) {
            flash('danger', 'Cannot demote the last admin.');
            redirect('/?page=admin_users');
        }
        $ok = $users->setRole($targetId, $newRole);
        flash($ok ? 'success' : 'danger', $ok ? 'Role updated.' : 'Could not update role.');
        redirect('/?page=admin_users');
    }

    if ($action === 'delete') {
        if ($targetId === $selfId) {
            flash('danger', "You can't delete yourself.");
            redirect('/?page=admin_users');
        }
        if ($target['role'] === 'admin' && $users->countByRole('admin') <= 1) {
            flash('danger', 'Cannot delete the last admin.');
            redirect('/?page=admin_users');
        }
        $ok = $users->delete($targetId);
        flash($ok ? 'success' : 'danger', $ok ? 'User deleted.' : 'Could not delete user.');
        redirect('/?page=admin_users');
    }
}


$roleFilter = $_GET['role'] ?? '';
if (!in_array($roleFilter, ['admin','organizer','volunteer'], true)) {
    $roleFilter = '';
}
$p = max(1, (int)($_GET['p'] ?? 1));
$countRes = $users->listAll($roleFilter === '' ? null : $roleFilter, 1, 0);
$pg = paginate($countRes['total'], 20, $p);
$res  = $users->listAll($roleFilter === '' ? null : $roleFilter, $pg['perPage'], $pg['offset']);
$rows = $res['rows'];
$selfId = (int)$_SESSION['user_id'];

$pageTitle = 'Manage users';
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
  <a href="/?page=admin_dashboard" class="text-decoration-none">&larr; Admin dashboard</a>
</div>

<h1 class="h3 mb-3">Manage users</h1>

<div class="mb-3 d-flex gap-2 flex-wrap">
  <?php
  $tabs = ['' => 'All'] + array_combine(['admin','organizer','volunteer'], ['Admin','Organizer','Volunteer']);
  foreach ($tabs as $val => $label):
    $isActive = $roleFilter === $val;
    $qs = ['page' => 'admin_users'];
    if ($val !== '') $qs['role'] = $val;
  ?>
    <a class="btn btn-sm <?= $isActive ? 'btn-primary' : 'btn-outline-secondary' ?>"
       href="/?<?= e(http_build_query($qs)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<p class="text-muted small"><?= count($rows) ?> of <?= $pg['total'] ?> · page <?= $pg['page'] ?> of <?= $pg['pages'] ?></p>

<div class="table-responsive">
  <table class="table align-middle">
    <thead>
      <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>Role</th>
        <th class="text-center">No-shows</th>
        <th class="text-end">Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($rows as $u):
        $isSelf = (int)$u['id'] === $selfId;
        $isLastAdmin = $u['role'] === 'admin' && $users->countByRole('admin') <= 1;
      ?>
        <tr>
          <td class="small text-muted"><?= (int)$u['id'] ?></td>
          <td><?= e($u['name']) ?><?= $isSelf ? ' <span class="badge bg-secondary">You</span>' : '' ?></td>
          <td class="small text-muted"><?= e($u['email']) ?></td>
          <td>
            <?php if ($isSelf || $isLastAdmin): ?>
              <span class="badge bg-<?=
                $u['role'] === 'admin' ? 'danger'
                : ($u['role'] === 'organizer' ? 'warning text-dark' : 'secondary')
              ?>"><?= e($u['role']) ?></span>
              <span class="small text-muted">(locked)</span>
            <?php else: ?>
              <form method="post" class="d-inline" onsubmit="return confirm('Change this user\'s role?');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="set_role">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <select class="form-select form-select-sm d-inline w-auto" name="role"
                        onchange="this.form.requestSubmit()">
                  <?php foreach (['admin','organizer','volunteer'] as $r): ?>
                    <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                  <?php endforeach; ?>
                </select>
              </form>
            <?php endif; ?>
          </td>
          <td class="text-center">
            <?php if ((int)$u['no_show_count'] >= 3): ?>
              <span class="badge bg-danger"><?= (int)$u['no_show_count'] ?></span>
            <?php else: ?>
              <?= (int)$u['no_show_count'] ?>
            <?php endif; ?>
          </td>
          <td class="text-end">
            <?php if ($isSelf || $isLastAdmin): ?>
              <span class="text-muted small">—</span>
            <?php else: ?>
              <form method="post" class="d-inline"
                    onsubmit="return confirm('Delete this user? This also deletes their events, applications, check-ins, and announcements. Cannot be undone.');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php if ($pg['pages'] > 1): ?>
  <div class="mt-3">
    <?= renderPagination('/?page=admin_users' . ($roleFilter ? '&role=' . urlencode($roleFilter) : ''), $pg) ?>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>