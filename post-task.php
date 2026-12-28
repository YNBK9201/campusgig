<?php
require 'includes/init.php';
login_required();
$title = 'Post a task';
$editing = false;
$checklistOpen = true;   // new task, checklist is open
$items = [];
$errors = [];
$task = ['title' => '', 'description' => '', 'category' => '', 'deadline' => '', 'location' => '',
         'mode' => 'Cash', 'amount' => '', 'skill_wanted' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task = task_from_post();
    $errors = check_task($task);

    // keep only the checklist rows that were filled in
    $items = array_values(array_filter(array_map('trim', $_POST['items'] ?? [])));
    if (count($items) < 2 || count($items) > 4) $errors[] = 'Add 2 to 4 checklist items.';

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id, title, description, category, mode, amount, skill_wanted, deadline, location)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$_SESSION['user_id'], $task['title'], $task['description'], $task['category'], $task['mode'],
                        $task['mode'] === 'Cash' ? $task['amount'] : null,
                        $task['mode'] === 'SkillBarter' ? $task['skill_wanted'] : null,
                        $task['deadline'], $task['location']]);
        $taskId = $pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO checklist_items (task_id, description) VALUES (?, ?)');
        foreach ($items as $item) $ins->execute([$taskId, $item]);

        flash('Task posted.');
        go('task_view.php?id=' . $taskId);
    }
}
include 'includes/header.php';
include 'includes/task_form.php';
include 'includes/footer.php';