<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/User.php';

$pageTitle = 'Sign up';
$errors = [];
$name  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $name  = trim($_POST['name']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password']  ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($name === '')  $errors['name'] = "Name can't be empty.";
    if ($email === '') $errors['email'] = "Email can't be empty.";
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "That doesn't look like a valid email.";
    if (strlen($pass) < 8) $errors['password'] = "Password must be at least 8 characters.";
    if ($pass !== $pass2)  $errors['password2'] = "Passwords don't match.";

    if (!$errors) {
        $db = (new Database())->pdo();
        $users = new User($db);

        if ($users->findByEmail($email)) {
            $errors['email'] = "That email is already registered.";
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            try {
                $users->create($name, $email, $hash, 'volunteer');
                flash('success', 'Account created. Please log in.');
                redirect('/?page=login');
            } catch (PDOException $e) {
                $errors['email'] = "That email is already registered.";
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-6">
    <h1 class="h3 mb-3">Sign up</h1>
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
      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
               id="password" name="password" type="password">
        <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
      </div>
      <div class="mb-3">
        <label class="form-label" for="password2">Confirm password</label>
        <input class="form-control <?= isset($errors['password2']) ? 'is-invalid' : '' ?>"
               id="password2" name="password2" type="password">
        <?php if (isset($errors['password2'])): ?><div class="invalid-feedback"><?= e($errors['password2']) ?></div><?php endif; ?>
      </div>
      <button class="btn btn-primary" type="submit">Create account</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>