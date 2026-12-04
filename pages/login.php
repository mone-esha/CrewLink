<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/User.php';
require_once __DIR__ . '/../src/LoginAttempt.php';

$pageTitle = 'Login';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $errors['login'] = "Email and password are required.";
    } else {
        $db = (new Database())->pdo();
        $users = new User($db);
        $limiter = new LoginAttempt($db);

        $lock = $limiter->isLocked($email);
        if ($lock['locked']) {
            $mins = max(1, (int)ceil($lock['retry_after_seconds'] / 60));
            $errors['login'] = "Too many failed attempts. Try again in {$mins} minute" . ($mins === 1 ? '' : 's') . ".";
        } else {
            $user = $users->findByEmail($email);

            if (!$user || !password_verify($pass, $user['password_hash'])) {
                $limiter->recordFailure($email, $_SERVER['REMOTE_ADDR'] ?? null);
                
                $errors['login'] = "Invalid email or password.";
            } else {
                $limiter->clear($email);
                session_regenerate_id(true);
                rotateCsrfToken();
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['role']    = $user['role'];
                $_SESSION['name']    = $user['name'];
                flash('success', 'Welcome back, ' . $user['name'] . '.');
                redirect('/');
            }
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="row justify-content-center">
  <div class="col-md-5">
    <h1 class="h3 mb-3">Login</h1>
    <?php if (isset($errors['login'])): ?>
      <div class="alert alert-danger"><?= e($errors['login']) ?></div>
    <?php endif; ?>
    <form method="post">
      <?= csrfField() ?>
      <div class="mb-3">
        <label class="form-label" for="email">Email</label>
        <input class="form-control" id="email" name="email" type="email" value="<?= e($email) ?>">
      </div>
      <div class="mb-3">
        <label class="form-label" for="password">Password</label>
        <input class="form-control" id="password" name="password" type="password">
      </div>
      <button class="btn btn-primary" type="submit">Log in</button>
      <a class="btn btn-link" href="/?page=signup">Need an account?</a>
    </form>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>