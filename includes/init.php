<?php
// init.php - session, DB connection and functions.
session_start();
//DB connection
$pdo = new PDO('mysql:host=localhost;dbname=campusgig;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
//categories for tasks, used in forms and validation
$CATEGORIES = ['Tutoring', 'Design', 'Errands', 'Event help', 'Proof-reading'];

// escape text before printing it in html-to block Cross-Site Scripting
function e($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }
//redirect to pages
function go($url) { header("Location: $url"); exit; }
//display flash messages
function flash($msg, $type = 'success') { $_SESSION['flash'] = [$msg, $type]; }

// pages that need a logged in user call this at the top
function login_required() {
    if (!isset($_SESSION['user_id'])) go('login.php');
}

// reads the task fields from the form
function task_from_post() {
    return [
        'title'        => trim($_POST['title'] ?? ''),
        'description'  => trim($_POST['description'] ?? ''),
        'category'     => $_POST['category'] ?? '',
        'deadline'     => $_POST['deadline'] ?? '',
        'location'     => trim($_POST['location'] ?? ''),
        'mode'         => $_POST['mode'] ?? 'Cash',
        'amount'       => $_POST['amount'] ?? '',
        'skill_wanted' => trim($_POST['skill_wanted'] ?? ''),
    ];
}

// same rules as validation.js - the server must not trust the browser
function check_task($t) {
    global $CATEGORIES;
    $err = [];
    if (strlen($t['title']) < 5) $err[] = 'Title needs at least 5 characters.';
    if (strlen($t['description']) < 20) $err[] = 'Description needs at least 20 characters.';
    if (!in_array($t['category'], $CATEGORIES)) $err[] = 'Pick a category.';
    if ($t['deadline'] === '' || $t['deadline'] < date('Y-m-d')) $err[] = 'Deadline cannot be in the past.';
    if ($t['location'] === '') $err[] = 'Location is required.';
    if ($t['mode'] === 'Cash' && (!is_numeric($t['amount']) || $t['amount'] <= 0)) $err[] = 'Enter an amount greater than 0.';
    if ($t['mode'] === 'SkillBarter' && $t['skill_wanted'] === '') $err[] = 'Say which skill you want in return.';
    return $err;
}
