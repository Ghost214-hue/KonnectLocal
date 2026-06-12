<?php
session_start();
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Correct path to database.php
require_once __DIR__ . '/../../config/database.php';

// Detect if the request expects JSON (e.g., AJAX or API call)
$expects_json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
                || isset($_SERVER['HTTP_X_REQUESTED_WITH']);

$errors = [];
$old_input = [];
$user_id = null;
$token = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Store old input for form repopulation
    $old_input = [
        'full_name' => $_POST['full_name'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'email' => $_POST['email'] ?? '',
        'role' => $_POST['role'] ?? 'customer'
    ];

    // ===== VALIDATION =====
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']) && $_POST['agree_terms'] == 1;
    $role = $_POST['role'] ?? 'customer';

    // Validate full name
    if (empty($full_name)) {
        $errors['full_name'] = 'Full name is required';
    } elseif (strlen($full_name) < 2) {
        $errors['full_name'] = 'Full name must be at least 2 characters';
    } elseif (strlen($full_name) > 100) {
        $errors['full_name'] = 'Full name cannot exceed 100 characters';
    }

    // Validate phone
    if (empty($phone)) {
        $errors['phone'] = 'Phone number is required';
    } elseif (!preg_match('/^[0-9\+\-\(\)\s]{7,20}$/', $phone)) {
        $errors['phone'] = 'Please enter a valid phone number';
    }

    // Validate email
    if (empty($email)) {
        $errors['email'] = 'Email is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Please enter a valid email address';
    }

    // Validate password
    if (empty($password)) {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password must be at least 8 characters';
    } elseif (!preg_match('/[A-Z]/', $password)) {
        $errors['password'] = 'Password must contain at least one uppercase letter';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'Password must contain at least one number';
    }

    // Validate password confirmation
    if (empty($confirm_password)) {
        $errors['confirm_password'] = 'Please confirm your password';
    } elseif ($password !== $confirm_password) {
        $errors['confirm_password'] = 'Passwords do not match';
    }

    // Validate terms agreement
    if (!$agree_terms) {
        $errors['agree_terms'] = 'You must agree to the Terms of Service and Privacy Policy';
    }

    // Validate role
    if (!in_array($role, ['customer', 'provider'])) {
        $errors['role'] = 'Invalid role selected';
    }

    // ===== CHECK IF EMAIL EXISTS =====
    if (empty($errors['email'])) {
        $check_stmt = $mysqli->prepare('SELECT id FROM users WHERE email = ?');
        if ($check_stmt) {
            $check_stmt->bind_param('s', $email);
            $check_stmt->execute();
            $check_stmt->store_result();
            if ($check_stmt->num_rows > 0) {
                $errors['email'] = 'This email is already registered. Please sign in instead.';
            }
            $check_stmt->close();
        } else {
            $errors['general'] = 'Database error. Please try again.';
        }
    }

    // ===== INSERT USER IF NO ERRORS =====
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $created_at = date('Y-m-d H:i:s');

        // Use password_hash column (matches your schema)
        $insert_stmt = $mysqli->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)'
        );

        if ($insert_stmt) {
            $insert_stmt->bind_param('ssssss', $full_name, $email, $phone, $hashed_password, $role, $created_at);

            if ($insert_stmt->execute()) {
                $user_id = $mysqli->insert_id;

                // Create a simple token (in production, use JWT)
                $token = bin2hex(random_bytes(32));

                // Store in session
                $_SESSION['kl_user'] = [
                    'id' => $user_id,
                    'full_name' => $full_name,
                    'email' => $email,
                    'role' => $role
                ];
                $_SESSION['kl_token'] = $token;

                // Redirect to single Dashboard with role-based access control
                $redirect = '../Dashboard.php';

                // After successful registration
                if ($expects_json) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'data' => [
                            'token' => $token,
                            'user' => $_SESSION['kl_user'],
                            'redirect' => $redirect
                        ]
                    ]);
                    exit();
                } else {
                    // Set success message
                    $_SESSION['success_message'] = 'Account created successfully! Welcome to SkillBridge.';
                    header('Location: ' . $redirect);
                    exit();
                }
            } else {
                $errors['general'] = 'Error creating account. Please try again.';
            }
            $insert_stmt->close();
        } else {
            $errors['general'] = 'Database error. Please try again.';
        }
    }

    // ===== HANDLE ERRORS =====
    if (!empty($errors)) {
        if ($expects_json) {
            header('Content-Type: application/json');
            http_response_code(422);
            echo json_encode(['success' => false, 'errors' => $errors]);
            exit();
        } else {
            // Store in session for form repopulation
            $_SESSION['reg_errors'] = $errors;
            $_SESSION['reg_old'] = $old_input;
            header('Location: ' . $_SERVER['HTTP_REFERER'] ?? './signup.php');
            exit();
        }
    }
}

// Retrieve errors/old input from session if returning from form submission
if (isset($_SESSION['reg_errors'])) {
    $errors = $_SESSION['reg_errors'];
    $old_input = $_SESSION['reg_old'] ?? [];
    unset($_SESSION['reg_errors']);
    unset($_SESSION['reg_old']);
}
?>