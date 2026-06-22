<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../../../router/Router.php';

// Check if user is logged in
if (!isset($_SESSION['kl_user'])) {
    header('Location: ' . Router::makeSignInUrl(Router::getRouteMap()['auth.dashboard']));
    exit();
}

// Get user info from session
$user     = $_SESSION['kl_user'];
$user_id  = (int) $user['id'];
$full_name = $user['full_name'];
$email    = $user['email'];
$role     = $user['role']; // 'admin', 'customer', 'provider'

// Require database connection
require_once __DIR__ . '/../../config/database.php';

// ===== ROLE-BASED DASHBOARD DATA =====
$dashboard_data = [];

if ($role === 'admin') {
    // Total users
    $res = $mysqli->query("SELECT COUNT(*) AS count FROM users");
    $dashboard_data['total_users'] = $res ? (int)$res->fetch_assoc()['count'] : 0;

    // Total bookings
    $res = $mysqli->query("SELECT COUNT(*) AS count FROM bookings");
    $dashboard_data['total_bookings'] = $res ? (int)$res->fetch_assoc()['count'] : 0;

    // Total providers
    $res = $mysqli->query("SELECT COUNT(*) AS count FROM users WHERE role = 'provider'");
    $dashboard_data['total_providers'] = $res ? (int)$res->fetch_assoc()['count'] : 0;

    // Total customers
    $res = $mysqli->query("SELECT COUNT(*) AS count FROM users WHERE role = 'customer'");
    $dashboard_data['total_customers'] = $res ? (int)$res->fetch_assoc()['count'] : 0;

    // Open disputes
    $res = $mysqli->query("SELECT COUNT(*) AS count FROM disputes WHERE status = 'open'");
    $dashboard_data['open_disputes'] = $res ? (int)$res->fetch_assoc()['count'] : 0;

    // Recent users (last 5)
    $res = $mysqli->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    $dashboard_data['recent_users'] = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];

    // Revenue from paid bookings
    $res = $mysqli->query("SELECT COALESCE(SUM(total_amount), 0) AS total FROM bookings WHERE payment_status = 'paid'");
    $dashboard_data['total_revenue'] = $res ? (float)$res->fetch_assoc()['total'] : 0;

} elseif ($role === 'provider') {
    // Active (accepted/pending) bookings
    $stmt = $mysqli->prepare("SELECT COUNT(*) AS count FROM bookings WHERE provider_id = ? AND status IN ('pending','accepted')");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['active_jobs'] = (int)$stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    // Completed bookings
    $stmt = $mysqli->prepare("SELECT COUNT(*) AS count FROM bookings WHERE provider_id = ? AND status = 'completed'");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['completed_jobs'] = (int)$stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    // Earnings (paid bookings)
    $stmt = $mysqli->prepare("SELECT COALESCE(SUM(total_amount), 0) AS total FROM bookings WHERE provider_id = ? AND payment_status = 'paid'");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['earnings'] = (float)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Average rating
    $stmt = $mysqli->prepare("SELECT COALESCE(AVG(rating), 0) AS avg_rating FROM reviews WHERE reviewee_id = ?");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['rating'] = round((float)$stmt->get_result()->fetch_assoc()['avg_rating'], 1);
    $stmt->close();

    // Recent bookings (last 5)
    $stmt = $mysqli->prepare(
        "SELECT b.id, b.booking_date, b.booking_time, b.status, b.total_amount,
                u.full_name AS customer_name
         FROM bookings b
         JOIN users u ON u.id = b.customer_id
         WHERE b.provider_id = ?
         ORDER BY b.created_at DESC LIMIT 5"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['recent_bookings'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} elseif ($role === 'customer') {
    // Active requests
    $stmt = $mysqli->prepare("SELECT COUNT(*) AS count FROM bookings WHERE customer_id = ? AND status IN ('pending','accepted')");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['active_requests'] = (int)$stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    // Completed jobs
    $stmt = $mysqli->prepare("SELECT COUNT(*) AS count FROM bookings WHERE customer_id = ? AND status = 'completed'");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['completed_jobs'] = (int)$stmt->get_result()->fetch_assoc()['count'];
    $stmt->close();

    // Total spent
    $stmt = $mysqli->prepare("SELECT COALESCE(SUM(total_amount), 0) AS total FROM bookings WHERE customer_id = ? AND payment_status = 'paid'");
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['total_spent'] = (float)$stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // Recent bookings (last 5)
    $stmt = $mysqli->prepare(
        "SELECT b.id, b.booking_date, b.booking_time, b.status, b.total_amount,
                u.full_name AS provider_name
         FROM bookings b
         JOIN users u ON u.id = b.provider_id
         WHERE b.customer_id = ?
         ORDER BY b.created_at DESC LIMIT 5"
    );
    $stmt->bind_param('i', $user_id);
    $stmt->execute();
    $dashboard_data['recent_bookings'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
