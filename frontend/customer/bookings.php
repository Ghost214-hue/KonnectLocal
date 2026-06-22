<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('bookings');
$bookings = customer_get_bookings($ctx['mysqli'], $ctx['customer_id'], 50);

customer_page_start('My Bookings', 'bookings');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">My Bookings</h1>
    <p class="text-sm text-gray-500 mt-1">View and manage your booking requests and upcoming jobs.</p>
</div>

<?php if (!empty($bookings)): ?>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="text-left px-5 py-3 font-bold">Service / Provider</th>
                        <th class="text-left px-5 py-3 font-bold">Date</th>
                        <th class="text-left px-5 py-3 font-bold">Amount</th>
                        <th class="text-left px-5 py-3 font-bold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($b['provider_name'] ?? 'Provider') ?></p>
                            </td>
                            <td class="px-5 py-4 text-gray-600"><?= htmlspecialchars(date('d M Y', strtotime($b['booking_date']))) ?></td>
                            <td class="px-5 py-4 font-semibold text-gray-900"><?= customer_money((float) $b['total_amount']) ?></td>
                            <td class="px-5 py-4"><span class="pill"><?= htmlspecialchars($b['status']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <?php customer_empty_state('No bookings yet', 'Book services and they will appear here.'); ?>
<?php endif; ?>

<?php customer_page_end(); ?>
