<?php
require 'includes/init.php';
login_required();
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT t.*, u.name AS poster FROM tasks t JOIN users u ON u.id = t.user_id WHERE t.id = ?');
$stmt->execute([$_GET['id'] ?? 0]);
$task = $stmt->fetch();
if (!$task) { flash('Task not found.', 'danger'); go('browse.php'); }
$title = $task['title'];
$isOwner = $task['user_id'] == $uid;
$barter = $task['mode'] === 'SkillBarter';

$items = $pdo->prepare('SELECT description FROM checklist_items WHERE task_id = ?');
$items->execute([$task['id']]);
$items = $items->fetchAll();

if ($isOwner) {
    // people who applied
    $apps = $pdo->prepare('SELECT a.*, u.name, u.skills,
                           (SELECT ROUND(AVG(r.score), 1) FROM ratings r WHERE r.rated_id = a.user_id) AS avg_rating,
                           (SELECT COUNT(*) FROM ratings r WHERE r.rated_id = a.user_id) AS rating_count
                           FROM applications a JOIN users u ON u.id = a.user_id WHERE a.task_id = ?');
    $apps->execute([$task['id']]);
    $apps = $apps->fetchAll();
} else {
    // my own application (if any) and my skills for the match tag
    $mine = $pdo->prepare('SELECT * FROM applications WHERE task_id = ? AND user_id = ?');
    $mine->execute([$task['id'], $uid]);
    $mine = $mine->fetch();
    $me = $pdo->prepare('SELECT skills FROM users WHERE id = ?');
    $me->execute([$uid]);
    $mySkills = $me->fetchColumn();
    $match = $barter && $mySkills && stripos($mySkills, $task['skill_wanted']) !== false;
}
include 'includes/header.php';
?>
<main class="container py-4" style="max-width: 760px;">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h1 class="h4 fw-bold"><?= e($task['title']) ?></h1>
    <p class="small text-muted mb-2">Posted by <?= e($task['poster']) ?> | Status: <?= e($task['status']) ?> | Due <?= e($task['deadline']) ?> | <?= e($task['location']) ?></p>
    <span class="badge <?= $barter ? 'badge-barter' : 'badge-cash' ?>"><?= $barter ? 'Skill-Barter' : 'Cash' ?></span>
    <span class="small ms-2"><?= $barter ? 'Skill wanted: ' . e($task['skill_wanted']) : 'Rs. ' . number_format($task['amount']) ?></span>
    <?php if (!$isOwner && !empty($match)): ?><span class="badge text-bg-success ms-2">Skill match</span><?php endif; ?>
    <p class="mt-3"><?= nl2br(e($task['description'])) ?></p>
    <h2 class="h6 fw-bold">Completion checklist</h2>
    <ul class="mb-0"><?php foreach ($items as $i): ?><li><?= e($i['description']) ?></li><?php endforeach; ?></ul>
  </div></div>

  <?php if ($isOwner): ?>
    <div class="d-flex gap-2 mb-3">
      <a href="edit-task.php?id=<?= $task['id'] ?>" class="btn btn-outline-primary btn-sm">Edit</a>
      <form method="post" action="delete-task.php" onsubmit="return confirm('Delete this task?');">
        <input type="hidden" name="id" value="<?= $task['id'] ?>">
        <button class="btn btn-outline-danger btn-sm">Delete</button>
      </form>
    </div>
    <h2 class="h5 fw-bold">Applicants</h2>
    <?php if (!$apps): ?><p class="text-muted">Nobody has applied yet.</p><?php endif; ?>
    <?php foreach ($apps as $a): ?>
      <div class="card card-body shadow-sm mb-2 flex-row justify-content-between align-items-center">
        <div><strong><?= e($a['name']) ?></strong> <span class="badge text-bg-secondary"><?= e($a['status']) ?></span>
          <div class="small text-muted">Skills: <?= e($a['skills'] ?: 'none listed') ?></div>
          <div class="small text-muted">Rating:
            <?php if ($a['rating_count']): ?><span class="text-warning">&#9733;</span> <?= $a['avg_rating'] ?> (<?= $a['rating_count'] ?>)
            <?php else: ?>no ratings yet<?php endif; ?></div>
          <div class="small"><?= e($a['note']) ?></div>
          <?php if ($a['submission_note']): ?><div class="small mt-1"><strong>Submitted work:</strong> <?= e($a['submission_note']) ?></div><?php endif; ?></div>
        <?php if ($a['status'] === 'Submitted'): ?>
          <a href="verify.php?id=<?= $a['id'] ?>" class="btn btn-warning btn-sm">Check work</a>
        <?php endif; ?>
        <?php if ($task['status'] === 'Open'): ?>
          <form method="post" action="application.php">
            <input type="hidden" name="action" value="assign">
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <button class="btn btn-primary btn-sm">Assign</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

  <?php elseif ($task['status'] !== 'Open' && !$mine): ?>
    <div class="alert alert-secondary">This task is no longer open.</div>
  <?php elseif ($mine): ?>
    <div class="alert alert-info">You applied for this task. Status: <?= e($mine['status']) ?>. <a href="my-tasks.php">Manage in My tasks</a></div>
  <?php else: ?>
    <form method="post" action="application.php" class="card card-body shadow-sm">
      <input type="hidden" name="action" value="apply">
      <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
      <label for="note" class="form-label">Short note to the poster (optional)</label>
      <input type="text" id="note" name="note" class="form-control mb-3" maxlength="255">
      <button class="btn btn-primary">Apply for this task</button>
    </form>
  <?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?><?php
require 'includes/init.php';
login_required();
$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare('SELECT t.*, u.name AS poster FROM tasks t JOIN users u ON u.id = t.user_id WHERE t.id = ?');
$stmt->execute([$_GET['id'] ?? 0]);
$task = $stmt->fetch();
if (!$task) { flash('Task not found.', 'danger'); go('browse.php'); }
$title = $task['title'];
$isOwner = $task['user_id'] == $uid;
$barter = $task['mode'] === 'SkillBarter';

$items = $pdo->prepare('SELECT description FROM checklist_items WHERE task_id = ?');
$items->execute([$task['id']]);
$items = $items->fetchAll();

if ($isOwner) {
    // people who applied
    $apps = $pdo->prepare('SELECT a.*, u.name, u.skills,
                           (SELECT ROUND(AVG(r.score), 1) FROM ratings r WHERE r.rated_id = a.user_id) AS avg_rating,
                           (SELECT COUNT(*) FROM ratings r WHERE r.rated_id = a.user_id) AS rating_count
                           FROM applications a JOIN users u ON u.id = a.user_id WHERE a.task_id = ?');
    $apps->execute([$task['id']]);
    $apps = $apps->fetchAll();
} else {
    // my own application (if any) and my skills for the match tag
    $mine = $pdo->prepare('SELECT * FROM applications WHERE task_id = ? AND user_id = ?');
    $mine->execute([$task['id'], $uid]);
    $mine = $mine->fetch();
    $me = $pdo->prepare('SELECT skills FROM users WHERE id = ?');
    $me->execute([$uid]);
    $mySkills = $me->fetchColumn();
    $match = $barter && $mySkills && stripos($mySkills, $task['skill_wanted']) !== false;
}
include 'includes/header.php';
?>
<main class="container py-4" style="max-width: 760px;">
  <div class="card shadow-sm mb-3"><div class="card-body">
    <h1 class="h4 fw-bold"><?= e($task['title']) ?></h1>
    <p class="small text-muted mb-2">Posted by <?= e($task['poster']) ?> | Status: <?= e($task['status']) ?> | Due <?= e($task['deadline']) ?> | <?= e($task['location']) ?></p>
    <span class="badge <?= $barter ? 'badge-barter' : 'badge-cash' ?>"><?= $barter ? 'Skill-Barter' : 'Cash' ?></span>
    <span class="small ms-2"><?= $barter ? 'Skill wanted: ' . e($task['skill_wanted']) : 'Rs. ' . number_format($task['amount']) ?></span>
    <?php if (!$isOwner && !empty($match)): ?><span class="badge text-bg-success ms-2">Skill match</span><?php endif; ?>
    <p class="mt-3"><?= nl2br(e($task['description'])) ?></p>
    <h2 class="h6 fw-bold">Completion checklist</h2>
    <ul class="mb-0"><?php foreach ($items as $i): ?><li><?= e($i['description']) ?></li><?php endforeach; ?></ul>
  </div></div>

  <?php if ($isOwner): ?>
    <div class="d-flex gap-2 mb-3">
      <?php if (!in_array($task['status'], ['Cancelled', 'Completed'])): ?>
        <a href="edit-task.php?id=<?= $task['id'] ?>" class="btn btn-outline-primary btn-sm">Edit</a>
      <?php endif; ?>
      <?php if (in_array($task['status'], ['Open', 'Assigned'])): ?>
        <form method="post" action="cancel-task.php" onsubmit="return confirm('Cancel this task? The people who applied will see that it was cancelled.');">
          <input type="hidden" name="id" value="<?= $task['id'] ?>">
          <button class="btn btn-outline-warning btn-sm">Cancel task</button>
        </form>
      <?php endif; ?>
      <form method="post" action="delete-task.php" onsubmit="return confirm('Delete this task?');">
        <input type="hidden" name="id" value="<?= $task['id'] ?>">
        <button class="btn btn-outline-danger btn-sm">Delete</button>
      </form>
    </div>
    <h2 class="h5 fw-bold">Applicants</h2>
    <?php if (!$apps): ?><p class="text-muted">Nobody has applied yet.</p><?php endif; ?>
    <?php foreach ($apps as $a): ?>
      <div class="card card-body shadow-sm mb-2 flex-row justify-content-between align-items-center">
        <div><strong><?= e($a['name']) ?></strong> <span class="badge text-bg-secondary"><?= e($a['status']) ?></span>
          <div class="small text-muted">Skills: <?= e($a['skills'] ?: 'none listed') ?></div>
          <div class="small text-muted">Rating:
            <?php if ($a['rating_count']): ?><span class="text-warning">&#9733;</span> <?= $a['avg_rating'] ?> (<?= $a['rating_count'] ?>)
            <?php else: ?>no ratings yet<?php endif; ?></div>
          <div class="small"><?= e($a['note']) ?></div>
          <?php if ($a['submission_note']): ?><div class="small mt-1"><strong>Submitted work:</strong> <?= e($a['submission_note']) ?></div><?php endif; ?></div>
        <?php if ($a['status'] === 'Submitted'): ?>
          <a href="verify.php?id=<?= $a['id'] ?>" class="btn btn-warning btn-sm">Check work</a>
        <?php endif; ?>
        <?php if ($task['status'] === 'Open'): ?>
          <form method="post" action="application.php">
            <input type="hidden" name="action" value="assign">
            <input type="hidden" name="id" value="<?= $a['id'] ?>">
            <button class="btn btn-primary btn-sm">Assign</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>

  <?php elseif ($task['status'] !== 'Open' && !$mine): ?>
    <div class="alert alert-secondary">This task is no longer open.</div>
  <?php elseif ($mine): ?>
    <div class="alert alert-info">You applied for this task. Status: <?= e($mine['status']) ?>. <a href="my-tasks.php">Manage in My tasks</a></div>
  <?php else: ?>
    <form method="post" action="application.php" class="card card-body shadow-sm">
      <input type="hidden" name="action" value="apply">
      <input type="hidden" name="task_id" value="<?= $task['id'] ?>">
      <label for="note" class="form-label">Short note to the poster (optional)</label>
      <input type="text" id="note" name="note" class="form-control mb-3" maxlength="255">
      <button class="btn btn-primary">Apply for this task</button>
    </form>
  <?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>