<?php
session_start();
include("db.php");

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = mysqli_real_escape_string($conn, trim($_POST['name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $password = mysqli_real_escape_string($conn, trim($_POST['password']));

    // Check if email already registered
    $checkQuery = "SELECT id FROM users WHERE email = '$email'";
    $checkResult = mysqli_query($conn, $checkQuery);

    if (mysqli_num_rows($checkResult) > 0) {
        $message = "This email is already registered. Please login.";
        $messageType = "error";
    } else {
        // Insert new user into database
        $insertQuery = "INSERT INTO users (name, email, phone, password, role) 
                        VALUES ('$name', '$email', '$phone', '$password', 'user')";
        
        if (mysqli_query($conn, $insertQuery)) {
            $message = "Registration successful! You can now login.";
            $messageType = "success";
        } else {
            $message = "Error occurred while registering: " . mysqli_error($conn);
            $messageType = "error";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>User Registration - Complaint System</title>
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

    <div class="container" style="max-width: 500px;">
        <div class="card">
            <h2>User Registration</h2>
            <p style="margin-bottom: 20px; color: #666; font-size: 14px;">
                Create an account to lodge and track your complaints.
            </p>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form action="register.php" method="POST" onsubmit="return validateRegisterForm()">
                <div class="form-group">
                    <label>Full Name:</label>
                    <input type="text" id="name" name="name" placeholder="Enter your name" required>
                </div>

                <div class="form-group">
                    <label>Email Address:</label>
                    <input type="email" id="email" name="email" placeholder="Enter your email" required>
                </div>

                <div class="form-group">
                    <label>Phone Number:</label>
                    <input type="text" id="phone" name="phone" placeholder="Enter your 10-digit phone number" required>
                </div>

                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" id="password" name="password" placeholder="Create a password (min 6 chars)" required>
                </div>

                <button type="submit" class="btn" style="width: 100%;">Register Account</button>
            </form>

            <div style="margin-top: 15px; text-align: center; font-size: 14px;">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Online Complaint Management System.
    </footer>

</body>
</html>
