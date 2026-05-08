<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'voting_system');

// Set IST timezone (India Standard Time UTC+5:30)
date_default_timezone_set('Asia/Kolkata');

$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

// Also set MySQL session timezone to IST
mysqli_query($conn, "SET time_zone = '+05:30'");

session_start();
?>
