<?php
require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('overview');
$user = $ctx['user'];
$analytics = $ctx['analytics'];

customer_page_start('Customer Dashboard', 'overview');
?>

<div class="welcome-banner">
    <div>
        <h2>Welcome back, <?= htmlspecialchars($user['full_name'] ?? 'Customer') ?>!</h2>
        <p>Book local services, message providers, and manage your account.</p>
    </div>
    <span class="bg-white/20 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap">Customer</span>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="stat-card-blue bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Bookings</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['bookings'] ?></p>
        <p class="text-xs text-gray-400 mt-1">Total requests</p>
    </div>
    <div class="stat-card-green bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Upcoming</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['upcoming'] ?></p>
        <p class="text-xs text-gray-400 mt-1">Scheduled jobs</p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Spent</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= customer_money($analytics['spent']) ?></p>
        <p class="text-xs text-gray-400 mt-1">Total paid</p>
    </div>
    <div class="stat-card-purple bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Saved</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2">—</p>
        <p class="text-xs text-gray-400 mt-1">Saved providers & services</p>
    </div>
</div>

<div class="kl-card">
    <p class="text-sm text-gray-500">Use the sidebar to browse your bookings, saved pros, messages, reviews, payments, and account settings.</p>
</div>

<?php customer_page_end(); ?>
