<?php
require_once __DIR__ . '/config/db.php';

$errors = [];
$step = 1;
$identifier = '';
$user_code = '';
$security_question = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'find_account') {
    $identifier = trim(sanitize($_POST['identifier'] ?? ''));
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid session token.';
    } elseif (empty($identifier)) {
        $errors[] = 'Please enter your User ID or registered Email.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT user_code, email, security_question FROM users WHERE user_code = ? OR email = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user) {
            $step = 2;
            $user_code = $user['user_code'];
            $email = $user['email'];
            $security_question = $user['security_question'];
        } else {
            $errors[] = 'No account found matching that User ID or Email.';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reset_password') {
    $user_code = trim(sanitize($_POST['user_code'] ?? ''));
    $security_answer = trim(sanitize($_POST['security_answer'] ?? ''));
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid session token.';
        $step = 2;
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare("SELECT id, security_question, security_answer FROM users WHERE user_code = ? LIMIT 1");
        $stmt->execute([$user_code]);
        $user = $stmt->fetch();

        if (!$user) {
            $errors[] = 'Account not found.';
            $step = 1;
        } else {
            if (strcasecmp(trim($user['security_answer']), trim($security_answer)) !== 0) {
                $errors[] = 'Incorrect answer to security question.';
                $step = 2;
                $security_question = $user['security_question'];
            } elseif (strlen($new_password) < 8) {
                $errors[] = 'New password must be at least 8 characters long.';
                $step = 2;
                $security_question = $user['security_question'];
            } elseif ($new_password !== $confirm_password) {
                $errors[] = 'Passwords do not match.';
                $step = 2;
                $security_question = $user['security_question'];
            } else {
                $newHash = password_hash($new_password, PASSWORD_BCRYPT);
                $upStmt = $pdo->prepare("UPDATE users SET password = ? WHERE user_code = ?");
                $upStmt->execute([$newHash, $user_code]);

                set_flash('success', 'Password reset successfully! Please log in with your new password.');
                header('Location: login.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Forgot Password';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-auth">
  <div class="card animated-fade">
    <div style="text-align: center; margin-bottom: 1.5rem;">
      <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🔑</div>
      <h2 style="font-size: 1.6rem;">Recover Password</h2>
      <p style="color: var(--text-muted); font-size: 0.9rem;">
        Secure identity challenge & password update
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

    <?php if ($step === 1): ?>
      <form action="forgot-password.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        <input type="hidden" name="action" value="find_account">

        <div class="form-group">
          <label for="identifier" class="form-label">User ID or Registered Email <span class="req">*</span></label>
          <input type="text" id="identifier" name="identifier" class="form-control" placeholder="e.g. USER101 or alex@complaints.org" value="<?= htmlspecialchars($identifier) ?>" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.25rem; padding: 0.75rem;">
          Verify Account →
        </button>
      </form>
    <?php else: ?>
      <form action="forgot-password.php" method="POST">
        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
        <input type="hidden" name="action" value="reset_password">
        <input type="hidden" name="user_code" value="<?= htmlspecialchars($user_code) ?>">

        <div style="background: var(--bg-muted); padding: 0.75rem 1rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem;">
          <small style="color: var(--text-muted); display: block;">Resetting password for:</small>
          <strong><?= htmlspecialchars($user_code) ?></strong>
        </div>

        <div class="form-group">
          <label class="form-label">Security Question:</label>
          <div style="font-weight: 600; color: var(--primary); padding: 0.35rem 0;">
            <?= htmlspecialchars($security_question) ?>
          </div>
        </div>

        <div class="form-group">
          <label for="security_answer" class="form-label">Security Answer <span class="req">*</span></label>
          <input type="text" id="security_answer" name="security_answer" class="form-control" placeholder="Enter your answer" required>
        </div>

        <div class="form-group">
          <label for="password" class="form-label">New Password <span class="req">*</span></label>
          <input type="password" id="password" name="new_password" class="form-control" placeholder="Min 8 characters" required>
          <div class="pw-strength-bar"><div class="pw-strength-fill" id="pwStrengthFill"></div></div>
          <div class="pw-strength-text" id="pwStrengthText"></div>
        </div>

        <div class="form-group">
          <label for="confirm_password" class="form-label">Confirm New Password <span class="req">*</span></label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
          <small id="pwMatchMsg" style="font-size: 0.8rem; font-weight: 600;"></small>
        </div>

        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.25rem; padding: 0.75rem;">
          Save New Password
        </button>

        <a href="forgot-password.php" class="btn btn-outline btn-block" style="margin-top: 0.75rem;">
          ← Back to Account Search
        </a>
      </form>
    <?php endif; ?>

    <div style="text-align: center; margin-top: 1.5rem; padding-top: 1rem; border-top: 1px solid var(--border-color); font-size: 0.9rem;">
      Remember your password? <a href="login.php" style="font-weight: 600;">Back to Login</a>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
