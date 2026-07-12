<?php
if (!defined('KL_DB_INITIALIZED')) {
    define('KL_DB_INITIALIZED', true);
    
    $host = 'localhost';
    $dbname = 'skillbridge';
    $user = 'root';
    $pass = '';

    // Create MySQLi connection - use $mysqli (required by auth files)
    $mysqli = mysqli_connect($host, $user, $pass, $dbname);

    // Check connection - handle both HTML and API contexts
    if (!$mysqli) {
        $error_msg = 'Database connection failed. Please try again later.';
        // Check if this is an API request (expects JSON)
        if (isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false) {
            header('Content-Type: application/json');
            http_response_code(500);
            die(json_encode([
                'success' => false,
                'message' => $error_msg
            ]));
        } else {
            // For HTML pages, show a user-friendly error
            die('<div style="display:flex;align-items:center;justify-content:center;min-height:100vh;font-family:sans-serif;background:#fef2f2;color:#991b1b;">
                <div style="text-align:center;padding:2rem;">
                    <h1 style="font-size:1.5rem;font-weight:bold;margin-bottom:1rem;">Service Unavailable</h1>
                    <p>' . htmlspecialchars($error_msg) . '</p>
                </div>
            </div>');
        }
    }

    // Set charset to UTF-8
    mysqli_set_charset($mysqli, "utf8mb4");
}
?>
