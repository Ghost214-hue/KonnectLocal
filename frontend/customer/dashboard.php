<?php
require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('overview');
$user = $ctx['user'];
$analytics = $ctx['analytics'];

customer_page_start('Customer Dashboard', 'overview');
?>

<!-- Welcome Banner - Enhanced -->
<div class="relative overflow-hidden rounded-3xl mb-8 p-8 sm:p-12 text-white group"
     style="background: linear-gradient(135deg, #1e40af 0%, #2563eb 25%, #3b82f6 50%, #60a5fa 50%, #3b82f6 75%, #2563eb 100%);">
    <!-- Animated gradient background -->
    <div class="absolute inset-0 bg-gradient-to-t from-black/25 via-transparent to-transparent"></div>
    
    <!-- Floating orbs for futuristic feel -->
    <div class="absolute -top-20 -right-20 w-72 h-72 rounded-full bg-gradient-to-br from-blue-400/25 to-cyan-500/15 blur-3xl opacity-60 group-hover:opacity-100 transition-opacity duration-700"></div>
    <div class="absolute -bottom-24 -left-20 w-96 h-96 rounded-full bg-gradient-to-tr from-blue-600/15 to-blue-400/5 blur-3xl opacity-40 group-hover:opacity-80 transition-opacity duration-700"></div>
    <div class="absolute top-1/2 right-1/4 w-48 h-48 rounded-full bg-gradient-to-br from-cyan-300/10 to-transparent blur-2xl opacity-30"></div>
    
    <!-- Content -->
    <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-8">
        <div class="flex-1">
            <div class="inline-flex items-center gap-2 mb-4 px-4 py-1.5 rounded-full bg-white/15 backdrop-blur-md border border-white/30">
                <span class="w-2 h-2 bg-blue-200 rounded-full animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-wider text-blue-50">Browse & Book</span>
            </div>
            <h1 class="text-4xl sm:text-5xl font-black tracking-tighter mb-3 drop-shadow-lg">
                <span class="bg-gradient-to-r from-white via-blue-50 to-cyan-100 bg-clip-text text-transparent">Welcome back,</span>
                <br/>
                <span class="text-white"><?= htmlspecialchars($user['full_name'] ?? 'Customer') ?></span>
                <span class="text-blue-200"> 👋</span>
            </h1>
            <p class="text-blue-50 text-base sm:text-lg font-medium leading-relaxed max-w-2xl">
                Find trusted local service providers, book appointments, and manage your requests.
            </p>
        </div>
        
        <!-- Status Card -->
        <div class="shrink-0 bg-gradient-to-br from-blue-500/20 to-cyan-600/10 backdrop-blur-lg border border-white/20 rounded-2xl px-6 py-4 space-y-1">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 bg-blue-300 rounded-full animate-pulse"></span>
                <span class="text-xs font-bold uppercase tracking-widest text-blue-100">Customer</span>
            </div>
            <p class="text-sm font-semibold text-white">Ready to Book</p>
            <p class="text-xs text-blue-100"><?= $analytics['bookings'] ?> bookings so far</p>
        </div>
    </div>
</div>

<!-- Stats Grid - Enhanced -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
    <?php
    $stats = [
        ['label'=>'Total Bookings', 'value'=>$analytics['bookings'], 'sub'=>'All time services', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99"/>', 'gradient'=>'from-blue-500 to-cyan-600', 'icon_bg'=>'from-blue-100 to-cyan-50', 'icon_color'=>'text-blue-600'],
        ['label'=>'Completed', 'value'=>$analytics['bookings'], 'sub'=>'Services received', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>', 'gradient'=>'from-emerald-500 to-green-600', 'icon_bg'=>'from-emerald-100 to-green-50', 'icon_color'=>'text-emerald-600'],
        ['label'=>'Total Spent', 'value'=>'Ksh '.number_format($analytics['spent']), 'sub'=>'Lifetime spending', 'icon'=>'<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z"/>', 'gradient'=>'from-indigo-500 to-purple-600', 'icon_bg'=>'from-indigo-100 to-purple-50', 'icon_color'=>'text-indigo-600'],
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

<!-- Quick Actions & Info - Enhanced -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Quick Actions -->
    <div class="card-elevated overflow-hidden group hover-lift">
        <!-- Enhanced header -->
        <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-blue-50 via-cyan-50 to-blue-50">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg flex items-center justify-center text-white shadow-lg" 
                     style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25H12"/>
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-bold text-gray-900">What do you need?</p>
                    <p class="text-xs text-gray-500">Explore services & manage bookings</p>
                </div>
            </div>
        </div>
        <div class="p-5 space-y-3">
            <a href="<?= htmlspecialchars(Router::route('home')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-bold text-white transition-all duration-300 group/btn hover:shadow-lg active:scale-95"
               style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                <span>🔍 Find a Provider</span>
                <svg class="w-4 h-4 opacity-70 group-hover/btn:translate-x-1 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('customer.bookings')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-blue-200 hover:border-blue-400 hover:bg-blue-50/80 transition-all duration-300 group/btn">
                <span>📅 My Requests</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-blue-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('customer.payments')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-purple-200 hover:border-purple-400 hover:bg-purple-50/80 transition-all duration-300 group/btn">
                <span>💳 Payment History</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-purple-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
            <a href="<?= htmlspecialchars(Router::route('customer.reviews')) ?>"
               class="flex items-center justify-between px-4 py-3 rounded-xl text-sm font-semibold text-gray-700 border-2 border-amber-200 hover:border-amber-400 hover:bg-amber-50/80 transition-all duration-300 group/btn">
                <span>⭐ Leave a Review</span>
                <svg class="w-4 h-4 text-gray-400 group-hover/btn:text-amber-600 group-hover/btn:translate-x-0.5 transition-all" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5"/></svg>
            </a>
        </div>
    </div>

    <!-- Welcome Info -->
    <div class="lg:col-span-2 card-elevated overflow-hidden group hover-lift flex flex-col justify-center">
        <div class="p-8 sm:p-10 text-center">
            <div class="text-6xl mb-6 animate-float">🚀</div>
            <h3 class="text-2xl sm:text-3xl font-black text-gray-900 mb-3">Ready to Get Started?</h3>
            <p class="text-gray-600 text-base mb-8 max-w-md mx-auto leading-relaxed">
                Browse hundreds of trusted local service providers, compare ratings, and book your preferred services instantly.
            </p>
            <a href="<?= htmlspecialchars(Router::route('home')) ?>" 
               class="inline-flex items-center gap-3 px-8 py-4 rounded-xl text-base font-bold text-white transition-all shadow-lg hover:shadow-2xl hover:-translate-y-1 active:translate-y-0"
               style="background: linear-gradient(135deg, #3b82f6, #2563eb);">
                <span>🔍 Explore Services</span>
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                </svg>
            </a>
        </div>
    </div>
</div>

<?php customer_page_end(); ?>