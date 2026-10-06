<?php
session_start();
include("db.php");

// If already logged in, redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] == 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}

$errorMessage = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));

    // Check credentials in database
    $query = "SELECT * FROM users WHERE email = '$email' AND password = '$password'";
    $result = mysqli_query($conn, $query);

    if (mysqli_num_rows($result) == 1) {
        $user = mysqli_fetch_assoc($result);

        // Store user info in session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Redirect based on user role
        if ($user['role'] == 'admin') {
            header("Location: admin.php");
        } else {
            header("Location: dashboard.php");
        }
        exit;
    } else {
        $errorMessage = "Invalid email address or password. Please try again.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Online Complaint Portal</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
</head>
<body>

    <div class="navbar">
        <h2>Online Complaint Portal</h2>
        <div>
            <a href="index.php">Home</a>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        </div>
    </div>

    <div class="container" style="max-width: 450px;">
        <div class="card">
            <h2>Portal Login</h2>
            <p style="margin-bottom: 20px; color: #666; font-size: 14px;">
                Sign in to manage your complaints or administration tasks.
            </p>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert-error">
                    <?php echo $errorMessage; ?>
                </div>
            <?php endif; ?>

            <form action="login.php" method="POST" onsubmit="return validateLoginForm()">
                <div class="form-group">
                    <label>Email Address:</label>
                    <input type="email" id="email" name="email" placeholder="e.g. rahul@gmail.com" required>
                </div>

                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" id="password" name="password" placeholder="Enter password" required>
                </div>

                <button type="submit" class="btn" style="width: 100%;">Log In</button>
            </form>

            <!-- Demo details for checking -->
            <div style="margin-top: 20px; background: #e9ecef; padding: 12px; border-radius: 5px; font-size: 13px;">
                <b>Demo Logins:</b><br>
                • <b>User:</b> <code>rahul@gmail.com</code> / Pass: <code>123456</code><br>
                • <b>Admin:</b> <code>admin@gmail.com</code> / Pass: <code>admin123</code>
            </div>

            <div style="margin-top: 15px; text-align: center; font-size: 14px;">
                Don't have an account? <a href="register.php">Register here</a>
            </div>
        </div>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Online Complaint Management System.
    </footer>

</body>
</html>
