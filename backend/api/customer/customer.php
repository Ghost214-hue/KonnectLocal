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

function customer_column_exists(mysqli $mysqli, string $table, string $column): bool
{
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }

    if (!customer_table_exists($mysqli, $table)) {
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

function customer_fetch_all(mysqli_stmt $stmt): array
{
    if (!$stmt->execute()) {
        return [];
    }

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

/**
 * Get provider profile with ratings
 */
function customer_get_provider(mysqli $mysqli, int $provider_id): array
{
    $provider = customer_get_user($mysqli, $provider_id);
    
    if (empty($provider)) {
        return [];
    }

    // Get provider's average rating if reviews table exists
    $provider['rating'] = null;
    $provider['review_count'] = 0;
    
    if (customer_table_exists($mysqli, 'reviews')) {
        $stmt = $mysqli->prepare(
            "SELECT COALESCE(AVG(r.rating), 0) AS avg_rating, COUNT(*) AS review_count
             FROM reviews r
             WHERE r.reviewee_id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('i', $provider_id);
            $rows = customer_fetch_all($stmt);
            $stmt->close();
            if (!empty($rows[0])) {
                $provider['rating'] = round((float)$rows[0]['avg_rating'], 1);
                $provider['review_count'] = (int)$rows[0]['review_count'];
            }
        }
    }

    return $provider;
}

function customer_get_bookings(mysqli $mysqli, int $customer_id, int $limit = 30): array
{
    if (!customer_table_exists($mysqli, 'bookings')) {
        return [];
    }

    $time_col = customer_column_exists($mysqli, 'bookings', 'booking_time') ? ', b.booking_time' : ", NULL AS booking_time";
    $created_col = customer_column_exists($mysqli, 'bookings', 'created_at') ? 'b.created_at' : 'b.booking_date';
    $service_name = "'' AS service_name";
    $service_join = '';
    if (customer_table_exists($mysqli, 'services')) {
        if (customer_column_exists($mysqli, 'services', 'title')) {
            $service_name = "COALESCE(s.title, '') AS service_name";
        } elseif (customer_column_exists($mysqli, 'services', 'name')) {
            $service_name = "COALESCE(s.name, '') AS service_name";
        } elseif (customer_column_exists($mysqli, 'services', 'service_name')) {
            $service_name = "COALESCE(s.service_name, '') AS service_name";
        }
        $service_join = 'LEFT JOIN services s ON s.id = b.service_id';
    }

    $stmt = $mysqli->prepare(
        "SELECT b.id, b.provider_id, b.service_id, b.booking_date{$time_col}, b.status, b.total_amount, b.payment_status,
                COALESCE(u.full_name, 'Provider') AS provider_name,
                {$service_name}
         FROM bookings b
         LEFT JOIN users u ON u.id = b.provider_id
         {$service_join}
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

function customer_list_services(mysqli $mysqli, int $limit = 50): array
{
    if (!customer_table_exists($mysqli, 'services')) {
        return [];
    }

    $provider_col = customer_column_exists($mysqli, 'services', 'provider_id') ? 'provider_id' : (customer_column_exists($mysqli, 'services', 'user_id') ? 'user_id' : null);

    $order_col = customer_column_exists($mysqli, 'services', 'created_at') ? 'created_at' : 'id';
    $name_col = null;
    if (customer_column_exists($mysqli, 'services', 'title')) {
        $name_col = 'title';
    } elseif (customer_column_exists($mysqli, 'services', 'name')) {
        $name_col = 'name';
    } elseif (customer_column_exists($mysqli, 'services', 'service_name')) {
        $name_col = 'service_name';
    }

    $price_col = null;
    if (customer_column_exists($mysqli, 'services', 'price')) {
        $price_col = 'price';
    } elseif (customer_column_exists($mysqli, 'services', 'base_price')) {
        $price_col = 'base_price';
    } elseif (customer_column_exists($mysqli, 'services', 'hourly_rate')) {
        $price_col = 'hourly_rate';
    }

    $desc_col = customer_column_exists($mysqli, 'services', 'description') ? 'description' : null;

    // Determine which status columns exist for filtering approved services
    $has_status_col = customer_column_exists($mysqli, 'services', 'status');
    $has_is_active_col = customer_column_exists($mysqli, 'services', 'is_active');

    // Build status filter: only show approved/active services
    $status_filter = '';
    if ($has_status_col) {
        $status_filter = "AND (s.`status` = 'active' OR s.`status` = 'approved')";
    } elseif ($has_is_active_col) {
        $status_filter = "AND s.`is_active` = 1";
    }

    $select = [
        's.id',
        $name_col ? "s.{$name_col} AS service_name" : "'' AS service_name",
        $price_col ? "COALESCE(s.{$price_col},0) AS price" : "0 AS price",
        $desc_col ? "COALESCE(s.{$desc_col},'') AS description" : "'' AS description",
        (customer_column_exists($mysqli, 'services', 'category') ? "COALESCE(s.category,'') AS category" : "'' AS category"),
        "COALESCE(u.full_name, 'Provider') AS provider_name",
        // include provider id for linking and optionally provider profile picture
        $provider_col ? "s.{$provider_col} AS provider_id" : "NULL AS provider_id",
        (customer_column_exists($mysqli, 'users', 'profile_picture') ? "COALESCE(u.profile_picture, '') AS provider_picture" : "'' AS provider_picture"),
    ];

    $join = $provider_col ? "LEFT JOIN users u ON u.id = s.{$provider_col}" : "LEFT JOIN users u ON 0=1";

    $sql = "SELECT " . implode(",\n                ", $select) . "\n         FROM services s\n         {$join}\n         WHERE 1=1 {$status_filter}\n         ORDER BY s.{$order_col} DESC\n         LIMIT ?";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('i', $limit);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

/**
 * Public search across services + provider names.
 * Location is applied only if a location-ish column exists, otherwise it is ignored.
 */
function customer_search_services(mysqli $mysqli, string $term = '', string $location = '', int $limit = 30): array
{
    if (!customer_table_exists($mysqli, 'services')) {
        return [];
    }

    $provider_col = customer_column_exists($mysqli, 'services', 'provider_id') ? 'provider_id'
        : (customer_column_exists($mysqli, 'services', 'user_id') ? 'user_id' : null);
    $name_col = null;
    foreach (['title', 'name', 'service_name'] as $c) {
        if (customer_column_exists($mysqli, 'services', $c)) { $name_col = $c; break; }
    }
    $price_col = null;
    foreach (['price', 'base_price', 'hourly_rate'] as $c) {
        if (customer_column_exists($mysqli, 'services', $c)) { $price_col = $c; break; }
    }
    $cat_col  = customer_column_exists($mysqli, 'services', 'category') ? 'category' : null;
    $desc_col = customer_column_exists($mysqli, 'services', 'description') ? 'description' : null;

    // Only active/approved services
    $status_filter = '';
    if (customer_column_exists($mysqli, 'services', 'status')) {
        $status_filter = "AND (s.`status` = 'active' OR s.`status` = 'approved')";
    } elseif (customer_column_exists($mysqli, 'services', 'is_active')) {
        $status_filter = 'AND s.`is_active` = 1';
    }

    $select = [
        's.id',
        $name_col  ? "s.{$name_col} AS service_name"      : "'' AS service_name",
        $price_col ? "COALESCE(s.{$price_col},0) AS price" : "0 AS price",
        $desc_col  ? "COALESCE(s.{$desc_col},'') AS description" : "'' AS description",
        $cat_col   ? "COALESCE(s.{$cat_col},'') AS category"     : "'' AS category",
        "COALESCE(u.full_name, 'Provider') AS provider_name",
        $provider_col ? "s.{$provider_col} AS provider_id" : "NULL AS provider_id",
        (customer_column_exists($mysqli, 'users', 'profile_picture') ? "COALESCE(u.profile_picture,'') AS provider_picture" : "'' AS provider_picture"),
    ];
    $join = $provider_col ? "LEFT JOIN users u ON u.id = s.{$provider_col}" : "LEFT JOIN users u ON 0=1";

    $where = ['1=1'];
    $where[] = $status_filter;
    $types = '';
    $values = [];

    $term = trim($term);
    if ($term !== '') {
        $like = '%' . $term . '%';
        $or = [];
        if ($name_col)  { $or[] = "s.{$name_col} LIKE ?";  $types .= 's'; $values[] = $like; }
        if ($cat_col)   { $or[] = "COALESCE(s.{$cat_col},'') LIKE ?"; $types .= 's'; $values[] = $like; }
        if ($desc_col)  { $or[] = "COALESCE(s.{$desc_col},'') LIKE ?"; $types .= 's'; $values[] = $like; }
        $or[] = "COALESCE(u.full_name,'') LIKE ?";
        $types .= 's'; $values[] = $like;
        $where[] = '(' . implode(' OR ', $or) . ')';
    }

    // Location – only if a location-ish column actually exists (services or users)
    $location = trim($location);
    $location_col = $provider_col ? null : null;
    foreach (['location', 'city', 'area', 'town', 'region', 'county'] as $c) {
        if (customer_column_exists($mysqli, 'services', $c)) { $location_col = ['services', $c]; break; }
        if ($provider_col && customer_column_exists($mysqli, 'users', $c)) { $location_col = ['users', $c]; break; }
    }
    if ($location !== '' && $location_col) {
        $where[] = "COALESCE({$location_col[0]}.{$location_col[1]},'') LIKE ?";
        $types .= 's';
        $values[] = '%' . $location . '%';
    }

    $order_col = customer_column_exists($mysqli, 'services', 'created_at') ? 'created_at' : 'id';
    $sql = "SELECT " . implode(", ", $select) . "
            FROM services s {$join}
            WHERE " . implode(' ', $where) . "
            ORDER BY s.{$order_col} DESC
            LIMIT ?";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return [];
    }
    if ($types !== '') {
        $stmt->bind_param($types . 'i', ...array_merge($values, [$limit]));
    } else {
        $stmt->bind_param('i', $limit);
    }
    $rows = customer_fetch_all($stmt);
    $stmt->close();

    // Attach ratings if the reviews table exists
    if (customer_table_exists($mysqli, 'reviews') && $provider_col) {
        foreach ($rows as $i => $row) {
            $stmt = $mysqli->prepare("SELECT COALESCE(AVG(r.rating),0) AS avg_rating, COUNT(*) AS review_count FROM reviews r WHERE r.reviewee_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $row['provider_id']);
                $r = customer_fetch_all($stmt);
                $stmt->close();
                $rows[$i]['rating'] = isset($r[0]) ? round((float)$r[0]['avg_rating'], 1) : null;
                $rows[$i]['review_count'] = (int)($r[0]['review_count'] ?? 0);
            } else {
                $rows[$i]['rating'] = null; $rows[$i]['review_count'] = 0;
            }
        }
    }
    return $rows;
}

function customer_get_messages(mysqli $mysqli, int $customer_id): array
{
    if (!customer_table_exists($mysqli, 'messages')) {
        return [];
    }

    $body_column = customer_column_exists($mysqli, 'messages', 'message') ? 'message' : 'body';
    $created_column = customer_column_exists($mysqli, 'messages', 'created_at') ? 'm.created_at' : 'm.id';
    // include provider profile picture if column exists
    $provider_picture_select = customer_column_exists($mysqli, 'users', 'profile_picture') ? "COALESCE(u.profile_picture, '') AS provider_picture," : "'' AS provider_picture,";

    $stmt = $mysqli->prepare(
        "SELECT m.id,
                m.from_user_id AS sender_id,
                m.to_user_id AS receiver_id,
                IF(m.from_user_id = ?, m.to_user_id, m.from_user_id) AS provider_id,
                m.{$body_column} AS message,
                {$created_column} AS created_at,
                {$provider_picture_select}
                COALESCE(u.full_name, 'Provider') AS provider_name
         FROM messages m
         LEFT JOIN users u ON u.id = IF(m.from_user_id = ?, m.to_user_id, m.from_user_id)
         WHERE m.from_user_id = ? OR m.to_user_id = ?
         ORDER BY {$created_column} DESC
         LIMIT 30"
    );
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('iiii', $customer_id, $customer_id, $customer_id, $customer_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
}

function customer_get_service(mysqli $mysqli, int $service_id): array
{
    if (!customer_table_exists($mysqli, 'services')) {
        return [];
    }

    $stmt = $mysqli->prepare('SELECT * FROM services WHERE id = ? LIMIT 1');
    if (!$stmt) {
        return [];
    }
    $stmt->bind_param('i', $service_id);
    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows[0] ?? [];
}

function customer_get_reviews(mysqli $mysqli, int $customer_id): array
{
    if (!customer_table_exists($mysqli, 'reviews')) {
        return [];
    }

    $stmt = $mysqli->prepare(
        "SELECT r.id, r.rating, COALESCE(r.comment, '') AS comment, COALESCE(u.full_name, 'Provider') AS provider_name, COALESCE(r.created_at, r.id) AS created_at
         FROM reviews r
         LEFT JOIN users u ON u.id = r.reviewee_id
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
    
    $stmt = $mysqli->prepare("SELECT p.* FROM payments p JOIN bookings b ON p.booking_id = b.id WHERE b.customer_id = ? ORDER BY COALESCE(p.created_at, p.id) DESC LIMIT 30");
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

function customer_get_reviewable_bookings(mysqli $mysqli, int $customer_id, int $limit = 50): array
{
    if (!customer_table_exists($mysqli, 'bookings')) {
        return [];
    }

    $service_title_col = null;
    if (customer_table_exists($mysqli, 'services')) {
        if (customer_column_exists($mysqli, 'services', 'title')) {
            $service_title_col = 's.title';
        } elseif (customer_column_exists($mysqli, 'services', 'name')) {
            $service_title_col = 's.name';
        } elseif (customer_column_exists($mysqli, 'services', 'service_name')) {
            $service_title_col = 's.service_name';
        }
    }

    $select_service = $service_title_col ? "COALESCE({$service_title_col}, '') AS service_title" : "'' AS service_title";

    $has_reviews = customer_table_exists($mysqli, 'reviews');
    $not_exists_clause = $has_reviews ? "AND NOT EXISTS (SELECT 1 FROM reviews r WHERE r.booking_id = b.id AND r.reviewer_id = ?)" : "";

    $sql = "SELECT b.id, b.customer_id, b.provider_id, b.service_id, b.booking_date, b.booking_time, b.status, b.total_amount,
                COALESCE(u.full_name, 'Provider') AS provider_name,
                {$select_service}
         FROM bookings b
         LEFT JOIN users u ON u.id = b.provider_id
         LEFT JOIN services s ON s.id = b.service_id
         WHERE b.customer_id = ? AND (b.status = 'completed' OR b.status = 'done' OR b.status = 'finished')
         {$not_exists_clause}
         ORDER BY COALESCE(b.created_at, b.id) DESC
         LIMIT ?";

    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        return [];
    }

    if ($has_reviews) {
        $stmt->bind_param('iii', $customer_id, $customer_id, $limit);
    } else {
        $stmt->bind_param('ii', $customer_id, $limit);
    }

    $rows = customer_fetch_all($stmt);
    $stmt->close();
    return $rows;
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
            // Handle optional profile picture upload if the column exists
            $has_picture = customer_column_exists($mysqli, 'users', 'profile_picture');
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
                    $filename = 'usr_' . $customer_id . '_' . time() . '.' . $ext;
                    $dest = $uploadDir . '/' . $filename;

                    // Validate image
                    $imgInfo = @getimagesize($tmp);
                    if ($imgInfo === false) {
                        // not an image
                    } else {
                        // Try to resize to max 800x800 for storage (keep reasonable size)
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
                                // Preserve PNG transparency
                                if ($imgInfo[2] === IMAGETYPE_PNG || $imgInfo[2] === IMAGETYPE_WEBP) {
                                    imagealphablending($dst, false);
                                    imagesavealpha($dst, true);
                                }
                                imagecopyresampled($dst, $src, 0, 0, 0, 0, $newW, $newH, $width, $height);
                                // Save using appropriate function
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

                        // Fallback: if resizing failed, move uploaded file directly
                        if (!$resized) {
                            @move_uploaded_file($tmp, $dest);
                        }

                        // Store a web-accessible path
                        $uploaded_path = '/KonnectLocal/frontend/assets/uploads/avatars/' . $filename;
                    }
                }
            }

            // Build update statement depending on available columns
            $parts = ['full_name = ?', 'email = ?'];
            $types = 'ss';
            $values = [$full_name, $email];

            if (customer_column_exists($mysqli, 'users', 'phone')) {
                $parts[] = 'phone = ?';
                $types .= 's';
                $values[] = $phone;
            }

            if ($has_picture && $uploaded_path !== null) {
                $parts[] = 'profile_picture = ?';
                $types .= 's';
                $values[] = $uploaded_path;
            }

            $types .= 'i';
            $values[] = $customer_id;

            $sql = 'UPDATE users SET ' . implode(', ', $parts) . ' WHERE id = ?';
            $stmt = $mysqli->prepare($sql);
            if ($stmt) {
                $refs = [];
                foreach ($values as $k => $v) $refs[$k] = &$values[$k];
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
    }
    
    if ($action === 'request_service') {
        $service_id = (int)($_POST['service_id'] ?? 0);
        $booking_date = trim($_POST['booking_date'] ?? '');
        $booking_time = trim($_POST['booking_time'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($service_id > 0 && $booking_date !== '') {
            $service = customer_get_service($mysqli, $service_id);
            $provider_id = (int)($service['provider_id'] ?? $service['user_id'] ?? 0);
            $total_amount = isset($service['price']) ? $service['price'] : (isset($service['base_price']) ? $service['base_price'] : 0);

            if ($provider_id > 0 && customer_table_exists($mysqli, 'bookings')) {
                $has_payment_status = customer_column_exists($mysqli, 'bookings', 'payment_status');
                if ($has_payment_status) {
                    $stmt = $mysqli->prepare('INSERT INTO bookings (customer_id, provider_id, service_id, booking_date, booking_time, status, total_amount, payment_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                } else {
                    $stmt = $mysqli->prepare('INSERT INTO bookings (customer_id, provider_id, service_id, booking_date, booking_time, status, total_amount, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
                }
                if ($stmt) {
                    $status = 'pending';
                    $payment_status = trim($_POST['payment_status'] ?? 'unpaid');
                    if ($has_payment_status) {
                        $stmt->bind_param('iiisssds', $customer_id, $provider_id, $service_id, $booking_date, $booking_time, $status, $total_amount, $payment_status);
                    } else {
                        $stmt->bind_param('iiisssd', $customer_id, $provider_id, $service_id, $booking_date, $booking_time, $status, $total_amount);
                    }
                    if ($stmt->execute()) {
                        $_SESSION['success_message'] = 'Booking request submitted.';
                        
                        // Auto-create initial message thread with provider
                        if (customer_table_exists($mysqli, 'messages')) {
                            $initial_msg = $message ?: 'Hi, I\'ve booked your service ' . htmlspecialchars($service['title'] ?? $service['name'] ?? 'Service');
                            $insertMsg = $mysqli->prepare('INSERT INTO messages (`from_user_id`,`to_user_id`,`message`,`created_at`) VALUES (?, ?, ?, NOW())');
                            if ($insertMsg) {
                                $insertMsg->bind_param('iis', $customer_id, $provider_id, $initial_msg);
                                $insertMsg->execute();
                                $insertMsg->close();
                            }
                        }
                    } else {
                        $_SESSION['error_message'] = 'Failed to submit booking request.';
                    }
                    $stmt->close();
                }
            }
        }
    }
    
    if ($action === 'send_message') {
        $to_user = (int)($_POST['to_user_id'] ?? 0);
        $message = trim($_POST['message'] ?? '');
        if ($to_user > 0 && $message !== '' && customer_table_exists($mysqli, 'messages')) {
            $stmt = $mysqli->prepare('INSERT INTO messages (`from_user_id`,`to_user_id`,`message`,`created_at`) VALUES (?, ?, ?, NOW())');
            if ($stmt) {
                $stmt->bind_param('iis', $customer_id, $to_user, $message);
                if ($stmt->execute()) {
                    $_SESSION['success_message'] = 'Message sent.';
                } else {
                    $_SESSION['error_message'] = 'Failed to send message.';
                }
                $stmt->close();
            }
        }
    }
    
    if ($action === 'submit_review') {
        $booking_id = (int)($_POST['booking_id'] ?? 0);
        $rating = (int)($_POST['rating'] ?? 0);
        $comment = trim($_POST['comment'] ?? '');
        if ($booking_id > 0 && $rating > 0 && customer_table_exists($mysqli, 'reviews')) {
            $stmtB = $mysqli->prepare('SELECT provider_id FROM bookings WHERE id = ? LIMIT 1');
            if ($stmtB) {
                $stmtB->bind_param('i', $booking_id);
                $rowsB = customer_fetch_all($stmtB);
                $stmtB->close();
                $provider_id = (int)($rowsB[0]['provider_id'] ?? 0);
                if ($provider_id > 0) {
                    $stmt = $mysqli->prepare('INSERT INTO reviews (booking_id, reviewer_id, reviewee_id, rating, comment, created_at) VALUES (?, ?, ?, ?, ?, NOW())');
                    if ($stmt) {
                        $stmt->bind_param('iiiis', $booking_id, $customer_id, $provider_id, $rating, $comment);
                        if ($stmt->execute()) {
                            $_SESSION['success_message'] = 'Review submitted. Thank you!';
                        } else {
                            $_SESSION['error_message'] = 'Failed to submit review.';
                        }
                        $stmt->close();
                    }
                }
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
