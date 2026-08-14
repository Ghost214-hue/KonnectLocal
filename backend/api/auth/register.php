<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// CSRF Token validation
function validate_csrf_token(?string $token): bool {
    if (empty($token) || empty($_SESSION['kl_csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['kl_csrf_token'], $token);
}

// Generate CSRF token if not exists
if (empty($_SESSION['kl_csrf_token'])) {
    $_SESSION['kl_csrf_token'] = bin2hex(random_bytes(32));
}

// Database connection
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../../router/Router.php';

// Detect request type
$expects_json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
                || isset($_SERVER['HTTP_X_REQUESTED_WITH']);

$errors = [];
$old_input = [];

// Preserve any "redirect" target across the signup → sign-in flow so a newly
// created customer lands straight back on the service they wanted to book.
$redirect_input = $_REQUEST['redirect'] ?? '';
$redirect_path = Router::resolve($redirect_input);
$redirect_token = $redirect_path ? Router::encode($redirect_path) : (Router::isEncoded($redirect_input) ? $redirect_input : '');

function kl_append_redirect(string $url, string $token): string {
    if ($token === '') return $url;
    $sep = strpos($url, '?') === false ? '?' : '&';
    return $url . $sep . 'redirect=' . rawurlencode($token);
}
$signin_url_rd = kl_append_redirect(Router::makeRedirectUrl('auth.signin'), $redirect_token);
$signup_url_rd = kl_append_redirect(Router::makeRedirectUrl('auth.signup'), $redirect_token);

// ═══════════════════════════════════════════════════════════════
// Process POST request
// ═══════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate CSRF token for non-AJAX form submissions
    if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === false) {
        $csrf_token = $_POST['kl_csrf_token'] ?? '';
        if (!validate_csrf_token($csrf_token)) {
            $errors['general'] = 'Invalid request. Please refresh and try again.';
            if ($expects_json) {
                header('Content-Type: application/json');
                http_response_code(419);
                echo json_encode(['success' => false, 'message' => $errors['general']]);
                exit();
            } else {
                $_SESSION['reg_errors'] = ['general' => $errors['general']];
                header('Location: ' . $signup_url_rd, true, 302);
                exit();
            }
        }
    }
    
    // Store old input for form repopulation
    $old_input = [
        'full_name' => $_POST['full_name'] ?? '',
        'phone' => $_POST['phone'] ?? '',
        'email' => $_POST['email'] ?? '',
        'role' => $_POST['role'] ?? 'customer'
    ];

    // Extract and sanitize inputs
    $full_name = trim($_POST['full_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $agree_terms = isset($_POST['agree_terms']) && $_POST['agree_terms'] == 1;
    $role = $_POST['role'] ?? 'customer';

    // ─────────────────────────────────────────────────────────
    // Validation
    // ─────────────────────────────────────────────────────────
    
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

    // ─────────────────────────────────────────────────────────
    // Insert user if validation passed
    // ─────────────────────────────────────────────────────────
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $created_at = date('Y-m-d H:i:s');

        $insert_stmt = $mysqli->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)'
        );

        if ($insert_stmt) {
            $insert_stmt->bind_param('ssssss', $full_name, $email, $phone, $hashed_password, $role, $created_at);

            if ($insert_stmt->execute()) {
                $user_id = $mysqli->insert_id;
                $token = bin2hex(random_bytes(32));

                // Store in session
                $_SESSION['kl_user'] = [
                    'id' => $user_id,
                    'full_name' => $full_name,
                    'email' => $email,
                    'role' => $role
                ];
                $_SESSION['kl_token'] = $token;
                $_SESSION['success_message'] = 'Account created successfully! Please sign in.';

                // ✅ REDIRECT TO SIGNIN (not dashboard)
                if ($expects_json) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'message' => 'Account created successfully!',
                        'redirect' => $signin_url_rd
                    ]);
                    exit();
                } else {
                    // 302 redirect - tells browser to fetch next page, then sign in
                    header('Location: ' . $signin_url_rd, true, 302);
                    exit();
                }
            } else {
                $errors['general'] = 'Error creating account: ' . $mysqli->error;
            }
            $insert_stmt->close();
        } else {
            $errors['general'] = 'Database error: ' . $mysqli->error;
        }
    }

    if (!empty($errors)) {
        if ($expects_json) {
            header('Content-Type: application/json');
            http_response_code(422);
            echo json_encode([
                'success' => false,
                'errors' => $errors
            ]);
            exit();
        } else {
            // Store errors in session and redirect back to signup (keeping the redirect target)
            $_SESSION['reg_errors'] = $errors;
            $_SESSION['reg_old'] = $old_input;
            header('Location: ' . $signup_url_rd, true, 302);
            exit();
        }
    }
}

// ═══════════════════════════════════════════════════════════════
// Retrieve errors from session if returning from form
// ═══════════════════════════════════════════════════════════════
if (isset($_SESSION['reg_errors'])) {
    $errors = $_SESSION['reg_errors'];
    $old_input = $_SESSION['reg_old'] ?? [];
    unset($_SESSION['reg_errors']);
    unset($_SESSION['reg_old']);
}
?>
