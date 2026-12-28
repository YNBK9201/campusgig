<?php
require 'includes/init.php';
login_required();
$title = 'Edit task';
$editing = true;
$errors = [];

$stmt = $pdo->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');   // only the owner can edit
$stmt->execute([$_GET['id'] ?? 0, $_SESSION['user_id']]);
$task = $stmt->fetch();
if (!$task) { flash('Task not found.', 'danger'); go('my-tasks.php'); }

// a cancelled or completed task is finished, so it can't be changed
if (in_array($task['status'], ['Cancelled', 'Completed'])) {
    flash('This task can no longer be edited.', 'warning');
    go('my-tasks.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new = task_from_post();
    $errors = check_task($new);
    if (!$errors) {
        $up = $pdo->prepare('UPDATE tasks SET title=?, description=?, category=?, mode=?, amount=?, skill_wanted=?, deadline=?, location=? WHERE id=?');
        $up->execute([$new['title'], $new['description'], $new['category'], $new['mode'],
                      $new['mode'] === 'Cash' ? $new['amount'] : null,
                      $new['mode'] === 'SkillBarter' ? $new['skill_wanted'] : null,
                      $new['deadline'], $new['location'], $task['id']]);
        flash('Task updated.');
        go('task_view.php?id=' . $task['id']);
    }
    $task = array_merge($task, $new);   // show what the user typed again
}
$task['amount'] = $task['amount'] ?? '';
$task['skill_wanted'] = $task['skill_wanted'] ?? '';
include 'includes/header.php';
include 'includes/task_form.php';
include 'includes/footer.php';