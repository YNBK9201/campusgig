<?php
require 'includes/init.php';
admin_required();
$title = 'Disputes';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    $note = trim($_POST['admin_note'] ?? '');

    if (!in_array($decision, ['Completed', 'Cancelled', 'NoChange'])) {
        flash('Choose a decision.', 'danger'); go('admin-disputes.php');
    }
    if (strlen($note) < 10 || strlen($note) > 255) {
        flash('Write a note of 10 to 255 characters.', 'danger'); go('admin-disputes.php');
    }

    // the dispute has to be open, and we need the task and both people
    $stmt = $pdo->prepare("SELECT d.id, a.id AS app_id, a.status AS app_status, a.user_id AS applicant_id, t.id AS task_id, t.title, t.user_id AS poster_id
                           FROM disputes d JOIN applications a ON a.id = d.application_id JOIN tasks t ON t.id = a.task_id
                           WHERE d.id = ? AND d.status = 'Open'");
    $stmt->execute([$id]);
    $d = $stmt->fetch();
    if (!$d) { flash('That dispute is already decided.', 'warning'); go('admin-disputes.php'); }

    // accepting the work only makes sense when work was really submitted
    if ($decision === 'Completed' && $d['app_status'] !== 'Submitted') {
        flash('The work was not submitted yet, so it cannot be accepted. Choose another decision.', 'danger');
        go('admin-disputes.php');
    }

    $pdo->beginTransaction();
    if ($decision === 'Completed') {
        $pdo->prepare("UPDATE applications SET status = 'Completed' WHERE id = ?")->execute([$d['app_id']]);
        $pdo->prepare("UPDATE tasks SET status = 'Completed' WHERE id = ?")->execute([$d['task_id']]);
    } elseif ($decision === 'Cancelled') {
        $pdo->prepare("UPDATE applications SET status = 'Cancelled' WHERE id = ?")->execute([$d['app_id']]);
        $pdo->prepare("UPDATE tasks SET status = 'Cancelled' WHERE id = ?")->execute([$d['task_id']]);
    }
    $pdo->prepare("UPDATE disputes SET status = 'Resolved', decision = ?, admin_note = ?, resolved_at = NOW() WHERE id = ?")
        ->execute([$decision, $note, $d['id']]);
    $pdo->commit();

    // tell both people
    $words = ['Completed' => 'the work was accepted', 'Cancelled' => 'the task was cancelled', 'NoChange' => 'nothing was changed'];
    $msg = 'Dispute for "' . $d['title'] . '" was decided: ' . $words[$decision] . '. ' . $note;
    $link = $decision === 'Completed' ? 'rate.php?id=' . $d['app_id'] : 'my-tasks.php';
    notify($d['poster_id'], $msg, $link);
    notify($d['applicant_id'], $msg, $link);

    flash('Dispute decided.');
    go('admin-disputes.php');
}

// open ones first, then the latest decided ones
$open = $pdo->query("SELECT d.*, a.status AS app_status, a.submission_note, a.reject_reason, t.title,
                            ru.name AS raised_name, pu.name AS poster_name, au.name AS applicant_name
                     FROM disputes d JOIN applications a ON a.id = d.application_id JOIN tasks t ON t.id = a.task_id
                     JOIN users ru ON ru.id = d.raised_by JOIN users pu ON pu.id = t.user_id JOIN users au ON au.id = a.user_id
                     WHERE d.status = 'Open' ORDER BY d.id")->fetchAll();
$done = $pdo->query("SELECT d.*, t.title, ru.name AS raised_name
                     FROM disputes d JOIN applications a ON a.id = d.application_id JOIN tasks t ON t.id = a.task_id
                     JOIN users ru ON ru.id = d.raised_by
                     WHERE d.status = 'Resolved' ORDER BY d.resolved_at DESC, d.id DESC LIMIT 10")->fetchAll();
$names = ['Completed' => 'Work accepted', 'Cancelled' => 'Task cancelled', 'NoChange' => 'No change'];
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Disputes</h1>

  <h2 class="h5 fw-bold">Waiting for a decision (<?= count($open) ?>)</h2>
  <?php if (!$open): ?><p class="text-muted">No open disputes.</p><?php endif; ?>
  <div class="row row-cols-1 row-cols-xl-2 g-3 mb-3">
  <?php foreach ($open as $d): ?>
    <div class="col">
    <div class="card shadow-sm h-100"><div class="card-body">
      <h3 class="h6 fw-bold mb-1"><?= e($d['title']) ?> <span class="badge text-bg-secondary"><?= e($d['app_status']) ?></span></h3>
      <p class="small text-muted mb-2">Poster: <?= e($d['poster_name']) ?> | Applicant: <?= e($d['applicant_name']) ?> | Reported <?= e($d['created_at']) ?></p>
      <p class="mb-2"><strong><?= e($d['raised_name']) ?></strong> says: <?= e($d['reason']) ?></p>
      <?php if ($d['submission_note']): ?><p class="small mb-1"><strong>Submitted work:</strong> <?= e($d['submission_note']) ?></p><?php endif; ?>
      <?php if ($d['reject_reason']): ?><p class="small mb-1"><strong>Last reject reason:</strong> <?= e($d['reject_reason']) ?></p><?php endif; ?>

      <form method="post" class="resolveForm mt-3" novalidate>
        <input type="hidden" name="id" value="<?= $d['id'] ?>">
        <div class="mb-2">
          <div class="form-check"><input class="form-check-input" type="radio" name="decision" value="Completed" id="c<?= $d['id'] ?>" <?= $d['app_status'] === 'Submitted' ? '' : 'disabled' ?>>
            <label class="form-check-label" for="c<?= $d['id'] ?>">Accept the work (task becomes Completed)<?= $d['app_status'] === 'Submitted' ? '' : ' - not possible, nothing submitted' ?></label></div>
          <div class="form-check"><input class="form-check-input" type="radio" name="decision" value="Cancelled" id="x<?= $d['id'] ?>">
            <label class="form-check-label" for="x<?= $d['id'] ?>">Cancel the task</label></div>
          <div class="form-check"><input class="form-check-input" type="radio" name="decision" value="NoChange" id="n<?= $d['id'] ?>">
            <label class="form-check-label" for="n<?= $d['id'] ?>">No change (they carry on)</label></div>
          <div class="decision-error text-danger small d-none">Choose a decision.</div>
        </div>
        <div class="mb-2">
          <textarea name="admin_note" class="form-control" rows="2" maxlength="255" placeholder="Note for both people" required></textarea>
          <div class="invalid-feedback">Write a note of 10 to 255 characters.</div>
        </div>
        <button class="btn btn-primary btn-sm">Save decision</button>
      </form>
    </div></div>
    </div>
  <?php endforeach; ?>
  </div>

  <h2 class="h5 fw-bold mt-4">Decided (latest 10)</h2>
  <?php if (!$done): ?><p class="text-muted">Nothing decided yet.</p><?php endif; ?>
  <div class="row row-cols-1 row-cols-xl-2 g-2">
  <?php foreach ($done as $d): ?>
    <div class="col">
    <div class="card card-body shadow-sm h-100 small">
      <div><strong><?= e($d['title']) ?></strong> <span class="badge text-bg-success"><?= e($names[$d['decision']]) ?></span></div>
      <div class="text-muted">Reported by <?= e($d['raised_name']) ?>: <?= e($d['reason']) ?></div>
      <div>Admin note: <?= e($d['admin_note']) ?></div>
    </div>
    </div>
  <?php endforeach; ?>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
