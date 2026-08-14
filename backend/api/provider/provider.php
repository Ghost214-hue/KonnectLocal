<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../../router/Router.php';

function provider_require_provider(): array
{
    if (!isset($_SESSION['kl_user'])) {
        header('Location: ' . Router::makeSignInUrl(Router::getRouteMap()['provider.dashboard']));
        exit();
    }

    if (($_SESSION['kl_user']['role'] ?? '') !== 'provider') {
        header('Location: ' . Router::makeRedirectUrl(Router::getRoleDashboard($_SESSION['kl_user']['role'] ?? null)));
        exit();
    }

    return $_SESSION['kl_user'];
}

function provider_table_exists(mysqli $mysqli, string $table): bool
{
    static $cache = [];
    if (array_key_exists($table, $cache)) {
        return $cache[$table];
    }

    $stmt = $mysqli->prepare(
        'SELECT COUNT(*) AS found
         FROM information_schema.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );
    if (!$stmt) {
        return $cache[$table] = false;
    }

    $stmt->bind_param('s', $table);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $exists = (int) ($row['found'] ?? 0) > 0;
    $stmt->close();

    return $cache[$table] = $exists;
}

function provider_column_exists(mysqli $mysqli, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    if (!provider_table_exists($mysqli, $table)) {
        return $cache[$key] = false;
    }

    $stmt = $mysqli->prepare(
        'SELECT COUNT(*) AS found
         FROM information_schema.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
    );
    if (!$stmt) {
        return $cache[$key] = false;
    }

    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $exists = (int) ($row['found'] ?? 0) > 0;
    $stmt->close();

    return $cache[$key] = $exists;
}

function provider_first_existing_column(mysqli $mysqli, string $table, array $columns): ?string
{
    foreach ($columns as $column) {
        if (provider_column_exists($mysqli, $table, $column)) {
            return $column;
        }
    }

    return null;
}

function provider_sql_column(mysqli $mysqli, string $table, string $alias, array $columns, string $as, string $fallback = "''"): string
{
    $column = provider_first_existing_column($mysqli, $table, $columns);
    if ($column === null) {
        return "{$fallback} AS {$as}";
    }

    return "{$alias}.`{$column}` AS {$as}";
}

function provider_fetch_all(mysqli_stmt $stmt): array
{
    if (!$stmt->execute()) {
        return [];
    }

    $result = $stmt->get_result();
    return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
}

function provider_status_pill(string $status): string
{
    return in_array($status, ['pending', 'accepted', 'completed', 'rejected', 'disputed'], true)
        ? 'pill-' . $status
        : 'pill-pending';
}

function provider_money(float $amount): string
{
    return 'Ksh ' . number_format($amount, $amount == floor($amount) ? 0 : 2);
}

function provider_get_user(mysqli $mysqli, int $provider_id): array
{
    if (!provider_table_exists($mysqli, 'users')) {
        return $_SESSION['kl_user'] ?? [];
    }

    $stmt = $mysqli->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return $_SESSION['kl_user'] ?? [];
    }

    $stmt->bind_param('i', $provider_id);
    $rows = provider_fetch_all($stmt);
    $stmt->close();

    return $rows[0] ?? ($_SESSION['kl_user'] ?? []);
}

