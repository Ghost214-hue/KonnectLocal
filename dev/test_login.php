<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Simulate the exact login process
$email = 'admin@skillbridge.com';
$password = 'Admin@12345';

// Connect to DB same way as login.php
$sock = "/opt/lampp/var/mysql/mysql.sock";
$m = @new mysqli("localhost", "root", "", "skillbridge", null, $sock);
if ($m->connect_errno) { die("DB FAIL: " . $m->connect_error . "\n"); }

echo "<h2>Login Diagnostics</h2>";
echo "<p><strong>Testing credentials:</strong><br>";
echo "Email: $email<br>";
echo "Password: $password</p>";

// Exact query from login.php line 83
$stmt = $m->prepare('SELECT id, full_name, email, role, password_hash FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    die("<p><strong>Prepare failed:</strong> " . $m->error . "</p>");
}

$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

echo "<p><strong>Query result:</strong> " . $stmt->num_rows . " rows found</p>";

if ($stmt->num_rows > 0) {
    $stmt->bind_result($user_id, $full_name, $db_email, $role, $hashed_password);
    $stmt->fetch();
    
    echo "<p><strong>User found:</strong><br>";
    echo "ID: $user_id<br>";
    echo "Name: $full_name<br>";
    echo "Email: $db_email<br>";
    echo "Role: $role<br>";
    echo "Hash: " . substr($hashed_password, 0, 30) . "...<br>";
    echo "Hash length: " . strlen($hashed_password) . "</p>";
    
    // The critical check
    $verify_result = password_verify($password, $hashed_password);
    echo "<p><strong>password_verify result:</strong> " . ($verify_result ? "✅ PASS" : "❌ FAIL") . "</p>";
    
    if (!$verify_result) {
        echo "<p style='color:red;'><strong>ISSUE FOUND:</strong> Password hash doesn't match 'Admin@12345'.<br>";
        echo "This means the password was not properly set during reset.</p>";
        
        // Try resetting it right now
        echo "<p><strong>Attempting immediate fix...</strong></p>";
        $new_hash = password_hash('Admin@12345', PASSWORD_BCRYPT);
        $update = $m->prepare("UPDATE users SET password_hash=? WHERE email=?");
        $update->bind_param('ss', $new_hash, $email);
        $update->execute();
        
        if ($update->affected_rows > 0) {
            echo "<p style='color:green;'>✅ Password has been reset. Try logging in now.</p>";
            echo "<p>New hash: " . $new_hash . "</p>";
        } else {
            echo "<p style='color:red;'>❌ Update failed</p>";
        }
        $update->close();
    } else {
        echo "<p style='color:green;'><strong>Password verification works!</strong><br>";
        echo "If you're still getting login errors, the issue is likely:</p>";
        echo "<ul>";
        echo "<li>CSRF token validation failing</li>";
        echo "<li>POST data not reaching the server</li>";
        echo "<li>Browser caching old form</li>";
        echo "<li>Session not persisting</li>";
        echo "</ul>";
        
        // Check session
        echo "<p><strong>Session test:</strong> " . (session_status() === PHP_SESSION_ACTIVE ? "Active" : "Not active") . "</p>";
    }
}

$stmt->close();
$m->close();
?>