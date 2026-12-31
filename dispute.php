<?php
require 'includes/init.php';
login_required();
$title = 'Report a problem';
$uid = $_SESSION['user_id'];
$appId = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

// I must be the poster or the applicant of this application
$stmt = $pdo->prepare("SELECT a.*, t.title, t.user_id AS poster_id, pu.name AS poster_name, au.name AS applicant_name
                       FROM applications a
                       JOIN tasks t ON t.id = a.task_id
                       JOIN users pu ON pu.id = t.user_id
                       JOIN users au ON au.id = a.user_id
                       WHERE a.id = ? AND (t.user_id = ? OR a.user_id = ?)");
$stmt->execute([$appId, $uid, $uid]);
$app = $stmt->fetch();
if (!$app) { flash('You cannot report a problem for this task.', 'danger'); go('my-tasks.php'); }

$iAmPoster = $app['poster_id'] == $uid;
$otherId = $iAmPoster ? $app['user_id'] : $app['poster_id'];
$canRaise = in_array($app['status'], ['Assigned', 'Submitted']) && !has_open_dispute($app['id']);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reason = trim($_POST['reason'] ?? '');
    if (!$canRaise) $errors[] = 'A problem cannot be reported for this task now.';
    if (strlen($reason) < 10 || strlen($reason) > 255) $errors[] = 'Explain the problem in 10 to 255 characters.';

    if (!$errors) {
        $pdo->prepare('INSERT INTO disputes (application_id, raised_by, reason) VALUES (?, ?, ?)')
            ->execute([$app['id'], $uid, $reason]);
        $me = $_SESSION['user_name'];
        notify($otherId, $me . ' reported a problem with "' . $app['title'] . '". The admin will decide.', 'my-tasks.php');
        // every admin gets a message
        foreach ($pdo->query("SELECT id FROM users WHERE role = 'Admin'")->fetchAll(PDO::FETCH_COLUMN) as $adminId) {
            notify($adminId, 'New dispute for "' . $app['title'] . '" from ' . $me . '.', 'admin-disputes.php');
        }
        flash('Your report was sent to the admin.');
        go('my-tasks.php');
    }
}

// earlier disputes for this application
$old = $pdo->prepare('SELECT d.*, u.name FROM disputes d JOIN users u ON u.id = d.raised_by WHERE d.application_id = ? ORDER BY d.id DESC');
$old->execute([$app['id']]);
$old = $old->fetchAll();
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Report a problem</h1>

  <div class="row g-4">
  <div class="col-lg-5">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h2 class="h5 fw-bold mb-1"><?= e($app['title']) ?></h2>
    <p class="mb-0 small text-muted">Poster: <?= e($app['poster_name']) ?> | Applicant: <?= e($app['applicant_name']) ?> | Status: <?= e($app['status']) ?></p>
  </div></div>

  <?php if ($old): ?>
    <h2 class="h6 fw-bold">Reports for this task</h2>
    <?php foreach ($old as $d): ?>
      <div class="card card-body shadow-sm mb-2 small">
        <div><strong><?= e($d['name']) ?></strong> wrote: <?= e($d['reason']) ?>
          <span class="badge <?= $d['status'] === 'Open' ? 'text-bg-warning' : 'text-bg-success' ?> ms-1"><?= e($d['status']) ?></span></div>
        <?php if ($d['status'] === 'Resolved'): ?>
          <div class="mt-1">Admin decision: <strong><?= ['Completed' => 'Work accepted', 'Cancelled' => 'Task cancelled', 'NoChange' => 'No change'][$d['decision']] ?></strong> - <?= e($d['admin_note']) ?></div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
  </div>

  <div class="col-lg-7">
  <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

  <?php if ($canRaise): ?>
    <form id="disputeForm" method="post" class="card card-body shadow-sm mb-3" novalidate>
      <input type="hidden" name="id" value="<?= $app['id'] ?>">
      <div class="mb-3">
        <label for="disputeReason" class="form-label">What is the problem?</label>
        <textarea id="disputeReason" name="reason" class="form-control" rows="3" maxlength="255" required></textarea>
        <div class="invalid-feedback">Explain the problem in 10 to 255 characters.</div>
        <div class="form-text">The admin will read this and decide. Work on this task is paused until then.</div>
      </div>
      <div class="text-end">
        <a href="my-tasks.php" class="btn btn-link">Back</a>
        <button type="submit" class="btn btn-danger">Send to admin</button>
      </div>
    </form>
  <?php elseif (has_open_dispute($app['id'])): ?>
    <div class="alert alert-warning">There is already an open dispute for this task. The admin will decide.</div>
  <?php else: ?>
    <div class="alert alert-secondary">A problem can be reported only while the task is Assigned or Submitted.</div>
  <?php endif; ?>

  </div>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
