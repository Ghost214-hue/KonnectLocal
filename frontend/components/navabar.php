<?php

require_once __DIR__ . '/../../backend/api/auth/navabar.php';

$current_page = $active_page ?? 'overview';
$navbar_manager = new NavbarManager($_SESSION['kl_user'] ?? null, $current_page);
$menu_items = $navbar_manager->getMenuItems();
$user_info = $navbar_manager->getUserInfo();
$role_info = $navbar_manager->getRoleLabel();

$page_titles = [
    'overview' => 'Overview', 'bookings' => 'Bookings', 'services' => 'My Services',
    'analytics' => 'Analytics', 'saved' => 'Saved Pros', 'messages' => 'Messages',
    'reviews' => 'Reviews', 'payments' => 'Payments', 'settings' => 'Settings',
    'dashboard' => 'Dashboard', 'users' => 'User Management',
    'verification' => 'Verification Queue', 'revenue' => 'Revenue & Payouts',
    'moderation'=> 'Moderation'
];

$page_title = $page_titles[$current_page] ?? 'Dashboard';
$name_parts = explode(' ', trim($user_info['full_name']));
$initials = strtoupper(substr($name_parts[0] ?? '', 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
$short_name = htmlspecialchars($name_parts[0] ?? '');

$role_accent = match($user_info['role']) {
    'admin' => ['badge'=>'bg-violet-100 text-violet-700', 'dot'=>'bg-violet-500'],
    'provider' => ['badge'=>'bg-emerald-100 text-emerald-700', 'dot'=>'bg-emerald-500'],
    default => ['badge'=>'bg-blue-100 text-blue-700', 'dot'=>'bg-blue-500'],
};
?>

<!-- Sidebar -->
<aside id="klSidebar" class="kl-sidebar fixed top-0 left-0 h-screen w-[240px] z-50 flex flex-col overflow-hidden transition-transform duration-300 ease-out bg-white border-r border-gray-200">

    <!-- Brand -->
    <a href="<?= htmlspecialchars(Router::route('home')) ?>" class="flex items-center gap-3 px-5 py-5 shrink-0 border-b border-gray-200 no-underline">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 shadow-lg" style="background: linear-gradient(135deg, #10b981, #059669); box-shadow: 0 4px 14px rgba(16,185,129,0.3);">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </div>
        <span class="text-lg font-extrabold tracking-tight text-gray-900">KonnectLocal</span>
    </a>

    <!-- User Card -->
    <div class="flex items-center gap-3 mx-4 my-3 p-3 rounded-xl border border-gray-200 bg-gray-50 hover:bg-gray-100 transition-colors">
        <?php if (!empty($user_info['profile_picture'])): ?>
            <img src="<?= htmlspecialchars($user_info['profile_picture']) ?>" class="w-10 h-10 rounded-lg object-cover shrink-0" alt="avatar">
        <?php else: ?>
            <div class="w-10 h-10 rounded-lg flex items-center justify-center text-sm font-bold text-white shrink-0" style="background: linear-gradient(135deg, #10b981, #059669);">
                <?= $initials ?>
            </div>
        <?php endif; ?>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($user_info['full_name']) ?></p>
            <p class="text-xs text-gray-500 truncate"><?= htmlspecialchars($user_info['email']) ?></p>
        </div>
    </div>

    <!-- Role badge -->
    <div class="flex items-center gap-2 mx-4 mb-3 px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wider <?= $role_accent['badge'] ?> shrink-0">
        <span class="w-1.5 h-1.5 rounded-full <?= $role_accent['dot'] ?>"></span>
        <?= $role_info['icon'] ?> <?= htmlspecialchars($role_info['label']) ?>
    </div>

    <!-- Navigation -->
    <nav class="kl-nav flex-1 overflow-y-auto px-2 py-1">
        <?php foreach ($menu_items as $item): ?>
            <?php if (isset($item['class'])): ?>
                <div class="h-px bg-gray-200 my-2 mx-3"></div>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($item['url']) ?>" 
               class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition-all duration-150 no-underline relative
                      <?= $navbar_manager->isActive($item['page']) ? 'text-emerald-700 bg-emerald-50 font-semibold' : 'text-gray-600 hover:text-gray-900 hover:bg-gray-100' ?>">
                <?php if ($navbar_manager->isActive($item['page'])): ?>
                    <span class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-4 rounded-r bg-emerald-500"></span>
                <?php endif; ?>
                <?= NavbarManager::getIcon($item['icon']) ?>
                <span><?= htmlspecialchars($item['label']) ?></span>
                <?php if (isset($item['badge'])): ?>
                    <span class="ml-auto text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-500 text-white"><?= htmlspecialchars($item['badge']) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Logout -->
    <div class="shrink-0 px-4 py-3 border-t border-gray-200">
        <a href="<?= htmlspecialchars(Router::route('auth.logout')) ?>" 
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-red-600 hover:text-red-700 hover:bg-red-50 transition-all no-underline">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Main area -->
<div class="kl-main ml-[240px] flex flex-col min-h-screen w-full" style="background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 70%, #fdf4ff 100%);">
    <!-- Topbar -->
    <header class="h-16 bg-white/80 backdrop-blur-lg border-b border-gray-100 flex items-center justify-between px-6 sticky top-0 z-40 shrink-0">
        <div class="flex items-center gap-4">
            <button class="kl-hamburger hidden bg-transparent border-none cursor-pointer text-gray-600 p-1.5 rounded-lg hover:bg-gray-100 transition" type="button" onclick="klToggleSidebar()" aria-label="Toggle navigation">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <div class="text-base font-bold text-gray-900"><?= htmlspecialchars($page_title) ?></div>
                <div class="text-xs text-gray-500">Welcome back, <?= $short_name ?>.</div>
            </div>
        </div>
        <div class="flex items-center gap-4">
            <button class="relative bg-transparent border-none cursor-pointer text-gray-500 p-2 rounded-lg hover:bg-gray-100 transition" type="button" aria-label="Notifications">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-5-5.917V5a1 1 0 10-2 0v.083A6 6 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0h6z"/>
                </svg>
                <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full border-2 border-white"></span>
            </button>
            <div class="flex items-center gap-3">
                <?php if (!empty($user_info['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($user_info['profile_picture']) ?>" class="w-8 h-8 rounded-lg object-cover" alt="avatar">
                <?php else: ?>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold text-white" style="background: linear-gradient(135deg, #10b981, #059669);"><?= $initials ?></div>
                <?php endif; ?>
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($user_info['full_name']) ?></span>
                    <span class="text-xs text-gray-500"><?= htmlspecialchars($role_info['label']) ?></span>
                </div>
            </div>
        </div>
    </header>

    <div class="kl-content flex-1 p-6 lg:p-8 overflow-y-auto w-full max-w-none">
<?php