function provider_get_bookings(mysqli $mysqli, int $provider_id, int $limit = 30): array
{
    if (!provider_table_exists($mysqli, 'bookings') || !provider_column_exists($mysqli, 'bookings', 'provider_id')) {
        return [];
    }

    $booking_date = provider_sql_column($mysqli, 'bookings', 'b', ['booking_date', 'scheduled_date', 'date', 'created_at'], 'booking_date', 'NULL');
    $booking_time = provider_sql_column($mysqli, 'bookings', 'b', ['booking_time', 'scheduled_time', 'time'], 'booking_time', 'NULL');
    $status = provider_sql_column($mysqli, 'bookings', 'b', ['status'], 'status', "'pending'");
    $total_amount = provider_sql_column($mysqli, 'bookings', 'b', ['total_amount', 'amount', 'price'], 'total_amount', '0');
    $payment_status = provider_sql_column($mysqli, 'bookings', 'b', ['payment_status'], 'payment_status', "'unpaid'");
    $customer_id = provider_first_existing_column($mysqli, 'bookings', ['customer_id', 'user_id']);
    $order_column = provider_first_existing_column($mysqli, 'bookings', ['created_at', 'booking_date', 'scheduled_date', 'id']) ?? 'id';

    // include customer profile picture if available
    if (provider_table_exists($mysqli, 'users') && provider_column_exists($mysqli, 'users', 'profile_picture')) {
        $customer_select = "COALESCE(u.full_name, 'Customer') AS customer_name, COALESCE(u.email, '') AS customer_email, COALESCE(u.profile_picture, '') AS customer_picture";
    } else {
        $customer_select = "'Customer' AS customer_name, '' AS customer_email, '' AS customer_picture";
    }
    $join = '';
    if ($customer_id !== null && provider_table_exists($mysqli, 'users')) {
        $customer_picture = provider_column_exists($mysqli, 'users', 'profile_picture') ? "COALESCE(u.profile_picture, '') AS customer_picture" : "'' AS customer_picture";
        $customer_select = "b.`{$customer_id}` AS customer_id, COALESCE(u.full_name, 'Customer') AS customer_name, COALESCE(u.email, '') AS customer_email, {$customer_picture}";
        $join = "LEFT JOIN users u ON u.id = b.`{$customer_id}`";
    } else {
        $customer_select = "NULL AS customer_id, {$customer_select}";
    }

    $stmt = $mysqli->prepare(
        "SELECT b.id, {$booking_date}, {$booking_time}, {$status}, {$total_amount}, {$payment_status},
                {$customer_select}
         FROM bookings b
         {$join}
         WHERE b.provider_id = ?
         ORDER BY b.`{$order_column}` DESC
         LIMIT ?"
    );
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('ii', $provider_id, $limit);
    $rows = provider_fetch_all($stmt);
    $stmt->close();

    return $rows;
}

function provider_get_services(mysqli $mysqli, int $provider_id): array
{
    if (!provider_table_exists($mysqli, 'services')) {
        return [];
    }

    $provider_column = provider_first_existing_column($mysqli, 'services', ['provider_id', 'user_id']);
    if ($provider_column === null) {
        return [];
    }

    $order_column = provider_first_existing_column($mysqli, 'services', ['created_at', 'id']) ?? $provider_column;
    $stmt = $mysqli->prepare("SELECT * FROM services WHERE `{$provider_column}` = ? ORDER BY `{$order_column}` DESC");
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('i', $provider_id);
    $rows = provider_fetch_all($stmt);
    $stmt->close();

    foreach ($rows as &$row) {
        if (!isset($row['status']) && array_key_exists('is_active', $row)) {
            $row['status'] = (int) $row['is_active'] === 1 ? 'active' : 'inactive';
        }
    }
    unset($row);

    return $rows;
}

function provider_service_value(array $service, array $keys, string $fallback = 'Not set'): string
{
    foreach ($keys as $key) {
        if (isset($service[$key]) && trim((string) $service[$key]) !== '') {
            return (string) $service[$key];
        }
    }

    return $fallback;
}

function provider_get_reviews(mysqli $mysqli, int $provider_id): array
{
    if (!provider_table_exists($mysqli, 'reviews')) {
        return [];
    }

    $reviewee_column = provider_first_existing_column($mysqli, 'reviews', ['reviewee_id', 'provider_id']);
    if ($reviewee_column === null) {
        return [];
    }

    $reviewer_column = provider_first_existing_column($mysqli, 'reviews', ['reviewer_id', 'customer_id', 'user_id']);
    $rating = provider_sql_column($mysqli, 'reviews', 'r', ['rating'], 'rating', '0');
    $comment = provider_sql_column($mysqli, 'reviews', 'r', ['comment', 'review_text', 'message'], 'comment', "''");
    $created = provider_sql_column($mysqli, 'reviews', 'r', ['created_at', 'reviewed_at', 'updated_at', 'id'], 'created_at', 'NULL');
    $order_column = provider_first_existing_column($mysqli, 'reviews', ['created_at', 'reviewed_at', 'updated_at', 'id']) ?? $reviewee_column;

    $customer_select = "'Customer' AS customer_name";
    $join = '';
    if ($reviewer_column !== null && provider_table_exists($mysqli, 'users')) {
        $customer_select = "COALESCE(u.full_name, 'Customer') AS customer_name";
        $join = "LEFT JOIN users u ON u.id = r.`{$reviewer_column}`";
    }

    $stmt = $mysqli->prepare(
        "SELECT r.id, {$rating}, {$comment}, {$created}, {$customer_select}
         FROM reviews r
         {$join}
         WHERE r.`{$reviewee_column}` = ?
         ORDER BY r.`{$order_column}` DESC
         LIMIT 30"
    );
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('i', $provider_id);
    $rows = provider_fetch_all($stmt);
    $stmt->close();

    return $rows;
}

