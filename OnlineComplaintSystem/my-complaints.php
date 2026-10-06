<?php
require_once __DIR__ . '/config/db.php';
require_login();

$pdo = getDBConnection();
$userId = (int)$_SESSION['user_id'];

// Handle Complaint Withdrawal (CRUD: DELETE)
if (isset($_GET['action']) && $_GET['action'] === 'withdraw' && isset($_GET['id'])) {
    $cid = (int)$_GET['id'];

    // Verify ownership and Pending status
    $chkStmt = $pdo->prepare("SELECT ticket_no, status FROM complaints WHERE complaint_id = ? AND user_id = ?");
    $chkStmt->execute([$cid, $userId]);
    $complaint = $chkStmt->fetch();

    if ($complaint) {
        if ($complaint['status'] === 'Pending') {
            // Also delete associated attachment files
            $docStmt = $pdo->prepare("SELECT file_path FROM complaint_documents WHERE complaint_id = ?");
            $docStmt->execute([$cid]);
            $files = $docStmt->fetchAll();
            foreach ($files as $f) {
                $p = __DIR__ . '/' . $f['file_path'];
                if (file_exists($p)) @unlink($p);
            }

            // Delete complaint (cascade removes documents and logs)
            $delStmt = $pdo->prepare("DELETE FROM complaints WHERE complaint_id = ? AND user_id = ?");
            $delStmt->execute([$cid, $userId]);

            set_flash('success', "Complaint ticket {$complaint['ticket_no']} has been withdrawn successfully.");
        } else {
            set_flash('error', "Cannot withdraw complaint {$complaint['ticket_no']} because it is already {$complaint['status']}.");
        }
    } else {
        set_flash('error', 'Complaint not found.');
    }
    header('Location: my-complaints.php');
    exit;
}

// Filters & Search
$statusFilter = sanitize($_GET['status'] ?? 'all');
$search = trim(sanitize($_GET['search'] ?? ''));

$sql = "
    SELECT c.*, cat.category_name, 
           (SELECT COUNT(*) FROM complaint_documents d WHERE d.complaint_id = c.complaint_id) as doc_count
    FROM complaints c
    JOIN categories cat ON c.category_id = cat.category_id
    WHERE c.user_id = ?
";
$params = [$userId];

if ($statusFilter !== 'all') {
    $sql .= " AND c.status = ?";
    $params[] = $statusFilter;
}

