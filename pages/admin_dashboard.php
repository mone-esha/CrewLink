<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Stats.php';

requireRole('admin');

$db = (new Database())->pdo();
$stats = new Stats($db);

$users      = $stats->totalUsers();
$byRole     = $stats->usersByRole();
$events     = $stats->totalEvents();
$upcoming   = $stats->upcomingEvents();
$fill       = $stats->roleFillRate();
$attendance = $stats->attendanceRate();

$pageTitle = 'Admin dashboard';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-4">Admin dashboard</h1>

<div class="row g-3 mb-4">
  
  <div class="col-md-3">
    <div class="card border-start border-4 border-primary h-100 shadow-sm">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-bold">Users</div>
        <div class="fs-2 fw-bold mb-2"><?= $users ?></div>
        <div class="small text-muted">
          <?= $byRole['admin'] ?> admin · 
          <?= $byRole['organizer'] ?> organizer · 
          <?= $byRole['volunteer'] ?> volunteer
        </div>
      </div>
    </div>
  </div>

  
  <div class="col-md-3">
    <div class="card border-start border-4 border-success h-100 shadow-sm">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-bold">Events</div>
        <div class="fs-2 fw-bold mb-2"><?= $events ?></div>
        <div class="small text-muted"><?= $upcoming ?> upcoming</div>
      </div>
    </div>
  </div>

  
  <div class="col-md-3">
    <div class="card border-start border-4 border-info h-100 shadow-sm">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-bold">Role fill rate</div>
        <div class="fs-2 fw-bold mb-2"><?= number_format($fill['rate'] * 100, 1) ?>%</div>
        <div class="small text-muted">
          <?= $fill['accepted'] ?> accepted / <?= $fill['slots'] ?> slots
        </div>
      </div>
    </div>
  </div>

  
  <div class="col-md-3">
    <div class="card border-start border-4 border-warning h-100 shadow-sm">
      <div class="card-body">
        <div class="text-muted small text-uppercase fw-bold">Attendance</div>
        <div class="fs-2 fw-bold mb-2"><?= number_format($attendance['attendance_rate'] * 100, 1) ?>%</div>
        <div class="small text-muted">
          <?= $attendance['present'] ?> present · <?= $attendance['no_show'] ?> no-show<br>
          (of <?= $attendance['accepted'] ?> accepted)
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3">
  
  <div class="col-md-6">
    <div class="card h-100 shadow-sm border-0">
      <div class="card-body">
        <h2 class="h5 mb-3">No-show rate</h2>
        <div class="progress mb-2" style="height: 10px;" role="progressbar" aria-valuemin="0" aria-valuemax="100"
             aria-valuenow="<?= (int)round($attendance['no_show_rate'] * 100) ?>">
          <div class="progress-bar bg-danger"
               style="width: <?= number_format($attendance['no_show_rate'] * 100, 1) ?>%">
            <?= number_format($attendance['no_show_rate'] * 100, 1) ?>%
          </div>
        </div>
        <p class="small text-muted mb-0">
          <?= $attendance['no_show'] ?> no-show(s) out of <?= $attendance['accepted'] ?> accepted application(s).
        </p>
      </div>
    </div>
  </div>

  
  <div class="col-md-6">
    <div class="card h-100 shadow-sm border-0">
      <div class="card-body">
        <h2 class="h5 mb-3">Quick links</h2>
        <div class="d-flex flex-column gap-2">
          <a class="btn btn-primary" href="/?page=admin_users">Manage users</a>
          <a class="btn btn-outline-secondary" href="/?page=events">Browse events</a>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>