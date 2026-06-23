<?php

require_once __DIR__ . '/../../backend/api/auth/navabar.php';

// Initialize navbar manager
$current_page = $active_page ?? 'overview';
$navbar_manager = new NavbarManager($_SESSION['kl_user'] ?? null, $current_page);
$menu_items = $navbar_manager->getMenuItems();
$user_info = $navbar_manager->getUserInfo();
$role_info = $navbar_manager->getRoleLabel();

$page_titles = [
    'overview' => 'Overview',
    'bookings' => 'Bookings',
    'services' => 'My Services',
    'analytics' => 'Analytics',
    'saved'    => 'Saved Pros',
    'messages' => 'Messages',
    'reviews'  => 'Reviews',
    'payments' => 'Payments',
    'settings' => 'Settings',
    'dashboard' => 'Dashboard',
    'users'    => 'User Management',
    'verification' => 'Verification Queue',
    'revenue'  => 'Revenue & Payouts',
    'moderation'=> 'Moderation'
];

$page_title = $page_titles[$current_page] ?? 'Dashboard';
$name_parts = explode(' ', trim($user_info['full_name']));
$initials = strtoupper(substr($name_parts[0] ?? '', 0, 1) . (isset($name_parts[1]) ? substr($name_parts[1], 0, 1) : ''));
$short_name = htmlspecialchars($name_parts[0] ?? '');

?>

<aside id="klSidebar" class="kl-sidebar">
    <a href="<?= htmlspecialchars(Router::route('home')) ?>" class="kl-brand">
        <div class="kl-brand-icon">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="2.2">
                <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/>
            </svg>
        </div>
        <span class="kl-brand-name">SkillBridge</span>
    </a>

    <div class="kl-user-card">
        <?php if (!empty($user_info['profile_picture'])): ?>
            <img src="<?= htmlspecialchars($user_info['profile_picture']) ?>" class="kl-avatar-img" alt="avatar">
        <?php else: ?>
            <div class="kl-avatar"><?= $initials ?></div>
        <?php endif; ?>
        <div class="kl-user-info">
            <p class="kl-user-name"><?= htmlspecialchars($user_info['full_name']) ?></p>
            <p class="kl-user-email"><?= htmlspecialchars($user_info['email']) ?></p>
        </div>
    </div>

    <div class="kl-mode kl-mode-<?= htmlspecialchars($user_info['role']) ?>">
        <span class="kl-mode-dot kl-mode-dot-<?= htmlspecialchars($user_info['role']) ?>"></span>
        <?= $role_info['icon'] ?> <?= htmlspecialchars($role_info['label']) ?>
    </div>

    <nav class="kl-nav">
        <?php foreach ($menu_items as $item): ?>
            <?php if (isset($item['class'])): ?>
                <div class="kl-divider"></div>
            <?php endif; ?>

            <a href="<?= htmlspecialchars($item['url']) ?>" class="kl-nav-link <?= $navbar_manager->isActive($item['page']) ? 'active' : '' ?>">
                <?= NavbarManager::getIcon($item['icon']) ?>
                <span><?= htmlspecialchars($item['label']) ?></span>
                <?php if (isset($item['badge'])): ?>
                    <span class="kl-badge"><?= htmlspecialchars($item['badge']) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="kl-sidebar-foot">
        <a href="<?= htmlspecialchars(Router::route('auth.logout')) ?>" class="kl-logout">
            <?= NavbarManager::getIcon('logout') ?>
            <span>Logout</span>
        </a>
    </div>
</aside>

<style>
.kl-avatar-img {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    object-fit: cover;
}

.kl-avatar-img.sm {
    width: 32px;
    height: 32px;
}

.kl-avatar-img.lg {
    width: 64px;
    height: 64px;
}
</style>

<div class="kl-main">
    <header class="kl-topbar">
        <div class="kl-topbar-left">
            <button class="kl-hamburger" type="button" onclick="klToggleSidebar()" aria-label="Toggle navigation">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div>
                <div class="kl-topbar-title"><?= htmlspecialchars($page_title) ?></div>
                <div class="text-xs text-gray-500">Welcome back, <?= $short_name ?>.</div>
            </div>
        </div>
        <div class="kl-topbar-right">
            <button class="kl-bell" type="button" aria-label="Notifications">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 00-5-5.917V5a1 1 0 10-2 0v.083A6 6 0 006 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0a3 3 0 11-6 0h6z"/>
                </svg>
                <span class="kl-bell-dot"></span>
            </button>
            <div class="kl-topbar-user">
                <?php if (!empty($user_info['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($user_info['profile_picture']) ?>" class="kl-avatar sm" alt="avatar">
                <?php else: ?>
                    <div class="kl-avatar sm"><?= $initials ?></div>
                <?php endif; ?>
                <div class="kl-topbar-user-text">
                    <span class="kl-topbar-name"><?= htmlspecialchars($user_info['full_name']) ?></span>
                    <span class="kl-topbar-role"><?= htmlspecialchars($role_info['label']) ?></span>
                </div>
            </div>
        </div>
    </header>

    <div class="kl-content">
<?php
