<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('analytics');
$analytics = $ctx['analytics'];
$bookings = provider_get_bookings($ctx['mysqli'], $ctx['provider_id'], 8);

provider_page_start('Provider Analytics', 'analytics');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Earnings Analytics</h1>
    <p class="text-sm text-gray-500 mt-1">Track performance across bookings, revenue, and customer satisfaction.</p>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
    <div class="stat-card-green bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Total Earnings</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= provider_money($analytics['earnings']) ?></p>
    </div>
    <div class="stat-card-blue bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Paid Bookings</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['paid_bookings'] ?></p>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Pending Jobs</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['pending_jobs'] ?></p>
    </div>
    <div class="stat-card-purple bg-white rounded-xl shadow-sm p-5">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Average Rating</p>
        <p class="text-3xl font-extrabold text-gray-900 mt-2"><?= $analytics['rating'] ?: '-' ?></p>
    </div>
</div>

<div class="bg-white rounded-xl shadow-sm p-6">
    <p class="text-sm font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Recent Revenue Activity</p>
    <?php if (!empty($bookings)): ?>
        <?php foreach ($bookings as $booking): ?>
            <div class="flex items-center justify-between gap-4 py-3 border-b border-gray-100 last:border-0">
                <div>
                    <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($booking['customer_name']) ?></p>
                    <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars(date('d M Y', strtotime($booking['booking_date']))) ?> · <?= htmlspecialchars($booking['payment_status'] ?? 'unpaid') ?></p>
                </div>
                <p class="text-sm font-extrabold text-gray-900"><?= provider_money((float) $booking['total_amount']) ?></p>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p class="text-sm text-gray-400">No revenue activity yet.</p>
    <?php endif; ?>
</div>

<?php provider_page_end(); ?>
