<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Correct path to database.php
require_once __DIR__ . '/../../config/database.php';

// Detect if the request expects JSON (e.g., AJAX or API call)
$expects_json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
                || isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                || $_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

$errors = [];
$old_input = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get input from JSON or POST form data
    $input = [];
    
    // Try to get JSON body first
    if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $input = $_POST;
    }

    // Extract and sanitize inputs
    $email = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $remember = isset($input['remember']) ? (bool)$input['remember'] : false;

    // Store old input for form repopulation
    $old_input = [
        'email' => $email,
        'remember' => $remember
    ];

    // ===== VALIDATION =====
    if (empty($email)) {
        $errors['email'] = 'Email address is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address.';
    }

    if (empty($password)) {
        $errors['password'] = 'Password is required.';
    }

    // ===== AUTHENTICATE USER =====
    if (empty($errors)) {
        // Use password_hash column (matches your schema)
        $login_stmt = $mysqli->prepare('SELECT id, full_name, email, role, password_hash FROM users WHERE email = ? LIMIT 1');
        
        if ($login_stmt) {
            $login_stmt->bind_param('s', $email);
            $login_stmt->execute();
            $login_stmt->store_result();

            if ($login_stmt->num_rows > 0) {
                $login_stmt->bind_result($user_id, $full_name, $db_email, $role, $hashed_password);
                $login_stmt->fetch();

                // Verify password
                if (password_verify($password, $hashed_password)) {
                    // Password is correct - create session
                    $_SESSION['kl_user'] = [
                        'id' => $user_id,
                        'full_name' => $full_name,
                        'email' => $db_email,
                        'role' => $role
                    ];

                    // Create token
                    $token = bin2hex(random_bytes(32));
                    $_SESSION['kl_token'] = $token;

                    // Handle "Remember me" (optional: set longer session cookie)
                    if ($remember) {
                        $cookie_time = time() + (30 * 24 * 60 * 60); // 30 days
                        setcookie('kl_remember', $token, $cookie_time, '/', '', false, true);
                    }

                    // Redirect to single Dashboard with role-based access control
                    $redirect = '../Dashboard.php';

                    // Return response based on request type
                    if ($expects_json) {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => true,
                            'message' => 'Login successful.',
                            'data' => [
                                'token' => $token,
                                'user' => $_SESSION['kl_user'],
                                'redirect' => $redirect
                            ]
                        ]);
                        exit();
                    } else {
                        // Redirect for form POST
                        $_SESSION['success_message'] = 'Welcome back, ' . $full_name . '!';
                        header('Location: ' . $redirect);
                        exit();
                    }
                } else {
                    $errors['password'] = 'Password is incorrect.';
                }
            } else {
                $errors['email'] = 'No account found with this email address.';
            }

            $login_stmt->close();
        } else {
            $errors['general'] = 'Database error. Please try again.';
        }
    }

    // ===== HANDLE ERRORS =====
    if (!empty($errors)) {
        if ($expects_json) {
            header('Content-Type: application/json');
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'message' => 'Login failed. Please check your credentials.',
                'errors' => $errors
            ]);
            exit();
        } else {
            // Store in session for form repopulation
            $_SESSION['login_errors'] = $errors;
            $_SESSION['login_old'] = $old_input;
            header('Location: ' . $_SERVER['HTTP_REFERER'] ?? './signin.php');
            exit();
        }
    }
}

// Retrieve errors/old input from session if returning from form submission
if (isset($_SESSION['login_errors'])) {
    $errors = $_SESSION['login_errors'];
    $old_input = $_SESSION['login_old'] ?? [];
    unset($_SESSION['login_errors']);
    unset($_SESSION['login_old']);
}
?>