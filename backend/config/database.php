<?php
$host = 'localhost';
$dbname = 'skillbridge';
$user = 'root';
$pass = '';

// Create MySQLi connection - use $mysqli (required by auth files)
$mysqli = mysqli_connect($host, $user, $pass, $dbname);

// Check connection
if (!$mysqli) {
    die(json_encode([
        'success' => false,
        'message' => 'DB Connection failed: ' . mysqli_connect_error()
    ]));
}

// Set charset to UTF-8
mysqli_set_charset($mysqli, "utf8mb4");

// Optionally return for require_once (not strictly needed, but good practice)
return $mysqli;
?>