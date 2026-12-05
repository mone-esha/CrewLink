<?php
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/Application.php';

requireRole('volunteer');

$db = (new Database())->pdo();
$apps = new Application($db);

$rows = $apps->listByVolunteer((int)$_SESSION['user_id']);

$checkinStmt = $db->prepare("SELECT application_id, checked_in_at, checked_out_at
                            FROM checkins WHERE application_id = :aid LIMIT 1");
foreach ($rows as &$r) {
    $r['checked_in_at'] = null;
    $r['checked_out_at'] = null;
    if ($r['status'] === 'accepted') {
        $checkinStmt->execute([':aid' => $r['id']]);
        $c = $checkinStmt->fetch();
        if ($c) {
            $r['checked_in_at']  = $c['checked_in_at'];
            $r['checked_out_at'] = $c['checked_out_at'];
        }
    }
}
unset($r);

$pageTitle = 'My Applications';
require __DIR__ . '/../includes/header.php';
?>
<h1 class="h3 mb-3">My Applications</h1>

<?php if (!$rows): ?>
  <div class="alert alert-info">
    You haven't applied to any roles yet.
    <a href="/?page=events">Browse events</a>.
  </div>
<?php else: ?>
  <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Event</th>
          <th>Role</th>
          <th>Shift</th>
          <th>Status</th>
          <th class="text-center">Check in/out</th>
          <th class="text-end">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $a):
          $badge = match ($a['status']) {
              'accepted'  => 'success',
              'pending'   => 'warning text-dark',
              'rejected'  => 'danger',
              'cancelled' => 'secondary',
              default     => 'secondary',
          };

          $now      = new DateTime();
          $start    = new DateTime($a['shift_start']);
          $end      = new DateTime($a['shift_end']);
          $inWindow = $now >= $start && $now <= $end;
        ?>
          <tr>
            <td>
              <a href="/?page=event_detail&id=<?= (int)$a['event_id'] ?>">
                <?= e($a['event_title']) ?>
              </a>
              <?php if (!empty($a['event_location'])): ?>
                <div class="small text-muted"><?= e($a['event_location']) ?></div>
              <?php endif; ?>
            </td>
            <td><?= e($a['role_name']) ?></td>
            <td class="small">
              <?= e(date('M j, g:i A', strtotime($a['shift_start']))) ?>
              – <?= e(date('g:i A', strtotime($a['shift_end']))) ?>
            </td>
            <td><span class="badge bg-<?= $badge ?>"><?= e($a['status']) ?></span></td>
            <td class="text-center checkin-cell"
                data-application-id="<?= (int)$a['id'] ?>"
                data-checked-in="<?= !empty($a['checked_in_at']) ? '1' : '0' ?>"
                data-checked-out="<?= !empty($a['checked_out_at']) ? '1' : '0' ?>">
              <?php if ($a['status'] === 'accepted' && $inWindow): ?>
                <div class="d-flex justify-content-center gap-2 flex-wrap">
                  <button type="button" class="btn btn-sm btn-success"
                          data-checkin="in" data-application-id="<?= (int)$a['id'] ?>">Check in</button>
                  <button type="button" class="btn btn-sm btn-outline-secondary"
                          data-checkin="out" data-application-id="<?= (int)$a['id'] ?>">Check out</button>
                </div>
                <div class="small text-muted mt-1 checkin-state">
                  <?php if (!empty($a['checked_out_at'])): ?>
                    Checked out at <?= e(date('g:i A', strtotime($a['checked_out_at']))) ?>
                  <?php elseif (!empty($a['checked_in_at'])): ?>
                    Checked in at <?= e(date('g:i A', strtotime($a['checked_in_at']))) ?>
                  <?php else: ?>
                    Not checked in
                  <?php endif; ?>
                </div>
              <?php elseif ($a['status'] === 'accepted'): ?>
                <?php if ($now > $end): ?>
                  <span class="text-muted small">Shift ended</span>
                  <?php if (!empty($a['checked_out_at'])): ?>
                    <div class="small text-muted mt-1">
                      Checked out at <?= e(date('g:i A', strtotime($a['checked_out_at']))) ?>
                    </div>
                  <?php elseif (!empty($a['checked_in_at'])): ?>
                    <div class="small text-muted mt-1">
                      Checked in at <?= e(date('g:i A', strtotime($a['checked_in_at']))) ?>
                    </div>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-muted small">
                    Starts <?= e(date('M j, g:i A', strtotime($a['shift_start']))) ?>
                  </span>
                <?php endif; ?>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
            <td class="text-end">
              <?php if ($a['status'] === 'pending'): ?>
                <form method="post" action="/?page=application_cancel" class="d-inline"
                      onsubmit="return confirm('Cancel this application?');">
                    <?= csrfField() ?>
                  <input type="hidden" name="application_id" value="<?= (int)$a['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Cancel</button>
                </form>
              <?php else: ?>
                <span class="text-muted small">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
<?php endif; ?>

<script src="/assets/js/checkin.js"></script>
<?php require __DIR__ . '/../includes/footer.php'; ?>