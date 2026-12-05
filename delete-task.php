<?php
require 'includes/init.php';
login_required();

// delete only through POST so a link click can't remove a task by accident
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$_POST['id'] ?? 0, $_SESSION['user_id']]);   // checklist + applications go with it (ON DELETE CASCADE)
    flash('Task deleted.');
}
go('my-tasks.php');
