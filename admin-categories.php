<?php
require 'includes/init.php';
admin_required();
$title = 'Manage categories';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');

    // add and rename both need a proper name
    if (($action === 'add' || $action === 'rename') && (strlen($name) < 2 || strlen($name) > 50)) {
        flash('The category name needs 2 to 50 characters.', 'danger');
        go('admin-categories.php');
    }

    try {
        if ($action === 'add') {                                   // CREATE
            $pdo->prepare('INSERT INTO categories (name) VALUES (?)')->execute([$name]);
            flash('Category added.');
        }

        if ($action === 'rename') {                                // UPDATE
            $old = $pdo->prepare('SELECT name FROM categories WHERE id = ?');
            $old->execute([$id]);
            $old = $old->fetchColumn();
            if ($old !== false) {
                $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?')->execute([$name, $id]);
                // tasks keep the category name, so change it there too
                $pdo->prepare('UPDATE tasks SET category = ? WHERE category = ?')->execute([$name, $old]);
                flash('Category renamed.');
            }
        }

        if ($action === 'delete') {                                // DELETE
            $row = $pdo->prepare('SELECT c.name, (SELECT COUNT(*) FROM tasks t WHERE t.category = c.name) AS used
                                  FROM categories c WHERE c.id = ?');
            $row->execute([$id]);
            $row = $row->fetch();
            if ($row && $row['used'] > 0) {
                flash($row['used'] . ' task(s) use this category, so it cannot be deleted.', 'danger');
            } elseif ($row) {
                $pdo->prepare('DELETE FROM categories WHERE id = ?')->execute([$id]);
                flash('Category deleted.');
            }
        }
    } catch (PDOException $ex) {
        // 1062 is MySQL's "duplicate entry" error, the name must be unique
        if ($ex->errorInfo[1] == 1062) flash('That category already exists.', 'danger');
        else throw $ex;
    }
    go('admin-categories.php');
}

// READ: every category with the number of tasks that use it
$list = $pdo->query('SELECT c.id, c.name, (SELECT COUNT(*) FROM tasks t WHERE t.category = c.name) AS used
                     FROM categories c ORDER BY c.name')->fetchAll();
include 'includes/header.php';
?>
<main class="container-fluid page-wide py-4">
  <h1 class="h3 fw-bold mb-3">Manage categories <span class="badge text-bg-warning fs-6 align-middle">Admin only</span></h1>

  <div class="row g-4">
  <div class="col-lg-4">
  <form method="post" class="categoryForm card card-body shadow-sm" novalidate>
    <input type="hidden" name="action" value="add">
    <label for="newName" class="form-label">Add a category</label>
    <div class="d-flex gap-2">
      <div class="flex-grow-1">
        <input type="text" id="newName" name="name" class="form-control" maxlength="50" required placeholder="e.g. Writing">
        <div class="invalid-feedback">The name needs 2 to 50 characters.</div>
      </div>
      <button class="btn btn-primary align-self-start">Add</button>
    </div>
  </form>
  </div>

  <div class="col-lg-8">
  <div class="card shadow-sm">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>Category</th><th class="text-end">Tasks</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($list as $c): ?>
            <tr>
              <td>
                <form method="post" class="categoryForm d-flex gap-2" novalidate>
                  <input type="hidden" name="action" value="rename">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <div class="flex-grow-1">
                    <input type="text" name="name" class="form-control form-control-sm" maxlength="50" required value="<?= e($c['name']) ?>">
                    <div class="invalid-feedback">The name needs 2 to 50 characters.</div>
                  </div>
                  <button class="btn btn-outline-primary btn-sm align-self-start">Save</button>
                </form>
              </td>
              <td class="text-end"><?= $c['used'] ?></td>
              <td class="text-end">
                <form method="post" onsubmit="return confirm('Delete this category?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= $c['id'] ?>">
                  <button class="btn btn-outline-danger btn-sm" <?= $c['used'] ? 'disabled title="Tasks use this category"' : '' ?>>Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
  <p class="form-text mt-2">A category that tasks already use cannot be deleted. You can rename it, and the tasks follow the new name.</p>
  </div>
  </div>
</main>
<?php include 'includes/footer.php'; ?>
