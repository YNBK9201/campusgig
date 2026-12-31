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
            $who = $pdo->prepare('SELECT t.user_id, t.title, u.name FROM tasks t, users u WHERE t.id = ? AND u.id = ?');
            $who->execute([$_POST['task_id'], $uid]);
            if ($w = $who->fetch()) notify($w['user_id'], $w['name'] . ' applied for "' . $w['title'] . '".', 'task_view.php?id=' . (int)$_POST['task_id']);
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

if ($action === 'submit') {                      // UPDATE (applicant sends the finished work)
    $note = trim($_POST['submission_note'] ?? '');
    if (strlen($note) < 10 || strlen($note) > 500) {
        flash('Describe your work in 10 to 500 characters.', 'danger');
        go('my-tasks.php');
    }
    if (has_open_dispute((int)($_POST['id'] ?? 0))) {
        flash('There is an open dispute for this task. Wait for the admin to decide.', 'warning');
        go('my-tasks.php');
    }
    // only my own application, and only while it is Assigned
    $stmt = $pdo->prepare("UPDATE applications SET status = 'Submitted', submission_note = ?, submitted_at = NOW(), reject_reason = NULL
                           WHERE id = ? AND user_id = ? AND status = 'Assigned'");
    $stmt->execute([$note, $_POST['id'] ?? 0, $uid]);
    if ($stmt->rowCount() === 1) {
        // the task moves to Submitted as well
        $pdo->prepare("UPDATE tasks t JOIN applications a ON a.task_id = t.id SET t.status = 'Submitted' WHERE a.id = ?")
            ->execute([$_POST['id']]);
        $info = $pdo->prepare('SELECT t.user_id, t.title, u.name FROM applications a JOIN tasks t ON t.id = a.task_id JOIN users u ON u.id = a.user_id WHERE a.id = ?');
        $info->execute([$_POST['id']]);
        if ($i = $info->fetch()) notify($i['user_id'], $i['name'] . ' submitted work for "' . $i['title'] . '". Please check it.', 'verify.php?id=' . (int)$_POST['id']);
        flash('Work submitted. The poster will check it.');
    } else {
        flash('You cannot submit work for this application.', 'danger');
    }
    go('my-tasks.php');
}

if ($action === 'complete' || $action === 'reject') {   // UPDATE (poster checks the submitted work)
    $stmt = $pdo->prepare("SELECT a.*, t.user_id AS poster, t.title AS task_title FROM applications a
                           JOIN tasks t ON t.id = a.task_id WHERE a.id = ? AND a.status = 'Submitted'");
    $stmt->execute([$_POST['id'] ?? 0]);
    $app = $stmt->fetch();
    // it must be my task and the work must be waiting to be checked
    if (!$app || $app['poster'] != $uid) {
        flash('You cannot check this work.', 'danger');
        go('verify.php');
    }
    if (has_open_dispute($app['id'])) {
        flash('There is an open dispute for this work. Wait for the admin to decide.', 'warning');
        go('verify.php');
    }

    if ($action === 'complete') {
        // every checklist item has to be ticked
        $ids = $pdo->prepare('SELECT id FROM checklist_items WHERE task_id = ?');
        $ids->execute([$app['task_id']]);
        if (array_diff($ids->fetchAll(PDO::FETCH_COLUMN), $_POST['checked'] ?? [])) {
            flash('Tick every checklist item before you mark it completed.', 'danger');
            go('verify.php?id=' . $app['id']);
        }
        $pdo->prepare("UPDATE applications SET status = 'Completed' WHERE id = ?")->execute([$app['id']]);
        $pdo->prepare("UPDATE tasks SET status = 'Completed' WHERE id = ?")->execute([$app['task_id']]);
        notify($app['user_id'], 'Your work for "' . $app['task_title'] . '" was accepted. You can rate the poster now.', 'rate.php?id=' . $app['id']);
        flash('Task marked as completed. Now rate the applicant.');
        go('rate.php?id=' . $app['id']);
    }

    // reject: a reason is needed so the applicant knows what to fix
    $reason = trim($_POST['reason'] ?? '');
    if (strlen($reason) < 10 || strlen($reason) > 255) {
        flash('Give a reason in 10 to 255 characters.', 'danger');
        go('verify.php?id=' . $app['id']);
    }
    // back to Assigned, so the applicant can fix the work and submit again
    $pdo->prepare("UPDATE applications SET status = 'Assigned', reject_reason = ? WHERE id = ?")->execute([$reason, $app['id']]);
    $pdo->prepare("UPDATE tasks SET status = 'Assigned' WHERE id = ?")->execute([$app['task_id']]);
    notify($app['user_id'], 'Your work for "' . $app['task_title'] . '" was sent back: ' . $reason, 'my-tasks.php');
    flash('The work was sent back to the applicant.');
    go('my-tasks.php');
}

if ($action === 'assign') {                      // UPDATE (poster picks one applicant)
    $stmt = $pdo->prepare('SELECT a.*, t.user_id AS poster, t.status AS task_status FROM applications a JOIN tasks t ON t.id = a.task_id WHERE a.id = ?');
    $stmt->execute([$_POST['id'] ?? 0]);
    $app = $stmt->fetch();
    if ($app && $app['poster'] == $uid && $app['task_status'] === 'Open') {   // a cancelled or assigned task can't be assigned again
        // read the others first, before their status changes
        $others = $pdo->prepare("SELECT user_id FROM applications WHERE task_id = ? AND id <> ? AND status = 'Applied'");
        $others->execute([$app['task_id'], $app['id']]);
        $others = $others->fetchAll(PDO::FETCH_COLUMN);
        $tt = $pdo->prepare('SELECT title FROM tasks WHERE id = ?');
        $tt->execute([$app['task_id']]);
        $taskTitle = $tt->fetchColumn();
        $pdo->prepare("UPDATE applications SET status = IF(id = ?, 'Assigned', 'Rejected') WHERE task_id = ?")
            ->execute([$app['id'], $app['task_id']]);
        $pdo->prepare("UPDATE tasks SET status = 'Assigned' WHERE id = ?")->execute([$app['task_id']]);
        notify($app['user_id'], 'You were selected for "' . $taskTitle . '". You can start the work.', 'my-tasks.php');
        foreach ($others as $other) notify($other, 'Another applicant was selected for "' . $taskTitle . '".', 'my-tasks.php');
        flash('Applicant assigned.');
        go('task_view.php?id=' . $app['task_id']);
    }
}
go('my-tasks.php');