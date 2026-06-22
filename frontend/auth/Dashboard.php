<?php

session_start();
require_once __DIR__ . '/../../router/Router.php';

if (!isset($_SESSION['kl_user'])) {
    header('Location: ' . Router::makeSignInUrl());
    exit();
}
require_once __DIR__ . '/../../backend/api/auth/Dashboard.php';

// Session data
$user      = $_SESSION['kl_user'];
$user_id   = (int) $user['id'];
$full_name = $user['full_name'];
$email     = $user['email'];
$role      = $user['role'];


$dashboard_data = [];

if ($role === 'admin') {
    $r = $mysqli->query("SELECT COUNT(*) AS c FROM users"); 
    $dashboard_data['total_users'] = $r ? (int)$r->fetch_assoc()['c'] : 0;
    $r = $mysqli->query("SELECT COUNT(*) AS c FROM bookings");
    $dashboard_data['total_bookings'] = $r ? (int)$r->fetch_assoc()['c'] : 0;
    $r = $mysqli->query("SELECT COUNT(*) AS c FROM users WHERE role = 'provider'");
    $dashboard_data['total_providers'] = $r ? (int)$r->fetch_assoc()['c'] : 0;
    $r = $mysqli->query("SELECT COUNT(*) AS c FROM users WHERE role = 'customer'");
    $dashboard_data['total_customers'] = $r ? (int)$r->fetch_assoc()['c'] : 0;
    $r = $mysqli->query("SELECT COUNT(*) AS c FROM disputes WHERE status = 'open'");
    $dashboard_data['open_disputes'] = $r ? (int)$r->fetch_assoc()['c'] : 0;
    $r = $mysqli->query("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE payment_status='paid'");
    $dashboard_data['total_revenue'] = $r ? (float)$r->fetch_assoc()['t'] : 0;
    $r = $mysqli->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    $dashboard_data['recent_users'] = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

} elseif ($role === 'provider') {
    $s = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE provider_id=? AND status IN ('pending','accepted')");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['active_jobs'] = (int)$s->get_result()->fetch_assoc()['c']; $s->close();

    $s = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE provider_id=? AND status='completed'");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['completed_jobs'] = (int)$s->get_result()->fetch_assoc()['c']; $s->close();

    $s = $mysqli->prepare("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE provider_id=? AND payment_status='paid'");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['earnings'] = (float)$s->get_result()->fetch_assoc()['t']; $s->close();

    $s = $mysqli->prepare("SELECT COALESCE(AVG(rating),0) AS r FROM reviews WHERE reviewee_id=?");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['rating'] = round((float)$s->get_result()->fetch_assoc()['r'], 1); $s->close();

    $s = $mysqli->prepare("SELECT b.id,b.booking_date,b.status,b.total_amount,u.full_name AS customer_name FROM bookings b JOIN users u ON u.id=b.customer_id WHERE b.provider_id=? ORDER BY b.created_at DESC LIMIT 5");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['recent_bookings'] = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();

} else { // customer
    $s = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE customer_id=? AND status IN ('pending','accepted')");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['active_requests'] = (int)$s->get_result()->fetch_assoc()['c']; $s->close();

    $s = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE customer_id=? AND status='completed'");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['completed_jobs'] = (int)$s->get_result()->fetch_assoc()['c']; $s->close();

    $s = $mysqli->prepare("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE customer_id=? AND payment_status='paid'");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['total_spent'] = (float)$s->get_result()->fetch_assoc()['t']; $s->close();

    $s = $mysqli->prepare("SELECT b.id,b.booking_date,b.status,b.total_amount,u.full_name AS provider_name FROM bookings b JOIN users u ON u.id=b.provider_id WHERE b.customer_id=? ORDER BY b.created_at DESC LIMIT 5");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['recent_bookings'] = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();
}

$active_page = 'overview';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — KonnectLocal</title>
    <link rel="stylesheet" href="/KonnectLocal/frontend/assets/css/output.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="kl-body">

<!-- Mobile overlay -->
<div class="kl-overlay" id="klOverlay" onclick="klToggleSidebar()"></div>

<?php require_once __DIR__ . '/../components/navabar.php'; ?>
<!-- ↑ opens <aside.kl-sidebar> + <div.kl-main><header.kl-topbar><div.kl-content> -->

<!-- ══════════════════════════════════════════════
     PAGE CONTENT (inside .kl-content)
════════════════════════════════════════════════ -->

<?php if (isset($_SESSION['success_message'])): ?>
<div class="bg-green-50 text-green-800 border border-green-200 rounded-xl px-4 py-3 mb-6 text-sm font-medium">
    ✓ <?= htmlspecialchars($_SESSION['success_message']) ?>
    <?php unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>


