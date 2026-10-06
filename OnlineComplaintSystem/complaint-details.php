<?php
require_once __DIR__ . '/config/db.php';
require_login();

$pdo = getDBConnection();
$userId = (int)$_SESSION['user_id'];
$cid = (int)($_GET['id'] ?? 0);
$errors = [];

// Fetch complaint details
$stmt = $pdo->prepare("
    SELECT c.*, cat.category_name, u.full_name as complainant_name, u.email as complainant_email, u.phone as complainant_phone
    FROM complaints c
    JOIN categories cat ON c.category_id = cat.category_id
    JOIN users u ON c.user_id = u.id
    WHERE c.complaint_id = ?
");
$stmt->execute([$cid]);
$complaint = $stmt->fetch();

// Ensure ticket exists and user owns it (or is admin)
if (!$complaint || (!is_admin() && $complaint['user_id'] != $userId)) {
    set_flash('error', 'Complaint ticket not found or access denied.');
    header('Location: my-complaints.php');
    exit;
}

// Handle User Edit of Pending Ticket (CRUD: UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_complaint') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid session token.';
    } elseif ($complaint['status'] !== 'Pending') {
        $errors[] = 'Only pending complaints can be updated.';
    } else {
        $subject = sanitize($_POST['subject'] ?? '');
        $description = sanitize($_POST['description'] ?? '');
        $priority = sanitize($_POST['priority'] ?? 'Medium');

        if (empty($subject) || strlen($subject) < 5) $errors[] = 'Subject must be at least 5 characters.';
        if (empty($description) || strlen($description) < 15) $errors[] = 'Description must be at least 15 characters.';

        if (empty($errors)) {
            $upStmt = $pdo->prepare("UPDATE complaints SET subject = ?, description = ?, priority = ? WHERE complaint_id = ?");
            $upStmt->execute([$subject, $description, $priority, $cid]);

            // Add log
            $logStmt = $pdo->prepare("INSERT INTO complaint_logs (complaint_id, action_by, action_type, notes) VALUES (?, ?, 'Updated', 'Complainant edited ticket details.')");
            $logStmt->execute([$cid, $_SESSION['full_name']]);

            set_flash('success', 'Complaint details updated successfully.');
            header("Location: complaint-details.php?id={$cid}");
            exit;
        }
    }
}

// Fetch Attachments
$docStmt = $pdo->prepare("SELECT * FROM complaint_documents WHERE complaint_id = ?");
$docStmt->execute([$cid]);
$documents = $docStmt->fetchAll();

// Fetch Audit Logs
$logStmt = $pdo->prepare("SELECT * FROM complaint_logs WHERE complaint_id = ? ORDER BY logged_at ASC");
$logStmt->execute([$cid]);
$logs = $logStmt->fetchAll();

