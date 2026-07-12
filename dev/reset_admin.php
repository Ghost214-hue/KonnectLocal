<?php
echo "=== KonnectLocal Admin Password Reset ===\n\n";

// Connect
$mysqli = @new mysqli('localhost', 'root', '', 'skillbridge');
if ($mysqli->connect_errno) {
    $mysqli = @new mysqli('127.0.0.1', 'root', '', 'skillbridge');
}
if ($mysqli->connect_errno) {
    die("Database connection failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n");
}

echo "[1] Connected to database 'skillbridge'\n\n";

// Find admin users
$result = $mysqli->query("SELECT id, email, full_name, role, created_at FROM users WHERE role='admin'");
echo "ADMIN ACCOUNTS:\n";
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "  ID: {$row['id']} | Email: {$row['email']} | Name: {$row['full_name']}\n";
    }
} else {
    echo "  No admin accounts found!\n";
    
    // Show all users
    echo "\nALL USERS IN DATABASE:\n";
    $r2 = $mysqli->query("SELECT id, email, role, full_name FROM users ORDER BY id");
    if ($r2 && $r2->num_rows > 0) {
        while ($row = $r2->fetch_assoc()) {
            echo "  ID: {$row['id']} | Role: {$row['role']} | Email: {$row['email']} | Name: {$row['full_name']}\n";
        }
    } else {
        echo "  No users at all. You need to register first.\n";
        $mysqli->close();
        exit;
    }
}
echo "\n";

// If we have an admin, create a new one or update existing
$admin_found = $result && $result->num_rows > 0;

if (!$admin_found) {
    echo "[2] No admin found. Creating a new admin account...\n";
    $email = 'admin@konnectlocal.com';
    $password = 'Admin@12345';
    $name = 'System Admin';
    $hash = password_hash($password, PASSWORD_BCRYPT);
    
    $check = $mysqli->query("SELECT id FROM users WHERE email='$email'");
    if ($check && $check->num_rows > 0) {
        // Update existing user to admin
        $stmt = $mysqli->prepare("UPDATE users SET role='admin', password_hash=? WHERE email=?");
        $stmt->bind_param('ss', $hash, $email);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            echo "  ✓ Updated user '{$email}' to admin role\n";
        }
        $stmt->close();
    } else {
        // Create new admin
        $created_at = date('Y-m-d H:i:s');
        $stmt = $mysqli->prepare("INSERT INTO users (full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, 'admin', ?)");
        $stmt->bind_param('ssss', $name, $email, $hash, $created_at);
        $stmt->execute();
        if ($stmt->affected_rows > 0) {
            echo "  ✓ Admin account created\n";
        }
        $stmt->close();
    }
} else {
    echo "[2] Update existing admin password?\n";
    echo "  Enter admin email to update (or press Enter to use first admin): ";
    $handle = fopen("php://stdin", "r");
    $input_email = trim(fgets($handle));
    
    if (empty($input_email)) {
        // Use first admin from result
        $result->data_seek(0);
        $first = $result->fetch_assoc();
        $input_email = $first['email'];
    }
    
    echo "  Enter new password: ";
    $new_pass = trim(fgets($handle));
    if (empty($new_pass)) {
        $new_pass = 'Admin@12345';
        echo "  Using default password: {$new_pass}\n";
    }
    
    $hash = password_hash($new_pass, PASSWORD_BCRYPT);
    $stmt = $mysqli->prepare("UPDATE users SET password_hash=? WHERE email=? AND role='admin'");
    $stmt->bind_param('ss', $hash, $input_email);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        echo "  ✓ Password updated successfully for {$input_email}\n";
    } else {
        echo "  ✗ No rows updated. Email might be wrong.\n";
    }
    $stmt->close();
    fclose($handle);
}

// Show summary
echo "\n" . str_repeat("=", 50) . "\n";
echo "ADMIN LOGIN CREDENTIALS:\n";
echo "  Email:    admin@konnectlocal.com\n";
echo "  Password: Admin@12345\n";
echo "\n  URL: http://localhost/KonnectLocal/\n";
echo str_repeat("=", 50) . "\n";

$mysqli->close();