<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../../router/Router.php';

function customer_require_customer(): array
{
    if (!isset($_SESSION['kl_user'])) {
        header('Location: ' . Router::makeSignInUrl(Router::getRouteMap()['customer.dashboard']));
        exit();
    }

    if (($_SESSION['kl_user']['role'] ?? '') !== 'customer') {
        header('Location: ' . Router::makeRedirectUrl(Router::getRoleDashboard($_SESSION['kl_user']['role'] ?? null)));
        exit();
    }

    return $_SESSION['kl_user'];
}

function customer_table_exists(mysqli $mysqli, string $table): bool
{
    $stmt = $mysqli->prepare('SHOW TABLES LIKE ?');
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $table);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $exists;
}

function customer_column_exists(mysqli $mysqli, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    $stmt = $mysqli->prepare('SHOW COLUMNS FROM `' . $mysqli->real_escape_string($table) . '` LIKE ?');
    if (!$stmt) {
        return $cache[$key] = false;
    }
    $stmt->bind_param('s', $column);
    $stmt->execute();
    $stmt->store_result();
    $exists = $stmt->num_rows > 0;
    $stmt->close();
    return $cache[$key] = $exists;
}

function customer_fetch_all(mysqli_stmt $stmt): array
{
    $stmt->execute();
    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function customer_money(float $amount): string
{
    return 'Ksh ' . number_format($amount);
}

function customer_get_user(mysqli $mysqli, int $customer_id): array
{
    $stmt = $mysqli->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->bind_param('i', $customer_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows[0] ?? [];
}

function customer_get_bookings(mysqli $mysqli, int $customer_id, int $limit = 30): array
{
    if (!customer_table_exists($mysqli, 'bookings')) {
        return [];
    }

    $time_col = customer_column_exists($mysqli, 'bookings', 'booking_time') ? ', b.booking_time' : ", NULL AS booking_time";
    $created_col = customer_column_exists($mysqli, 'bookings', 'created_at') ? 'b.created_at' : 'b.booking_date';
    $stmt = $mysqli->prepare(
        "SELECT b.id, b.booking_date{$time_col}, b.status, b.total_amount, b.payment_status,
                COALESCE(u.full_name, 'Provider') AS provider_name
         FROM bookings b
         LEFT JOIN users u ON u.id = b.provider_id
         WHERE b.customer_id = ?
         ORDER BY {$created_col} DESC
         LIMIT ?"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('ii', $customer_id, $limit);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function customer_get_saved(mysqli $mysqli, int $customer_id): array
{
    if (!customer_table_exists($mysqli, 'saved')) {
        return [];
    }

    $stmt = $mysqli->prepare("SELECT s.id, s.service_id, COALESCE(v.name, v.title, v.service_name, 'Service') AS service_name FROM saved s LEFT JOIN services v ON v.id = s.service_id WHERE s.customer_id = ? ORDER BY s.id DESC LIMIT 50");
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $customer_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function customer_get_messages(mysqli $mysqli, int $customer_id): array
{
    if (!customer_table_exists($mysqli, 'messages')) {
        return [];
    }

    $body_column = customer_column_exists($mysqli, 'messages', 'message') ? 'message' : 'body';
    $created_column = customer_column_exists($mysqli, 'messages', 'created_at') ? 'm.created_at' : 'm.id';
    $stmt = $mysqli->prepare(
        "SELECT m.id, m.sender_id, m.receiver_id, m.{$body_column} AS message, {$created_column} AS created_at,
                COALESCE(u.full_name, 'Provider') AS provider_name
         FROM messages m
         LEFT JOIN users u ON u.id = IF(m.sender_id = ?, m.receiver_id, m.sender_id)
         WHERE m.sender_id = ? OR m.receiver_id = ?
         ORDER BY {$created_column} DESC
         LIMIT 30"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('iii', $customer_id, $customer_id, $customer_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function customer_get_reviews(mysqli $mysqli, int $customer_id): array
{
    if (!customer_table_exists($mysqli, 'reviews')) {
        return [];
    }

    $stmt = $mysqli->prepare(
        "SELECT r.id, r.rating, COALESCE(r.comment, r.review_text) AS comment, COALESCE(u.full_name, 'Provider') AS provider_name, COALESCE(r.created_at, r.id) AS created_at
         FROM reviews r
         LEFT JOIN users u ON u.id = r.provider_id
         WHERE r.reviewer_id = ?
         ORDER BY COALESCE(r.created_at, r.id) DESC
         LIMIT 30"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $customer_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function customer_get_payments(mysqli $mysqli, int $customer_id): array
{
    if (!customer_table_exists($mysqli, 'payments')) {
        return [];
    }
    $stmt = $mysqli->prepare("SELECT * FROM payments WHERE customer_id = ? ORDER BY COALESCE(created_at, id) DESC LIMIT 30");
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $customer_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function customer_get_analytics(mysqli $mysqli, int $customer_id): array
{
    $data = [
        'bookings' => 0,
        'upcoming' => 0,
        'past' => 0,
        'spent' => 0.0,
    ];

    if (customer_table_exists($mysqli, 'bookings')) {
        $stmt = $mysqli->prepare("SELECT COUNT(*) AS bookings, SUM(payment_status = 'paid') AS paid_count, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END),0) AS spent FROM bookings WHERE customer_id = ?");
        if ($stmt) {
            $stmt->bind_param('i', $customer_id);
            $rows = customer_fetch_all($stmt);
            $stmt->close();
            if (!empty($rows[0])) {
                $data['bookings'] = (int) $rows[0]['bookings'];
                $data['spent'] = (float) $rows[0]['spent'];
            }
        }
    }

    return $data;
}

function customer_handle_post(mysqli $mysqli, int $customer_id): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'save_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        if ($full_name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if (customer_column_exists($mysqli, 'users', 'phone')) {
                $stmt = $mysqli->prepare('UPDATE users SET full_name = ?, email = ?, phone = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('sssi', $full_name, $email, $phone, $customer_id);
                }
            } else {
                $stmt = $mysqli->prepare('UPDATE users SET full_name = ?, email = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('ssi', $full_name, $email, $customer_id);
                }
            }
            if ($stmt && $stmt->execute()) {
                $_SESSION['kl_user']['full_name'] = $full_name;
                $_SESSION['kl_user']['email'] = $email;
                $_SESSION['success_message'] = 'Profile updated successfully.';
            }
            if ($stmt) {
                $stmt->close();
            }
        }
    }
}

function customer_bootstrap(string $active_page): array
{
    global $mysqli;

    $user = customer_require_customer();
    $customer_id = (int) $user['id'];
    customer_handle_post($mysqli, $customer_id);

    return [
        'mysqli' => $mysqli,
        'user' => $_SESSION['kl_user'],
        'customer_id' => $customer_id,
        'active_page' => $active_page,
        'profile' => customer_get_user($mysqli, $customer_id),
        'analytics' => customer_get_analytics($mysqli, $customer_id),
    ];
}
