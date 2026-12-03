<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Event.php';
require_once __DIR__ . '/../src/Checkin.php';

requireRole(['organizer', 'admin']);

$db = (new Database())->pdo();
$events = new Event($db);
$checkins = new Checkin($db);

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_no_shows'])) {
    verifyCsrf();
    $result = $checkins->markNoShowsForEvent($eventId);
    if ($result['error']) {
        flash('danger', $result['error']);
    } else {
        flash('success', $result['marked'] === 0
            ? 'No new no-shows to mark.'
            : $result['marked'] . ' application(s) marked as no-show.');
    }
    redirect('/?page=attendance&event_id=' . $eventId);
}

$rows = $checkins->attendanceForEvent($eventId);

$counts = ['present' => 0, 'no_show' => 0, 'absent' => 0, 'not_yet' => 0];
foreach ($rows as $r) $counts[$r['attendance']]++;

$pageTitle = 'Attendance — ' . $event['title'];
require __DIR__ . '/../includes/header.php';
?>
<div class="mb-3">
  <a href="/?page=event_detail&id=<?= (int)$event['id'] ?>" class="text-decoration-none">
    &larr; Back to <?= e($event['title']) ?>
  </a>
</div>

<h1 class="h3 mb-1">Attendance — <?= e($event['title']) ?></h1>
<p class="text-muted mb-3">
  <?= e(date('D, M j, Y g:i A', strtotime($event['event_date']))) ?>
  <?= !empty($event['location']) ? '· ' . e($event['location']) : '' ?>
</p>

<div class="d-flex gap-2 flex-wrap mb-3">
  <span class="badge bg-success">Present: <?= $counts['present'] ?></span>
  <span class="badge bg-warning text-dark">Not yet in: <?= $counts['not_yet'] ?></span>
  <span class="badge bg-secondary">Absent: <?= $counts['absent'] ?></span>
  <span class="badge bg-danger">No-show: <?= $counts['no_show'] ?></span>
</div>

<div class="d-flex gap-2 flex-wrap mb-3">
  <?php if ($counts['absent'] > 0): ?>
    <form method="post"
          onsubmit="return confirm('Mark <?= (int)$counts['absent'] ?> volunteer(s) as no-show? This will increment their no-show count.');">
        <?= csrfField() ?>
      <input type="hidden" name="mark_no_shows" value="1">
      <button class="btn btn-warning" type="submit">
        Mark <?= (int)$counts['absent'] ?> no-show<?= $counts['absent'] === 1 ? '' : 's' ?>
      </button>
    </form>
  <?php endif; ?>
  <a class="btn btn-outline-success"
     href="/api/attendance_export.php?event_id=<?= (int)$event['id'] ?>">
    Download CSV
  </a>
</div>

<?php if (!$rows): ?>
  <div class="alert alert-info">No accepted volunteers for this event yet.</div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Role</th>
          <th>Shift</th>
          <th>Volunteer</th>
          <th>Email</th>
          <th>Check-in</th>
          <th>Check-out</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r):
          $badge = match ($r['attendance']) {
              'present' => 'success',
              'not_yet' => 'warning text-dark',
              'absent'  => 'secondary',
              'no_show' => 'danger',
              default   => 'secondary',
          };
          $label = match ($r['attendance']) {
              'present' => 'Present',
              'not_yet' => 'Not yet in',
              'absent'  => 'Absent',
              'no_show' => 'No-show',
              default   => $r['attendance'],
          };
        ?>
          <tr>
            <td><?= e($r['role_name']) ?></td>
            <td class="small">
              <?= e(date('M j, g:i A', strtotime($r['shift_start']))) ?>
              – <?= e(date('g:i A', strtotime($r['shift_end']))) ?>
            </td>
            <td><?= e($r['volunteer_name']) ?></td>
            <td class="small text-muted"><?= e($r['volunteer_email']) ?></td>
            <td class="small">
              <?= $r['checked_in_at'] ? e(date('g:i A', strtotime($r['checked_in_at']))) : '—' ?>
            </td>
            <td class="small">
              <?= $r['checked_out_at'] ? e(date('g:i A', strtotime($r['checked_out_at']))) : '—' ?>
            </td>
            <td><span class="badge bg-<?= $badge ?>"><?= e($label) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>