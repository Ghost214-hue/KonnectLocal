<?php
// Debug helper: verify a plaintext password against stored hash for a given email
// Usage: php dev/debug_auth.php email@example.com PlainTextPassword

if ($argc < 3) {
    echo "Usage: php dev/debug_auth.php email@example.com PlainTextPassword\n";
    exit(1);
}

$email = $argv[1];
$password = $argv[2];

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli('localhost', 'root', '', 'skillbridge');
if ($mysqli->connect_errno) {
    $mysqli = @new mysqli('127.0.0.1', 'root', '', 'skillbridge');
    if ($mysqli->connect_errno) {
        echo "DB connect failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n";
        exit(1);
    }
}

$stmt = $mysqli->prepare('SELECT id, email, password_hash, full_name FROM users WHERE email = ? LIMIT 1');
if (!$stmt) {
    echo "Prepare failed: " . $mysqli->error . "\n";
    exit(1);
}
$stmt->bind_param('s', $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo "No user found with email: {$email}\n";
    exit(1);
}
$stmt->bind_result($id, $db_email, $hash, $full_name);
$stmt->fetch();

echo "User: {$full_name} ({$db_email}), id={$id}\n";
echo "Stored hash: {$hash}\n";

if (password_verify($password, $hash)) {
    echo "Password verification: OK\n";
} else {
    echo "Password verification: FAILED\n";
}

$stmt->close();
$mysqli->close();

?>
