<?php
session_start();
include("db.php");

// Only admin can access this page
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

// Handle updating a complaint status and remark
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_complaint'])) {
    $cid = intval($_POST['complaint_id']);
    $newStatus = mysqli_real_escape_string($conn, $_POST['status']);
    $adminRemark = mysqli_real_escape_string($conn, $_POST['admin_remark']);

    $updateSql = "UPDATE complaints SET status = '$newStatus', admin_remark = '$adminRemark' WHERE id = '$cid'";
    mysqli_query($conn, $updateSql);

    header("Location: admin.php?msg=updated");
    exit;
}

// Fetch all complaints from all users
$query = "SELECT * FROM complaints ORDER BY id DESC";
$result = mysqli_query($conn, $query);
$total = mysqli_num_rows($result);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel - Online Complaint Portal</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="navbar" style="background-color: #343a40;">
        <h2>Admin Complaint Desk</h2>
        <div>
            <a href="admin.php">All Complaints (<?php echo $total; ?>)</a>
            <span style="margin-left: 20px;">Logged in as: <b>Administrator</b></span>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container" style="max-width: 1050px;">
        <div class="card">
            <h2>Grievance Administration</h2>
            <p style="color: #666; margin-bottom: 20px;">
                Review student complaints, update progress status, and provide resolution remarks.
            </p>

            <?php if (isset($_GET['msg']) && $_GET['msg'] == 'updated'): ?>
                <div class="alert alert-success">Complaint status and remark updated successfully!</div>
            <?php endif; ?>

            <?php if ($total == 0): ?>
                <p style="color: #777;">No complaints have been lodged yet.</p>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student Name</th>
                            <th>Category</th>
                            <th>Subject</th>
                            <th>Current Status</th>
                            <th>Take Action / Update</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td>#<?php echo $row['id']; ?></td>
                                <td><b><?php echo htmlspecialchars($row['user_name']); ?></b></td>
                                <td><?php echo htmlspecialchars($row['category']); ?></td>
                                <td>
                                    <a href="view_complaint.php?id=<?php echo $row['id']; ?>" style="color: #0d6efd; font-weight: bold;">
                                        <?php echo htmlspecialchars($row['subject']); ?>
                                    </a>
                                    <br>
                                    <small style="color: #777;"><?php echo date("d-M-Y", strtotime($row['created_at'])); ?></small>
                                </td>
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
                                    <!-- Action Form to change status and give remark -->
                                    <form action="admin.php" method="POST" style="display: flex; flex-direction: column; gap: 6px;">
                                        <input type="hidden" name="update_complaint" value="1">
                                        <input type="hidden" name="complaint_id" value="<?php echo $row['id']; ?>">

                                        <select name="status" style="padding: 4px; font-size: 13px; border-radius: 4px; border: 1px solid #ccc;">
                                            <option value="Pending" <?php if ($row['status'] == 'Pending') echo 'selected'; ?>>Pending</option>
                                            <option value="In Progress" <?php if ($row['status'] == 'In Progress') echo 'selected'; ?>>In Progress</option>
                                            <option value="Resolved" <?php if ($row['status'] == 'Resolved') echo 'selected'; ?>>Resolved</option>
                                        </select>

                                        <input type="text" name="admin_remark" value="<?php echo htmlspecialchars($row['admin_remark'] ?? ''); ?>" placeholder="Write resolution note..." style="padding: 5px; font-size: 12px; border-radius: 4px; border: 1px solid #ccc;">

                                        <button type="submit" class="btn" style="padding: 5px; font-size: 12px;">Save Action</button>
                                    </form>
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
