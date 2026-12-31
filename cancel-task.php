<?php
require 'includes/init.php';
login_required();

// cancel only through POST, same as delete, so a link click can't do it by accident
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // a task with an open dispute is for the admin to decide
    $open = $pdo->prepare("SELECT COUNT(*) FROM disputes d JOIN applications a ON a.id = d.application_id WHERE a.task_id = ? AND d.status = 'Open'");
    $open->execute([$_POST['id'] ?? 0]);
    if ($open->fetchColumn() > 0) {
        flash('This task has an open dispute, so it cannot be cancelled now.', 'warning');
        go('my-tasks.php');
    }
    // only my own task, and only while it is Open or Assigned (a Submitted task has to be checked first)
    $stmt = $pdo->prepare("UPDATE tasks SET status = 'Cancelled' WHERE id = ? AND user_id = ? AND status IN ('Open', 'Assigned')");
    $stmt->execute([$_POST['id'] ?? 0, $_SESSION['user_id']]);

    if ($stmt->rowCount() === 1) {
        // tell the applicants before their status changes
        $who = $pdo->prepare("SELECT a.user_id, t.title FROM applications a JOIN tasks t ON t.id = a.task_id WHERE a.task_id = ? AND a.status IN ('Applied', 'Assigned')");
        $who->execute([$_POST['id']]);
        foreach ($who->fetchAll() as $w) notify($w['user_id'], 'The poster cancelled "' . $w['title'] . '".', 'my-tasks.php');
        // the people who applied can't go on with this task, so their applications are cancelled too
        $pdo->prepare("UPDATE applications SET status = 'Cancelled' WHERE task_id = ? AND status IN ('Applied', 'Assigned')")
            ->execute([$_POST['id']]);
        flash('Task cancelled.');
    } else {
        flash('This task cannot be cancelled.', 'danger');
    }
}
go('my-tasks.php');