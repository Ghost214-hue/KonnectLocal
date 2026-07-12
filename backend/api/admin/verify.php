<?php
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
require_once __DIR__ . '/../../config/database.php';

$mysqli = $GLOBALS['mysqli'];

// Ensure admin
if (!isset($_SESSION['kl_user']) || $_SESSION['kl_user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success'=>false,'message'=>'Unauthorized.']);
    exit();
}

$admin_id = (int) $_SESSION['kl_user']['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── APPROVE PROVIDER ──
    if ($action === 'approve_provider') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $notes   = trim($_POST['admin_notes'] ?? '');
        $checklist = $_POST['checklist'] ?? [];

        if (!$user_id) {
            $_SESSION['error_message'] = 'Invalid provider ID.';
            header('Location: ' . $_SERVER['HTTP_REFERER'] ?? '');
            exit();
        }

        // Update verification_tracking
        $stmt = $mysqli->prepare("INSERT INTO verification_tracking (user_id, verified_by, status, checklist, admin_notes, updated_at)
                                  VALUES (?, ?, 'approved', ?, ?, NOW())
                                  ON DUPLICATE KEY UPDATE verified_by=VALUES(verified_by), status='approved', checklist=VALUES(checklist), admin_notes=VALUES(admin_notes), updated_at=NOW()");
        $checklist_json = json_encode($checklist);
        $stmt->bind_param('iis', $user_id, $admin_id, $checklist_json, $notes);
        $stmt->execute();
        $stmt->close();

        // Mark all user's docs as verified
        $mysqli->query("UPDATE verification_documents SET is_verified=1, verified_at=NOW() WHERE user_id=$user_id");

        // Mark user as verified in users table
        $mysqli->query("UPDATE users SET is_verified=1 WHERE id=$user_id");

        $_SESSION['success_message'] = 'Provider approved successfully.';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? ''));
        exit();
    }

    // ── REJECT PROVIDER ──
    if ($action === 'reject_provider') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $reason = trim($_POST['rejection_reason'] ?? '');
        $notes  = trim($_POST['admin_notes'] ?? '');

        if (!$user_id) {
            $_SESSION['error_message'] = 'Invalid provider ID.';
            header('Location: ' . $_SERVER['HTTP_REFERER'] ?? '');
            exit();
        }

        $stmt = $mysqli->prepare("INSERT INTO verification_tracking (user_id, verified_by, status, rejection_reason, admin_notes, updated_at)
                                  VALUES (?, ?, 'rejected', ?, ?, NOW())
                                  ON DUPLICATE KEY UPDATE verified_by=VALUES(verified_by), status='rejected', rejection_reason=VALUES(rejection_reason), admin_notes=VALUES(admin_notes), updated_at=NOW()");
        $stmt->bind_param('iis', $user_id, $admin_id, $reason, $notes);
        $stmt->execute();
        $stmt->close();

        $mysqli->query("UPDATE users SET is_verified=0 WHERE id=$user_id");

        $_SESSION['success_message'] = 'Provider rejected.';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? ''));
        exit();
    }

    // ── REQUEST ADDITIONAL DOCS ──
    if ($action === 'request_docs') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $requested = trim($_POST['requested_documents'] ?? '');
        $notes = trim($_POST['admin_notes'] ?? '');

        if (!$user_id) {
            $_SESSION['error_message'] = 'Invalid provider ID.';
            header('Location: ' . $_SERVER['HTTP_REFERER'] ?? '');
            exit();
        }

        $stmt = $mysqli->prepare("INSERT INTO verification_tracking (user_id, verified_by, status, requested_docs, admin_notes, updated_at)
                                  VALUES (?, ?, 'additional_docs_requested', ?, ?, NOW())
                                  ON DUPLICATE KEY UPDATE verified_by=VALUES(verified_by), status='additional_docs_requested', requested_docs=VALUES(requested_docs), admin_notes=VALUES(admin_notes), updated_at=NOW()");
        $stmt->bind_param('iis', $user_id, $admin_id, $requested, $notes);
        $stmt->execute();
        $stmt->close();

        $_SESSION['success_message'] = 'Additional documents requested from provider.';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? ''));
        exit();
    }

    // ── UPLOAD VERIFICATION DOC (provider side) ──
    if ($action === 'upload_verification_doc') {
        $user_id = (int)($_POST['user_id'] ?? 0);
        if (!$user_id || $user_id !== (int)($_SESSION['kl_user']['id'] ?? 0)) {
            echo json_encode(['success'=>false,'message'=>'Unauthorized.']);
            exit();
        }
        $doc_type = trim($_POST['doc_type'] ?? 'other');
        $allowed_types = ['pdf','jpg','jpeg','png','doc','docx'];
        $max_size = 10 * 1024 * 1024; // 10MB

        if (empty($_FILES['document']) || $_FILES['document']['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success'=>false,'message'=>'Upload failed.']);
            exit();
        }

        $file = $_FILES['document'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed_types)) {
            echo json_encode(['success'=>false,'message'=>'Invalid file type. Allowed: '.implode(', ',$allowed_types)]);
            exit();
        }
        if ($file['size'] > $max_size) {
            echo json_encode(['success'=>false,'message'=>'File too large. Max 10MB.']);
            exit();
        }

        $upload_dir = __DIR__ . '/../../../frontend/assets/uploads/verification/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);

        $safe_name = 'usr_'.$user_id.'_'.time().'_'.preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
        $dest = $upload_dir . $safe_name;

        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            echo json_encode(['success'=>false,'message'=>'Failed to save file.']);
            exit();
        }

        $web_path = '/KonnectLocal/frontend/assets/uploads/verification/'.$safe_name;

        $stmt = $mysqli->prepare("INSERT INTO verification_documents (user_id, doc_type, file_name, file_path, file_size, mime_type) VALUES (?, ?, ?, ?, ?, ?)");
        $mime = $file['type'];
        $stmt->bind_param('ississ', $user_id, $doc_type, $safe_name, $web_path, $file['size'], $mime);
        $stmt->execute();
        $stmt->close();

        echo json_encode(['success'=>true,'message'=>'Document uploaded.','path'=>$web_path]);
        exit();
    }
}

