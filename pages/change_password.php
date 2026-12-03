<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';

requireLogin();

$db = (new Database())->pdo();
$errors = [];

$stmt = $db->prepare("SELECT password_hash FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$row = $stmt->fetch();

if (!$row) {
    $_SESSION = [];
    session_destroy();
    redirect('/?page=login');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $current = $_POST['current_password'] ?? '';
    $new     = $_POST['new_password']     ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '') {
        $errors['current'] = "Enter your current password.";
    } elseif (!password_verify($current, $row['password_hash'])) {
        $errors['current'] = "Current password is incorrect.";
    }

    if (strlen($new) < 8) {
        $errors['new'] = "New password must be at least 8 characters.";
    }
    if ($new !== $confirm) {
        $errors['confirm'] = "New passwords don't match.";
    }

    if (!$errors) {
        $newHash = password_hash($new, PASSWORD_DEFAULT);
        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$newHash, $_SESSION['user_id']]);
        flash('success', 'Password changed.');
        redirect('/?page=profile');
    }
}

$pageTitle = 'Change password';
require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-3">Change password</h1>

    <?php if ($errors): ?>
      <div class="alert alert-danger">Please fix the errors below.</div>
    <?php endif; ?>

    <form method="post" novalidate>
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label" for="current_password">Current password</label>
        <input class="form-control <?= isset($errors['current']) ? 'is-invalid' : '' ?>"
               id="current_password" name="current_password" type="password">
        <?php if (isset($errors['current'])): ?><div class="invalid-feedback"><?= e($errors['current']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="new_password">New password</label>
        <input class="form-control <?= isset($errors['new']) ? 'is-invalid' : '' ?>"
               id="new_password" name="new_password" type="password">
        <?php if (isset($errors['new'])): ?><div class="invalid-feedback"><?= e($errors['new']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="confirm_password">Confirm new password</label>
        <input class="form-control <?= isset($errors['confirm']) ? 'is-invalid' : '' ?>"
               id="confirm_password" name="confirm_password" type="password">
        <?php if (isset($errors['confirm'])): ?><div class="invalid-feedback"><?= e($errors['confirm']) ?></div><?php endif; ?>
      </div>
      <button class="btn btn-primary" type="submit">Change password</button>
      <a class="btn btn-link" href="/?page=profile">Cancel</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>