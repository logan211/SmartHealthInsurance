<?php
// ============================================================
// includes/header.php – Shared HTML head + top navbar
// ============================================================
$pageTitle    = $pageTitle ?? APP_NAME;
$unreadNotifs = 0;
if (isLoggedIn()) {
    $ns = db()->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
    $ns->execute([currentUserId()]);
    $unreadNotifs = (int)$ns->fetchColumn();
}
$notifUrl = APP_URL . '/' . currentRole() . '/notifications.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle) ?> – <?= APP_NAME ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark shi-navbar fixed-top">
  <div class="container-fluid">
    <a class="navbar-brand fw-bold" href="<?= APP_URL ?>">
      <i class="bi bi-heart-pulse-fill me-2"></i><?= APP_NAME ?>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#topNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="topNav">
      <ul class="navbar-nav ms-auto align-items-center gap-2">
        <?php if (isLoggedIn()): ?>
        <li class="nav-item">
          <a class="nav-link position-relative" href="<?= $notifUrl ?>">
            <i class="bi bi-bell-fill fs-5"></i>
            <?php if ($unreadNotifs > 0): ?>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
              <?= $unreadNotifs ?>
            </span>
            <?php endif; ?>
          </a>
        </li>
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" data-bs-toggle="dropdown">
            <div class="avatar-sm"><?= strtoupper(substr(currentUser()['full_name'] ?? 'U', 0, 1)) ?></div>
            <span class="d-none d-md-inline"><?= sanitize(currentUser()['full_name'] ?? '') ?></span>
          </a>
          <ul class="dropdown-menu dropdown-menu-end shadow">
            <li><span class="dropdown-item-text text-muted small"><?= ucfirst(currentRole()) ?> Account</span></li>
            <li><hr class="dropdown-divider my-1"></li>
            <li><a class="dropdown-item" href="<?= APP_URL . '/' . currentRole() ?>/profile.php"><i class="bi bi-person me-2"></i>My Profile</a></li>
            <li><a class="dropdown-item text-danger" href="<?= APP_URL ?>/logout.php"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
          </ul>
        </li>
        <?php else: ?>
        <li class="nav-item"><a class="btn btn-outline-light btn-sm" href="<?= APP_URL ?>/login.php">Login</a></li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>

<div class="shi-wrapper">
