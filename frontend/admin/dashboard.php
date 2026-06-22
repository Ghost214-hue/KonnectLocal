<?php
require_once __DIR__ . '/../../router/Router.php';
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

if (!isset($_SESSION['kl_user'])) {
    header('Location: ' . Router::makeSignInUrl());
    exit();
}

$active_page = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Dashboard — KonnectLocal</title>
  <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
</head>
<body>
<?php require_once __DIR__ . '/../components/navabar.php'; ?>
  <div class="kl-dashboard-shell">
    <div class="kl-content-grid">
      <div class="kl-card">
        <h1 class="text-2xl font-semibold text-gray-900">Admin Dashboard</h1>
        <p class="mt-2 text-sm text-gray-600">Administrator access granted. Use the sidebar to manage users, verification, revenue, moderation, and settings.</p>
      </div>
      <div class="kl-card mt-6">
        <p class="text-sm text-gray-500">This is a placeholder page. Add the admin dashboard layout and content here as needed.</p>
      </div>
    </div>
  </div>
</body>
</html>
