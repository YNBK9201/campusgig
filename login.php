<?php
require 'includes/init.php';
$title = 'Log in';//variable for the page title
$error = '';//variable for the error message

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([trim($_POST['email'] ?? '')]);
    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'] ?? '', $user['password_hash'])) {
        session_regenerate_id(true);   // new session id after login
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        go('browse.php');
    }
    // same message for wrong email or wrong password on purpose
    $error = 'Email or password is incorrect.';
}
include 'includes/header.php';
?>
<div class="container">
  <div class="auth-box card shadow-sm"><div class="card-body p-4">
    <h1 class="h3 fw-bold text-center mb-1">Campus<span style="color:#f0a500">Gig</span></h1>
    <p class="text-center text-muted mb-4">Log in to post or pick up a task.</p>
    <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>

    <form id="loginForm" method="post" novalidate>
      <div class="mb-3"><label for="email" class="form-label">University email</label>
        <input type="email" class="form-control" id="email" name="email" required>
        <div class="invalid-feedback">Enter a valid email.</div></div>
      <div class="mb-3"><label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required>
        <div class="invalid-feedback">Password is required.</div></div>
      <button type="submit" class="btn btn-primary w-100">Log in</button>
    </form>
    <p class="text-center small mt-3 mb-0">New here? <a href="register.php">Create an account</a></p>
  </div></div>
</div>
<?php include 'includes/footer.php'; ?>
