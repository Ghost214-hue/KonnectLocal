<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('overview');
$user = $ctx['user'];
$analytics = $ctx['analytics'];
$bookings = provider_get_bookings($ctx['mysqli'], $ctx['provider_id'], 5);
$services = provider_get_services($ctx['mysqli'], $ctx['provider_id']);

provider_page_start('Provider Dashboard', 'overview');
?>

<div class="welcome-banner">
    <div>
        <h2>Welcome back, <?= htmlspecialchars($user['full_name']) ?>!</h2>
        <p>Manage your local service work, bookings, reviews, and customer requests.</p>
    </div>
    <span class="bg-white/20 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap">Service Provider</span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="stat-card-blue bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Active Jobs</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['active_jobs'] ?></p>
        <p class="text-xs text-gray-400 mt-1">Pending and accepted bookings</p>
    </div>
    <div class="stat-card-green bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Completed</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['completed_jobs'] ?></p>
        <p class="text-xs text-gray-400 mt-1">Finished customer jobs</p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Earnings</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= provider_money($analytics['earnings']) ?></p>
        <p class="text-xs text-gray-400 mt-1">From paid bookings</p>
    </div>
    <div class="stat-card-purple bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Rating</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['rating'] ?: '-' ?></p>
        <p class="text-xs text-gray-400 mt-1"><?= $analytics['reviews_count'] ?> reviews</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
    <div class="bg-white rounded-xl shadow-sm p-6">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Provider Tools</p>
        <a href="<?= htmlspecialchars(Router::route('provider.bookings')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-white bg-green-600 hover:bg-green-800 transition-colors">Manage Bookings</a>
        <a href="<?= htmlspecialchars(Router::route('provider.services')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">My Services</a>
        <a href="<?= htmlspecialchars(Router::route('provider.reviews')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Reviews</a>
        <a href="<?= htmlspecialchars(Router::route('provider.settings')) ?>" class="block w-full py-2.5 px-4 rounded-lg text-sm font-semibold text-center text-gray-700 border border-gray-200 hover:bg-gray-50 transition-colors mt-2">Profile Settings</a>
    </div>

    <div class="bg-white rounded-xl shadow-sm p-6 lg:col-span-2">
        <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Recent Bookings</p>
        <?php if (!empty($bookings)): ?>
            <?php foreach ($bookings as $booking): ?>
                <div class="flex items-start justify-between gap-4 py-3 border-b border-gray-100 last:border-0">
                    <div>
                        <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($booking['customer_name']) ?></p>
                        <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars(date('d M Y', strtotime($booking['booking_date']))) ?><?= $booking['booking_time'] ? ' at ' . htmlspecialchars(substr($booking['booking_time'], 0, 5)) : '' ?></p>
                    </div>
                    <span class="pill <?= provider_status_pill($booking['status']) ?>"><?= htmlspecialchars($booking['status']) ?></span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-sm text-gray-400">No bookings yet.</p>
        <?php endif; ?>
    </div>
</div>

<?php provider_page_end(); ?>
