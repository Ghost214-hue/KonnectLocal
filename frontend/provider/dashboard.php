<?php
/* ── SVG icon helpers ── */
define('M_CALENDAR', '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>');
define('M_CHECK', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>');
define('M_WALLET', '<path stroke-linecap="round" stroke-linejoin="round" d="M21 12a2.25 2.25 0 0 0-2.25-2.25H15a3 3 0 1 1-6 0H5.25A2.25 2.25 0 0 0 3 12m18 0v6a2.25 2.25 0 0 1-2.25 2.25H5.25A2.25 2.25 0 0 1 3 18v-6m18 0V9M3 12V9m18 0a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 9m18 0V6a2.25 2.25 0 0 0-2.25-2.25H5.25A2.25 2.25 0 0 0 3 6v3"/>');
define('M_STAR', '<path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 0 1 1.04 0l2.125 5.111a.563.563 0 0 0 .475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 0 0-.182.557l1.285 5.385a.562.562 0 0 1-.84.61l-4.725-2.885a.562.562 0 0 0-.586 0L6.982 20.54a.562.562 0 0 1-.84-.61l1.285-5.386a.562.562 0 0 0-.182-.557l-4.204-3.602a.562.562 0 0 1 .321-.988l5.518-.442a.563.563 0 0 0 .475-.345L11.48 3.5Z"/>');

require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('overview');
$user = $ctx['user'];
$analytics = $ctx['analytics'];
$bookings = provider_get_bookings($ctx['mysqli'], $ctx['provider_id'], 5);
$services = provider_get_services($ctx['mysqli'], $ctx['provider_id']);

provider_page_start('Provider Dashboard', 'overview');
?>

<!-- Welcome Banner - Enhanced -->
<div class="relative overflow-hidden rounded-3xl mb-8 p-8 sm:p-12 text-white group"
     style="background: linear-gradient(135deg, #047857 0%, #059669 25%, #10b981 50%, #34d399 50%, #10b981 75%, #059669 100%);">
    <!-- Animated gradient background -->
    <div class="absolute inset-0 bg-gradient-to-t from-black/30 via-transparent to-transparent"></div>
    
    <!-- Floating orbs for futuristic feel -->
    <div class="absolute -top-20 -right-20 w-72 h-72 rounded-full bg-gradient-to-br from-emerald-400/25 to-green-500/15 blur-3xl opacity-60 group-hover:opacity-100 transition-opacity duration-700"></div>
    <div class="absolute -bottom-24 -left-20 w-96 h-96 rounded-full bg-gradient-to-tr from-emerald-600/15 to-emerald-400/5 blur-3xl opacity-40 group-hover:opacity-80 transition-opacity duration-700"></div>
    <div class="absolute top-1/2 right-1/4 w-48 h-48 rounded-full bg-gradient-to-br from-green-300/10 to-transparent blur-2xl opacity-30"></div>
    
    <!-- Content -->
    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-8">
        <div class="flex-1">
            <div class="inline-flex items-center gap-2 mb-4 px-4 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/30">
                <span class="w-2 h-2 bg-emerald-200 rounded-full animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-50">Live Status</span>
            </div>
            <h1 class="text-4xl sm:text-5xl font-black tracking-tighter mb-3 drop-shadow-lg">
                <span class="bg-gradient-to-r from-white via-emerald-50 to-green-100 bg-clip-text text-transparent">Welcome back,</span>
                <br/>
                <span class="text-white"><?= htmlspecialchars($user['full_name']) ?></span>
                <span class="text-emerald-200"> 👋</span>
            </h1>
            <p class="text-emerald-50 text-base sm:text-lg font-medium leading-relaxed max-w-2xl">
                Manage your local services, track your bookings, monitor earnings, and grow your business.
            </p>
        </div>
        
        <!-- Status Card -->
        <div class="shrink-0 bg-gradient-to-br from-emerald-500/20 to-green-600/10 backdrop-blur-lg border border-white/20 rounded-2xl px-6 py-4 space-y-1">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 bg-emerald-300 rounded-full animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-100">Service Provider</span>
            </div>
            <p class="text-sm font-semibold text-white">Status: Active</p>
            <p class="text-xs text-emerald-100"><?= $analytics['active_jobs'] ?> active jobs</p>
        </div>
    </div>
</div>

<!-- Stats Grid - Enhanced -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-8">
    <?php
    $stats = [
        ['label'=>'Active Jobs', 'value'=>$analytics['active_jobs'], 'sub'=>'Pending & accepted bookings', 'icon'=>M_CALENDAR, 'gradient'=>'from-emerald-500 to-green-600', 'accent'=>'emerald', 'icon_bg'=>'from-emerald-100 to-green-50', 'icon_color'=>'text-emerald-600'],
        ['label'=>'Completed', 'value'=>$analytics['completed_jobs'], 'sub'=>'Total finished jobs', 'icon'=>M_CHECK, 'gradient'=>'from-blue-500 to-cyan-600', 'accent'=>'blue', 'icon_bg'=>'from-blue-100 to-cyan-50', 'icon_color'=>'text-blue-600'],
        ['label'=>'Earnings', 'value'=>'Ksh '.number_format($analytics['earnings']), 'sub'=>'From paid bookings', 'icon'=>M_WALLET, 'gradient'=>'from-amber-500 to-orange-600', 'accent'=>'amber', 'icon_bg'=>'from-amber-100 to-orange-50', 'icon_color'=>'text-amber-600'],
        ['label'=>'Rating', 'value'=>$analytics['rating'] ?: '—', 'sub'=>$analytics['reviews_count'].' reviews', 'icon'=>M_STAR, 'gradient'=>'from-purple-500 to-pink-600', 'accent'=>'purple', 'icon_bg'=>'from-purple-100 to-pink-50', 'icon_color'=>'text-purple-600'],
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

<!-- Quick Actions + Recent Bookings - Enhanced -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Quick Actions -->
    <div class="card-elevated overflow-hidden group hover-lift">
        <!-- Enhanced header -->
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-emerald-50 via-green-50 to-emerald-50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-lg" 
                     style="background: linear-gradient(135deg, #10b981, #059669);">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">Quick Actions</p>
                    <p class="text-xs text-gray-500">Manage your services & bookings</p>
                </div>
            </div>
        </div>
        <div class="p-5 space-y-3">
            <a href="<?= htmlspecialchars(Router::route('provider.bookings')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-bold text-white transition-all duration-300 group/btn hover:shadow-lg active:scale-95"
               style="background: linear-gradient(135deg, #10b981, #059669);">
                <span>📅 Booking Requests</span>
                <svg class="w-4 h-4 opacity-70 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('provider.services')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-emerald-200 hover:border-emerald-400 hover:bg-emerald-50/80 transition-all duration-300 group/btn">
                <span>🔧 My Services</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-emerald-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('provider.analytics')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-blue-200 hover:border-blue-400 hover:bg-blue-50/80 transition-all duration-300 group/btn">
                <span>📊 Earnings Analytics</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-blue-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('provider.settings')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-purple-200 hover:border-purple-400 hover:bg-purple-50/80 transition-all duration-300 group/btn">
                <span>⚙️ Profile Settings</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-purple-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
        </div>
    </div>

    <!-- Recent Bookings -->
    <div class="lg:col-span-2 bg-white/70 backdrop-blur-sm rounded-2xl border border-gray-100/80 shadow-sm p-6">
        <div class="flex items-center justify-between mb-5 pb-4 border-b border-gray-100">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center">
                    <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/></svg>
                </div>
                <p class="text-sm font-bold text-gray-900">Recent Bookings</p>
            </div>
            <a href="<?= htmlspecialchars(Router::route('provider.bookings')) ?>" class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 transition-colors">View all →</a>
        </div>
        <?php if (!empty($bookings)): ?>
            <div class="space-y-2">
            <?php foreach ($bookings as $b): ?>
                <div class="flex items-center justify-between gap-4 p-3 rounded-xl hover:bg-gray-50/80 transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="w-9 h-9 rounded-full bg-gradient-to-br from-emerald-100 to-green-50 flex items-center justify-center text-sm font-bold text-emerald-700 shrink-0 shadow-sm">
                            <?= strtoupper(substr($b['customer_name'] ?? 'C', 0, 1)) ?>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($b['customer_name'] ?? 'Customer') ?></p>
                            <p class="text-xs text-gray-400 mt-0.5"><?= date('d M Y', strtotime($b['booking_date'] ?? 'now')) ?></p>
                        </div>
                    </div>
                    <span class="shrink-0 pill <?= provider_status_pill($b['status'] ?? 'pending') ?>"><?= htmlspecialchars($b['status'] ?? 'pending') ?></span>
                </div>
            <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="flex flex-col items-center py-12 text-center">
                <div class="w-14 h-14 rounded-2xl bg-gray-50 flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25"/></svg>
                </div>
                <p class="text-sm font-semibold text-gray-600">No bookings yet</p>
                <p class="text-xs text-gray-400 mt-1">New customer requests will appear here.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php provider_page_end(); ?>