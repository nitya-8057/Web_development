<?php
session_start();
include("db.php");

// Protect page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $category = mysqli_real_escape_string($conn, trim($_POST['category']));
    $subject = mysqli_real_escape_string($conn, trim($_POST['subject']));
    $details = mysqli_real_escape_string($conn, trim($_POST['details']));

    $user_id = $_SESSION['user_id'];
    $user_name = $_SESSION['user_name'];

    if (empty($category) || empty($subject) || empty($details)) {
        $error = "Please fill in all the complaint fields.";
    } else {
        // Insert new complaint into complaints table
        $sql = "INSERT INTO complaints (user_id, user_name, category, subject, details, status) 
                VALUES ('$user_id', '$user_name', '$category', '$subject', '$details', 'Pending')";

        if (mysqli_query($conn, $sql)) {
            header("Location: dashboard.php?msg=added");
            exit;
        } else {
            $error = "Failed to submit complaint: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>File New Complaint</title>
    <link rel="stylesheet" href="style.css">
    <script src="script.js"></script>
</head>
<body>

    <div class="navbar">
        <h2>Online Complaint Portal</h2>
        <div>
            <a href="dashboard.php">Dashboard</a>
            <a href="add_complaint.php">File Complaint</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <div class="container" style="max-width: 650px;">
        <div class="card">
            <h2>Lodge a Complaint</h2>
            <p style="margin-bottom: 20px; color: #666; font-size: 14px;">
                Fill out the details below. Our admin team will investigate and take action.
            </p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form action="add_complaint.php" method="POST" onsubmit="return validateComplaintForm()">
                <div class="form-group">
                    <label>Complaint Department / Category:</label>
                    <select id="category" name="category" required>
                        <option value="">-- Select Category --</option>
                        <option value="Electricity & Power">Electricity & Power</option>
                        <option value="Water Supply & Plumbing">Water Supply & Plumbing</option>
                        <option value="Internet / Wi-Fi">Internet / Wi-Fi</option>
                        <option value="Classroom & Furniture">Classroom & Furniture</option>
                        <option value="Hostel & Food / Mess">Hostel & Food / Mess</option>
                        <option value="Accounts & Fee Query">Accounts & Fee Query</option>
                        <option value="Other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>Complaint Subject:</label>
                    <input type="text" id="subject" name="subject" placeholder="Brief title of the issue" required>
                </div>

                <div class="form-group">
                    <label>Full Details of the Problem:</label>
                    <textarea id="details" name="details" placeholder="Explain the issue clearly with room/location details..." required></textarea>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn" style="flex: 1;">Submit Complaint</button>
                    <a href="dashboard.php" class="btn btn-secondary" style="flex: 1; text-align: center;">Cancel</a>
                </div>
            </form>
        </div>
    </div>

    <footer>
        &copy; <?php echo date("Y"); ?> Online Complaint Management System.
    </footer>

</body>
</html>
