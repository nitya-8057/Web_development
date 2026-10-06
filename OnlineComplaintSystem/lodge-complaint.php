<?php
require_once __DIR__ . '/config/db.php';
require_login();

$pdo = getDBConnection();
$userId = (int)$_SESSION['user_id'];
$errors = [];

// Fetch active categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY category_name ASC")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf_token($csrf_token)) {
        $errors[] = 'Invalid session token. Please try submitting again.';
    } else {
        $category_id = (int)($_POST['category_id'] ?? 0);
        $priority = sanitize($_POST['priority'] ?? 'Medium');
        $subject = sanitize($_POST['subject'] ?? '');
        $description = sanitize($_POST['description'] ?? '');

        if ($category_id <= 0) $errors[] = 'Please select a grievance category.';
        if (empty($subject) || strlen($subject) < 5) $errors[] = 'Subject must be at least 5 characters.';
        if (empty($description) || strlen($description) < 15) $errors[] = 'Please write a comprehensive description (minimum 15 characters).';

        // Check file attachment if provided
        $hasFile = isset($_FILES['complaint_file']) && $_FILES['complaint_file']['error'] === UPLOAD_ERR_OK;
        $uploadedFileMeta = null;

        if ($hasFile) {
            $file = $_FILES['complaint_file'];
            $origName = basename($file['name']);
            $fileSize = $file['size'];
            $tmpPath = $file['tmp_name'];
            $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

            $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
            if (!in_array($ext, $allowedExts)) {
                $errors[] = 'Attachment format not allowed. Only PDF, JPG, PNG, DOC files are supported.';
            }

            if ($fileSize > MAX_FILE_SIZE) {
                $errors[] = 'Attachment exceeds the 5 MB file size limit.';
            }

            if (empty($errors)) {
                if (!is_dir(UPLOAD_DIR)) {
                    mkdir(UPLOAD_DIR, 0755, true);
                }
                $safeName = 'proof_' . date('Ymd') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
                $destPath = UPLOAD_DIR . $safeName;
                $relPath = 'uploads/' . $safeName;

                if (move_uploaded_file($tmpPath, $destPath)) {
                    $uploadedFileMeta = [
                        'file_name' => $origName,
                        'stored_file_name' => $safeName,
                        'file_path' => $relPath,
                        'file_size' => $fileSize,
                        'file_type' => mime_content_type($destPath) ?: 'application/octet-stream'
                    ];
                } else {
                    $errors[] = 'Could not save the uploaded evidence file.';
                }
            }
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                $ticketNo = generate_ticket_number($pdo);

                // Insert into complaints table (CRUD: CREATE)
                $insComp = $pdo->prepare("
                    INSERT INTO complaints (ticket_no, user_id, category_id, subject, description, priority, status)
                    VALUES (?, ?, ?, ?, ?, ?, 'Pending')
                ");
                $insComp->execute([$ticketNo, $userId, $category_id, $subject, $description, $priority]);
                $complaintId = (int)$pdo->lastInsertId();

                // Insert attachment if uploaded (CRUD: CREATE)
                if ($uploadedFileMeta) {
                    $insDoc = $pdo->prepare("
                        INSERT INTO complaint_documents (complaint_id, file_name, stored_file_name, file_path, file_size, file_type)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");
                    $insDoc->execute([
                        $complaintId,
                        $uploadedFileMeta['file_name'],
                        $uploadedFileMeta['stored_file_name'],
                        $uploadedFileMeta['file_path'],
                        $uploadedFileMeta['file_size'],
                        $uploadedFileMeta['file_type']
                    ]);
                }

                // Insert audit log
                $insLog = $pdo->prepare("
                    INSERT INTO complaint_logs (complaint_id, action_by, action_type, notes)
                    VALUES (?, ?, 'Created', 'Complaint ticket lodged by user.')
                ");
                $insLog->execute([$complaintId, $_SESSION['full_name']]);

                $pdo->commit();

                set_flash('success', "Complaint ticket {$ticketNo} submitted successfully! Our grievance desk will investigate.");
                header('Location: complaint-details.php?id=' . $complaintId);
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Failed to submit complaint: ' . $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Lodge a Complaint';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">Lodge a New Complaint</h1>
    <p class="page-subtitle">Submit your grievance for swift administrative review and resolution</p>
  </div>
  <div>
    <a href="dashboard.php" class="btn btn-outline btn-sm">← Back to Dashboard</a>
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
  <!-- Form Column -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">📝 Grievance Form</h3>
      <span class="badge badge-pending">New Ticket</span>
    </div>

    <form action="lodge-complaint.php" method="POST" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

      <div class="form-group">
        <label for="category_id" class="form-label">
          Department / Complaint Category <span class="req">*</span>
        </label>
        <select id="category_id" name="category_id" class="form-control" required>
          <option value="">-- Choose Relevant Department --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['category_id'] ?>">
              <?= htmlspecialchars($cat['category_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <small class="form-help">Select the department responsible for handling this issue</small>
      </div>

      <div class="form-group">
        <label for="priority" class="form-label">Priority Level <span class="req">*</span></label>
        <select id="priority" name="priority" class="form-control" required>
          <option value="Low">Low - Minor inconvenience</option>
          <option value="Medium" selected>Medium - Normal concern</option>
          <option value="High">High - Significant work or study obstruction</option>
          <option value="Urgent">Urgent - Safety, critical service disruption, or emergency</option>
        </select>
      </div>

      <div class="form-group">
        <label for="subject" class="form-label">Complaint Subject <span class="req">*</span></label>
        <input type="text" id="subject" name="subject" class="form-control" placeholder="Brief, clear summary of the problem" required>
      </div>

      <div class="form-group">
        <label for="description" class="form-label">Detailed Description of Grievance <span class="req">*</span></label>
        <textarea id="description" name="description" class="form-control" rows="5" placeholder="Specify date, location, equipment or personnel involved, and exact details..." required></textarea>
      </div>

      <!-- File Dropzone for Evidence -->
      <div class="form-group">
        <label class="form-label">Attach Supporting Evidence / Proof (Optional)</label>
        <div class="file-dropzone" id="fileDropzone">
          <div style="font-size: 2rem; color: var(--primary); margin-bottom: 0.35rem;">📎</div>
          <div style="font-weight: 600;">Drag and drop file here or click to browse</div>
          <div style="font-size: 0.8rem; color: var(--text-muted); margin-top: 4px;">
            Supports screenshot images (JPG, PNG) or documents (PDF, DOC) &bull; Max 5 MB
          </div>
          <input type="file" id="complaint_file" name="complaint_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
        </div>
        <div id="fileSelectedInfo"></div>
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem; padding: 0.85rem;">
        🚀 Submit Complaint Ticket
      </button>
    </form>
  </div>

  <!-- Guidelines Sidebar -->
  <div>
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">💡 Guidelines for Quick Resolution</h3>
      </div>
      <ul style="padding-left: 1.25rem; font-size: 0.9rem; color: var(--text-muted); display: flex; flex-direction: column; gap: 0.75rem;">
        <li>
          <strong>Be Specific with Location:</strong> Include room numbers, block names, lab IDs, or terminal numbers.
        </li>
        <li>
          <strong>Attach Proof When Available:</strong> Photos of damage, bills, payment references, or error screenshots speed up investigation.
        </li>
        <li>
          <strong>Appropriate Priority:</strong> Mark as <em>Urgent</em> only for critical safety risks or acute service failures.
        </li>
        <li>
          <strong>Status Notifications:</strong> Track your ticket updates on the <em>My Complaints</em> page anytime.
        </li>
      </ul>
    </div>

    <div class="card" style="background: var(--bg-muted);">
      <h4 style="font-size: 1rem; margin-bottom: 0.5rem;">⏱️ Expected Resolution SLAs</h4>
      <div style="font-size: 0.85rem; color: var(--text-muted);">
        • <strong>Urgent:</strong> Acknowledged within 4 hours<br>
        • <strong>High:</strong> Acknowledged within 12 hours<br>
        • <strong>Medium / Low:</strong> Resolved within 2-3 business days
      </div>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
