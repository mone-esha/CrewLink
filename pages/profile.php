<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/User.php';

requireLogin();

$db = (new Database())->pdo();
$errors = [];

$stmt = $db->prepare("SELECT id, name, email, role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

if (!$user) {
    $_SESSION = [];
    session_destroy();
    redirect('/?page=login');
}

$name  = $user['name'];
$email = $user['email'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($name === '')  $errors['name'] = "Name can't be empty.";
    if ($email === '') $errors['email'] = "Email can't be empty.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "That doesn't look like a valid email.";

    if (!$errors) {
        $users = new User($db);
        $existing = $users->findByEmail($email);
        if ($existing && (int)$existing['id'] !== (int)$user['id']) {
            $errors['email'] = "That email is already registered.";
        }
    }

    if (!$errors) {
        try {
            $stmt = $db->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
            $stmt->execute([$name, $email, $user['id']]);
            $_SESSION['name'] = $name;
            flash('success', 'Profile updated.');
            redirect('/?page=profile');
        } catch (PDOException $e) {
            $errors['email'] = "That email is already registered.";
        }
    }
}

$pageTitle = 'Profile';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-3">My profile</h1>
    <p class="text-muted">Role: <?= e($user['role']) ?></p>

    <?php if ($errors): ?>
      <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label" for="name">Name</label>
        <input class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
               id="name" name="name" value="<?= e($name) ?>">
        <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               id="email" name="email" type="email" value="<?= e($email) ?>">
        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
      </div>
      <button class="btn btn-primary" type="submit">Save changes</button>
      <a class="btn btn-secondary" href="/?page=change_password">Change password</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>