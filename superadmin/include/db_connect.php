<?php
// Database connection parameters
$db_host = "localhost";
$db_user = "root";  // default XAMPP username
$db_pass = "";      // default XAMPP password
$db_name = "superadmin_db";

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to ensure proper encoding
$conn->set_charset("utf8mb4");
?>