<?php
require 'includes/init.php';
$title = 'Register';
$errors = [];
$name = $email = $skills = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $skills = trim($_POST['skills'] ?? '');
    $pass = $_POST['password'] ?? '';

    if (strlen($name) < 2) $errors[] = 'Please enter your full name.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Enter a valid email.';
    if (strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass))
        $errors[] = 'Password needs 8+ characters with a letter and a number.';
    if ($pass !== ($_POST['confirm'] ?? '')) $errors[] = 'Passwords do not match.';

    // email must be unique
    if (!$errors) {
        $check = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $check->execute([$email]);
        if ($check->fetch()) $errors[] = 'That email is already registered.';
    }

    if (!$errors) {
        // never store the plain password, only the hash
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, skills) VALUES (?, ?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($pass, PASSWORD_DEFAULT), $skills]);
        flash('Account created. You can log in now.');
        go('login.php');
    }
}
include 'includes/header.php';
?>
<div class="container">
  <div class="auth-box card shadow-sm"><div class="card-body p-4">
    <h1 class="h4 fw-bold mb-1">Create your account</h1>
    <p class="text-muted mb-3">One account works for posting and applying.</p>
    <?php foreach ($errors as $err): ?><div class="alert alert-danger py-2"><?= e($err) ?></div><?php endforeach; ?>

    <form id="registerForm" method="post" novalidate>
      <div class="mb-3"><label for="name" class="form-label">Full name</label>
        <input type="text" class="form-control" id="name" name="name" value="<?= e($name) ?>" required>
        <div class="invalid-feedback">Please enter your full name.</div></div>
      <div class="mb-3"><label for="email" class="form-label">University email</label>
        <input type="email" class="form-control" id="email" name="email" value="<?= e($email) ?>" required>
        <div class="invalid-feedback">Enter a valid campus email.</div></div>
      <div class="mb-3"><label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required>
        <div class="form-text">At least 8 characters, with a letter and a number.</div>
        <div class="invalid-feedback">Password is too weak.</div></div>
      <div class="mb-3"><label for="confirm" class="form-label">Confirm password</label>
        <input type="password" class="form-control" id="confirm" name="confirm" required>
        <div class="invalid-feedback">Passwords do not match.</div></div>
      <div class="mb-3"><label for="skills" class="form-label">Skills I can offer <span class="text-muted">(optional)</span></label>
        <input type="text" class="form-control" id="skills" name="skills" value="<?= e($skills) ?>" placeholder="e.g. Excel, graphic design">
        <div class="form-text">Separate with commas. Used for skill-barter matching.</div></div>
      <button type="submit" class="btn btn-primary w-100">Register</button>
    </form>
    <p class="text-center small mt-3 mb-0">Already registered? <a href="login.php">Log in</a></p>
  </div></div>
</div>
<?php include 'includes/footer.php'; ?>
