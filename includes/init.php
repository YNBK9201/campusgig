<?php
// init.php - session, DB connection and functions.
session_start();

$pdo = new PDO('mysql:host=localhost;dbname=campusgig;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// the categories are in the database now, so the admin can change them
$CATEGORIES = $pdo->query('SELECT name FROM categories ORDER BY name')->fetchAll(PDO::FETCH_COLUMN);

// escape text before printing it in html
function e($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }

function go($url) { header("Location: $url"); exit; }

function flash($msg, $type = 'success') { $_SESSION['flash'] = [$msg, $type]; }

// pages that need a logged in user call this at the top
function login_required() {
    if (!isset($_SESSION['user_id'])) go('login.php');
}

// true when the logged in user is an Admin (the role is looked up, it is not kept in the session)
function is_admin() {
    global $pdo;
    if (!isset($_SESSION['user_id'])) return false;
    $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetchColumn() === 'Admin';
}

// admin pages call this at the top
function admin_required() {
    login_required();
    if (!is_admin()) { flash('That page is for admins only.', 'danger'); go('browse.php'); }
}

// saves a message for a user, they see it on the Notifications page
function notify($userId, $message, $link = null) {
    global $pdo;
    $message = mb_strimwidth($message, 0, 255, '...');   // column is 255 long
    $pdo->prepare('INSERT INTO notifications (user_id, message, link) VALUES (?, ?, ?)')
        ->execute([$userId, $message, $link]);
}

// how many unread messages the logged in user has (shown in the menu)
function unread_count() {
    global $pdo;
    if (!isset($_SESSION['user_id'])) return 0;
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$_SESSION['user_id']]);
    return (int)$stmt->fetchColumn();
}

// true when an application has a dispute that the admin has not decided yet
function has_open_dispute($appId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM disputes WHERE application_id = ? AND status = 'Open'");
    $stmt->execute([$appId]);
    return $stmt->fetchColumn() > 0;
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