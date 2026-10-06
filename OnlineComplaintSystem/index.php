<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Online Complaint Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <!-- Simple Navigation Bar -->
    <div class="navbar">
        <h2>Online Complaint Portal</h2>
        <div>
            <a href="index.php">Home</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <?php if ($_SESSION['role'] == 'admin'): ?>
                    <a href="admin.php">Admin Panel</a>
                <?php else: ?>
                    <a href="dashboard.php">My Dashboard</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Main Content -->
    <div class="container">
        <div class="card" style="text-align: center; padding: 40px 20px;">
            <h1>Online Complaint Management System</h1>
            <p style="margin: 15px 0 25px 0; font-size: 16px; color: #555;">
                A simple web-based system where users can easily file grievances, track complaint status, and get resolutions from administrators.
            </p>

            <?php if (!isset($_SESSION['user_id'])): ?>
                <div>
                    <a href="login.php" class="btn">User / Admin Login</a>
                    <a href="register.php" class="btn btn-secondary">New User Registration</a>
                </div>

                <!-- Test Credentials Box for College Viva/Demo -->
                <div style="margin-top: 30px; text-align: left; background: #e9ecef; padding: 15px; border-radius: 6px;">
                    <strong>Demo Login Details:</strong><br>
                    • <b>User Login:</b> Email: <code>rahul@gmail.com</code> | Password: <code>123456</code><br>
                    • <b>Admin Login:</b> Email: <code>admin@gmail.com</code> | Password: <code>admin123</code>
                </div>
            <?php else: ?>
                <div>
                    <?php if ($_SESSION['role'] == 'admin'): ?>
                        <a href="admin.php" class="btn">Go to Admin Control Panel</a>
                    <?php else: ?>
                        <a href="dashboard.php" class="btn">Go to My Dashboard</a>
                        <a href="add_complaint.php" class="btn btn-success">File New Complaint</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Online Complaint Management System. College Mini Project.
    </footer>

</body>
</html>
