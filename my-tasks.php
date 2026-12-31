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

$applied = $pdo->prepare('SELECT a.*, t.title, t.description AS task_description, t.deadline, t.location, t.mode, t.amount, t.skill_wanted, u.name AS poster_name, u.email AS poster_email
                           FROM applications a JOIN tasks t ON t.id = a.task_id JOIN users u ON u.id = t.user_id
                           WHERE a.user_id = ? ORDER BY a.id DESC');
$applied->execute([$uid]);
$applied = $applied->fetchAll();

// checklist items of the tasks I applied for, grouped by task id (so I can see what the poster will check)
$checklists = [];
if ($applied) {
    $ids = array_unique(array_column($applied, 'task_id'));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $q = $pdo->prepare("SELECT task_id, description FROM checklist_items WHERE task_id IN ($in) ORDER BY id");
    $q->execute(array_values($ids));
    foreach ($q->fetchAll() as $row) { $checklists[$row['task_id']][] = $row['description']; }
}

// the ratings I gave: application id => score
$myRatings = $pdo->prepare('SELECT application_id, score FROM ratings WHERE rater_id = ?');
$myRatings->execute([$uid]);
$myRatings = $myRatings->fetchAll(PDO::FETCH_KEY_PAIR);

// split my applications into three tabs: still waiting, tasks I won (to do), and finished ones (history)
$groups = [
    'applied'   => ['label' => 'My applications', 'list' => [],
                    'empty' => 'No pending applications. <a href="browse.php">Browse tasks</a>'],
    'won'       => ['label' => 'Tasks I won', 'list' => [],
                    'empty' => 'You have no task to work on right now.'],
    'completed' => ['label' => 'Completed', 'list' => [],
                    'empty' => 'Nothing completed yet. Finished tasks will show here.'],
];
foreach ($applied as $a) {
    if (in_array($a['status'], ['Assigned', 'Submitted'])) $groups['won']['list'][] = $a;
    elseif ($a['status'] === 'Completed')                  $groups['completed']['list'][] = $a;
    else                                                   $groups['applied']['list'][] = $a;   // Applied, Rejected, Cancelled
}
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">My tasks</h1>
  <ul class="nav nav-tabs mb-3">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#posted" type="button">Posted by me</button></li>
    <?php foreach ($groups as $gid => $g): ?>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#<?= $gid ?>" type="button"><?= $g['label'] ?>
      <span class="badge text-bg-secondary"><?= count($g['list']) ?></span></button></li>
    <?php endforeach; ?>
  </ul>
  <div class="tab-content">
    <div class="tab-pane fade show active" id="posted">
      <?php if (!$posted): ?><p class="text-muted">You have not posted anything yet. <a href="post-task.php">Post a task</a></p><?php endif; ?>
      <div class="row row-cols-1 row-cols-xl-2 g-2">
      <?php foreach ($posted as $t): ?>
        <div class="col">
        <div class="card card-body shadow-sm h-100 flex-row justify-content-between align-items-center flex-wrap gap-2">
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
        </div>
      <?php endforeach; ?>
      </div>
    </div>

    <?php foreach ($groups as $gid => $g): ?>
    <div class="tab-pane fade" id="<?= $gid ?>">
      <?php if (!$g['list']): ?><p class="text-muted"><?= $g['empty'] ?></p><?php endif; ?>
      <div class="row row-cols-1 row-cols-xl-2 g-2">
      <?php foreach ($g['list'] as $a): ?>
        <div class="col">
        <div class="card card-body shadow-sm h-100">
          <div><strong><?= e($a['title']) ?></strong> <span class="badge text-bg-secondary"><?= e($a['status']) ?></span></div>
          <!-- whose task it is and what it was about -->
          <div class="small text-muted mb-1">
            Posted by <?= e($a['poster_name']) ?> | Due <?= e($a['deadline']) ?> | <?= e($a['location']) ?> |
            <?= $a['mode'] === 'SkillBarter' ? 'Skill-Barter, wanted: ' . e($a['skill_wanted']) : 'Cash, Rs. ' . number_format($a['amount']) ?>
            | <a href="task_view.php?id=<?= $a['task_id'] ?>">View task</a>
          </div>
          <div class="small mb-2"><?= e(mb_strimwidth($a['task_description'], 0, 140, '...')) ?></div>
          <?php if (in_array($a['status'], ['Assigned', 'Submitted', 'Completed'])): ?>
            <!-- shown only after the poster picked me, to ask about details or send files -->
            <div class="small mb-2"><strong>Contact the poster:</strong> <a href="mailto:<?= e($a['poster_email']) ?>"><?= e($a['poster_email']) ?></a></div>
          <?php endif; ?>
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
              <?php if (!empty($checklists[$a['task_id']])): ?>
                <div class="small fw-bold">The poster will check these before accepting:</div>
                <ul class="small mb-2"><?php foreach ($checklists[$a['task_id']] as $ci): ?><li><?= e($ci) ?></li><?php endforeach; ?></ul>
              <?php endif; ?>
              <label class="form-label small fw-bold">You got this task. Describe the work you finished</label>
              <div class="mb-2"><textarea name="submission_note" class="form-control" rows="2" maxlength="500" required></textarea>
                <div class="invalid-feedback">Write at least 10 characters about the work.</div></div>
              <button class="btn btn-primary btn-sm">Submit work</button>
              <a href="dispute.php?id=<?= $a['id'] ?>" class="btn btn-outline-danger btn-sm">Report a problem</a>
            </form>
          <?php elseif ($a['status'] === 'Submitted'): ?>
            <div class="small mt-1"><strong>Your submitted work:</strong> <?= e($a['submission_note']) ?></div>
            <div class="small text-muted">Waiting for the poster to check it.</div>
            <a href="dispute.php?id=<?= $a['id'] ?>" class="btn btn-outline-danger btn-sm mt-2">Report a problem</a>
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
        </div>
      <?php endforeach; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</main>
<script>
// remember the last tab, so after submitting work the page comes back to the same tab
// (a link like my-tasks.php#won also works)
document.addEventListener('DOMContentLoaded', function () {
  var want = window.location.hash;
  try { if (!want) want = sessionStorage.getItem('myTasksTab') || ''; } catch (e) {}
  var btn = want ? document.querySelector('[data-bs-target="' + want + '"]') : null;
  if (btn) {
    bootstrap.Tab.getOrCreateInstance(btn).show();
    try { sessionStorage.setItem('myTasksTab', want); } catch (e) {}
  }
  document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (b) {
    b.addEventListener('shown.bs.tab', function () {
      try { sessionStorage.setItem('myTasksTab', b.getAttribute('data-bs-target')); } catch (e) {}
    });
  });
});
</script>
<?php include 'includes/footer.php'; ?>