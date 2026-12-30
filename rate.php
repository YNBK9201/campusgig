<?php
require 'includes/init.php';
login_required();
$title = 'Rate';
$uid = $_SESSION['user_id'];
$appId = (int)($_POST['id'] ?? $_GET['id'] ?? 0);

// the work must be completed, and I must be the poster or the applicant
$stmt = $pdo->prepare("SELECT a.*, t.title, t.user_id AS poster_id, pu.name AS poster_name, au.name AS applicant_name
                       FROM applications a
                       JOIN tasks t ON t.id = a.task_id
                       JOIN users pu ON pu.id = t.user_id
                       JOIN users au ON au.id = a.user_id
                       WHERE a.id = ? AND a.status = 'Completed' AND (t.user_id = ? OR a.user_id = ?)");
$stmt->execute([$appId, $uid, $uid]);
$app = $stmt->fetch();
if (!$app) { flash('You cannot rate this task.', 'danger'); go('my-tasks.php'); }

// I always rate the other person
$iAmPoster = $app['poster_id'] == $uid;
$otherId   = $iAmPoster ? $app['user_id'] : $app['poster_id'];
$otherName = $iAmPoster ? $app['applicant_name'] : $app['poster_name'];
$otherRole = $iAmPoster ? 'applicant' : 'poster';

// did I rate already? one rating each, so it can't be changed
$old = $pdo->prepare('SELECT score, comment FROM ratings WHERE application_id = ? AND rater_id = ?');
$old->execute([$app['id'], $uid]);
$old = $old->fetch();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$old) {
    $score = (int)($_POST['score'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');
    if ($score < 1 || $score > 5) $errors[] = 'Choose a rating from 1 to 5.';
    if (strlen($comment) > 255) $errors[] = 'The comment can be 255 characters at most.';

    if (!$errors) {
        $pdo->prepare('INSERT INTO ratings (application_id, rater_id, rated_id, score, comment) VALUES (?, ?, ?, ?, ?)')
            ->execute([$app['id'], $uid, $otherId, $score, $comment]);
        $me = $pdo->prepare('SELECT name FROM users WHERE id = ?');
        $me->execute([$uid]);
        notify($otherId, $me->fetchColumn() . ' rated you ' . $score . ' star' . ($score == 1 ? '' : 's') . ' for "' . $app['title'] . '".', 'reports.php');
        flash('Thanks, your rating was saved.');
        go('my-tasks.php');
    }
}
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Rate the <?= e($otherRole) ?></h1>

  <div class="row g-4">
  <div class="col-lg-5">
  <div class="card shadow-sm h-100"><div class="card-body">
    <h2 class="h5 fw-bold mb-1"><?= e($app['title']) ?></h2>
    <p class="mb-0 small text-muted">You are rating <strong><?= e($otherName) ?></strong> (<?= e($otherRole) ?>)</p>
  </div></div>
  </div>

  <div class="col-lg-7">
  <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

  <?php if ($old): ?>
    <div class="alert alert-info">
      You already rated <?= e($otherName) ?>: <span class="text-warning fs-5"><?= str_repeat('&#9733;', $old['score']) ?></span>
      <?php if ($old['comment']): ?><div class="small mt-1">"<?= e($old['comment']) ?>"</div><?php endif; ?>
    </div>
    <a href="my-tasks.php" class="btn btn-outline-secondary btn-sm">Back to My tasks</a>
  <?php else: ?>
    <form id="rateForm" method="post" class="card card-body shadow-sm" novalidate>
      <input type="hidden" name="id" value="<?= $app['id'] ?>">
      <div class="mb-3">
        <span class="form-label d-block">Your rating</span>
        <div class="stars" role="radiogroup" aria-label="Rating from 1 to 5">
          <!-- order is reversed on purpose, css flips it so hover fills from the left -->
          <input type="radio" name="score" id="s5" value="5"><label for="s5" title="5 stars">&#9733;</label>
          <input type="radio" name="score" id="s4" value="4"><label for="s4" title="4 stars">&#9733;</label>
          <input type="radio" name="score" id="s3" value="3"><label for="s3" title="3 stars">&#9733;</label>
          <input type="radio" name="score" id="s2" value="2"><label for="s2" title="2 stars">&#9733;</label>
          <input type="radio" name="score" id="s1" value="1"><label for="s1" title="1 star">&#9733;</label>
        </div>
        <div id="starError" class="rating-error text-danger small">Choose a rating from 1 to 5.</div>
      </div>
      <div class="mb-3">
        <label for="comment" class="form-label">Comment <span class="text-muted">(optional)</span></label>
        <textarea id="comment" name="comment" class="form-control" rows="2" maxlength="255"></textarea>
      </div>
      <div class="text-end">
        <a href="my-tasks.php" class="btn btn-warning px-4">Skip for now</a>
        <button type="submit" class="btn btn-primary">Save rating</button>
      </div>
    </form>
  <?php endif; ?>
  </div>
  </div>
</main>
<?php include 'includes/footer.php'; ?>