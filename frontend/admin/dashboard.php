<?php
require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('dashboard');
$mysqli = $ctx['mysqli'];

// Fetch admin stats
$total_users = 0; $total_bookings = 0; $total_revenue = 0; $open_disputes = 0;
$total_providers = 0; $total_customers = 0; $recent_users = [];

$r = $mysqli->query("SELECT COUNT(*) AS c FROM users");
$total_users = $r ? (int)$r->fetch_assoc()['c'] : 0;
$r = $mysqli->query("SELECT COUNT(*) AS c FROM bookings");
$total_bookings = $r ? (int)$r->fetch_assoc()['c'] : 0;
$r = $mysqli->query("SELECT COUNT(*) AS c FROM users WHERE role='provider'");
$total_providers = $r ? (int)$r->fetch_assoc()['c'] : 0;
$r = $mysqli->query("SELECT COUNT(*) AS c FROM users WHERE role='customer'");
$total_customers = $r ? (int)$r->fetch_assoc()['c'] : 0;
$r = $mysqli->query("SELECT COALESCE(SUM(total_amount),0) AS t FROM bookings WHERE payment_status='paid'");
$total_revenue = $r ? (float)$r->fetch_assoc()['t'] : 0;
$r = $mysqli->query("SELECT COUNT(*) AS c FROM disputes WHERE status='open'");
$open_disputes = $r ? (int)$r->fetch_assoc()['c'] : 0;
$r = $mysqli->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
$recent_users = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];

admin_page_start('Admin Dashboard', 'dashboard');
?>

<!-- Welcome Banner - Enhanced -->
<div class="relative overflow-hidden rounded-3xl mb-8 p-8 sm:p-12 text-white group"
     style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 25%, #334155 50%, #1e293b 75%, #0f172a 100%);">
    <!-- Animated gradient background -->
    <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent"></div>
    
    <!-- Floating orbs for futuristic feel -->
    <div class="absolute -top-20 -right-20 w-72 h-72 rounded-full bg-gradient-to-br from-violet-500/20 to-blue-500/10 blur-3xl opacity-60 group-hover:opacity-100 transition-opacity duration-700"></div>
    <div class="absolute -bottom-24 -left-20 w-96 h-96 rounded-full bg-gradient-to-tr from-slate-600/15 to-slate-400/5 blur-3xl opacity-40 group-hover:opacity-80 transition-opacity duration-700"></div>
    <div class="absolute top-1/2 right-1/4 w-48 h-48 rounded-full bg-gradient-to-br from-slate-400/10 to-transparent blur-2xl opacity-30"></div>
    
    <!-- Content -->
    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-8">
        <div class="flex-1">
            <div class="inline-flex items-center gap-2 mb-4 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20">
                <span class="w-2 h-2 bg-violet-400 rounded-full animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-200">Live System</span>
            </div>
            <h1 class="text-4xl sm:text-5xl font-black tracking-tighter mb-3 drop-shadow-lg">
                <span class="bg-gradient-to-r from-white via-slate-100 to-slate-200 bg-clip-text text-transparent">Control Centre</span>
                <span class="text-violet-300"> 🛡️</span>
            </h1>
            <p class="text-slate-200 text-base sm:text-lg font-medium leading-relaxed max-w-2xl">
                Monitor platform metrics, manage users, verify providers, and track revenue in real-time.
            </p>
        </div>
        
        <!-- Status Card -->
        <div class="shrink-0 bg-gradient-to-br from-violet-500/20 to-purple-600/10 backdrop-blur-lg border border-white/20 rounded-2xl px-6 py-4 space-y-1">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 bg-violet-400 rounded-full animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-widest text-slate-300">Administrator</span>
            </div>
            <p class="text-sm font-semibold text-white">System Online</p>
            <p class="text-xs text-slate-400">All systems operational</p>
        </div>
    </div>
</div>

