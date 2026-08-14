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
    'admin' => ['badge'=>'border border-white/15 bg-violet-400/15 text-violet-200', 'dot'=>'bg-violet-400'],
    'provider' => ['badge'=>'border border-white/15 bg-emerald-400/15 text-emerald-200', 'dot'=>'bg-emerald-400'],
    default => ['badge'=>'border border-white/15 bg-blue-400/15 text-blue-200', 'dot'=>'bg-blue-400'],
};
?>

<!-- Sidebar -->
<aside id="klSidebar" class="kl-sidebar kl-shell-panel fixed top-0 left-0 h-screen w-[240px] z-50 flex flex-col overflow-hidden transition-transform duration-300 ease-out">

    <!-- Brand -->
    <a href="<?= htmlspecialchars(Router::route('home')) ?>" class="flex items-center gap-3 px-5 py-5 shrink-0 border-b border-white/10 no-underline">
        <div class="w-9 h-9 rounded-xl flex items-center justify-center shrink-0 bg-gradient-to-br from-emerald-400 to-emerald-700 shadow-[0_10px_24px_rgba(16,185,129,0.4),inset_0_1px_0_rgba(255,255,255,0.4)]">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </div>
        <span class="text-lg font-extrabold tracking-tight text-white">Konnect<span class="text-emerald-400">Local</span></span>
    </a>

    <!-- User Card -->
    <div class="flex items-center gap-3 mx-4 my-3 p-3 rounded-xl border border-white/10 bg-white/[0.05] shadow-[inset_0_1px_0_rgba(255,255,255,0.08),0_10px_24px_rgba(0,0,0,0.3)] backdrop-blur-xl transition-colors hover:bg-white/[0.09]">
        <?php if (!empty($user_info['profile_picture'])): ?>
            <img src="<?= htmlspecialchars($user_info['profile_picture']) ?>" class="w-10 h-10 rounded-lg object-cover shrink-0" alt="avatar">
        <?php else: ?>
            <div class="w-10 h-10 rounded-lg flex items-center justify-center text-sm font-bold text-white shrink-0 bg-gradient-to-br from-emerald-400 to-emerald-700 shadow-[inset_0_1px_0_rgba(255,255,255,0.4)]">
                <?= $initials ?>
            </div>
        <?php endif; ?>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-white truncate"><?= htmlspecialchars($user_info['full_name']) ?></p>
            <p class="text-xs text-slate-400 truncate"><?= htmlspecialchars($user_info['email']) ?></p>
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
                <div class="divider-glass my-2 mx-2"></div>
            <?php endif; ?>
            <a href="<?= htmlspecialchars($item['url']) ?>"
               class="kl-nav-link <?= $navbar_manager->isActive($item['page']) ? 'active' : '' ?>">
                <?= NavbarManager::getIcon($item['icon']) ?>
                <span><?= htmlspecialchars($item['label']) ?></span>
                <?php if (isset($item['badge'])): ?>
                    <span class="ml-auto text-xs font-bold px-2 py-0.5 rounded-full bg-emerald-500 text-white"><?= htmlspecialchars($item['badge']) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Logout -->
    <div class="shrink-0 px-4 py-3 border-t border-white/10">
        <a href="<?= htmlspecialchars(Router::route('auth.logout')) ?>"
           class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium text-red-300 hover:text-red-200 hover:bg-red-500/15 transition-all no-underline">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
            <span>Logout</span>
        </a>
    </div>
</aside>

