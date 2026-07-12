<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../../router/Router.php';

// Redirect to role-specific dashboard
if (isset($_SESSION['kl_user'])) {
    $role = $_SESSION['kl_user']['role'] ?? null;
    if ($role && Router::getRoleDashboard($role) !== Router::getRouteMap()['auth.dashboard']) {
        header('Location: ' . Router::makeRedirectUrl(Router::getRoleDashboard($role)));
        exit();
    }
}

if (!isset($_SESSION['kl_user'])) {
    header('Location: ' . Router::makeSignInUrl());
    exit();
}
require_once __DIR__ . '/../../backend/api/auth/Dashboard.php';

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

    $s = $mysqli->prepare("SELECT COALESCE(AVG(rating),0) AS r, COUNT(*) AS cnt FROM reviews WHERE reviewee_id=?");
    $s->bind_param('i', $user_id); $s->execute();
    $rv = $s->get_result()->fetch_assoc(); $s->close();
    $dashboard_data['rating']        = round((float)$rv['r'], 1);
    $dashboard_data['reviews_count'] = (int)$rv['cnt'];

    $s = $mysqli->prepare("SELECT b.id,b.booking_date,b.booking_time,b.status,b.total_amount,u.full_name AS customer_name FROM bookings b JOIN users u ON u.id=b.customer_id WHERE b.provider_id=? ORDER BY b.created_at DESC LIMIT 5");
    $s->bind_param('i', $user_id); $s->execute();
    $dashboard_data['recent_bookings'] = $s->get_result()->fetch_all(MYSQLI_ASSOC); $s->close();

} else {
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

/* ── helpers ───────────────────────────────────────────────── */
function pill_classes(string $status): string {
    return match(strtolower($status)) {
        'pending'   => 'bg-yellow-50 text-yellow-700 border border-yellow-200',
        'accepted'  => 'bg-blue-50   text-blue-700   border border-blue-200',
        'completed' => 'bg-green-50  text-green-700  border border-green-200',
        'cancelled',
        'rejected'  => 'bg-red-50    text-red-600    border border-red-200',
        'admin'     => 'bg-purple-50 text-purple-700 border border-purple-200',
        'provider'  => 'bg-blue-50   text-blue-700   border border-blue-200',
        'customer'  => 'bg-green-50  text-green-700  border border-green-200',
        default     => 'bg-gray-100  text-gray-600   border border-gray-200',
    };
}

/* banner config per role */
$banner = match($role) {
    'admin'    => [
        'gradient' => 'from-slate-700 via-slate-800 to-slate-900',
        'eyebrow'  => 'Admin',
        'title'    => 'Control Centre',
        'sub'      => 'Full platform overview — users, bookings, revenue &amp; disputes.',
        'badge'    => '🛡️ Administrator',
    ],
    'provider' => [
        'gradient' => 'from-green-600 via-emerald-600 to-teal-600',
        'eyebrow'  => 'Dashboard',
        'title'    => 'Welcome back, ' . htmlspecialchars($full_name) . '!',
        'sub'      => 'Here\'s how your service business is performing today.',
        'badge'    => '🔧 Service Provider',
    ],
    default    => [
        'gradient' => 'from-blue-600 via-indigo-600 to-violet-600',
        'eyebrow'  => 'Dashboard',
        'title'    => 'Welcome back, ' . htmlspecialchars($full_name) . '!',
        'sub'      => 'Find trusted local professionals or track your existing requests.',
        'badge'    => '🏠 Customer',
    ],
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — KonnectLocal</title>
    <link rel="stylesheet" href="/KonnectLocal/frontend/assets/css/output.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body class="kl-body">

<div class="kl-overlay" id="klOverlay" onclick="klToggleSidebar()"></div>

<?php require_once __DIR__ . '/../components/navabar.php'; ?>

<!-- ══════════════════════════════════════════════
     PAGE CONTENT
════════════════════════════════════════════════ -->

<?php if (isset($_SESSION['success_message'])): ?>
<div class="flex items-center gap-3 bg-gradient-to-r from-green-50 to-emerald-50 text-green-800 border border-green-200 rounded-2xl px-6 py-4 mb-8 text-sm font-semibold shadow-sm">
    <div class="flex-shrink-0">
        <svg class="w-5 h-5 text-green-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
    </div>
    <span><?= htmlspecialchars($_SESSION['success_message']) ?></span>
    <?php unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>

<!-- ═══════════════════════════════════════════════
     BANNER
═══════════════════════════════════════════════ -->
<div class="relative rounded-3xl overflow-hidden mb-10 bg-gradient-to-br <?= $banner['gradient'] ?> shadow-2xl">
    <div class="absolute inset-0 bg-gradient-to-t from-black/20 via-transparent to-transparent"></div>
    <div class="pointer-events-none absolute -top-20 -right-20 w-80 h-80 rounded-full bg-white/8"></div>
    <div class="pointer-events-none absolute -bottom-16 -left-16 w-64 h-64 rounded-full bg-white/5"></div>
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_80%_80%_at_50%_-20%,_rgba(255,255,255,0.1),_rgba(255,255,255,0))]"></div>

    <div class="relative px-6 py-12 sm:px-12 sm:py-16 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-6">
        <div class="flex-1">
            <p class="text-white/50 text-xs font-bold uppercase tracking-wider mb-4 opacity-90"><?= $banner['eyebrow'] ?></p>
            <h2 class="text-4xl sm:text-5xl font-black text-white leading-tight tracking-tight mb-4 drop-shadow-lg"><?= $banner['title'] ?></h2>
            <p class="text-white/65 text-base sm:text-lg font-500 max-w-3xl drop-shadow"><?= $banner['sub'] ?></p>
        </div>
        <div class="self-start sm:self-center shrink-0">
            <span class="inline-flex items-center gap-2.5 bg-white/12 backdrop-blur-lg border border-white/25 rounded-full px-5 py-3 text-xs font-bold text-white whitespace-nowrap hover:bg-white/18 transition-all duration-300 shadow-lg hover:shadow-xl">
                <?= $banner['badge'] ?>
            </span>
        </div>
    </div>
