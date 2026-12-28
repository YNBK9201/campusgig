<?php
require 'includes/init.php';
login_required();

// cancel only through POST, same as delete, so a link click can't do it by accident
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // only my own task, and only while it is Open or Assigned (a Submitted task has to be checked first)
    $stmt = $pdo->prepare("UPDATE tasks SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status IN ('Open', 'Assigned')");
    $stmt->execute([$_POST['id'] ?? 0, $_SESSION['user_id']]);

    if ($stmt->rowCount() === 1) {
        // the people who applied can't go on with this task, so their applications are cancelled too
        $pdo->prepare("UPDATE applications SET status = 'Cancelled' WHERE task_id = ? AND status IN ('Applied', 'Assigned')")
            ->execute([$_POST['id']]);
        flash('Task cancelled.');
    } else {
        flash('This task cannot be cancelled.', 'danger');
    }
}
go('my-tasks.php');