<!-- ── ADMIN ─────────────────────────────────── -->
<?php if ($role === 'admin'): ?>

<div class="welcome-banner">
    <div>
        <h2>Admin Control Centre</h2>
        <p>Full platform overview — users, bookings, revenue &amp; disputes.</p>
    </div>
    <span class="bg-white/20 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap">🛡️ Administrator</span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="stat-card-green bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-green-100 grid place-items-center text-base">👥</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Total Users</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= number_format($dashboard_data['total_users']) ?></p>
        <p class="text-xs text-gray-400"><?= $dashboard_data['total_providers'] ?> providers · <?= $dashboard_data['total_customers'] ?> customers</p>
    </div>
    <div class="stat-card-blue bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-blue-100 grid place-items-center text-base">📋</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Total Bookings</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= number_format($dashboard_data['total_bookings']) ?></p>
        <p class="text-xs text-gray-400">All time</p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-amber-100 grid place-items-center text-base">💰</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Platform Revenue</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none">Ksh <?= number_format($dashboard_data['total_revenue']) ?></p>
        <p class="text-xs text-gray-400">From paid bookings</p>
    </div>
    <div class="stat-card-red bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-red-100 grid place-items-center text-base">⚠️</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Open Disputes</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= $dashboard_data['open_disputes'] ?></p>
        <p class="text-xs text-gray-400">Needs attention</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Admin Tools</p>
        <a href="<?= htmlspecialchars(Router::route('admin.users')) ?>"        class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-white bg-green-600 hover:bg-green-800 transition-colors">Manage Users</a>
        <a href="<?= htmlspecialchars(Router::route('admin.verification')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Verification Queue</a>
        <a href="<?= htmlspecialchars(Router::route('admin.revenue')) ?>"      class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Revenue &amp; Payouts</a>
        <a href="<?= htmlspecialchars(Router::route('admin.moderation')) ?>"   class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Moderation</a>
        <a href="<?= htmlspecialchars(Router::route('admin.settings')) ?>"     class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-red-600 border border-red-100 hover:bg-red-50 transition-colors mt-2">Platform Settings</a>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Recently Registered Users</p>
        <?php if (!empty($dashboard_data['recent_users'])): ?>
            <?php foreach ($dashboard_data['recent_users'] as $u):
                $dc = $u['role'] === 'admin' ? 'dot-red' : ($u['role'] === 'provider' ? 'dot-blue' : 'dot-green'); ?>
            <div class="flex items-start gap-3 py-3 border-b border-gray-100 last:border-0">
                <div class="<?= $dc ?> w-2 h-2 rounded-full mt-1.5 shrink-0"></div>
                <div>
                    <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($u['full_name']) ?> <span class="pill pill-<?= $u['role'] ?>"><?= $u['role'] ?></span></p>
                    <p class="text-xs text-gray-400 mt-0.5"><?= htmlspecialchars($u['email']) ?> · <?= date('d M Y', strtotime($u['created_at'])) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-8 text-gray-400"><p class="text-3xl mb-2">👤</p><p class="text-sm">No users yet.</p></div>
        <?php endif; ?>
    </div>
</div>


<!-- ── PROVIDER ───────────────────────────────── -->
<?php elseif ($role === 'provider'): ?>