<!-- Stats Grid - Enhanced -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
    <?php
    $stats = [
        ['label'=>'Total Users', 'value'=>number_format($total_users), 'sub'=>$total_providers.' providers · '.$total_customers.' customers', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z"/>', 'gradient'=>'from-emerald-500 to-green-600', 'accent'=>'emerald', 'icon_bg'=>'from-emerald-100 to-green-50', 'icon_color'=>'text-emerald-600'],
        ['label'=>'Total Bookings', 'value'=>number_format($total_bookings), 'sub'=>'All time platform activity', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>', 'gradient'=>'from-blue-500 to-cyan-600', 'accent'=>'blue', 'icon_bg'=>'from-blue-100 to-cyan-50', 'icon_color'=>'text-blue-600'],
        ['label'=>'Platform Revenue', 'value'=>'Ksh '.number_format($total_revenue), 'sub'=>'From paid bookings', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z"/>', 'gradient'=>'from-amber-500 to-orange-600', 'accent'=>'amber', 'icon_bg'=>'from-amber-100 to-orange-50', 'icon_color'=>'text-amber-600'],
        ['label'=>'Open Disputes', 'value'=>$open_disputes, 'sub'=>'Requires immediate attention', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z"/>', 'gradient'=>'from-red-500 to-pink-600', 'accent'=>'red', 'icon_bg'=>'from-red-100 to-pink-50', 'icon_color'=>'text-red-600'],
    ];
    foreach ($stats as $s): ?>
    <div class="group stat-card hover-lift">
        <!-- Gradient overlay on hover -->
        <div class="absolute inset-0 bg-gradient-to-br <?= $s['gradient'] ?> opacity-0 group-hover:opacity-5 transition-all duration-500 rounded-2xl"></div>
        
        <!-- Floating accent circle -->
        <div class="absolute -right-8 -top-8 w-32 h-32 rounded-full bg-gradient-to-br <?= $s['gradient'] ?> opacity-[0.03] group-hover:opacity-[0.08] transition-opacity duration-500"></div>
        
        <div class="relative">
            <!-- Icon -->
            <div class="w-12 h-12 rounded-xl bg-gradient-to-br <?= $s['icon_bg'] ?> flex items-center justify-center mb-4 group-hover:scale-125 group-hover:rotate-3 transition-transform duration-500 shadow-md">
                <svg class="w-6 h-6 <?= $s['icon_color'] ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><?= $s['icon'] ?></svg>
            </div>
            
            <!-- Label -->
            <p class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-1.5 letter-spacing-wide"><?= $s['label'] ?></p>
            
            <!-- Value with animation -->
            <p class="text-4xl font-black text-gray-900 leading-tight tracking-tighter mb-2 group-hover:text-transparent group-hover:bg-gradient-to-r group-hover:from-gray-900 group-hover:to-gray-600 group-hover:bg-clip-text transition-all duration-500"><?= $s['value'] ?></p>
            
            <!-- Subtext -->
            <p class="text-xs text-gray-400 font-medium group-hover:text-gray-600 transition-colors duration-300"><?= $s['sub'] ?></p>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Admin Tools + Recent Users - Enhanced -->
<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Admin Tools -->
    <div class="card-elevated overflow-hidden group hover-lift">
        <!-- Enhanced header -->
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-slate-50 via-slate-50 to-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-lg" 
                     style="background: linear-gradient(135deg, #475569, #334155);">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">Administrative Tools</p>
                    <p class="text-xs text-gray-500">Platform management & control</p>
                </div>
            </div>
        </div>
        
        <!-- Tools list -->
        <div class="p-5 space-y-3">
            <a href="<?= htmlspecialchars(Router::route('admin.users')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-bold text-white transition-all duration-300 group/btn hover:shadow-lg active:scale-95"
               style="background: linear-gradient(135deg, #475569, #334155);">
                <span>👥 Manage Users</span>
                <svg class="w-4 h-4 opacity-70 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('admin.verification')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-slate-200 hover:border-slate-400 hover:bg-slate-50/80 transition-all duration-300 group/btn">
                <span>✅ Verification Queue</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-slate-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('admin.revenue')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-slate-200 hover:border-amber-300 hover:bg-amber-50/50 transition-all duration-300 group/btn">
                <span>💰 Revenue & Payouts</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-amber-500 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('admin.moderation')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-slate-200 hover:border-red-300 hover:bg-red-50/50 transition-all duration-300 group/btn">
                <span>🔍 Moderation</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-red-500 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('admin.settings')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-slate-200 hover:border-purple-300 hover:bg-purple-50/50 transition-all duration-300 group/btn">
                <span>⚙️ Platform Settings</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-purple-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
        </div>
    </div>

    <!-- Recent Users - Enhanced -->
    <div class="card-elevated overflow-hidden group hover-lift">
        <!-- Header -->
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-slate-50 via-blue-50 to-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-lg" 
                     style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">Recently Registered</p>
                    <p class="text-xs text-gray-500">New users on platform</p>
                </div>
            </div>
        </div>
        
        <!-- Users List -->
        <div class="p-5">
            <?php if (!empty($recent_users)): ?>
                <div class="space-y-3">
                <?php foreach ($recent_users as $u): ?>
                    <div class="group/user flex items-center gap-3 p-3 rounded-xl hover:bg-blue-50/50 transition-all duration-300 border border-transparent hover:border-blue-100">
                        <!-- Avatar -->
                        <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-100 to-indigo-50 flex items-center justify-center text-sm font-bold text-blue-600 shrink-0 shadow-sm group-hover/user:scale-110 transition-transform duration-300">
                            <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                        </div>
                        
                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($u['full_name']) ?></p>
                                <span class="text-xs font-bold px-2.5 py-0.5 rounded-full whitespace-nowrap <?= match($u['role']) { 'admin'=>'bg-purple-100/80 text-purple-700 border border-purple-200', 'provider'=>'bg-emerald-100/80 text-emerald-700 border border-emerald-200', default=>'bg-blue-100/80 text-blue-700 border border-blue-200' } ?>"><?= ucfirst($u['role']) ?></span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1 truncate group-hover/user:text-gray-700 transition-colors"><?= htmlspecialchars($u['email']) ?> <span class="text-gray-400">· <?= date('d M Y', strtotime($u['created_at'])) ?></span></p>
                        </div>
                        
                        <!-- Action -->
                        <div class="w-8 h-8 rounded-lg flex items-center justify-center text-gray-400 hover:text-gray-600 hover:bg-gray-100 transition-all duration-300">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-7.5-3 3-3m0 0 3 3m-3-3v11.25m6-2.25h.008v.008h-.008v-.008Z"/>
                            </svg>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="flex flex-col items-center py-12 text-center">
                    <div class="w-16 h-16 rounded-2xl bg-slate-50 flex items-center justify-center mb-3 text-3xl">👥</div>
                    <p class="text-sm font-semibold text-gray-600">No users registered yet</p>
                    <p class="text-xs text-gray-400 mt-1">Awaiting new user registrations</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

</div>

<?php admin_page_end(); ?>