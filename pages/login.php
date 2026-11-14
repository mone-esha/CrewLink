<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/User.php';

$pageTitle = 'Login';
$errors = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $errors['login'] = "Email and password are required.";
    } else {
        $db = (new Database())->pdo();
        $users = new User($db);
        $user = $users->findByEmail($email);

        // Same message whether email doesn't exist or password is wrong.
        if (!$user || !password_verify($pass, $user['password_hash'])) {
            $errors['login'] = "Invalid email or password.";
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['name'];
            flash('success', 'Welcome back, ' . $user['name'] . '.');
            redirect('/');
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