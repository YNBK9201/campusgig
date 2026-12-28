<?php /* header.php - top of every page: head tag, navbar and flash message */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'CampusGig') ?> - CampusGig</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="css/style.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark navbar-cg">
  <div class="container">
    <a class="navbar-brand fw-bold" href="browse.php">Campus<span>Gig</span></a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <?php if (isset($_SESSION['user_id'])): ?>
        <ul class="navbar-nav me-auto">
          <li class="nav-item"><a class="nav-link" href="browse.php">Browse tasks</a></li>
          <li class="nav-item"><a class="nav-link" href="post-task.php">Post a task</a></li>
          <li class="nav-item"><a class="nav-link" href="my-tasks.php">My tasks</a></li>
          <li class="nav-item"><a class="nav-link" href="verify.php">Verify completion</a></li>
          <li class="nav-item"><a class="nav-link" href="reports.php">Reports</a></li>
          <?php if (is_admin()): ?>
            <li class="nav-item"><a class="nav-link" href="admin-categories.php">Categories</a></li>
          <?php endif; ?>
          <?php $unread = unread_count(); ?>
          <li class="nav-item"><a class="nav-link" href="notifications.php">Notifications<?php if ($unread): ?> <span class="badge text-bg-warning"><?= $unread ?></span><?php endif; ?></a></li>
        </ul>
        <span class="navbar-text me-3 small">Hi, <?= e($_SESSION['user_name']) ?></span>
        <a class="btn btn-outline-light btn-sm" href="logout.php">Log out</a>
      <?php else: ?>
        <ul class="navbar-nav ms-auto">
          <li class="nav-item"><a class="nav-link" href="login.php">Log in</a></li>
          <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</nav>
<?php if (!empty($_SESSION['flash'])): ?>
  <div class="container mt-3">
    <div class="alert alert-<?= $_SESSION['flash'][1] ?> mb-0"><?= e($_SESSION['flash'][0]) ?></div>
  </div>
<?php unset($_SESSION['flash']); endif; ?>