$pageTitle = 'Ticket ' . $complaint['ticket_no'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
      <h1 class="page-title"><?= htmlspecialchars($complaint['ticket_no']) ?></h1>
      <?php
        $sCls = 'badge-pending';
        if ($complaint['status'] === 'In Progress') $sCls = 'badge-in-progress';
        if ($complaint['status'] === 'Resolved') $sCls = 'badge-resolved';
        if ($complaint['status'] === 'Closed') $sCls = 'badge-closed';
      ?>
      <span class="badge <?= $sCls ?>" style="font-size: 0.85rem; padding: 0.35rem 0.85rem;">
        <?= htmlspecialchars($complaint['status']) ?>
      </span>
      <span class="badge badge-priority-<?= strtolower($complaint['priority']) ?>">
        Priority: <?= htmlspecialchars($complaint['priority']) ?>
      </span>
    </div>
    <p class="page-subtitle">
      Filed under <strong><?= htmlspecialchars($complaint['category_name']) ?></strong> &bull; <?= date('l, d F Y, h:i A', strtotime($complaint['created_at'])) ?>
    </p>
  </div>

  <div>
    <a href="my-complaints.php" class="btn btn-outline btn-sm">← Back to My Complaints</a>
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
  <!-- Left Column: Grievance Content & Resolution -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">📖 <?= htmlspecialchars($complaint['subject']) ?></h3>
      </div>

      <div style="background: var(--bg-muted); padding: 1.25rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem; white-space: pre-line; line-height: 1.7;">
        <?= htmlspecialchars($complaint['description']) ?>
      </div>

      <!-- Attachments Section -->
      <?php if (!empty($documents)): ?>
        <h4 style="font-size: 1rem; margin-bottom: 0.75rem;">📎 Attached Evidence Proofs</h4>
        <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-bottom: 1.5rem;">
          <?php foreach ($documents as $d): ?>
            <div style="display: flex; justify-content: space-between; align-items: center; padding: 0.75rem 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-sm); background: #ffffff;">
              <div>
                <strong><?= htmlspecialchars($d['file_name']) ?></strong>
                <div style="font-size: 0.75rem; color: var(--text-muted);">
                  Size: <?= format_bytes($d['file_size']) ?> &bull; Uploaded: <?= date('d M Y, h:i A', strtotime($d['uploaded_at'])) ?>
                </div>
              </div>
              <a href="<?= htmlspecialchars($d['file_path']) ?>" target="_blank" class="btn btn-secondary btn-sm">
                🔍 Open / Download
              </a>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <!-- Official Administrative Remark -->
      <?php if (!empty($complaint['admin_remark'])): ?>
        <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-left: 4px solid var(--success); border-radius: var(--radius-sm); padding: 1.25rem;">
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
            <strong style="color: var(--success-text); font-size: 0.95rem;">
              🏛️ Official Grievance Desk Resolution
            </strong>
            <?php if (!empty($complaint['resolved_at'])): ?>
              <span style="font-size: 0.8rem; color: var(--success-text);">
                <?= date('d M Y, h:i A', strtotime($complaint['resolved_at'])) ?>
              </span>
            <?php endif; ?>
          </div>
          <p style="color: #064e3b; margin-bottom: 0; white-space: pre-line; line-height: 1.6;">
            <?= htmlspecialchars($complaint['admin_remark']) ?>
          </p>
          <?php if (!empty($complaint['resolved_by'])): ?>
            <div style="font-size: 0.8rem; color: #047857; margin-top: 0.5rem;">
              Resolved by: <strong><?= htmlspecialchars($complaint['resolved_by']) ?></strong>
            </div>
          <?php endif; ?>
        </div>
      <?php else: ?>
        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: var(--radius-sm); padding: 1rem; color: var(--warning-text); font-size: 0.9rem;">
          ⏳ This grievance is pending response from the department resolution officer.
        </div>
      <?php endif; ?>
    </div>

    <!-- Allow Complainant Edit if Pending -->
    <?php if ($complaint['status'] === 'Pending'): ?>
      <div class="card">
        <div class="card-header">
          <h3 class="card-title">✏️ Edit Ticket Information (CRUD Update)</h3>
        </div>

        <form action="complaint-details.php?id=<?= $cid ?>" method="POST">
          <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
          <input type="hidden" name="action" value="edit_complaint">

          <div class="form-group">
            <label for="subject" class="form-label">Subject</label>
            <input type="text" id="subject" name="subject" class="form-control" value="<?= htmlspecialchars($complaint['subject']) ?>" required>
          </div>

          <div class="form-group">
            <label for="priority" class="form-label">Priority</label>
            <select id="priority" name="priority" class="form-control">
              <option value="Low" <?= ($complaint['priority'] === 'Low') ? 'selected' : '' ?>>Low</option>
              <option value="Medium" <?= ($complaint['priority'] === 'Medium') ? 'selected' : '' ?>>Medium</option>
              <option value="High" <?= ($complaint['priority'] === 'High') ? 'selected' : '' ?>>High</option>
              <option value="Urgent" <?= ($complaint['priority'] === 'Urgent') ? 'selected' : '' ?>>Urgent</option>
            </select>
          </div>

          <div class="form-group">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" class="form-control" rows="4" required><?= htmlspecialchars($complaint['description']) ?></textarea>
          </div>

          <div style="display: flex; gap: 0.75rem; justify-content: flex-end;">
            <a href="my-complaints.php?action=withdraw&id=<?= $cid ?>" 
               class="btn btn-danger" 
               onclick="return confirmAction('Are you sure you want to withdraw/delete this ticket completely?')">
              🗑️ Withdraw Complaint
            </a>
            <button type="submit" class="btn btn-primary">
              💾 Save Changes
            </button>
          </div>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <!-- Right Column: Audit Timeline & Complainant Info -->
  <div>
    <!-- Ticket Meta Box -->
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">ℹ️ Ticket Details</h3>
      </div>
      <div style="font-size: 0.885rem; display: flex; flex-direction: column; gap: 0.65rem;">
        <div>
          <span style="color: var(--text-muted);">Complainant:</span>
          <strong><?= htmlspecialchars($complaint['complainant_name']) ?></strong>
        </div>
        <div>
          <span style="color: var(--text-muted);">Email:</span>
          <?= htmlspecialchars($complaint['complainant_email']) ?>
        </div>
        <div>
          <span style="color: var(--text-muted);">Phone:</span>
          <?= htmlspecialchars($complaint['complainant_phone']) ?>
        </div>
        <div>
          <span style="color: var(--text-muted);">Created:</span>
          <?= date('d M Y, h:i A', strtotime($complaint['created_at'])) ?>
        </div>
        <div>
          <span style="color: var(--text-muted);">Last Updated:</span>
          <?= date('d M Y, h:i A', strtotime($complaint['updated_at'])) ?>
        </div>
      </div>
    </div>

    <!-- Audit Timeline -->
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">⏱️ Status History & Logs</h3>
      </div>

      <div class="timeline">
        <?php foreach ($logs as $log): ?>
          <div class="timeline-item">
            <div class="timeline-dot"></div>
            <div style="font-weight: 700; font-size: 0.9rem;">
              <?= htmlspecialchars($log['action_type']) ?>
            </div>
            <div style="font-size: 0.825rem; color: var(--text-muted);">
              By <strong><?= htmlspecialchars($log['action_by']) ?></strong> &bull; <?= date('d M, h:i A', strtotime($log['logged_at'])) ?>
            </div>
            <?php if (!empty($log['notes'])): ?>
              <div style="font-size: 0.85rem; color: var(--text-main); margin-top: 2px;">
                <?= htmlspecialchars($log['notes']) ?>
              </div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
