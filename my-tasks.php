<?php
require 'includes/init.php';
login_required();
$title = 'My tasks';
$uid = $_SESSION['user_id'];

$posted = $pdo->prepare("SELECT t.*, (SELECT COUNT(*) FROM applications a WHERE a.task_id = t.id) AS applicants,
                         (SELECT a.id FROM applications a WHERE a.task_id = t.id AND a.status = 'Completed' LIMIT 1) AS done_app
                         FROM tasks t WHERE t.user_id = ? ORDER BY t.id DESC");
$posted->execute([$uid]);
$posted = $posted->fetchAll();

$applied = $pdo->prepare('SELECT a.*, t.title FROM applications a JOIN tasks t ON t.id = a.task_id WHERE a.user_id = ? ORDER BY a.id DESC');
$applied->execute([$uid]);
$applied = $applied->fetchAll();

// the ratings I gave: application id => score
$myRatings = $pdo->prepare('SELECT application_id, score FROM ratings WHERE rater_id = ?');
$myRatings->execute([$uid]);
$myRatings = $myRatings->fetchAll(PDO::FETCH_KEY_PAIR);
include 'includes/header.php';
?>
<main class="container py-4">
  <h1 class="h3 fw-bold mb-3">My tasks</h1>
  <ul class="nav nav-tabs mb-3">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#posted" type="button">Posted by me</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#applied" type="button">My applications</button></li>
  </ul>
  <div class="tab-content">
    <div class="tab-pane fade show active" id="posted">
      <?php if (!$posted): ?><p class="text-muted">You have not posted anything yet. <a href="post-task.php">Post a task</a></p><?php endif; ?>
      <?php foreach ($posted as $t): ?>
        <div class="card card-body shadow-sm mb-2 flex-row justify-content-between align-items-center flex-wrap gap-2">
          <div><strong><?= e($t['title']) ?></strong>
            <span class="badge text-bg-secondary"><?= e($t['status']) ?></span>
            <div class="small text-muted"><?= $t['applicants'] ?> applicant(s) | Due <?= e($t['deadline']) ?></div>
            <?php if ($t['done_app']): ?>
              <div class="small mt-1">
                <?php if (isset($myRatings[$t['done_app']])): ?>
                  You rated the applicant: <span class="text-warning"><?= str_repeat('&#9733;', $myRatings[$t['done_app']]) ?></span>
                <?php else: ?>
                  <a href="rate.php?id=<?= $t['done_app'] ?>" class="btn btn-outline-primary btn-sm">Rate the applicant</a>
                <?php endif; ?>
              </div>
            <?php endif; ?></div>
          <div class="d-flex gap-2">
            <a href="task_view.php?id=<?= $t['id'] ?>" class="btn btn-outline-primary btn-sm">View</a>
            <?php if ($t['status'] === 'Submitted'): ?><a href="verify.php" class="btn btn-warning btn-sm">Check work</a><?php endif; ?>
            <?php if (!in_array($t['status'], ['Cancelled', 'Completed'])): ?>
              <a href="edit-task.php?id=<?= $t['id'] ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
            <?php endif; ?>
            <?php if (in_array($t['status'], ['Open', 'Assigned'])): ?>
              <form method="post" action="cancel-task.php" onsubmit="return confirm('Cancel this task? The people who applied will see that it was cancelled.');">
                <input type="hidden" name="id" value="<?= $t['id'] ?>">
                <button class="btn btn-outline-warning btn-sm">Cancel task</button></form>
            <?php endif; ?>
            <form method="post" action="delete-task.php" onsubmit="return confirm('Delete this task?');">
              <input type="hidden" name="id" value="<?= $t['id'] ?>">
              <button class="btn btn-outline-danger btn-sm">Delete</button></form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="tab-pane fade" id="applied">
      <?php if (!$applied): ?><p class="text-muted">You have not applied for any task yet. <a href="browse.php">Browse tasks</a></p><?php endif; ?>
      <?php foreach ($applied as $a): ?>
        <div class="card card-body shadow-sm mb-2">
          <div><strong><?= e($a['title']) ?></strong> <span class="badge text-bg-secondary"><?= e($a['status']) ?></span></div>
          <?php if ($a['status'] === 'Applied'): ?>
            <form method="post" action="application.php" class="d-flex gap-2 mt-2">
              <input type="hidden" name="action" value="update_note">
              <input type="hidden" name="id" value="<?= $a['id'] ?>">
              <input type="text" name="note" class="form-control form-control-sm" value="<?= e($a['note']) ?>" placeholder="Your note" maxlength="255">
              <button class="btn btn-outline-primary btn-sm">Save</button>
              <button class="btn btn-outline-danger btn-sm" name="action" value="withdraw" onclick="return confirm('Withdraw this application?');">Withdraw</button>
            </form>
          <?php elseif ($a['status'] === 'Assigned'): ?>
            <div class="small text-muted mb-2">Note: <?= e($a['note']) ?></div>
            <?php if ($a['reject_reason']): ?>
              <div class="alert alert-warning py-2 small">The poster sent your work back: <?= e($a['reject_reason']) ?></div>
            <?php endif; ?>
            <!-- the poster picked me, so now I can send the finished work -->
            <form method="post" action="application.php" class="submitWorkForm" novalidate>
              <input type="hidden" name="action" value="submit">
              <input type="hidden" name="id" value="<?= $a['id'] ?>">
              <label class="form-label small fw-bold">You got this task. Describe the work you finished</label>
              <div class="mb-2"><textarea name="submission_note" class="form-control" rows="2" maxlength="500" required></textarea>
                <div class="invalid-feedback">Write at least 10 characters about the work.</div></div>
              <button class="btn btn-primary btn-sm">Submit work</button>
            </form>
          <?php elseif ($a['status'] === 'Submitted'): ?>
            <div class="small mt-1"><strong>Your submitted work:</strong> <?= e($a['submission_note']) ?></div>
            <div class="small text-muted">Waiting for the poster to check it.</div>
          <?php elseif ($a['status'] === 'Completed'): ?>
            <div class="small mt-1"><strong>Your submitted work:</strong> <?= e($a['submission_note']) ?></div>
            <div class="small text-success">The poster accepted your work.</div>
            <div class="small mt-1">
              <?php if (isset($myRatings[$a['id']])): ?>
                You rated the poster: <span class="text-warning"><?= str_repeat('&#9733;', $myRatings[$a['id']]) ?></span>
              <?php else: ?>
                <a href="rate.php?id=<?= $a['id'] ?>" class="btn btn-outline-primary btn-sm">Rate the poster</a>
              <?php endif; ?>
            </div>
          <?php elseif ($a['status'] === 'Cancelled'): ?>
            <div class="small text-muted">Note: <?= e($a['note']) ?></div>
            <div class="small text-danger">The poster cancelled this task.</div>
          <?php else: ?><div class="small text-muted">Note: <?= e($a['note']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</main>
<?php include 'includes/footer.php'; ?>