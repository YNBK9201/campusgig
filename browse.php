<?php
require 'includes/init.php';
login_required();
$title = 'Browse tasks';

// filters come from the url (GET)
$cat = $_GET['category'] ?? '';
$mode = $_GET['mode'] ?? '';
$q = trim($_GET['q'] ?? '');
$due = $_GET['due'] ?? '';

// ignore a due date that is not a real date
$d = DateTime::createFromFormat('Y-m-d', $due);
if (!$d || $d->format('Y-m-d') !== $due) $due = '';

$sql = "SELECT t.*, u.name AS poster FROM tasks t JOIN users u ON u.id = t.user_id WHERE t.status = 'Open'";
$params = [];
if ($cat !== '')  { $sql .= ' AND t.category = ?'; $params[] = $cat; }
if ($mode !== '') { $sql .= ' AND t.mode = ?';     $params[] = $mode; }
if ($q !== '')    { $sql .= ' AND (t.title LIKE ? OR t.description LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
if ($due !== '')  { $sql .= ' AND t.deadline <= ?'; $params[] = $due; }
$sql .= ' ORDER BY t.deadline';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Open tasks</h1>
  <form class="row g-2 align-items-center mb-4" method="get">
    <div class="col-12 col-md-6 col-xl"><input type="search" name="q" class="form-control" placeholder="Search tasks" value="<?= e($q) ?>"></div>
    <div class="col-6 col-md-3 col-xl-2"><select name="category" class="form-select">
      <option value="">All categories</option>
      <?php foreach ($CATEGORIES as $c): ?><option <?= $cat === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select></div>
    <div class="col-6 col-md-3 col-xl-2"><select name="mode" class="form-select">
      <option value="">Cash and Skill-Barter</option>
      <option value="Cash" <?= $mode === 'Cash' ? 'selected' : '' ?>>Cash only</option>
      <option value="SkillBarter" <?= $mode === 'SkillBarter' ? 'selected' : '' ?>>Skill-Barter only</option>
    </select></div>
    <div class="col-12 col-md-5 col-xl-3"><div class="input-group">
      <span class="input-group-text">Due by</span>
      <input type="date" name="due" class="form-control" value="<?= e($due) ?>">
    </div></div>
    <div class="col-auto"><button class="btn btn-primary px-4">Filter</button></div>
    <div class="col-auto"><a href="browse.php" class="btn btn-warning px-4">Clear filters</a></div>
  </form>

  <?php if (!$tasks): ?>
    <p class="text-muted">No open tasks match. <a href="post-task.php">Post one?</a></p>
  <?php endif; ?>

  <div class="row row-cols-1 row-cols-xl-2 g-3">
  <?php foreach ($tasks as $t): $barter = $t['mode'] === 'SkillBarter'; ?>
    <div class="col">
    <div class="card task-card <?= $barter ? 'barter' : 'cash' ?> shadow-sm h-100">
      <div class="card-body d-flex justify-content-between flex-wrap gap-2">
        <div>
          <h2 class="h6 fw-bold mb-1"><?= e($t['title']) ?></h2>
          <p class="mb-1 small text-muted"><?= e(mb_strimwidth($t['description'], 0, 110, '...')) ?></p>
          <span class="badge <?= $barter ? 'badge-barter' : 'badge-cash' ?>"><?= $barter ? 'Skill-Barter' : 'Cash' ?></span>
          <span class="small text-muted ms-2">
            <?= $barter ? 'Wants: ' . e($t['skill_wanted']) : 'Rs. ' . number_format($t['amount']) ?>
            | Due <?= e($t['deadline']) ?> | <?= e($t['location']) ?> | by <?= e($t['poster']) ?>
          </span>
        </div>
        <a href="task_view.php?id=<?= $t['id'] ?>" class="btn btn-outline-primary btn-sm align-self-center">View</a>
      </div>
    </div>
    </div>
  <?php endforeach; ?>
  </div>
</main>
<?php include 'includes/footer.php'; ?>