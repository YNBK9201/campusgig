<?php
require 'includes/init.php';
login_required();
$uid = $_SESSION['user_id'];
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('browse.php');

$action = $_POST['action'] ?? '';

if ($action === 'apply') {                       // CREATE
    $stmt = $pdo->prepare("SELECT * FROM tasks WHERE id = ? AND status = 'Open' AND user_id <> ?");
    $stmt->execute([$_POST['task_id'] ?? 0, $uid]);      // task must be open and not my own
    if ($stmt->fetch()) {
        try {
            $pdo->prepare('INSERT INTO applications (task_id, user_id, note) VALUES (?, ?, ?)')
                ->execute([$_POST['task_id'], $uid, trim($_POST['note'] ?? '')]);
            flash('Application sent.');
        } catch (PDOException $ex) {
            flash('You already applied for this task.', 'warning');   // unique key (task_id, user_id)
        }
    } else {
        flash('You cannot apply for this task.', 'danger');
    }
    go('my-tasks.php');
}

if ($action === 'update_note') {                 // UPDATE (applicant edits the note)
    $pdo->prepare("UPDATE applications SET note = ? WHERE id = ? AND user_id = ? AND status = 'Applied'")
        ->execute([trim($_POST['note'] ?? ''), $_POST['id'] ?? 0, $uid]);
    flash('Note updated.');
    go('my-tasks.php');
}

if ($action === 'withdraw') {                    // DELETE
    $pdo->prepare("DELETE FROM applications WHERE id = ? AND user_id = ? AND status = 'Applied'")
        ->execute([$_POST['id'] ?? 0, $uid]);
    flash('Application withdrawn.');
    go('my-tasks.php');
}

if ($action === 'assign') {                      // UPDATE (poster picks one applicant)
    $stmt = $pdo->prepare('SELECT a.*, t.user_id AS poster FROM applications a JOIN tasks t ON t.id = a.task_id WHERE a.id = ?');
    $stmt->execute([$_POST['id'] ?? 0]);
    $app = $stmt->fetch();
    if ($app && $app['poster'] == $uid) {
        $pdo->prepare("UPDATE applications SET status = IF(id = ?, 'Assigned', 'Rejected') WHERE task_id = ?")
            ->execute([$app['id'], $app['task_id']]);
        $pdo->prepare("UPDATE tasks SET status = 'Assigned' WHERE id = ?")->execute([$app['task_id']]);
        flash('Applicant assigned.');
        go('task_view.php?id=' . $app['task_id']);
    }
}
go('my-tasks.php');
