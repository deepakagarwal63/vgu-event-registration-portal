<?php
// Report Chapter 4.1: Data Layer Connection
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "event_portal_db";

// Create MySQLi Connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check Connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");
?>