function provider_get_messages(mysqli $mysqli, int $provider_id): array
{
    if (!provider_table_exists($mysqli, 'messages')) {
        return [];
    }

    $sender_column = provider_first_existing_column($mysqli, 'messages', ['sender_id', 'from_user_id']);
    $receiver_column = provider_first_existing_column($mysqli, 'messages', ['receiver_id', 'to_user_id']);
    if ($sender_column === null || $receiver_column === null) {
        return [];
    }

    $message = provider_sql_column($mysqli, 'messages', 'm', ['message', 'body', 'content'], 'message', "''");
    $created = provider_sql_column($mysqli, 'messages', 'm', ['created_at', 'sent_at', 'id'], 'created_at', 'NULL');
    $order_column = provider_first_existing_column($mysqli, 'messages', ['created_at', 'sent_at', 'id']) ?? 'id';

    $customer_select = "'Customer' AS customer_name";
    $join = '';
    if (provider_table_exists($mysqli, 'users')) {
        $customer_select = "COALESCE(u.full_name, 'Customer') AS customer_name";
        $join = "LEFT JOIN users u ON u.id = IF(m.`{$sender_column}` = ?, m.`{$receiver_column}`, m.`{$sender_column}`)";
    }

    $sql = "SELECT m.id, m.`{$sender_column}` AS sender_id, m.`{$receiver_column}` AS receiver_id, {$message}, {$created}, {$customer_select}
            FROM messages m
            {$join}
            WHERE m.`{$sender_column}` = ? OR m.`{$receiver_column}` = ?
            ORDER BY m.`{$order_column}` DESC
            LIMIT 30";
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return [];
    }

    if ($join !== '') {
        $stmt->bind_param('iii', $provider_id, $provider_id, $provider_id);
    } else {
        $stmt->bind_param('ii', $provider_id, $provider_id);
    }

    $rows = provider_fetch_all($stmt);
    $stmt->close();

    return $rows;
}

function provider_get_analytics(mysqli $mysqli, int $provider_id): array
{
    $data = [
        'active_jobs' => 0,
        'completed_jobs' => 0,
        'pending_jobs' => 0,
        'earnings' => 0.0,
        'paid_bookings' => 0,
        'rating' => 0.0,
        'reviews_count' => 0,
    ];

    if (provider_table_exists($mysqli, 'bookings') && provider_column_exists($mysqli, 'bookings', 'provider_id')) {
        $status = provider_column_exists($mysqli, 'bookings', 'status') ? 'status' : null;
        $payment_status = provider_column_exists($mysqli, 'bookings', 'payment_status') ? 'payment_status' : null;
        $amount = provider_first_existing_column($mysqli, 'bookings', ['total_amount', 'amount', 'price']);

        $active_sql = $status ? "SUM(`{$status}` IN ('pending','accepted'))" : 'COUNT(*)';
        $pending_sql = $status ? "SUM(`{$status}` = 'pending')" : '0';
        $completed_sql = $status ? "SUM(`{$status}` = 'completed')" : '0';
        $paid_sql = $payment_status ? "SUM(`{$payment_status}` = 'paid')" : '0';
        $earnings_sql = ($payment_status && $amount)
            ? "COALESCE(SUM(CASE WHEN `{$payment_status}` = 'paid' THEN `{$amount}` ELSE 0 END), 0)"
            : ($amount ? "COALESCE(SUM(`{$amount}`), 0)" : '0');

        $stmt = $mysqli->prepare(
            "SELECT
                {$active_sql} AS active_jobs,
                {$pending_sql} AS pending_jobs,
                {$completed_sql} AS completed_jobs,
                {$paid_sql} AS paid_bookings,
                {$earnings_sql} AS earnings
             FROM bookings
             WHERE provider_id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $provider_id);
            $rows = provider_fetch_all($stmt);
            $stmt->close();
            if (!empty($rows[0])) {
                $data['active_jobs'] = (int) ($rows[0]['active_jobs'] ?? 0);
                $data['pending_jobs'] = (int) ($rows[0]['pending_jobs'] ?? 0);
                $data['completed_jobs'] = (int) ($rows[0]['completed_jobs'] ?? 0);
                $data['paid_bookings'] = (int) ($rows[0]['paid_bookings'] ?? 0);
                $data['earnings'] = (float) ($rows[0]['earnings'] ?? 0);
            }
        }
    }

    if (provider_table_exists($mysqli, 'reviews') && provider_column_exists($mysqli, 'reviews', 'rating')) {
        $reviewee_column = provider_first_existing_column($mysqli, 'reviews', ['reviewee_id', 'provider_id']);
        if ($reviewee_column !== null) {
            $stmt = $mysqli->prepare("SELECT COALESCE(AVG(rating), 0) AS rating, COUNT(*) AS reviews_count FROM reviews WHERE `{$reviewee_column}` = ?");
            if ($stmt) {
                $stmt->bind_param('i', $provider_id);
                $rows = provider_fetch_all($stmt);
                $stmt->close();
                $data['rating'] = round((float) ($rows[0]['rating'] ?? 0), 1);
                $data['reviews_count'] = (int) ($rows[0]['reviews_count'] ?? 0);
            }
        }
    }

    return $data;
}

