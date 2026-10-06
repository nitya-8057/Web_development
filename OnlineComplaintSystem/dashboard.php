<?php
session_start();
include("db.php");

// Protect page: require login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Redirect admin to admin panel
if ($_SESSION['role'] == 'admin') {
    header("Location: admin.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle delete complaint (only if pending)
if (isset($_GET['delete_id'])) {
    $del_id = intval($_GET['delete_id']);
    $delQuery = "DELETE FROM complaints WHERE id = '$del_id' AND user_id = '$user_id' AND status = 'Pending'";
    mysqli_query($conn, $delQuery);
    header("Location: dashboard.php?msg=deleted");
    exit;
}

// Fetch complaints for current user
$query = "SELECT * FROM complaints WHERE user_id = '$user_id' ORDER BY id DESC";
$result = mysqli_query($conn, $query);

// Count totals
$totalCount = mysqli_num_rows($result);
$pendingCount = 0;
$resolvedCount = 0;

$countQuery = "SELECT status, COUNT(*) as cnt FROM complaints WHERE user_id = '$user_id' GROUP BY status";
$countRes = mysqli_query($conn, $countQuery);
while ($r = mysqli_fetch_assoc($countRes)) {
    if ($r['status'] == 'Pending') $pendingCount = $r['cnt'];
    if ($r['status'] == 'Resolved') $resolvedCount = $r['cnt'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - Online Complaint Portal</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
</head>
<body>

    <div class="navbar">
        <h2>Online Complaint Portal</h2>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="add_complaint.php">File Complaint</a>
            <span style="margin-left: 20px; font-weight: normal;">Hello, <b><?php echo htmlspecialchars($_SESSION['user_name']); ?></b></span>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container">
        <!-- Welcome Card -->
        <div class="card" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap;">
            <div>
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
                <p style="color: #666;">Here is the status of your submitted complaints.</p>
            </div>
            <div>
                <a href="add_complaint.php" class="btn btn-success">+ File New Complaint</a>
            </div>
        </div>

        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'deleted'): ?>
            <div class="alert alert-success">Complaint withdrawn successfully.</div>
        <?php endif; ?>
        <?php if (isset($_GET['msg']) && $_GET['msg'] == 'added'): ?>
            <div class="alert alert-success">New complaint lodged successfully!</div>
        <?php endif; ?>

        <!-- Stats Counter -->
        <div style="display: flex; gap: 15px; margin-bottom: 25px;">
            <div class="card" style="flex: 1; text-align: center; margin-bottom: 0;">
                <h3 style="color: #0d6efd; font-size: 28px;"><?php echo $totalCount; ?></h3>
                <p style="color: #666; font-size: 14px;">Total Complaints</p>
            </div>
            <div class="card" style="flex: 1; text-align: center; margin-bottom: 0;">
                <h3 style="color: #856404; font-size: 28px;"><?php echo $pendingCount; ?></h3>
                <p style="color: #666; font-size: 14px;">Pending</p>
            </div>
            <div class="card" style="flex: 1; text-align: center; margin-bottom: 0;">
                <h3 style="color: #0f5132; font-size: 28px;"><?php echo $resolvedCount; ?></h3>
                <p style="color: #666; font-size: 14px;">Resolved</p>
            </div>
        </div>

        <!-- Complaints Table -->
        <div class="card">
            <h3>My Complaints</h3>

            <?php if (mysqli_num_rows($result) == 0): ?>
                <p style="color: #777; margin: 15px 0;">You have not lodged any complaints yet.</p>
                <a href="add_complaint.php" class="btn">Lodge Your First Complaint</a>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Category</th>
                            <th>Subject</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td>#<?php echo $row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['category']); ?></td>
                                <td><b><?php echo htmlspecialchars($row['subject']); ?></b></td>
                                <td><?php echo date("d-M-Y", strtotime($row['created_at'])); ?></td>
                                <td>
                                    <?php 
                                        $statusClass = 'status-pending';
                                        if ($row['status'] == 'In Progress') $statusClass = 'status-progress';
                                        if ($row['status'] == 'Resolved') $statusClass = 'status-resolved';
                                    ?>
                                    <span class="status <?php echo $statusClass; ?>">
                                        <?php echo htmlspecialchars($row['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="view_complaint.php?id=<?php echo $row['id']; ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">View</a>

                                    <?php if ($row['status'] == 'Pending'): ?>
                                        <a href="dashboard.php?delete_id=<?php echo $row['id']; ?>" class="btn btn-danger" style="padding: 5px 10px; font-size: 12px;" onclick="return confirmDelete()">Delete</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Online Complaint Management System.
    </footer>

</body>
</html>
