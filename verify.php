<?php
require 'includes/init.php';
login_required();
$title = 'Verify completion';
$uid = $_SESSION['user_id'];
$appId = (int)($_GET['id'] ?? 0);

// no application chosen yet, so show the work that is waiting for me to check
if ($appId === 0) {
    $list = $pdo->prepare("SELECT a.id, a.submission_note, a.submitted_at, t.title, u.name
                           FROM applications a
                           JOIN tasks t ON t.id = a.task_id
                           JOIN users u ON u.id = a.user_id
                           WHERE t.user_id = ? AND a.status = 'Submitted'
                           ORDER BY a.submitted_at");
    $list->execute([$uid]);
    $waiting = $list->fetchAll();
    include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Verify completion</h1>
  <?php if (!$waiting): ?>
    <p class="text-muted">No work is waiting for you to check. When an applicant submits their work, it shows up here.</p>
  <?php endif; ?>
  <div class="row row-cols-1 row-cols-xl-2 g-2">
  <?php foreach ($waiting as $w): ?>
    <div class="col">
    <div class="card card-body shadow-sm h-100 flex-row justify-content-between align-items-center flex-wrap gap-2">
      <div>
        <strong><?= e($w['title']) ?></strong>
        <div class="small text-muted">Applicant: <?= e($w['name']) ?> | Submitted <?= e($w['submitted_at']) ?></div>
        <div class="small"><?= e(mb_strimwidth($w['submission_note'], 0, 100, '...')) ?></div>
      </div>
      <a href="verify.php?id=<?= $w['id'] ?>" class="btn btn-primary btn-sm">Check work</a>
    </div>
    </div>
  <?php endforeach; ?>
  </div>
</main>
<?php
    include 'includes/footer.php';
    exit;
}

// one submission: it must be mine (I posted the task) and still waiting
$stmt = $pdo->prepare("SELECT a.*, t.title, t.mode, t.skill_wanted, t.amount, u.name AS applicant, u.email AS applicant_email
                       FROM applications a
                       JOIN tasks t ON t.id = a.task_id
                       JOIN users u ON u.id = a.user_id
                       WHERE a.id = ? AND t.user_id = ? AND a.status = 'Submitted'");
$stmt->execute([$appId, $uid]);
$app = $stmt->fetch();
if (!$app) { flash('There is no work waiting for you to check here.', 'danger'); go('verify.php'); }

$items = $pdo->prepare('SELECT id, description FROM checklist_items WHERE task_id = ?');
$items->execute([$app['task_id']]);
$items = $items->fetchAll();
$barter = $app['mode'] === 'SkillBarter';
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Verify completion</h1>

  <div class="row g-4">
  <div class="col-lg-6">
  <div class="card shadow-sm h-100">
    <div class="card-body">
      <h2 class="h5 fw-bold mb-1"><?= e($app['title']) ?></h2>
      <p class="mb-2 small text-muted">Applicant: <?= e($app['applicant']) ?> (<a href="mailto:<?= e($app['applicant_email']) ?>"><?= e($app['applicant_email']) ?></a>) | Submitted <?= e($app['submitted_at']) ?></p>
      <span class="badge <?= $barter ? 'badge-barter' : 'badge-cash' ?>"><?= $barter ? 'Skill-Barter' : 'Cash' ?></span>
      <span class="small text-muted ms-2"><?= $barter ? 'Skill wanted: ' . e($app['skill_wanted']) : 'Rs. ' . number_format($app['amount']) ?></span>
      <hr>
      <h3 class="h6 fw-bold">Applicant's submission</h3>
      <p class="mb-0"><?= nl2br(e($app['submission_note'])) ?></p>
    </div>
  </div>
  </div>

  <div class="col-lg-6">
  <form id="verifyForm" method="post" action="application.php" class="card card-body shadow-sm h-100" novalidate>
    <input type="hidden" name="id" value="<?= $app['id'] ?>">
    <h3 class="h6 fw-bold">Completion checklist</h3>
    <?php foreach ($items as $i): ?>
      <div class="form-check mb-1">
        <input class="form-check-input check-item" type="checkbox" name="checked[]" value="<?= $i['id'] ?>" id="c<?= $i['id'] ?>">
        <label class="form-check-label" for="c<?= $i['id'] ?>"><?= e($i['description']) ?></label>
      </div>
    <?php endforeach; ?>

    <!-- only needed when rejecting -->
    <div class="mb-3 mt-3">
      <label for="reason" class="form-label">Reason for rejecting <span class="text-muted">(only if you reject)</span></label>
      <textarea id="reason" name="reason" class="form-control" rows="2" maxlength="255"></textarea>
      <div class="invalid-feedback">Give a short reason so the applicant knows what to fix.</div>
    </div>

    <div class="d-flex gap-2">
      <button type="submit" name="action" value="complete" id="completeBtn" class="btn btn-primary">Mark completed</button>
      <button type="submit" name="action" value="reject" id="rejectBtn" class="btn btn-outline-danger">Reject</button>
    </div>
    <div class="form-text mt-2">Mark completed unlocks once every checklist item is ticked.</div>
  </form>
  </div>
  </div>
</main>
<?php include 'includes/footer.php'; ?>