// GET: fetch provider detail for review
$provider_id = (int)($_GET['provider_id'] ?? 0);

if (!$provider_id) {
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? ''));
    exit();
}

// Fetch provider user info
$stmt = $mysqli->prepare("SELECT id, full_name, business_name, email, phone, id_number, kra_pin, physical_address, county, town, role, is_verified, profile_picture, created_at FROM users WHERE id = ?");
$stmt->bind_param('i', $provider_id);
$stmt->execute();
$res = $stmt->get_result();
$provider = $res->fetch_assoc() ?: [];
$stmt->close();

// Fetch uploaded documents
$doc_stmt = $mysqli->prepare("SELECT id, doc_type, file_name, file_path, file_size, mime_type, is_verified, uploaded_at FROM verification_documents WHERE user_id = ? ORDER BY uploaded_at DESC");
$doc_stmt->bind_param('i', $provider_id);
$doc_stmt->execute();
$doc_res = $doc_stmt->get_result();
$documents = $doc_res->fetch_all(MYSQLI_ASSOC);
$doc_stmt->close();

// Fetch verification tracking
$track_stmt = $mysqli->prepare("SELECT * FROM verification_tracking WHERE user_id = ? ORDER BY updated_at DESC LIMIT 1");
$track_stmt->bind_param('i', $provider_id);
$track_stmt->execute();
$track_res = $track_stmt->get_result();
$tracking = $track_res->fetch_assoc() ?: [];
$track_stmt->close();

// Fetch provider's services (for context)
$services = [];
$svc_check = $mysqli->query("SHOW TABLES LIKE 'services'");
if ($svc_check && $svc_check->num_rows > 0) {
    $svc_stmt = $mysqli->prepare("SELECT id, name, title, service_name, price, status, created_at FROM services WHERE provider_id = ? ORDER BY id DESC");
    if ($svc_stmt) {
        $svc_stmt->bind_param('i', $provider_id);
        $svc_stmt->execute();
        $svc_res = $svc_stmt->get_result();
        $services = $svc_res->fetch_all(MYSQLI_ASSOC);
        $svc_stmt->close();
    }
}

// Fetch previous tracking history
$history_stmt = $mysqli->prepare("SELECT vt.*, u.full_name AS admin_name FROM verification_tracking vt LEFT JOIN users u ON u.id = vt.verified_by WHERE vt.user_id = ? ORDER BY vt.updated_at DESC");
$history_stmt->bind_param('i', $provider_id);
$history_stmt->execute();
$history_res = $history_stmt->get_result();
$history = $history_res->fetch_all(MYSQLI_ASSOC);
$history_stmt->close();

// Output as JSON or include in template
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'provider' => $provider,
    'documents' => $documents,
    'tracking' => $tracking,
    'services' => $services,
    'history' => $history,
]);
exit();