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
  <div class="container-fluid page-wide">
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
            <?php $openDisputes = (int)$pdo->query("SELECT COUNT(*) FROM disputes WHERE status = 'Open'")->fetchColumn(); ?>
            <li class="nav-item"><a class="nav-link" href="admin-disputes.php">Disputes<?php if ($openDisputes): ?> <span class="badge text-bg-danger"><?= $openDisputes ?></span><?php endif; ?></a></li>
          <?php endif; ?>
        </ul>
        <?php $unread = unread_count(); ?>
        <!-- bell icon on the right, with the unread count -->
        <a class="nav-link text-white-50 position-relative me-3 nav-bell" href="notifications.php" title="Notifications" aria-label="Notifications">
          <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true">
            <path d="M8 16a2 2 0 0 0 2-2H6a2 2 0 0 0 2 2zm.995-14.901a1 1 0 1 0-1.99 0A5.002 5.002 0 0 0 3 6c0 1.098-.5 6-2 7h14c-1.5-1-2-5.902-2-7 0-2.42-1.72-4.44-4.005-4.901z"/>
          </svg>
          <?php if ($unread): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill text-bg-warning"><?= $unread ?></span><?php endif; ?>
        </a>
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
  <div class="container-fluid page-wide mt-3">
    <div class="alert alert-<?= $_SESSION['flash'][1] ?> mb-0"><?= e($_SESSION['flash'][0]) ?></div>
  </div>
<?php unset($_SESSION['flash']); endif; ?>