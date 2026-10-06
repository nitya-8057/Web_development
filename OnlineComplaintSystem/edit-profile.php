<?php
require_once __DIR__ . '/config/db.php';
require_login();

$pdo = getDBConnection();
$userId = (int)$_SESSION['user_id'];
$errors = [];

// Fetch current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $formType = $_POST['form_type'] ?? 'profile';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid session token.';
    } elseif ($formType === 'profile') {
        $full_name = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');
        $phone = sanitize($_POST['phone'] ?? '');

        if (empty($full_name)) $errors[] = 'Full name is required.';
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if (empty($phone)) $errors[] = 'Phone number is required.';

        if (empty($errors)) {
            // Check unique email
            $dupStmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
            $dupStmt->execute([$email, $userId]);
            if ($dupStmt->fetch()) {
                $errors[] = 'Email address is already in use by another account.';
            } else {
                $upStmt = $pdo->prepare("UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?");
                $upStmt->execute([$full_name, $email, $phone, $userId]);

                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;

                set_flash('success', 'Profile information updated successfully.');
                header('Location: edit-profile.php');
                exit;
            }
        }
    } elseif ($formType === 'password') {
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!password_verify($current_password, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        } elseif (strlen($new_password) < 8) {
            $errors[] = 'New password must be at least 8 characters long.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'New passwords do not match.';
        } else {
            $newHash = password_hash($new_password, PASSWORD_BCRYPT);
            $upPw = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
            $upPw->execute([$newHash, $userId]);

            set_flash('success', 'Password updated successfully.');
            header('Location: edit-profile.php');
            exit;
        }
    }
}

$pageTitle = 'Edit Profile';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">User Profile Settings</h1>
    <p class="page-subtitle">Update contact details and manage account credentials</p>
  </div>
  <div>
    <a href="dashboard.php" class="btn btn-secondary btn-sm">← Back to Dashboard</a>
  </div>
</div>

<?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <span class="alert-icon">⚠️</span>
    <div class="alert-text">
      <ul style="margin-left: 1.25rem; margin-bottom: 0;">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
<?php endif; ?>

<div class="form-grid" style="align-items: start;">
  <!-- Profile Update Form -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">👤 Personal & Contact Info (CRUD Update)</h3>
      <span class="badge badge-submitted">User ID: <?= htmlspecialchars($user['user_code']) ?></span>
    </div>

    <form action="edit-profile.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
      <input type="hidden" name="form_type" value="profile">

      <div class="form-group">
        <label for="user_code" class="form-label">User / Member ID</label>
        <input type="text" id="user_code" class="form-control" value="<?= htmlspecialchars($user['user_code']) ?>" readonly disabled>
      </div>

      <div class="form-group">
        <label for="full_name" class="form-label">Full Name <span class="req">*</span></label>
        <input type="text" id="full_name" name="full_name" class="form-control" value="<?= htmlspecialchars($user['full_name']) ?>" required>
      </div>

      <div class="form-group">
        <label for="email" class="form-label">Email Address <span class="req">*</span></label>
        <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
      </div>

      <div class="form-group">
        <label for="phone" class="form-label">Phone Number <span class="req">*</span></label>
        <input type="tel" id="phone" name="phone" class="form-control" value="<?= htmlspecialchars($user['phone']) ?>" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.25rem; padding: 0.75rem;">
        💾 Save Profile Changes
      </button>
    </form>
  </div>

  <!-- Password Update Form -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">🔑 Change Password</h3>
    </div>

    <form action="edit-profile.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
      <input type="hidden" name="form_type" value="password">

      <div class="form-group">
        <label for="current_password" class="form-label">Current Password <span class="req">*</span></label>
        <input type="password" id="current_password" name="current_password" class="form-control" required>
      </div>

      <div class="form-group">
        <label for="password" class="form-label">New Password <span class="req">*</span></label>
        <input type="password" id="password" name="new_password" class="form-control" placeholder="Min 8 characters" required>
        <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
        <div class="pw-strength-text" id="pwStrengthText"></div>
      </div>

      <div class="form-group">
        <label for="confirm_password" class="form-label">Confirm New Password <span class="req">*</span></label>
        <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
        <small id="pwMatchMsg" style="font-size: 0.8rem; font-weight: 600;"></small>
      </div>

      <button type="submit" class="btn btn-secondary btn-block" style="margin-top: 1.25rem; padding: 0.75rem;">
        Update Password
      </button>
    </form>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
