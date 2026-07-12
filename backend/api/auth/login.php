<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../../router/Router.php';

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

$expects_json = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false
                || isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                || $_SERVER['REQUEST_METHOD'] === 'POST' && strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false;

$errors    = [];
$old_input = [];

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
                $_SESSION['login_errors'] = $errors;
                header('Location: ' . Router::makeSignInUrl($redirect_path));
                exit();
            }
        }
    }

    $input = [];
    if (strpos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $input = $_POST;
    }

    $email    = trim($input['email'] ?? '');
    $password = $input['password'] ?? '';
    $remember = isset($input['remember']) ? (bool)$input['remember'] : false;
    $redirect_input = $input['redirect'] ?? '';
    $redirect_path = Router::resolve($redirect_input);

    $old_input = [
        'email'    => $email,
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
        error_log("KL_LOGIN: email=" . $email . " method=" . $_SERVER['REQUEST_METHOD']);
        $login_stmt = $mysqli->prepare('SELECT id, full_name, email, role, password_hash FROM users WHERE email = ? LIMIT 1');

        if ($login_stmt) {
            $login_stmt->bind_param('s', $email);
            $login_stmt->execute();
            $login_stmt->store_result();

            if ($login_stmt->num_rows > 0) {
                $login_stmt->bind_result($user_id, $full_name, $db_email, $role, $hashed_password);
                $login_stmt->fetch();
                error_log("KL_LOGIN: found id=$user_id role=$role hash_len=" . strlen($hashed_password));

                if (password_verify($password, $hashed_password)) {
                    error_log("KL_LOGIN: password_verify PASS");

                    // ===== SET SESSION =====
                    $_SESSION['kl_user'] = [
                        'id'        => $user_id,
                        'full_name' => $full_name,
                        'email'     => $db_email,
                        'role'      => $role
                    ];

                    $token = bin2hex(random_bytes(32));
                    $_SESSION['kl_token'] = $token;

                    // ===== REMEMBER ME =====
                    if ($remember) {
                        $cookie_time = time() + (30 * 24 * 60 * 60);
                        setcookie('kl_remember', $token, $cookie_time, '/', '', false, true);
                    }

                    // ===== REDIRECT TARGET =====
                    $redirect = $redirect_path ?: Router::getRoleDashboard($role);
                    $encoded_redirect = Router::makeRedirectUrl($redirect);

                    if ($expects_json) {
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => true,
                            'message' => 'Login successful.',
                            'data'    => [
                                'token'    => $token,
                                'user'     => $_SESSION['kl_user'],
                                'redirect' => $encoded_redirect
                            ]
                        ]);
                        exit();
                    } else {
                        $_SESSION['success_message'] = 'Welcome back, ' . $full_name . '!';
                        header('Location: ' . $encoded_redirect);
                        exit();
                    }

                } else {
                    error_log("KL_LOGIN: password_verify FAIL");
                    $errors['password'] = 'email or Password is incorrect.';
                }
            } else {
                error_log("KL_LOGIN: no user found");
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
                'errors'  => $errors
            ]);
            exit();
        } else {
            $_SESSION['login_errors'] = $errors;
            $_SESSION['login_old']    = $old_input;
            header('Location: ' . Router::makeSignInUrl($redirect_path));
            exit();
        }
    }
}

// Retrieve errors/old input from session if returning from form submission
if (isset($_SESSION['login_errors'])) {
    $errors    = $_SESSION['login_errors'];
    $old_input = $_SESSION['login_old'] ?? [];
    unset($_SESSION['login_errors'], $_SESSION['login_old']);
}
?>