<?php
require_once __DIR__ . '/config/db.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$user_code = '';
$full_name = '';
$email = '';
$phone = '';
$security_question = 'What is your favorite book?';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_code = strtoupper(sanitize($_POST['user_code'] ?? ''));
    $full_name = sanitize($_POST['full_name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $phone = sanitize($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $security_question = sanitize($_POST['security_question'] ?? '');
    $security_answer = sanitize($_POST['security_answer'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid or expired session. Please submit again.';
    }

    if (empty($user_code)) {
        $errors[] = 'User / Member ID is required.';
    } elseif (!preg_match('/^[A-Z0-9_-]{3,20}$/', $user_code)) {
        $errors[] = 'User ID must be 3-20 alphanumeric characters (e.g. USR2026, EMP102).';
    }

    if (empty($full_name)) $errors[] = 'Full Name is required.';
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email address is required.';
    if (empty($phone)) $errors[] = 'Phone number is required.';
    if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters long.';
    if ($password !== $confirm_password) $errors[] = 'Password and Confirm Password do not match.';
    if (empty($security_answer)) $errors[] = 'Security Answer is required for password recovery.';

    if (empty($errors)) {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id FROM users WHERE user_code = ? OR email = ?");
        $stmt->execute([$user_code, $email]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with this User ID or Email already exists.';
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $insStmt = $pdo->prepare("
                INSERT INTO users (user_code, full_name, email, phone, password, security_question, security_answer, role, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'user', 'active')
            ");

            if ($insStmt->execute([$user_code, $full_name, $email, $phone, $hash, $security_question, $security_answer])) {
                set_flash('success', 'Registration successful! Please log in to file and manage complaints.');
                header('Location: login.php');
                exit;
            } else {
                $errors[] = 'Server error during registration. Please try again.';
            }
        }
    }
}

$pageTitle = 'Register Account';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-auth">
  <div class="card animated-fade">
    <div style="text-align: center; margin-bottom: 1.5rem;">
      <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🛡️</div>
      <h2 style="font-size: 1.6rem;">Create Complainant Account</h2>
      <p style="color: var(--text-muted); font-size: 0.9rem;">
        Sign up to lodge grievances and track resolution progress
      </p>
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

    <form action="signup.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

      <div class="form-group">
        <label for="user_code" class="form-label">User / Member ID <span class="req">*</span></label>
        <input type="text" id="user_code" name="user_code" class="form-control" placeholder="e.g. USR2026, STU101, EMP502" value="<?= htmlspecialchars($user_code) ?>" required>
      </div>

      <div class="form-group">
        <label for="full_name" class="form-label">Full Legal Name <span class="req">*</span></label>
        <input type="text" id="full_name" name="full_name" class="form-control" placeholder="John Doe" value="<?= htmlspecialchars($full_name) ?>" required>
      </div>

      <div class="form-group">
        <label for="email" class="form-label">Email Address <span class="req">*</span></label>
        <input type="email" id="email" name="email" class="form-control" placeholder="john@domain.com" value="<?= htmlspecialchars($email) ?>" required>
      </div>

      <div class="form-group">
        <label for="phone" class="form-label">Contact Phone No <span class="req">*</span></label>
        <input type="tel" id="phone" name="phone" class="form-control" placeholder="10-digit mobile number" value="<?= htmlspecialchars($phone) ?>" required>
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Password <span class="req">*</span></label>
        <div style="display: flex; gap: 0.5rem;">
          <input type="password" id="password" name="password" class="form-control" placeholder="Min 8 characters" required>
          <button type="button" class="btn btn-secondary toggle-password-btn" data-target="password">👁️</button>
        </div>
        <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
        <div class="pw-strength-text" id="pwStrengthText"></div>
      </div>

      <div class="form-group">
        <label for="confirm_password" class="form-label">Confirm Password <span class="req">*</span></label>
        <div style="display: flex; gap: 0.5rem;">
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
          <button type="button" class="btn btn-secondary toggle-password-btn" data-target="confirm_password">👁️</button>
        </div>
        <small id="pwMatchMsg" style="font-size: 0.8rem; font-weight: 600;"></small>
      </div>

      <div class="form-group">
        <label for="security_question" class="form-label">Security Question <span class="req">*</span></label>
        <select id="security_question" name="security_question" class="form-control" required>
          <option value="What is your favorite book?">What is your favorite book?</option>
          <option value="What was the name of your first elementary school?">What was the name of your first elementary school?</option>
          <option value="In what city were you born?">In what city were you born?</option>
          <option value="What was the make of your first vehicle?">What was the make of your first vehicle?</option>
        </select>
        <small class="form-help">Used to safely reset your password if forgotten</small>
      </div>

      <div class="form-group">
        <label for="security_answer" class="form-label">Security Answer <span class="req">*</span></label>
        <input type="text" id="security_answer" name="security_answer" class="form-control" placeholder="Answer for account recovery" required>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.25rem; padding: 0.75rem;">
        Register Account
      </button>
    </form>

    <div style="text-align: center; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border-color); font-size: 0.9rem;">
      Already have an account? <a href="login.php" style="font-weight: 600;">Log In here</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
