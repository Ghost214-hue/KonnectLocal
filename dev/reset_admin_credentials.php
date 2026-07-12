<?php
/**
 * Admin Password Reset Script
 * Usage: php reset_admin_credentials.php
 */

// Database connection
$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'skillbridge'; // Changed from 'KonnectLocal' to match actual database

$mysqli = new mysqli($host, $user, $pass, $db);

// Check connection
if ($mysqli->connect_error) {
    // Try alternative host
    $mysqli = new mysqli('127.0.0.1', $user, $pass, $db);
    if ($mysqli->connect_error) {
        die("\n❌ Database Connection Failed: " . $mysqli->connect_error . "\n\n");
    }
}

echo "\n✅ Connected to database: $db\n";

// Admin credentials
$admin_email = 'admin@konnectlocal.com';
$admin_password = 'Admin@12345';
$admin_name = 'System Administrator';
$hashed_password = password_hash($admin_password, PASSWORD_BCRYPT);

echo "\n📋 Admin Account Details:\n";
echo "   Email:    $admin_email\n";
echo "   Password: $admin_password\n";
echo "   Name:     $admin_name\n";

// Check if admin exists
$result = $mysqli->query("SELECT id, role FROM users WHERE email = '$admin_email'");

if ($result && $result->num_rows > 0) {
    // Update existing admin
    $row = $result->fetch_assoc();
    $admin_id = $row['id'];
    $current_role = $row['role'];
    
    echo "\n🔄 Existing user found (ID: $admin_id, Role: $current_role)\n";
    echo "   Updating credentials and ensuring admin role...\n";
    
    $stmt = $mysqli->prepare("UPDATE users SET password_hash = ?, role = 'admin' WHERE email = ?");
    if (!$stmt) {
        die("\n❌ Prepare failed: " . $mysqli->error . "\n\n");
    }
    
    $stmt->bind_param("ss", $hashed_password, $admin_email);
    
    if ($stmt->execute()) {
        echo "   ✅ Updated credentials successfully!\n";
    } else {
        echo "   ❌ Update failed: " . $stmt->error . "\n";
    }
    $stmt->close();
    
} else {
    // Create new admin
    echo "\n➕ No existing admin found. Creating new admin account...\n";
    
    $stmt = $mysqli->prepare("INSERT INTO users (full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, 'admin', NOW())");
    if (!$stmt) {
        die("\n❌ Prepare failed: " . $mysqli->error . "\n\n");
    }
    
    $stmt->bind_param("sss", $admin_name, $admin_email, $hashed_password);
    
    if ($stmt->execute()) {
        echo "   ✅ Admin account created successfully!\n";
        echo "   New Admin ID: " . $stmt->insert_id . "\n";
    } else {
        echo "   ❌ Creation failed: " . $stmt->error . "\n";
    }
    $stmt->close();
}

// Verify the result
echo "\n🔍 Verifying admin account:\n";
$verify = $mysqli->query("SELECT id, full_name, email, role FROM users WHERE email = '$admin_email'");

if ($verify && $verify->num_rows > 0) {
    $admin = $verify->fetch_assoc();
    echo "   ID:    " . $admin['id'] . "\n";
    echo "   Name:  " . $admin['full_name'] . "\n";
    echo "   Email: " . $admin['email'] . "\n";
    echo "   Role:  " . $admin['role'] . "\n";
    echo "\n✅ Admin account is ready!\n";
} else {
    echo "   ❌ Failed to verify admin account\n";
}

// Show all users
echo "\n📊 All Users in Database:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
$all_users = $mysqli->query("SELECT id, full_name, email, role FROM users ORDER BY id");

if ($all_users && $all_users->num_rows > 0) {
    while ($user = $all_users->fetch_assoc()) {
        $role_icon = match($user['role']) {
            'admin' => '🛡️ ',
            'provider' => '🔧 ',
            'customer' => '👤 ',
            default => '❓ '
        };
        echo sprintf("%s[ID: %d] %s <%s> (%s)\n", 
            $role_icon,
            $user['id'],
            $user['full_name'],
            $user['email'],
            $user['role']
        );
    }
} else {
    echo "No users found in database\n";
}

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";

// Success message
echo "\n🎉 ADMIN CREDENTIALS RESET COMPLETE!\n";
echo "\n📝 Login Information:\n";
echo "   URL:      http://localhost/KonnectLocal/\n";
echo "   Email:    $admin_email\n";
echo "   Password: $admin_password\n";
echo "\n";

$mysqli->close();
?>
