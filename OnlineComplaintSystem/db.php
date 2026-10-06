<?php
// Simple Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "complaint_db";

// Connect to MySQL
$conn = mysqli_connect($host, $user, $pass, $dbname);

// Check if connection worked
if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}
?>