<div class="welcome-banner">
    <div>
        <h2>Welcome back, <?= htmlspecialchars($full_name) ?>!</h2>
        <p>Here's how your service business is performing today.</p>
    </div>
    <span class="bg-white/20 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap">🔧 Provider</span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="stat-card-blue bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-blue-100 grid place-items-center text-base">📌</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Active Jobs</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= $dashboard_data['active_jobs'] ?></p>
        <p class="text-xs text-gray-400">Pending &amp; accepted</p>
    </div>
    <div class="stat-card-green bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-green-100 grid place-items-center text-base">✅</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Completed</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= $dashboard_data['completed_jobs'] ?></p>
        <p class="text-xs text-gray-400">All time</p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-amber-100 grid place-items-center text-base">💵</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Total Earnings</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none">Ksh <?= number_format($dashboard_data['earnings']) ?></p>
        <p class="text-xs text-gray-400">From paid bookings</p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-amber-100 grid place-items-center text-base">⭐</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Your Rating</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= $dashboard_data['rating'] ?: '—' ?></p>
        <p class="text-xs text-gray-400"><?= $dashboard_data['rating'] ? 'out of 5.0' : 'No reviews yet' ?></p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Quick Actions</p>
        <a href="<?= htmlspecialchars(Router::route('provider.bookings')) ?>"  class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-white bg-green-600 hover:bg-green-800 transition-colors">View Booking Requests</a>
        <a href="<?= htmlspecialchars(Router::route('provider.services')) ?>"  class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Manage My Services</a>
        <a href="<?= htmlspecialchars(Router::route('provider.analytics')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Earnings Analytics</a>
        <a href="<?= htmlspecialchars(Router::route('provider.settings')) ?>"  class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Edit My Profile</a>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Recent Bookings</p>
        <?php if (!empty($dashboard_data['recent_bookings'])): ?>
            <?php foreach ($dashboard_data['recent_bookings'] as $b):
                $dc = $b['status']==='completed'?'dot-green':($b['status']==='accepted'?'dot-blue':($b['status']==='rejected'?'dot-red':'dot-amber')); ?>
            <div class="flex items-start gap-3 py-3 border-b border-gray-100 last:border-0">
                <div class="<?= $dc ?> w-2 h-2 rounded-full mt-1.5 shrink-0"></div>
                <div class="flex-1">
                    <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($b['customer_name']) ?> <span class="pill pill-<?= $b['status'] ?>"><?= $b['status'] ?></span></p>
                    <p class="text-xs text-gray-400 mt-0.5"><?= date('d M Y', strtotime($b['booking_date'])) ?><?= $b['total_amount'] ? ' · Ksh '.number_format($b['total_amount']) : '' ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-8 text-gray-400"><p class="text-3xl mb-2">📭</p><p class="text-sm">No bookings yet.</p></div>
        <?php endif; ?>
    </div>
</div>


<!-- ── CUSTOMER ───────────────────────────────── -->
<?php else: ?>

<div class="welcome-banner">
    <div>
        <h2>Welcome back, <?= htmlspecialchars($full_name) ?>!</h2>
        <p>Find trusted local professionals or track your existing requests.</p>
    </div>
    <span class="bg-white/20 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap">🏠 Customer</span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="stat-card-blue bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-blue-100 grid place-items-center text-base">🔄</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Active Requests</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= $dashboard_data['active_requests'] ?></p>
        <p class="text-xs text-gray-400">In progress</p>
    </div>
    <div class="stat-card-green bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-green-100 grid place-items-center text-base">✅</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Completed</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none"><?= $dashboard_data['completed_jobs'] ?></p>
        <p class="text-xs text-gray-400">Services received</p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5 flex flex-col gap-2 hover:shadow-md transition-shadow">
        <div class="w-9 h-9 rounded-lg bg-amber-100 grid place-items-center text-base">💳</div>
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Total Spent</p>
        <p class="text-3xl font-extrabold text-gray-900 leading-none">Ksh <?= number_format($dashboard_data['total_spent']) ?></p>
        <p class="text-xs text-gray-400">All time</p>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">What do you need today?</p>
        <a href="<?= htmlspecialchars(Router::route('home')) ?>"              class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-white bg-green-600 hover:bg-green-800 transition-colors">Find a Service Provider</a>
        <a href="<?= htmlspecialchars(Router::route('customer.bookings')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">View My Requests</a>
        <a href="<?= htmlspecialchars(Router::route('customer.payments')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Payment History</a>
        <a href="<?= htmlspecialchars(Router::route('customer.reviews')) ?>"  class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Leave a Review</a>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Recent Bookings</p>
        <?php if (!empty($dashboard_data['recent_bookings'])): ?>
            <?php foreach ($dashboard_data['recent_bookings'] as $b):
                $dc = $b['status']==='completed'?'dot-green':($b['status']==='accepted'?'dot-blue':($b['status']==='rejected'?'dot-red':'dot-amber')); ?>
            <div class="flex items-start gap-3 py-3 border-b border-gray-100 last:border-0">
                <div class="<?= $dc ?> w-2 h-2 rounded-full mt-1.5 shrink-0"></div>
                <div class="flex-1">
                    <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($b['provider_name']) ?> <span class="pill pill-<?= $b['status'] ?>"><?= $b['status'] ?></span></p>
                    <p class="text-xs text-gray-400 mt-0.5"><?= date('d M Y', strtotime($b['booking_date'])) ?><?= $b['total_amount'] ? ' · Ksh '.number_format($b['total_amount']) : '' ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="text-center py-8 text-gray-400"><p class="text-3xl mb-2">🔍</p><p class="text-sm">No bookings yet. Browse providers!</p></div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

        </div><!-- /.kl-content -->
    </div><!-- /.kl-main -->

<script>
function klToggleSidebar() {
    document.getElementById('klSidebar').classList.toggle('open');
    document.getElementById('klOverlay').classList.toggle('show');
}
</script>
</body>
</html>
