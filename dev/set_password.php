<?php
// Usage: php dev/set_password.php email@example.com NewPlainPassword
if ($argc < 3) {
    echo "Usage: php dev/set_password.php email@example.com NewPlainPassword\n";
    exit(1);
}
$email = $argv[1];
$new = $argv[2];

mysqli_report(MYSQLI_REPORT_OFF);
$mysqli = @new mysqli('localhost', 'root', '', 'skillbridge');
if ($mysqli->connect_errno) {
    $mysqli = @new mysqli('127.0.0.1', 'root', '', 'skillbridge');
    if ($mysqli->connect_errno) {
        echo "DB connect failed: ({$mysqli->connect_errno}) {$mysqli->connect_error}\n";
        exit(1);
    }
}

$hash = password_hash($new, PASSWORD_BCRYPT);
$stmt = $mysqli->prepare('UPDATE users SET password_hash = ? WHERE email = ?');
if (!$stmt) { echo "Prepare failed: {$mysqli->error}\n"; exit(1); }
$stmt->bind_param('ss', $hash, $email);
$stmt->execute();
if ($stmt->affected_rows > 0) {
    echo "Password updated for {$email}\n";
} else {
    echo "No rows updated. Is the email correct?\n";
}
$stmt->close();
$mysqli->close();

?>
