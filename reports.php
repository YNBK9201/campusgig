<?php
require 'includes/init.php';
login_required();
$title = 'Reports';
$uid = $_SESSION['user_id'];

// the role is not kept in the session, so look it up here
$stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
$stmt->execute([$uid]);
$isAdmin = $stmt->fetchColumn() === 'Admin';

// start empty, the admin block below fills them (keeps the editor from warning)
$status = [];
$totalTasks = 0;
$byCategory = [];
$sumCash = $sumBarter = 0;
$popular = [];

if ($isAdmin) {
    // report 1: how many tasks are in each status
    $status = ['Open' => 0, 'Assigned' => 0, 'Submitted' => 0, 'Completed' => 0, 'Cancelled' => 0];
    foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM tasks GROUP BY status') as $row) {
        $status[$row['status']] = $row['total'];
    }
    $totalTasks = array_sum($status);

    // report 2: tasks in each category, split by Cash and Skill-Barter
    $byCategory = $pdo->query("SELECT category, SUM(mode = 'Cash') AS cash, SUM(mode = 'SkillBarter') AS barter, COUNT(*) AS total
                               FROM tasks GROUP BY category ORDER BY category")->fetchAll();
    $sumCash = $sumBarter = 0;
    foreach ($byCategory as $row) {
        $sumCash += $row['cash'];
        $sumBarter += $row['barter'];
    }

    // report 3: the 5 tasks with the most applicants
    $popular = $pdo->query('SELECT t.title, t.category, t.mode, COUNT(a.id) AS applicants
                            FROM tasks t JOIN applications a ON a.task_id = t.id
                            GROUP BY t.id ORDER BY applicants DESC, t.title LIMIT 5')->fetchAll();
}

// report 4: numbers for the logged in user (everyone can see this one)
$posted = $pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id = ?');
$posted->execute([$uid]);
$posted = $posted->fetchColumn();

$apps = $pdo->prepare("SELECT COUNT(*) AS sent, SUM(status IN ('Assigned', 'Submitted', 'Completed')) AS assigned, SUM(status = 'Rejected') AS rejected
                       FROM applications WHERE user_id = ?");
$apps->execute([$uid]);
$apps = $apps->fetch();   // SUM gives NULL when there are no rows, so cast to int when printing

// my average rating from the people I worked with
$rating = $pdo->prepare('SELECT ROUND(AVG(score), 1) AS average, COUNT(*) AS total FROM ratings WHERE rated_id = ?');
$rating->execute([$uid]);
$rating = $rating->fetch();

include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-4">Reports</h1>

  <?php if ($isAdmin): ?>

    <h2 class="h5 fw-bold">1. Tasks by status <span class="badge text-bg-warning ms-1">Admin only</span></h2>
    <div class="row g-3 mb-4">
      <div class="col-6 col-md"><div class="card card-body bg-light">
        <div class="small text-muted">Total tasks</div><div class="fs-3 fw-bold"><?= $totalTasks ?></div></div></div>
      <div class="col-6 col-md"><div class="card card-body bg-success-subtle">
        <div class="small text-success-emphasis">Open</div><div class="fs-3 fw-bold text-success-emphasis"><?= $status['Open'] ?></div></div></div>
      <div class="col-6 col-md"><div class="card card-body bg-primary-subtle">
        <div class="small text-primary-emphasis">Assigned</div><div class="fs-3 fw-bold text-primary-emphasis"><?= $status['Assigned'] ?></div></div></div>
      <div class="col-6 col-md"><div class="card card-body bg-warning-subtle">
        <div class="small text-warning-emphasis">Submitted</div><div class="fs-3 fw-bold text-warning-emphasis"><?= $status['Submitted'] ?></div></div></div>
      <div class="col-6 col-md"><div class="card card-body bg-info-subtle">
        <div class="small text-info-emphasis">Completed</div><div class="fs-3 fw-bold text-info-emphasis"><?= $status['Completed'] ?></div></div></div>
      <div class="col-6 col-md"><div class="card card-body bg-danger-subtle">
        <div class="small text-danger-emphasis">Cancelled</div><div class="fs-3 fw-bold text-danger-emphasis"><?= $status['Cancelled'] ?></div></div></div>
    </div>

    <div class="row g-4">
    <div class="col-xl-6">
    <h2 class="h5 fw-bold">2. Tasks by category and mode <span class="badge text-bg-warning ms-1">Admin only</span></h2>
    <div class="card shadow-sm mb-4">
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Category</th><th class="text-end">Cash</th><th class="text-end">Skill-Barter</th><th class="text-end">Total</th></tr></thead>
          <tbody>
            <?php if (!$byCategory): ?><tr><td colspan="4" class="text-muted">No tasks yet.</td></tr><?php endif; ?>
            <?php foreach ($byCategory as $row): ?>
              <tr><td><?= e($row['category']) ?></td><td class="text-end"><?= $row['cash'] ?></td>
                  <td class="text-end"><?= $row['barter'] ?></td><td class="text-end"><?= $row['total'] ?></td></tr>
            <?php endforeach; ?>
          </tbody>
          <?php if ($byCategory): ?>
            <tfoot><tr class="fw-bold"><td>All categories</td><td class="text-end"><?= $sumCash ?></td>
              <td class="text-end"><?= $sumBarter ?></td><td class="text-end"><?= $totalTasks ?></td></tr></tfoot>
          <?php endif; ?>
        </table>
      </div>
    </div>

    </div>
    <div class="col-xl-6">
    <h2 class="h5 fw-bold">3. Most popular tasks (top 5) <span class="badge text-bg-warning ms-1">Admin only</span></h2>
    <div class="card shadow-sm mb-4">
      <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
          <thead class="table-light"><tr><th>Task</th><th>Category</th><th>Mode</th><th class="text-end">Applicants</th></tr></thead>
          <tbody>
            <?php if (!$popular): ?><tr><td colspan="4" class="text-muted">Nobody has applied for a task yet.</td></tr><?php endif; ?>
            <?php foreach ($popular as $row): ?>
              <tr><td><?= e($row['title']) ?></td><td><?= e($row['category']) ?></td>
                  <td><?= $row['mode'] === 'SkillBarter' ? 'Skill-Barter' : 'Cash' ?></td>
                  <td class="text-end"><?= $row['applicants'] ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    </div>
    </div>

  <?php endif; ?>

  <!-- admin sees reports 1 to 3 first, so this one is number 4 for them and number 1 for a normal user -->
  <h2 class="h5 fw-bold"><?= $isAdmin ? 4 : 1 ?>. My summary <span class="badge text-bg-secondary ms-1">All users</span></h2>
  <div class="row g-3">
    <div class="col-6 col-md"><div class="card card-body bg-light">
      <div class="small text-muted">Tasks I posted</div><div class="fs-3 fw-bold"><?= (int)$posted ?></div></div></div>
    <div class="col-6 col-md"><div class="card card-body bg-light">
      <div class="small text-muted">Applications sent</div><div class="fs-3 fw-bold"><?= (int)$apps['sent'] ?></div></div></div>
    <div class="col-6 col-md"><div class="card card-body bg-light">
      <div class="small text-muted">Assigned to me</div><div class="fs-3 fw-bold"><?= (int)$apps['assigned'] ?></div></div></div>
    <div class="col-6 col-md"><div class="card card-body bg-light">
      <div class="small text-muted">Rejected</div><div class="fs-3 fw-bold"><?= (int)$apps['rejected'] ?></div></div></div>
    <div class="col-6 col-md"><div class="card card-body bg-light">
      <div class="small text-muted">My rating</div>
      <div class="fs-3 fw-bold"><?= $rating['total'] ? $rating['average'] : '-' ?></div>
      <div class="small text-muted"><?= (int)$rating['total'] ?> rating(s)</div></div></div>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
