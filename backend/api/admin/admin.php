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
        $stmt = $mysqli->prepare('SELECT id, full_name, email, role, profile_picture, is_suspended, created_at FROM users ORDER BY id DESC LIMIT ?');
    if (!$stmt) return [];
    $stmt->bind_param('i', $limit);
    $rows = admin_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function admin_get_verification_queue(mysqli $mysqli, int $limit = 100): array
{
    $combined = [];

    // 1. Get pending verifications from verifications table (if it exists)
    $res = $mysqli->query("SHOW TABLES LIKE 'verifications'");
    if ($res && $res->num_rows > 0) {
        $stmt = $mysqli->prepare('SELECT v.id, v.user_id, v.type, v.status, v.documents, COALESCE(u.full_name, "") AS full_name FROM verifications v LEFT JOIN users u ON u.id = v.user_id WHERE v.status = ? ORDER BY v.id DESC LIMIT ?');
        $status = 'pending';
        $stmt->bind_param('si', $status, $limit);
        $rows = admin_fetch_all($stmt);
        $stmt->close();
        foreach ($rows as $row) {
            $row['source'] = 'verification';
            $combined[] = $row;
        }
    }

    // 2. Get pending services (status = 'pending') that need admin approval
    if ($mysqli->query("SHOW TABLES LIKE 'services'")->num_rows > 0) {
        $has_status = false;
        $scol = $mysqli->query("SHOW COLUMNS FROM `services` LIKE 'status'");
        if ($scol && $scol->num_rows > 0) $has_status = true;

        if ($has_status) {
            $stmt = $mysqli->prepare(
                "SELECT s.id AS service_id, s.id AS item_id, 'service' AS type, s.status AS status,
                        COALESCE(s.name, s.title, s.service_name, 'Unnamed Service') AS service_name,
                        COALESCE(u.full_name, 'Provider') AS provider_name,
                        s.provider_id AS user_id,
                        s.price, s.description,
                        '' AS documents
                 FROM services s
                 LEFT JOIN users u ON u.id = s.provider_id
                 WHERE s.status = 'pending'
                 ORDER BY s.id DESC
                 LIMIT ?"
            );
            if ($stmt) {
                $stmt->bind_param('i', $limit);
                $service_rows = admin_fetch_all($stmt);
                $stmt->close();
                foreach ($service_rows as $sr) {
                    $sr['source'] = 'service';
                    $combined[] = $sr;
                }
            }
        }
    }

    // 3. Fallback: get unverified providers (if no verifications or services tables)
    if (empty($combined)) {
        $role = 'provider';
        $colres = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_verified'");
        $has_is_verified = $colres && $colres->num_rows > 0;

        if ($has_is_verified) {
            $stmt = $mysqli->prepare('SELECT id AS user_id, "profile" AS type, "pending" AS status, full_name FROM users WHERE role = ? AND (is_verified = 0 OR is_verified IS NULL) ORDER BY id DESC LIMIT ?');
        } else {
            $stmt = $mysqli->prepare('SELECT id AS user_id, "profile" AS type, "pending" AS status, full_name FROM users WHERE role = ? ORDER BY id DESC LIMIT ?');
        }
        if ($stmt) {
            $stmt->bind_param('si', $role, $limit);
            $rows = admin_fetch_all($stmt);
            $stmt->close();
            foreach ($rows as $row) {
                $row['source'] = 'user';
                $combined[] = $row;
            }
        }
    }

    return $combined;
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

        if ($action === 'user_suspend') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $suspend = isset($_POST['suspend']) ? (int)$_POST['suspend'] : 0;
        if ($user_id > 0) {
            // `is_suspended` is the platform's deactivation flag on the users table.
            $colres = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_suspended'");
            if ($colres && $colres->num_rows > 0) {
                $stmt = $mysqli->prepare('UPDATE users SET is_suspended = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('ii', $suspend, $user_id);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['success_message'] = $suspend ? 'User suspended — they can no longer log in.' : 'User reactivated.';
                }
            } else {
                $_SESSION['success_message'] = 'User suspend not supported: missing is_suspended column.';
            }
        }
    }

        if ($action === 'user_delete') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        // Never allow an admin to delete their own account.
        if ($user_id > 0 && $user_id !== $admin_id) {
            try {
                $mysqli->query('START TRANSACTION');
                // Remove dependents first — several tables use RESTRICT foreign keys on
                // users, which would otherwise block the user row from being deleted.
                // Each statement is guarded against missing tables; the whole block is
                // wrapped in try/catch so any unexpected FK violation rolls back safely.
                if ($mysqli->query("SHOW TABLES LIKE 'services'")->num_rows > 0)
                    $mysqli->query("DELETE FROM services WHERE provider_id = $user_id");
                if ($mysqli->query("SHOW TABLES LIKE 'provider_profiles'")->num_rows > 0)
                    $mysqli->query("DELETE FROM provider_profiles WHERE user_id = $user_id");
                if ($mysqli->query("SHOW TABLES LIKE 'reviews'")->num_rows > 0)
                    $mysqli->query("DELETE FROM reviews WHERE reviewer_id = $user_id OR reviewee_id = $user_id");
                if ($mysqli->query("SHOW TABLES LIKE 'messages'")->num_rows > 0)
                    $mysqli->query("DELETE FROM messages WHERE from_user_id = $user_id OR to_user_id = $user_id");
                if ($mysqli->query("SHOW TABLES LIKE 'bookings'")->num_rows > 0)
                    $mysqli->query("DELETE FROM bookings WHERE provider_id = $user_id OR customer_id = $user_id");
                if ($mysqli->query("SHOW TABLES LIKE 'payments'")->num_rows > 0)
                    $mysqli->query("DELETE FROM payments WHERE provider_id = $user_id OR customer_id = $user_id");

                $del = $mysqli->query("DELETE FROM users WHERE id = $user_id");
                if ($del && $del->affected_rows > 0) {
                    $mysqli->query('COMMIT');
                    $_SESSION['success_message'] = 'User deleted.';
                } else {
                    $mysqli->query('ROLLBACK');
                    $_SESSION['success_message'] = 'Could not delete this user: they are referenced by other records. Suspend them instead.';
                }
            } catch (\mysqli_sql_exception $e) {
                $mysqli->query('ROLLBACK');
                $_SESSION['success_message'] = 'Could not delete this user: ' . $e->getMessage();
            }
        } else {
            $_SESSION['success_message'] = 'Cannot delete that user.';
        }
    }

    if ($action === 'verify_user') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $approve = isset($_POST['approve']);
        if ($user_id > 0) {
            $status = $approve ? 'approved' : 'rejected';

            // Keep the verifications table in sync if it exists. Some pending
            // items (the "profile" fallback ones sourced straight from users)
            // have no row here yet — a blind UPDATE would silently affect 0
            // rows, so check first and insert if needed.
            if ($mysqli->query("SHOW TABLES LIKE 'verifications'")->num_rows > 0) {
                $check = $mysqli->prepare('SELECT id FROM verifications WHERE user_id = ? LIMIT 1');
                $check->bind_param('i', $user_id);
                $check->execute();
                $has_row = $check->get_result()->num_rows > 0;
                $check->close();

                if ($has_row) {
                    $stmt = $mysqli->prepare('UPDATE verifications SET status = ? WHERE user_id = ?');
                    $stmt->bind_param('si', $status, $user_id);
                } else {
                    $stmt = $mysqli->prepare("INSERT INTO verifications (user_id, type, status, documents) VALUES (?, 'profile', ?, '[]')");
                    $stmt->bind_param('is', $user_id, $status);
                }
                if ($stmt) {
                    $stmt->execute();
                    $stmt->close();
                }
            }

            // Always sync the flag that the "profile" fallback query actually
            // filters on (see admin_get_verification_queue step 3). Without
            // this, profile-sourced items keep reappearing as pending no
            // matter how many times they're approved.
            $colres = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_verified'");
            if ($colres && $colres->num_rows > 0) {
                $isv = $approve ? 1 : 0;
                $stmt2 = $mysqli->prepare('UPDATE users SET is_verified = ? WHERE id = ?');
                if ($stmt2) {
                    $stmt2->bind_param('ii', $isv, $user_id);
                    $stmt2->execute();
                    $stmt2->close();
                }
            }

            $_SESSION['success_message'] = $approve ? 'Provider verified.' : 'Provider rejected.';
        }
    }

    if ($action === 'verify_service') {
        $service_id = (int)($_POST['service_id'] ?? 0);
        $approve = isset($_POST['approve']);
        if ($service_id > 0 && $mysqli->query("SHOW TABLES LIKE 'services'")->num_rows > 0) {
            $has_status = false;
            $scol = $mysqli->query("SHOW COLUMNS FROM `services` LIKE 'status'");
            if ($scol && $scol->num_rows > 0) $has_status = true;

            $has_is_active = false;
            $acol = $mysqli->query("SHOW COLUMNS FROM `services` LIKE 'is_active'");
            if ($acol && $acol->num_rows > 0) $has_is_active = true;

            if ($has_status) {
                $new_status = $approve ? 'active' : 'rejected';
                $stmt = $mysqli->prepare('UPDATE services SET status = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('si', $new_status, $service_id);
                    $stmt->execute();
                    $stmt->close();
                    if ($has_is_active) {
                        $new_active = $approve ? 1 : 0;
                        $stmt2 = $mysqli->prepare('UPDATE services SET is_active = ? WHERE id = ?');
                        if ($stmt2) {
                            $stmt2->bind_param('ii', $new_active, $service_id);
                            $stmt2->execute();
                            $stmt2->close();
                        }
                    }
                    $_SESSION['success_message'] = $approve ? 'Service approved and is now visible to customers.' : 'Service has been rejected.';
                }
            } elseif ($has_is_active) {
                $new_active = $approve ? 1 : 0;
                $stmt = $mysqli->prepare('UPDATE services SET is_active = ? WHERE id = ?');
                if ($stmt) {
                    $stmt->bind_param('ii', $new_active, $service_id);
                    $stmt->execute();
                    $stmt->close();
                    $_SESSION['success_message'] = $approve ? 'Service approved.' : 'Service rejected.';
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