<!-- Main area -->
<div class="kl-main kl-page-bg ml-[240px] flex flex-col min-h-screen w-full">
    <!-- Topbar -->
    <header class="h-16 border-b border-white/10 bg-slate-900/40 backdrop-blur-2xl flex items-center justify-between px-6 sticky top-0 z-40 shrink-0 shadow-[0_10px_30px_rgba(0,0,0,0.25)]">
        <div class="flex items-center gap-4">
            <button class="kl-hamburger hidden bg-transparent border-none cursor-pointer text-slate-300 p-1.5 rounded-lg hover:bg-white/10 hover:text-white transition" type="button" onclick="klToggleSidebar()" aria-label="Toggle navigation">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
            <div>
                <div class="text-base font-bold text-white"><?= htmlspecialchars($page_title) ?></div>
                <div class="text-xs text-slate-400">Welcome back, <?= $short_name ?>.</div>
            </div>
        </div>
        <div class="flex items-center gap-4">
                        <button id="klNotificationsBtn" onclick="klToggleNotifications(event)" class="relative bg-transparent border-none cursor-pointer text-slate-300 p-2 rounded-lg hover:bg-white/10 hover:text-white transition btn-icon" type="button" aria-label="Notifications" aria-expanded="false">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-5-5.917V5a1 1 0 10-2 0v.083A6 6 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0h6z"/>
                </svg>
                <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full border-2 border-slate-900" id="klNotifDot"></span>
            </button>

            <!-- Notifications dropdown -->
            <div id="klNotifications" class="hidden fixed z-[70] w-72 card-elevated p-4 max-h-80 overflow-y-auto">
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Notifications</h4>
                <div class="text-center py-6 text-slate-400">
                    <div class="text-3xl mb-2">🔔</div>
                    <p class="mb-1 font-medium text-slate-300">No new notifications</p>
                    <p class="text-xs">We'll alert you here when bookings, messages, or approvals arrive.</p>
                </div>
            </div>
            <div class="flex items-center gap-3">
                <?php if (!empty($user_info['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($user_info['profile_picture']) ?>" class="w-8 h-8 rounded-lg object-cover" alt="avatar">
                <?php else: ?>
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-xs font-bold text-white bg-gradient-to-br from-emerald-400 to-emerald-700 shadow-[inset_0_1px_0_rgba(255,255,255,0.4)]"><?= $initials ?></div>
                <?php endif; ?>
                <div class="hidden sm:flex flex-col items-end">
                    <span class="text-sm font-semibold text-white"><?= htmlspecialchars($user_info['full_name']) ?></span>
                    <span class="text-xs text-slate-400"><?= htmlspecialchars($role_info['label']) ?></span>
                </div>
            </div>
        </div>
        </header>

    <script>
        // Notifications dropdown toggle (topbar bell)
        function klToggleNotifications(e) {
            e && e.preventDefault();
            const btn = document.getElementById('klNotificationsBtn');
            const panel = document.getElementById('klNotifications');
            if (!btn || !panel) return;
            if (panel.classList.contains('hidden')) {
                // Size/position so the panel's right edge lines up with the bell
                const r = btn.getBoundingClientRect();
                const w = 288;
                let left = r.right - w;
                if (left < 12) left = 12;
                panel.style.left = left + 'px';
                panel.style.top = (r.bottom + 10) + 'px';
                panel.classList.remove('hidden');
                btn.setAttribute('aria-expanded', 'true');
                const dot = document.getElementById('klNotifDot');
                if (dot) dot.classList.add('hidden');
            } else {
                panel.classList.add('hidden');
                btn.setAttribute('aria-expanded', 'false');
            }
        }
        // Close the notifications panel on outside click / Escape
        document.addEventListener('click', function (ev) {
            const panel = document.getElementById('klNotifications');
            if (panel && !panel.classList.contains('hidden') && !panel.contains(ev.target)) {
                const btn = document.getElementById('klNotificationsBtn');
                panel.classList.add('hidden');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape') {
                const panel = document.getElementById('klNotifications');
                if (panel && !panel.classList.contains('hidden')) {
                    panel.classList.add('hidden');
                    const btn = document.getElementById('klNotificationsBtn');
                    if (btn) btn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    </script>

    <div class="kl-content flex-1 p-6 lg:p-8 overflow-y-auto w-full max-w-none relative">
<?php