function provider_redirect_back(): void
{
    $target = $_SERVER['REQUEST_URI'] ?? Router::route('provider.dashboard');
    header('Location: ' . $target);
    exit();
}

function provider_handle_post(mysqli $mysqli, int $provider_id): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update_booking') {
        $booking_id = (int) ($_POST['booking_id'] ?? 0);
        $status = $_POST['status'] ?? '';
        if (
            $booking_id > 0 &&
            in_array($status, ['accepted', 'completed', 'rejected'], true) &&
            provider_table_exists($mysqli, 'bookings') &&
            provider_column_exists($mysqli, 'bookings', 'provider_id') &&
            provider_column_exists($mysqli, 'bookings', 'status')
        ) {
            $stmt = $mysqli->prepare('UPDATE bookings SET status = ? WHERE id = ? AND provider_id = ?');
            if ($stmt) {
                $stmt->bind_param('sii', $status, $booking_id, $provider_id);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = 'Booking updated successfully.';
                }
                $stmt->close();
            }
        }

        provider_redirect_back();
    }

    if ($action === 'save_profile') {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');

        if ($full_name !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && provider_table_exists($mysqli, 'users')) {
            // Handle optional profile picture upload
            $has_picture = provider_column_exists($mysqli, 'users', 'profile_picture');
            $uploaded_path = null;
            if ($has_picture && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
                $tmp = $_FILES['profile_picture']['tmp_name'];
                $name = basename($_FILES['profile_picture']['name']);
                $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                $allowed = ['png','jpg','jpeg','webp','gif'];
                $maxBytes = 2 * 1024 * 1024; // 2 MB

                if (in_array($ext, $allowed, true) && filesize($tmp) <= $maxBytes) {
                    $uploadDir = __DIR__ . '/../../../frontend/assets/uploads/avatars';
                    if (!is_dir($uploadDir)) {
                        @mkdir($uploadDir, 0755, true);
                    }
                    $filename = 'usr_' . $provider_id . '_' . time() . '.' . $ext;
                    $dest = $uploadDir . '/' . $filename;

                    $imgInfo = @getimagesize($tmp);
                    if ($imgInfo === false) {
                        // not an image
                    } else {
                        $maxDim = 800;
                        $width = $imgInfo[0];
                        $height = $imgInfo[1];
                        $ratio = $width / $height;
                        $newW = $width;
                        $newH = $height;
                        if ($width > $maxDim || $height > $maxDim) {
                            if ($ratio >= 1) {
                                $newW = $maxDim;
                                $newH = (int)($maxDim / $ratio);
                            } else {
                                $newH = $maxDim;
                                $newW = (int)($maxDim * $ratio);
                            }
                        }

                        $resized = false;
                        if (function_exists('imagecreatetruecolor')) {
                            switch ($imgInfo[2]) {
                                case IMAGETYPE_JPEG:
                                    $src = imagecreatefromjpeg($tmp);
                                    break;
                                case IMAGETYPE_PNG:
                                    $src = imagecreatefrompng($tmp);
                                    break;
                                case IMAGETYPE_GIF:
                                    $src = imagecreatefromgif($tmp);
                                    break;
                                case IMAGETYPE_WEBP:
                                    if (function_exists('imagecreatefromwebp')) {
                                        $src = imagecreatefromwebp($tmp);
                                    } else {
                                        $src = false;
                                    }
                                    break;
                                default:
                                    $src = false;
                            }

                            if ($src !== false) {
                                $dst = imagecreatetruecolor($newW, $newH);
                                if ($imgInfo[2] === IMAGETYPE_PNG || $imgInfo[2] === IMAGETYPE_WEBP) {
                                    imagealphablending($dst, false);
                                    imagesavealpha($dst, true);
                                }
                                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
                                $saved = false;
                                switch ($imgInfo[2]) {
                                    case IMAGETYPE_JPEG:
                                        $saved = imagejpeg($dst, $dest, 85);
                                        break;
                                    case IMAGETYPE_PNG:
                                        $saved = imagepng($dst, $dest);
                                        break;
                                    case IMAGETYPE_GIF:
                                        $saved = imagegif($dst, $dest);
                                        break;
                                    case IMAGETYPE_WEBP:
                                        if (function_exists('imagewebp')) {
                                            $saved = imagewebp($dst, $dest, 85);
                                        }
                                        break;
                                }
                                if ($saved) {
                                    $resized = true;
                                }
                                imagedestroy($src);
                                imagedestroy($dst);
                            }
                        }

                        if (!$resized) {
                            @move_uploaded_file($tmp, $dest);
                        }

                        $uploaded_path = '/KonnectLocal/frontend/assets/uploads/avatars/' . $filename;
                    }
                }
            }

            $columns = ['full_name = ?', 'email = ?'];
            $types = 'ss';
            $values = [$full_name, $email];

            if (provider_column_exists($mysqli, 'users', 'phone')) {
                $columns[] = 'phone = ?';
                $types .= 's';
                $values[] = $phone;
            }

            if ($has_picture && $uploaded_path !== null) {
                $columns[] = 'profile_picture = ?';
                $types .= 's';
                $values[] = $uploaded_path;
            }

            $types .= 'i';
            $values[] = $provider_id;

            $stmt = $mysqli->prepare('UPDATE users SET ' . implode(', ', $columns) . ' WHERE id = ?');
            if ($stmt) {
                $refs = [];
                foreach ($values as $key => $value) {
                    $refs[$key] = &$values[$key];
                }
                $stmt->bind_param($types, ...$refs);
                if ($stmt->execute()) {
                    $_SESSION['kl_user']['full_name'] = $full_name;
                    $_SESSION['kl_user']['email'] = $email;
                    if ($has_picture && $uploaded_path !== null) {
                        $_SESSION['kl_user']['profile_picture'] = $uploaded_path;
                    }
                    $_SESSION['success_message'] = 'Profile updated successfully.';
                }
                $stmt->close();
            }
        }

        provider_redirect_back();
    }

    if ($action === 'add_service') {
        provider_add_service($mysqli, $provider_id);
        provider_redirect_back();
    }
    if ($action === "delete_service") {
        $sid = (int)($_POST["service_id"] ?? 0);
        provider_delete_service($mysqli, $provider_id, $sid);
        provider_redirect_back();
    }

    if ($action === "update_service") {
        $sid = (int)($_POST["service_id"] ?? 0);
        $name = trim($_POST["name"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $category = trim($_POST["category"] ?? "");
        $price = (float)($_POST["price"] ?? 0);
        if ($sid > 0 && $name !== "") {
            $stmt = $mysqli->prepare("UPDATE services SET name=?, description=?, category=?, price=? WHERE id=? AND provider_id=?");
            if ($stmt) {
                $stmt->bind_param("sssdii", $name, $description, $category, $price, $sid, $provider_id);
                $stmt->execute();
                $stmt->close();
                // Strengthen approval: any edit returns the service to PENDING for admin review,
                // so nothing edited is visible to customers until it is re-approved.
                $reapprove = "Service updated and sent for re-approval.";
                if (provider_column_exists($mysqli, 'services', 'status')) {
                    $s = $mysqli->prepare("UPDATE services SET status='pending' WHERE id=? AND provider_id=?");
                    if ($s) { $s->bind_param("ii", $sid, $provider_id); $s->execute(); $s->close(); }
                    $reapprove = "Service updated. Since it was edited, it is pending admin approval before being shown to customers again.";
                }
                if (provider_column_exists($mysqli, 'services', 'is_active')) {
                    $a = $mysqli->prepare("UPDATE services SET is_active=0 WHERE id=? AND provider_id=?");
                    if ($a) { $a->bind_param("ii", $sid, $provider_id); $a->execute(); $a->close(); }
                }
                $_SESSION["success_message"] = $reapprove;
            }
        }
        provider_redirect_back();
    }


    if ($action === 'send_message') {
        $to_user = (int)($_POST['to_user_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        if ($to_user > 0 && $message !== '' && provider_table_exists($mysqli, 'messages')) {
            $stmt = $mysqli->prepare('INSERT INTO messages (`from_user_id`,`to_user_id`,`message`,`created_at`) VALUES (?, ?, ?, NOW())');
            if ($stmt) {
                $stmt->bind_param('iis', $provider_id, $to_user, $message);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = 'Message sent.';
                } else {
                    $_SESSION['error_message'] = 'Failed to send message.';
                }
                $stmt->close();
            }
        }

        provider_redirect_back();
    }
}

function provider_delete_service(mysqli $mysqli, int $provider_id, int $service_id): void
{
    if ($service_id <= 0 || !provider_table_exists($mysqli, 'services')) {
        $_SESSION['error_message'] = 'Service could not be found.';
        return;
    }

    $provider_column = provider_first_existing_column($mysqli, 'services', ['provider_id', 'user_id']);
    if ($provider_column === null) {
        $_SESSION['error_message'] = 'Service ownership could not be verified.';
        return;
    }

    $booking_count = 0;
    if (provider_table_exists($mysqli, 'bookings') && provider_column_exists($mysqli, 'bookings', 'service_id')) {
        $stmt = $mysqli->prepare('SELECT COUNT(*) AS total FROM bookings WHERE service_id = ?');
        if ($stmt) {
            $stmt->bind_param('i', $service_id);
            $rows = provider_fetch_all($stmt);
            $stmt->close();
            $booking_count = (int)($rows[0]['total'] ?? 0);
        }
    }

    if ($booking_count > 0) {
        $updates = [];
        if (provider_column_exists($mysqli, 'services', 'status')) {
            $updates[] = "`status` = 'inactive'";
        }
        if (provider_column_exists($mysqli, 'services', 'is_active')) {
            $updates[] = '`is_active` = 0';
        }

        if (empty($updates)) {
            $_SESSION['error_message'] = 'This service has bookings, so it cannot be deleted without losing booking history.';
            return;
        }

        $stmt = $mysqli->prepare('UPDATE services SET ' . implode(', ', $updates) . " WHERE id = ? AND `{$provider_column}` = ?");
        if (!$stmt) {
            $_SESSION['error_message'] = 'Could not archive this service.';
            return;
        }

        $stmt->bind_param('ii', $service_id, $provider_id);
        $ok = $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($ok && $changed > 0) {
            $_SESSION['success_message'] = 'Service has existing bookings, so it was archived instead of deleted.';
        } else {
            $_SESSION['error_message'] = 'Service could not be found or does not belong to your account.';
        }
        return;
    }

    try {
        $stmt = $mysqli->prepare("DELETE FROM services WHERE id = ? AND `{$provider_column}` = ?");
        if (!$stmt) {
            $_SESSION['error_message'] = 'Could not prepare the delete request.';
            return;
        }

        $stmt->bind_param('ii', $service_id, $provider_id);
        $ok = $stmt->execute();
        $changed = $stmt->affected_rows;
        $stmt->close();

        if ($ok && $changed > 0) {
            $_SESSION['success_message'] = 'Service deleted successfully.';
        } else {
            $_SESSION['error_message'] = 'Service could not be found or does not belong to your account.';
        }
    } catch (Throwable $e) {
        $_SESSION['error_message'] = 'This service could not be deleted because it is connected to existing records.';
    }
}

function provider_add_service(mysqli $mysqli, int $provider_id): void
{
    if (!provider_table_exists($mysqli, 'services')) {
        return;
    }

    $name = trim($_POST['name'] ?? '');
    if ($name === '') {
        return;
    }

    $description = trim($_POST['description'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $price = (float) ($_POST['price'] ?? 0);
    $columns = [];
    $placeholders = [];
    $types = '';
    $values = [];

    // Set initial status to 'pending' so admin must approve
    $initial_status = 'pending';

    $field_map = [
        [provider_first_existing_column($mysqli, 'services', ['provider_id', 'user_id']), 'i', $provider_id],
        [provider_first_existing_column($mysqli, 'services', ['name', 'title', 'service_name']), 's', $name],
        [provider_first_existing_column($mysqli, 'services', ['description']), 's', $description],
        [provider_first_existing_column($mysqli, 'services', ['category']), 's', $category],
        [provider_first_existing_column($mysqli, 'services', ['status']), 's', $initial_status],
        [provider_first_existing_column($mysqli, 'services', ['is_active']), 'i', 0],
        [provider_first_existing_column($mysqli, 'services', ['price', 'base_price', 'hourly_rate']), 'd', $price],
        [provider_first_existing_column($mysqli, 'services', ['created_at']), 's', date('Y-m-d H:i:s')],
    ];

    foreach ($field_map as $definition) {
        [$column, $type, $value] = $definition;
        if ($column === null || $column === '') {
            continue;
        }

        $columns[] = $column;
        $placeholders[] = '?';
        $types .= $type;
        $values[] = $value;
    }

    if (empty($columns)) {
        return;
    }

    $sql = 'INSERT INTO services (`' . implode('`, `', $columns) . '`) VALUES (' . implode(', ', $placeholders) . ')';
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return;
    }

    $refs = [];
    foreach ($values as $key => $value) {
        $refs[$key] = &$values[$key];
    }

    $stmt->bind_param($types, ...$refs);
    if ($stmt->execute()) {
        $_SESSION['success_message'] = 'Service added successfully.';
    }
    $stmt->close();

    // Handle optional verification document uploads (if provided)
    if (!empty($_FILES['verification_docs']) && is_array($_FILES['verification_docs']['tmp_name'])) {
        $saved = [];
        $upload_dir = __DIR__ . '/../../../frontend/assets/uploads/verifications/' . $provider_id . '/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0755, true);
        }

        foreach ($_FILES['verification_docs']['tmp_name'] as $idx => $tmp) {
            if (!is_uploaded_file($tmp)) continue;
            $orig = $_FILES['verification_docs']['name'][$idx] ?? 'file';
            $ext = pathinfo($orig, PATHINFO_EXTENSION);
            $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', pathinfo($orig, PATHINFO_FILENAME));
            $filename = time() . '_' . bin2hex(random_bytes(4)) . '_' . $safe . ($ext ? '.' . $ext : '');
            $dest = $upload_dir . $filename;
            if (@move_uploaded_file($tmp, $dest)) {
                // Store web-accessible path
                $webpath = '/KonnectLocal/frontend/assets/uploads/verifications/' . $provider_id . '/' . $filename;
                $saved[] = $webpath;
            }
        }

        if (!empty($saved)) {
            // If verifications table exists, insert a record
            $vres = $mysqli->query("SHOW TABLES LIKE 'verifications'");
            if ($vres && $vres->num_rows > 0) {
                $docs_json = json_encode($saved);
                $type = 'service';
                $status = 'pending';
                $stmt2 = $mysqli->prepare('INSERT INTO verifications (`user_id`,`type`,`status`,`documents`,`created_at`) VALUES (?, ?, ?, ?, NOW())');
                if ($stmt2) {
                    $stmt2->bind_param('isss', $provider_id, $type, $status, $docs_json);
                    $stmt2->execute();
                    $stmt2->close();
                    $_SESSION['success_message'] = 'Service added and verification submitted.';
                }
            } else {
                // Verifications table not present — leave files in uploads and notify user/admin
                $_SESSION['success_message'] = 'Service added. Verification documents uploaded, admin review pending (verifications table missing).';
            }
        }
    }
}

function provider_bootstrap(string $active_page): array
{
    global $mysqli;

    $user = provider_require_provider();
    $provider_id = (int) $user['id'];
    provider_handle_post($mysqli, $provider_id);

    return [
        'mysqli' => $mysqli,
        'user' => $_SESSION['kl_user'],
        'provider_id' => $provider_id,
        'active_page' => $active_page,
        'profile' => provider_get_user($mysqli, $provider_id),
        'analytics' => provider_get_analytics($mysqli, $provider_id),
    ];
}
