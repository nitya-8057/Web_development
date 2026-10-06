<?php
require_once __DIR__ . '/../config/db.php';
$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitle = $pageTitle ?? 'Online Complaint Management System';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> | <?= APP_NAME ?></title>
  <link rel="stylesheet" href="assets/css/style.css">
  <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><text y=%22.9em%22 font-size=%2290%22>🛡️</text></svg>">
</head>
<body>

<header class="navbar">
  <div class="container navbar-inner">
    <a href="index.php" class="brand">
      <span class="brand-icon">🛡️</span>
      <span>ResolveNow</span>
    </a>

    <button class="nav-toggle-btn" id="navToggleBtn" aria-label="Toggle navigation">☰</button>

    <ul class="nav-links" id="navLinks">
      <li><a href="index.php" class="nav-link <?= ($currentPage === 'index.php') ? 'active' : '' ?>">Home</a></li>

      <?php if (is_logged_in()): ?>
        <?php if (!is_admin()): ?>
          <li><a href="dashboard.php" class="nav-link <?= ($currentPage === 'dashboard.php') ? 'active' : '' ?>">Dashboard</a></li>
          <li><a href="lodge-complaint.php" class="nav-link <?= ($currentPage === 'lodge-complaint.php') ? 'active' : '' ?>">Lodge Complaint</a></li>
          <li><a href="my-complaints.php" class="nav-link <?= ($currentPage === 'my-complaints.php' || $currentPage === 'complaint-details.php') ? 'active' : '' ?>">My Complaints</a></li>
          <li><a href="edit-profile.php" class="nav-link <?= ($currentPage === 'edit-profile.php') ? 'active' : '' ?>">Profile</a></li>
        <?php else: ?>
          <li><a href="admin.php" class="nav-link <?= ($currentPage === 'admin.php') ? 'active' : '' ?>">Admin Grievance Panel</a></li>
        <?php endif; ?>

        <li class="nav-auth-user">
          <span class="user-badge">
            👤 <?= htmlspecialchars($_SESSION['full_name'] ?? $_SESSION['user_code'] ?? 'User') ?>
            <?php if (is_admin()): ?><small style="color:var(--primary); font-weight:700;">(Admin)</small><?php endif; ?>
          </span>
          <a href="logout.php" class="btn btn-outline btn-sm">Logout</a>
        </li>

      <?php else: ?>
        <li><a href="login.php" class="nav-link <?= ($currentPage === 'login.php') ? 'active' : '' ?>">Login</a></li>
        <li><a href="signup.php" class="btn btn-primary btn-sm">Sign Up</a></li>
      <?php endif; ?>
    </ul>
  </div>
</header>

<main style="flex: 1; padding: 1.5rem 0;">
  <div class="container">
    <?php display_flash(); ?>