</div>


<?php /* ══════════════════════════════════════════
       ADMIN
       ══════════════════════════════════════════ */
if ($role === 'admin'): ?>

<!-- Stat cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-10">
    <?php
    $admin_stats = [
        ['label'=>'Total Users',       'value'=> number_format($dashboard_data['total_users']),    'sub'=> $dashboard_data['total_providers'].' providers · '.$dashboard_data['total_customers'].' customers', 'icon_color'=>'text-green-600',  'icon_bg'=>'bg-gradient-to-br from-green-100 to-green-50',   'accent'=>'from-green-500 to-emerald-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>'],
        ['label'=>'Total Bookings',    'value'=> number_format($dashboard_data['total_bookings']), 'sub'=>'All time',               'icon_color'=>'text-blue-600',   'icon_bg'=>'bg-gradient-to-br from-blue-100 to-blue-50',    'accent'=>'from-blue-500 to-cyan-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>'],
        ['label'=>'Platform Revenue',  'value'=>'Ksh '.number_format($dashboard_data['total_revenue']), 'sub'=>'From paid bookings','icon_color'=>'text-amber-600',  'icon_bg'=>'bg-gradient-to-br from-amber-100 to-amber-50',   'accent'=>'from-amber-500 to-orange-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/>'],
        ['label'=>'Open Disputes',     'value'=> $dashboard_data['open_disputes'],                 'sub'=>'Needs attention',        'icon_color'=>'text-red-600',    'icon_bg'=>'bg-gradient-to-br from-red-100 to-red-50',     'accent'=>'from-red-500 to-pink-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>'],
    ];
    foreach ($admin_stats as $s): ?>
    <div class="group relative bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 p-6 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br <?= $s['accent'] ?> opacity-0 group-hover:opacity-5 transition-opacity duration-300"></div>
        <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-gradient-to-br <?= $s['accent'] ?> opacity-5 group-hover:opacity-10 transition-opacity duration-300"></div>
        
        <div class="relative">
            <div class="w-12 h-12 rounded-xl <?= $s['icon_bg'] ?> flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 <?= $s['icon_color'] ?>" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><?= $s['icon'] ?></svg>
            </div>
            <p class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2"><?= $s['label'] ?></p>
            <p class="text-3xl lg:text-4xl font-black text-gray-900 leading-tight"><?= $s['value'] ?></p>
            <p class="text-xs text-gray-600 mt-3 font-medium"><?= $s['sub'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-8">
    <!-- Admin tools -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden">
        <div class="bg-gradient-to-r from-slate-50 to-slate-100 px-6 py-5 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-900">Administrative Tools</p>
            </div>
        </div>
        <div class="p-6 space-y-3">
            <a href="<?= htmlspecialchars(Router::route('admin.users')) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-slate-800 to-slate-900 hover:from-slate-900 hover:to-slate-950 hover:shadow-lg transition-all duration-300 group">
                <span>Manage Users</span>
                <svg class="w-4 h-4 opacity-70 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
            <?php
            $admin_links = [
                ['route'=>'admin.verification', 'label'=>'Verification Queue', 'icon_bg'=>'bg-green-100', 'icon_color'=>'text-green-600'],
                ['route'=>'admin.revenue',       'label'=>'Revenue & Payouts', 'icon_bg'=>'bg-amber-100', 'icon_color'=>'text-amber-600'],
                ['route'=>'admin.moderation',    'label'=>'Moderation', 'icon_bg'=>'bg-orange-100', 'icon_color'=>'text-orange-600'],
            ];
            foreach ($admin_links as $l): ?>
            <a href="<?= htmlspecialchars(Router::route($l['route'])) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-semibold text-gray-700 border border-gray-200 hover:border-gray-300 hover:bg-gray-50 hover:shadow-md transition-all duration-300 group">
                <span><?= $l['label'] ?></span>
                <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <?php endforeach; ?>
            <a href="<?= htmlspecialchars(Router::route('admin.settings')) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-semibold text-red-600 border border-red-100 hover:border-red-200 hover:bg-red-50 hover:shadow-md transition-all duration-300 group">
                <span>Platform Settings</span>
                <svg class="w-4 h-4 text-red-300 group-hover:text-red-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
        </div>
    </div>

    <!-- Recently registered -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6">
        <div class="flex items-center gap-2 mb-5 pb-4 border-b border-gray-100">
            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/></svg>
            <p class="text-sm font-bold text-gray-900">Recently Registered</p>
        </div>
        <?php if (!empty($dashboard_data['recent_users'])): ?>
            <div class="divide-y divide-gray-50">
            <?php foreach ($dashboard_data['recent_users'] as $u): ?>
                <div class="flex items-center gap-3 py-3 hover:bg-gray-50/60 -mx-2 px-2 rounded-xl transition-colors">
                    <div class="w-9 h-9 rounded-full bg-gray-100 flex items-center justify-center text-sm font-bold text-gray-600 shrink-0">
                        <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($u['full_name']) ?></p>
                            <span class="text-xs font-semibold px-2 py-0.5 rounded-full <?= pill_classes($u['role']) ?>"><?= ucfirst($u['role']) ?></span>
                        </div>
                        <p class="text-xs text-gray-400 mt-0.5 truncate"><?= htmlspecialchars($u['email']) ?> · <?= date('d M Y', strtotime($u['created_at'])) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex flex-col items-center py-12 text-center">
                <div class="w-12 h-12 rounded-2xl bg-gray-100 flex items-center justify-center mb-3">
                    <svg class="w-6 h-6 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z"/></svg>
                </div>
                <p class="text-sm font-semibold text-gray-500">No users yet</p>
            </div>
        <?php endif; ?>
    </div>
</div>


<?php /* ══════════════════════════════════════════
       PROVIDER
       ══════════════════════════════════════════ */
elseif ($role === 'provider'): ?>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5 mb-10">
    <?php
    $provider_stats = [
        ['label'=>'Active Jobs',     'value'=> $dashboard_data['active_jobs'],                 'sub'=>'Pending &amp; accepted', 'icon_color'=>'text-blue-600',   'icon_bg'=>'bg-gradient-to-br from-blue-100 to-blue-50',    'accent'=>'from-blue-500 to-cyan-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 14.15v4.25c0 1.094-.787 2.036-1.872 2.18-2.087.277-4.216.42-6.378.42s-4.291-.143-6.378-.42c-1.085-.144-1.872-1.086-1.872-2.18v-4.25m16.5 0a2.18 2.18 0 0 0 .75-1.661V8.706c0-1.081-.768-2.015-1.837-2.175a48.114 48.114 0 0 0-3.413-.387m4.5 8.006c-.194.165-.42.295-.673.38A23.978 23.978 0 0 1 12 15.75c-2.648 0-5.195-.429-7.577-1.22a2.016 2.016 0 0 1-.673-.38m0 0A2.18 2.18 0 0 1 3 12.489V8.706c0-1.081.768-2.015 1.837-2.175a48.111 48.111 0 0 1 3.413-.387m7.5 0V5.25A2.25 2.25 0 0 0 13.5 3h-3a2.25 2.25 0 0 0-2.25 2.25v.894m7.5 0a48.667 48.667 0 0 0-7.5 0"/>'],
        ['label'=>'Completed',       'value'=> $dashboard_data['completed_jobs'],              'sub'=>'Finished jobs',          'icon_color'=>'text-green-600',  'icon_bg'=>'bg-gradient-to-br from-green-100 to-green-50',  'accent'=>'from-green-500 to-emerald-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>'],
        ['label'=>'Earnings',        'value'=>'Ksh '.number_format($dashboard_data['earnings']),'sub'=>'From paid bookings',    'icon_color'=>'text-amber-600',  'icon_bg'=>'bg-gradient-to-br from-amber-100 to-amber-50',   'accent'=>'from-amber-500 to-orange-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/>'],
        ['label'=>'Rating',          'value'=> $dashboard_data['rating'] ?: '—',              'sub'=> ($dashboard_data['reviews_count'] ?? 0).' reviews',    'icon_color'=>'text-purple-600', 'icon_bg'=>'bg-gradient-to-br from-purple-100 to-purple-50', 'accent'=>'from-purple-500 to-pink-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/>'],
    ];
    foreach ($provider_stats as $s): ?>
    <div class="group relative bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 p-6 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br <?= $s['accent'] ?> opacity-0 group-hover:opacity-5 transition-opacity duration-300"></div>
        <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-gradient-to-br <?= $s['accent'] ?> opacity-5 group-hover:opacity-10 transition-opacity duration-300"></div>
        
        <div class="relative">
            <div class="w-12 h-12 rounded-xl <?= $s['icon_bg'] ?> flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 <?= $s['icon_color'] ?>" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><?= $s['icon'] ?></svg>
            </div>
            <p class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2"><?= $s['label'] ?></p>
            <p class="text-3xl lg:text-4xl font-black text-gray-900 leading-tight"><?= $s['value'] ?></p>
            <p class="text-xs text-gray-600 mt-3 font-medium"><?= $s['sub'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- Quick actions -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden">
        <div class="bg-gradient-to-r from-green-50 to-emerald-50 px-6 py-5 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-green-600 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-900">Quick Actions</p>
            </div>
        </div>
        <div class="p-6 space-y-3">
            <a href="<?= htmlspecialchars(Router::route('provider.bookings')) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-green-600 to-emerald-600 hover:from-green-700 hover:to-emerald-700 hover:shadow-lg transition-all duration-300 group">
                <span>Booking Requests</span>
                <svg class="w-4 h-4 opacity-70 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
            <?php foreach ([
                ['route'=>'provider.services',  'label'=>'My Services', 'icon_bg'=>'bg-blue-100', 'icon_color'=>'text-blue-600'],
                ['route'=>'provider.analytics', 'label'=>'Earnings Analytics', 'icon_bg'=>'bg-purple-100', 'icon_color'=>'text-purple-600'],
                ['route'=>'provider.settings',  'label'=>'Edit Profile', 'icon_bg'=>'bg-gray-100', 'icon_color'=>'text-gray-600'],
            ] as [$route, $label, $ibg, $ic]): ?>
            <a href="<?= htmlspecialchars(Router::route($route)) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-semibold text-gray-700 border border-gray-200 hover:border-gray-300 hover:bg-gray-50 hover:shadow-md transition-all duration-300 group">
                <span><?= $label ?></span>
                <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent bookings -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 lg:col-span-2">
        <div class="flex items-center justify-between mb-5 pb-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                <p class="text-sm font-bold text-gray-900">Recent Bookings</p>
            </div>
            <a href="<?= htmlspecialchars(Router::route('provider.bookings')) ?>" class="text-xs font-semibold text-green-600 hover:text-green-700 transition-colors">View all →</a>
        </div>
        <?php if (!empty($dashboard_data['recent_bookings'])): ?>
            <div class="divide-y divide-gray-50">
            <?php foreach ($dashboard_data['recent_bookings'] as $b): ?>
                <div class="flex items-center justify-between gap-4 py-3.5 hover:bg-gray-50/60 -mx-2 px-2 rounded-xl transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-green-100 flex items-center justify-center text-sm font-bold text-green-700 shrink-0">
                            <?= strtoupper(substr($b['customer_name'], 0, 1)) ?>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($b['customer_name']) ?></p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                <?= date('d M Y', strtotime($b['booking_date'])) ?>
                                <?= !empty($b['total_amount']) ? ' · Ksh '.number_format($b['total_amount']) : '' ?>
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full <?= pill_classes($b['status']) ?>"><?= ucfirst($b['status']) ?></span>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex flex-col items-center py-14 text-center">
                <div class="w-14 h-14 rounded-2xl bg-gray-100 flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                </div>
                <p class="text-sm font-semibold text-gray-600">No bookings yet</p>
                <p class="text-xs text-gray-400 mt-1">New customer requests will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>


<?php /* ══════════════════════════════════════════
       CUSTOMER
       ══════════════════════════════════════════ */
else: ?>

<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5 mb-10">
    <?php
    $customer_stats = [
        ['label'=>'Active Requests', 'value'=> $dashboard_data['active_requests'],              'sub'=>'In progress',            'icon_color'=>'text-blue-600',   'icon_bg'=>'bg-gradient-to-br from-blue-100 to-blue-50',    'accent'=>'from-blue-500 to-cyan-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>'],
        ['label'=>'Completed',       'value'=> $dashboard_data['completed_jobs'],              'sub'=>'Services received',       'icon_color'=>'text-green-600',  'icon_bg'=>'bg-gradient-to-br from-green-100 to-green-50',  'accent'=>'from-green-500 to-emerald-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>'],
        ['label'=>'Total Spent',     'value'=>'Ksh '.number_format($dashboard_data['total_spent']),'sub'=>'All time',           'icon_color'=>'text-indigo-600', 'icon_bg'=>'bg-gradient-to-br from-indigo-100 to-indigo-50', 'accent'=>'from-indigo-500 to-purple-500', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>'],
    ];
    foreach ($customer_stats as $s): ?>
    <div class="group relative bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 p-6 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br <?= $s['accent'] ?> opacity-0 group-hover:opacity-5 transition-opacity duration-300"></div>
        <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-gradient-to-br <?= $s['accent'] ?> opacity-5 group-hover:opacity-10 transition-opacity duration-300"></div>
        
        <div class="relative">
            <div class="w-12 h-12 rounded-xl <?= $s['icon_bg'] ?> flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 <?= $s['icon_color'] ?>" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><?= $s['icon'] ?></svg>
            </div>
            <p class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-2"><?= $s['label'] ?></p>
            <p class="text-3xl lg:text-4xl font-black text-gray-900 leading-tight"><?= $s['value'] ?></p>
            <p class="text-xs text-gray-600 mt-3 font-medium"><?= $s['sub'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <!-- What do you need -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden">
        <div class="bg-gradient-to-r from-indigo-50 to-blue-50 px-6 py-5 border-b border-gray-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-indigo-600 flex items-center justify-center">
                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-900">What do you need?</p>
            </div>
        </div>
        <div class="p-6 space-y-3">
            <a href="<?= htmlspecialchars(Router::route('home')) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-bold text-white bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 hover:shadow-lg transition-all duration-300 group">
                <span>Find a Provider</span>
                <svg class="w-4 h-4 opacity-70 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
            <?php foreach ([
                ['route'=>'customer.bookings', 'label'=>'My Requests', 'icon_bg'=>'bg-blue-100', 'icon_color'=>'text-blue-600'],
                ['route'=>'customer.payments', 'label'=>'Payment History', 'icon_bg'=>'bg-emerald-100', 'icon_color'=>'text-emerald-600'],
                ['route'=>'customer.reviews',  'label'=>'Leave a Review', 'icon_bg'=>'bg-yellow-100', 'icon_color'=>'text-yellow-600'],
            ] as [$route, $label, $ibg, $ic]): ?>
            <a href="<?= htmlspecialchars(Router::route($route)) ?>"
               class="flex items-center justify-between py-3.5 px-4 rounded-xl text-sm font-semibold text-gray-700 border border-gray-200 hover:border-gray-300 hover:bg-gray-50 hover:shadow-md transition-all duration-300 group">
                <span><?= $label ?></span>
                <svg class="w-4 h-4 text-gray-300 group-hover:text-gray-400 group-hover:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Recent bookings -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 lg:col-span-2">
        <div class="flex items-center justify-between mb-5 pb-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                <p class="text-sm font-bold text-gray-900">Recent Bookings</p>
            </div>
            <a href="<?= htmlspecialchars(Router::route('customer.bookings')) ?>" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700 transition-colors">View all →</a>
        </div>
        <?php if (!empty($dashboard_data['recent_bookings'])): ?>
            <div class="divide-y divide-gray-50">
            <?php foreach ($dashboard_data['recent_bookings'] as $b): ?>
                <div class="flex items-center justify-between gap-4 py-3.5 hover:bg-gray-50/60 -mx-2 px-2 rounded-xl transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-indigo-100 flex items-center justify-center text-sm font-bold text-indigo-700 shrink-0">
                            <?= strtoupper(substr($b['provider_name'], 0, 1)) ?>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($b['provider_name']) ?></p>
                            <p class="text-xs text-gray-400 mt-0.5">
                                <?= date('d M Y', strtotime($b['booking_date'])) ?>
                                <?= !empty($b['total_amount']) ? ' · Ksh '.number_format($b['total_amount']) : '' ?>
                            </p>
                        </div>
                    </div>
                    <span class="shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full <?= pill_classes($b['status']) ?>"><?= ucfirst($b['status']) ?></span>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex flex-col items-center py-14 text-center">
                <div class="w-14 h-14 rounded-2xl bg-gray-100 flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                </div>
                <p class="text-sm font-semibold text-gray-600">No bookings yet</p>
                <p class="text-xs text-gray-400 mt-1">Browse providers to get started.</p>
                <a href="<?= htmlspecialchars(Router::route('home')) ?>"
                   class="mt-4 px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition-colors">
                    Find a Provider
                </a>
            </div>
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