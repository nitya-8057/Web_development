<?php
session_start();
include("db.php");

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$id = intval($_GET['id'] ?? 0);
$user_id = $_SESSION['user_id'];
$is_admin = ($_SESSION['role'] == 'admin');

// Query complaint (if user, ensure they own it; if admin, allow viewing any)
if ($is_admin) {
    $query = "SELECT * FROM complaints WHERE id = '$id'";
} else {
    $query = "SELECT * FROM complaints WHERE id = '$id' AND user_id = '$user_id'";
}

$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    die("<div style='font-family: Arial; padding: 30px; text-align: center;'><h3>Complaint not found or access denied.</h3><a href='dashboard.php'>Back to Dashboard</a></div>");
}

$complaint = mysqli_fetch_assoc($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Complaint #<?php echo $complaint['id']; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="navbar">
        <h2>Online Complaint Portal</h2>
        <div>
            <?php if ($is_admin): ?>
                <a href="admin.php">Admin Panel</a>
            <?php else: ?>
                <a href="dashboard.php">Dashboard</a>
            <?php endif; ?>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container" style="max-width: 700px;">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 15px;">
                <h2>Complaint #<?php echo $complaint['id']; ?></h2>
                <?php 
                    $statusClass = 'status-pending';
                    if ($complaint['status'] == 'In Progress') $statusClass = 'status-progress';
                    if ($complaint['status'] == 'Resolved') $statusClass = 'status-resolved';
                ?>
                <span class="status <?php echo $statusClass; ?>" style="font-size: 14px; padding: 6px 12px;">
                    <?php echo htmlspecialchars($complaint['status']); ?>
                </span>
            </div>

            <div style="margin-bottom: 15px;">
                <b>Category:</b> <?php echo htmlspecialchars($complaint['category']); ?><br>
                <b>Subject:</b> <?php echo htmlspecialchars($complaint['subject']); ?><br>
                <b>Filed by:</b> <?php echo htmlspecialchars($complaint['user_name']); ?><br>
                <b>Filed on:</b> <?php echo date("d-M-Y, h:i A", strtotime($complaint['created_at'])); ?>
            </div>

            <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; border-left: 4px solid #0d6efd; margin-bottom: 20px;">
                <b>Problem Description:</b>
                <p style="margin-top: 8px; line-height: 1.6; white-space: pre-line;">
                    <?php echo htmlspecialchars($complaint['details']); ?>
                </p>
            </div>

            <!-- Admin Remark Section -->
            <div style="background: #eaf4ff; padding: 15px; border-radius: 5px; border-left: 4px solid #198754; margin-bottom: 20px;">
                <b style="color: #0f5132;">Official Administrative Resolution / Remark:</b>
                <p style="margin-top: 8px; color: #333;">
                    <?php 
                        if (!empty($complaint['admin_remark'])) {
                            echo htmlspecialchars($complaint['admin_remark']);
                        } else {
                            echo "<em>No response from administration yet. Your complaint is under review.</em>";
                        }
                    ?>
                </p>
            </div>

            <div>
                <?php if ($is_admin): ?>
                    <a href="admin.php" class="btn btn-secondary">← Back to Admin Panel</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Online Complaint Management System.
    </footer>

</body>
</html>