if (!empty($search)) {
    $sql .= " AND (c.ticket_no LIKE ? OR c.subject LIKE ? OR c.description LIKE ?)";
    $term = "%{$search}%";
    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

$sql .= " ORDER BY c.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$pageTitle = 'My Complaints Track';
require_once __DIR__ . '/includes/header.php';
?>

<div class="page-header">
  <div>
    <h1 class="page-title">My Complaints Track</h1>
    <p class="page-subtitle">Track the status, investigation progress, and administrative feedback for your grievances</p>
  </div>
  <div>
    <a href="lodge-complaint.php" class="btn btn-primary btn-sm">+ Lodge New Complaint</a>
  </div>
</div>

<!-- Filter Bar -->
<div class="card" style="padding: 1.1rem; margin-bottom: 1.5rem;">
  <form action="my-complaints.php" method="GET" style="display: flex; gap: 1rem; align-items: center; justify-content: space-between; flex-wrap: wrap;">
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
      <span style="font-size: 0.85rem; font-weight: 600; color: var(--text-muted);">Status:</span>
      <a href="my-complaints.php?status=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm <?= ($statusFilter === 'all') ? 'active' : '' ?>">All</a>
      <a href="my-complaints.php?status=Pending<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm <?= ($statusFilter === 'Pending') ? 'active' : '' ?>">Pending</a>
      <a href="my-complaints.php?status=In Progress<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm <?= ($statusFilter === 'In Progress') ? 'active' : '' ?>">In Progress</a>
      <a href="my-complaints.php?status=Resolved<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm <?= ($statusFilter === 'Resolved') ? 'active' : '' ?>">Resolved</a>
      <a href="my-complaints.php?status=Closed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline btn-sm <?= ($statusFilter === 'Closed') ? 'active' : '' ?>">Closed</a>
    </div>

    <div style="display: flex; gap: 0.5rem;">
      <input type="hidden" name="status" value="<?= htmlspecialchars($statusFilter) ?>">
      <input type="text" name="search" class="form-control" style="width: 220px;" placeholder="Search ticket or keyword..." value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-secondary btn-sm">Search</button>
      <?php if (!empty($search) || $statusFilter !== 'all'): ?>
        <a href="my-complaints.php" class="btn btn-outline btn-sm" title="Clear Filters">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- Complaints List -->
<div class="card">
  <div class="card-header">
    <h3 class="card-title">📜 Complaints History</h3>
    <span class="badge badge-submitted"><?= count($complaints) ?> Tickets Found</span>
  </div>

  <?php if (empty($complaints)): ?>
    <div style="text-align: center; padding: 3rem 1rem; color: var(--text-muted);">
      <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📂</div>
      <p>No complaint tickets match your query.</p>
      <a href="lodge-complaint.php" class="btn btn-primary btn-sm">+ Lodge a Complaint</a>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>Ticket No</th>
            <th>Category & Subject</th>
            <th>Priority</th>
            <th>Status</th>
            <th>Docs</th>
            <th>Date Lodged</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($complaints as $c): ?>
            <tr>
              <td>
                <a href="complaint-details.php?id=<?= $c['complaint_id'] ?>" style="font-weight: 700;">
                  <?= htmlspecialchars($c['ticket_no']) ?>
                </a>
              </td>
              <td>
                <strong><?= htmlspecialchars($c['subject']) ?></strong>
                <div style="font-size: 0.8rem; color: var(--text-muted);">
                  <?= htmlspecialchars($c['category_name']) ?>
                </div>
                <?php if (!empty($c['admin_remark'])): ?>
                  <div style="font-size: 0.75rem; color: #065f46; background: #ecfdf5; padding: 3px 8px; border-radius: 4px; margin-top: 4px; display: inline-block;">
                    💬 Response: <?= htmlspecialchars(substr($c['admin_remark'], 0, 40)) ?>...
                  </div>
                <?php endif; ?>
              </td>
              <td>
                <span class="badge badge-priority-<?= strtolower($c['priority']) ?>">
                  <?= htmlspecialchars($c['priority']) ?>
                </span>
              </td>
              <td>
                <?php
                  $sCls = 'badge-pending';
                  if ($c['status'] === 'In Progress') $sCls = 'badge-in-progress';
                  if ($c['status'] === 'Resolved') $sCls = 'badge-resolved';
                  if ($c['status'] === 'Closed') $sCls = 'badge-closed';
                ?>
                <span class="badge <?= $sCls ?>"><?= htmlspecialchars($c['status']) ?></span>
              </td>
              <td>
                <?= $c['doc_count'] > 0 ? '📎 ' . $c['doc_count'] : '-' ?>
              </td>
              <td style="font-size: 0.85rem; color: var(--text-muted);">
                <?= date('d M Y', strtotime($c['created_at'])) ?>
              </td>
              <td>
                <div style="display: flex; gap: 0.35rem;">
                  <a href="complaint-details.php?id=<?= $c['complaint_id'] ?>" class="btn btn-secondary btn-sm" title="View Ticket Details">
                    👁️ Details
                  </a>

                  <?php if ($c['status'] === 'Pending'): ?>
                    <a href="my-complaints.php?action=withdraw&id=<?= $c['complaint_id'] ?>" 
                       class="btn btn-danger btn-sm" 
                       onclick="return confirmAction('Are you sure you want to withdraw/delete this pending complaint ticket?')" 
                       title="Withdraw Ticket">
                      🗑️
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
