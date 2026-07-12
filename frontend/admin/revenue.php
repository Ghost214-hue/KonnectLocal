<?php
require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('revenue');
$mysqli = $ctx['mysqli'];
$stats = admin_get_revenue_stats($mysqli);

admin_page_start('Revenue & Payouts', 'revenue');
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Revenue & Payouts</h1>
    <p class="text-sm text-gray-500 mt-1">Overview of earnings and payouts.</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="bg-white rounded-xl shadow-sm p-4">
        <div class="text-sm text-gray-500">Total Revenue</div>
        <div class="text-2xl font-bold">Ksh <?= number_format($stats['total_revenue'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4">
        <div class="text-sm text-gray-500">Paid Bookings</div>
        <div class="text-2xl font-bold"><?= (int)($stats['paid_bookings'] ?? 0) ?></div>
    </div>
    <div class="bg-white rounded-xl shadow-sm p-4">
        <div class="text-sm text-gray-500">Pending Payouts</div>
        <div class="text-2xl font-bold">Ksh <?= number_format($stats['pending_payouts'] ?? 0) ?></div>
    </div>
</div>

<?php admin_page_end(); ?>
