<?php
require 'includes/init.php';
login_required();
$title = 'Notifications';
$uid = $_SESSION['user_id'];

// click on a message: mark it read, then go to its page
if (isset($_GET['open'])) {
    $stmt = $pdo->prepare('SELECT * FROM notifications WHERE id = ? AND user_id = ?');   // only my own
    $stmt->execute([(int)$_GET['open'], $uid]);
    $n = $stmt->fetch();
    if ($n) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$n['id'], $uid]);
        go($n['link'] ?: 'notifications.php');
    }
    go('notifications.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'read_all') {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$uid]);
        flash('All notifications are marked as read.');
    } elseif (($_POST['action'] ?? '') === 'clear') {
        $pdo->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$uid]);
        flash('Notifications cleared.');
    }
    go('notifications.php');
}

$stmt = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50');
$stmt->execute([$uid]);
$list = $stmt->fetchAll();
include 'includes/header.php';
?>
<main class="container py-4" style="max-width: 760px;">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 fw-bold mb-0">Notifications</h1>
    <?php if ($list): ?>
    <div class="d-flex gap-2">
      <form method="post"><input type="hidden" name="action" value="read_all"><button class="btn btn-outline-secondary btn-sm">Mark all as read</button></form>
      <form method="post" onsubmit="return confirm('Delete all your notifications?');"><input type="hidden" name="action" value="clear"><button class="btn btn-outline-danger btn-sm">Clear all</button></form>
    </div>
    <?php endif; ?>
  </div>

  <?php if (!$list): ?>
    <div class="alert alert-light border">You have no notifications yet.</div>
  <?php else: ?>
    <div class="list-group shadow-sm">
      <?php foreach ($list as $n): ?>
        <a href="notifications.php?open=<?= $n['id'] ?>" class="list-group-item list-group-item-action <?= $n['is_read'] ? '' : 'list-group-item-warning' ?>">
          <div class="d-flex justify-content-between">
            <span><?php if (!$n['is_read']): ?><span class="badge text-bg-warning me-1">New</span><?php endif; ?><?= e($n['message']) ?></span>
            <small class="text-muted ms-3 text-nowrap"><?= e(date('d M, H:i', strtotime($n['created_at']))) ?></small>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
    <p class="small text-muted mt-2">Showing your latest 50.</p>
  <?php endif; ?>
</main>
<?php include 'includes/footer.php'; ?>