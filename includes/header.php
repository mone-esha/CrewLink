<?php
require_once __DIR__ . '/helpers.php';
$pageTitle = $pageTitle ?? 'CrewLink';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <title><?= e($pageTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/css/style.css" rel="stylesheet">
  <script>
  window.CSRF_TOKEN = <?= json_encode(csrfToken()) ?>;
  </script>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
  <div class="container">
    <a class="navbar-brand" href="/">CrewLink</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="nav">
      <ul class="navbar-nav ms-auto">
        <?php if (isLoggedIn()): ?>
          <li class="nav-item"><a class="nav-link" href="/?page=events">Events</a></li>
          <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
            <li class="nav-item"><a class="nav-link" href="/?page=admin_dashboard">Admin</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="/?page=my_applications">My Applications</a></li>
          <?php if (($_SESSION['role'] ?? '') === 'volunteer'): ?>
          <li class="nav-item"><a class="nav-link" href="/?page=assistant">Find my role</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="/?page=profile">Profile</a></li>
          <li class="nav-item"><a class="nav-link" href="/?page=logout">Logout</a></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link" href="/?page=login">Login</a></li>
          <li class="nav-item"><a class="nav-link" href="/?page=signup">Sign up</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>
<main class="container">
  <?php foreach (getFlashes() as $type => $msgs): foreach ($msgs as $m): ?>
    <div class="alert alert-<?= e($type) ?>"><?= e($m) ?></div>
  <?php endforeach; endforeach; ?>