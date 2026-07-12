<?php
// Quick admin-creation helper for local development only.
// WARNING: Keep this file out of production. It inserts an admin user.

// Use the same DB credentials as the app but try TCP fallback if socket missing
$dbHost = 'localhost';
$dbName = 'skillbridge';
$dbUser = 'root';
$dbPass = '';

// Change these values as needed
$adminEmail = 'admin@example.com';
$adminName = 'Admin User';
$adminPasswordPlain = 'ChangeMe123!'; // change this before running

// Hash the password
$hash = password_hash($adminPasswordPlain, PASSWORD_BCRYPT);

// Try localhost (socket) then fallback to 127.0.0.1 (TCP)
// Disable mysqli exceptions so we can handle connection failures gracefully.
mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli($dbHost, $dbUser, $dbPass, $dbName);
if ($mysqli->connect_errno) {
    // Fallback to TCP
    $mysqli = @new mysqli('127.0.0.1', $dbUser, $dbPass, $dbName);
    if ($mysqli->connect_errno) {
        echo "DB connection failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n";
        echo "Tried 'localhost' (socket) and '127.0.0.1' (TCP). Ensure MySQL is running and credentials are correct.\n";
        exit(1);
    }
}

// Verify users table exists
$res = $mysqli->query("SHOW TABLES LIKE 'users'");
if (!$res || $res->num_rows === 0) {
    echo "users table not found in database '{$dbName}'.\n";
    exit(1);
}

$sql = "INSERT INTO users (full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, 'admin', NOW())";
$stmt = $mysqli->prepare($sql);
if (!$stmt) {
    echo "Prepare failed: " . $mysqli->error . "\n";
    exit(1);
}

$stmt->bind_param('sss', $adminName, $adminEmail, $hash);
if ($stmt->execute()) {
    echo "Admin user created successfully.\n";
    echo "Email: {$adminEmail}\n";
    echo "Password (plaintext used to create): {$adminPasswordPlain}\n";
    echo "Please delete this file after use.\n";
} else {
    echo "Insert failed: " . $stmt->error . "\n";
}

$stmt->close();
$mysqli->close();

?>
