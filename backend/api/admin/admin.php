<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../../router/Router.php';

function admin_require_admin(): array
{
    if (!isset($_SESSION['kl_user'])) {
        header('Location: ' . Router::makeSignInUrl());
        exit();
    }

    if (($_SESSION['kl_user']['role'] ?? '') !== 'admin') {
        header('Location: ' . Router::makeRedirectUrl(Router::getRoleDashboard($_SESSION['kl_user']['role'] ?? null)));
        exit();
    }

    return $_SESSION['kl_user'];
}

function admin_fetch_all(mysqli_stmt $stmt): array
{
    if (!$stmt->execute()) {
        return [];
    }
    $res = $stmt->get_result();
    return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
}

function admin_get_users(mysqli $mysqli, int $limit = 200): array
{
    if (!in_array('users', array_column($mysqli->query("SHOW TABLES")->fetch_all(MYSQLI_NUM), 0), true)) {
        return [];
    }
    $stmt = $mysqli->prepare('SELECT id, full_name, email, role, profile_picture, created_at FROM users ORDER BY id DESC LIMIT ?');
    if (!$stmt) return [];
    $stmt->bind_param('i', $limit);
    $rows = admin_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function admin_get_verification_queue(mysqli $mysqli, int $limit = 100): array
{
    // If there's a verification table, use it; otherwise, use users with is_verified flag
    $has_table = false;
    $res = $mysqli->query("SHOW TABLES LIKE 'verifications'");
    if ($res && $res->num_rows > 0) $has_table = true;

    if ($has_table) {
        $stmt = $mysqli->prepare('SELECT v.id, v.user_id, v.type, v.status, COALESCE(u.full_name, "") AS full_name FROM verifications v LEFT JOIN users u ON u.id = v.user_id WHERE v.status = ? ORDER BY v.id DESC LIMIT ?');
        $status = 'pending';
        $stmt->bind_param('si', $status, $limit);
        $rows = admin_fetch_all($stmt);
        $stmt->close();
        return $rows;
    }

    // Fallback: look for users with is_verified = 0 and role=provider if column exists
    $role = 'provider';
    $has_is_verified = false;
    $colres = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_verified'");
    if ($colres && $colres->num_rows > 0) $has_is_verified = true;

    if ($has_is_verified) {
        $stmt = $mysqli->prepare('SELECT id AS id, id AS user_id, "profile" AS type, "pending" AS status, full_name FROM users WHERE role = ? AND (is_verified = 0 OR is_verified IS NULL) ORDER BY id DESC LIMIT ?');
    } else {
        // Column not present: return providers (treat all as pending)
        $stmt = $mysqli->prepare('SELECT id AS id, id AS user_id, "profile" AS type, "pending" AS status, full_name FROM users WHERE role = ? ORDER BY id DESC LIMIT ?');
    }
    $stmt->bind_param('si', $role, $limit);
    $rows = admin_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function admin_get_revenue_stats(mysqli $mysqli): array
{
    $data = ['total_revenue' => 0, 'paid_bookings' => 0, 'pending_payouts' => 0];
    if ($mysqli->query("SHOW TABLES LIKE 'payments'")->num_rows > 0) {
        $stmt = $mysqli->prepare('SELECT COALESCE(SUM(amount),0) AS total_revenue, COUNT(*) AS paid_bookings FROM payments WHERE status = ?');
        $s = 'completed';
        $stmt->bind_param('s', $s);
        $rows = admin_fetch_all($stmt);
        $stmt->close();
        if (!empty($rows[0])) {
            $data['total_revenue'] = (float)$rows[0]['total_revenue'];
            $data['paid_bookings'] = (int)$rows[0]['paid_bookings'];
        }
    }

    return $data;
}

function admin_handle_post(mysqli $mysqli, int $admin_id): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
    $action = $_POST['action'] ?? '';

    if ($action === 'user_toggle_active') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $active = isset($_POST['active']) ? (int)$_POST['active'] : 0;
        if ($user_id > 0) {
            // Ensure the column exists before attempting to update it
            $colres = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_active'");
            if ($colres && $colres->num_rows > 0) {
                $stmt = $mysqli->prepare('UPDATE users SET is_active = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('ii', $active, $user_id);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['success_message'] = 'User updated.';
                }
            } else {
                $_SESSION['success_message'] = 'User active toggle not supported: missing is_active column.';
            }
        }
    }

    if ($action === 'verify_user') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $approve = isset($_POST['approve']);
        if ($user_id > 0) {
            // update verifications table if exists
            if ($mysqli->query("SHOW TABLES LIKE 'verifications'")->num_rows > 0) {
                $status = $approve ? 'approved' : 'rejected';
                $stmt = $mysqli->prepare('UPDATE verifications SET status = ? WHERE user_id = ?');
                if ($stmt) {
                    $stmt->bind_param('si', $status, $user_id);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['success_message'] = 'Verification updated.';
                }
            } else {
                // fallback: set is_verified on users
                $isv = $approve ? 1 : 0;
                $stmt = $mysqli->prepare('UPDATE users SET is_verified = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('ii', $isv, $user_id);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['success_message'] = 'User verification updated.';
                }
            }
        }
    }
}

function admin_bootstrap(string $active_page): array
{
    global $mysqli;
    $user = admin_require_admin();
    $admin_id = (int)$user['id'];
    admin_handle_post($mysqli, $admin_id);

    return [
        'mysqli' => $mysqli,
        'user' => $_SESSION['kl_user'],
        'active_page' => $active_page,
        'profile' => [],
    ];
}

?>
