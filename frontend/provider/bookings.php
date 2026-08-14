<?php


require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('bookings');
$bookings = provider_get_bookings($ctx['mysqli'], $ctx['provider_id'], 50);

provider_page_start('Provider Bookings', 'bookings');
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-white">Booking Requests</h1>
        <p class="text-sm text-emerald-100 mt-1">Accept, complete, or reject customer service requests.</p>
    </div>
    <a href="<?= htmlspecialchars(Router::route('provider.services')) ?>" class="inline-flex justify-center rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Manage services</a>
</div>

<?php if (!empty($bookings)): ?>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="text-left px-5 py-3 font-bold">Customer</th>
                        <th class="text-left px-5 py-3 font-bold">Date</th>
                        <th class="text-left px-5 py-3 font-bold">Amount</th>
                        <th class="text-left px-5 py-3 font-bold">Status</th>
                        <th class="text-right px-5 py-3 font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($bookings as $booking): ?>
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-gray-900"><?= htmlspecialchars($booking['customer_name']) ?></p>
                                <p class="text-xs text-gray-400"><?= htmlspecialchars($booking['customer_email']) ?></p>
                            </td>
                            <td class="px-5 py-4 text-gray-600">
                                <?= htmlspecialchars(date('d M Y', strtotime($booking['booking_date']))) ?>
                                <?= $booking['booking_time'] ? '<span class="text-gray-400"> ' . htmlspecialchars(substr($booking['booking_time'], 0, 5)) . '</span>' : '' ?>
                            </td>
                            <td class="px-5 py-4 font-semibold text-gray-900"><?= provider_money((float) $booking['total_amount']) ?></td>
                            <td class="px-5 py-4"><span class="pill <?= provider_status_pill($booking['status']) ?>"><?= htmlspecialchars($booking['status']) ?></span></td>
                            <td class="px-5 py-4">
                                <form method="post" class="flex justify-end gap-2">
                                    <input type="hidden" name="action" value="update_booking">
                                    <input type="hidden" name="booking_id" value="<?= (int) $booking['id'] ?>">
                                    <?php if ($booking['status'] === 'pending'): ?>
                                        <button name="status" value="accepted" class="rounded-lg bg-green-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-green-800">Accept</button>
                                        <button name="status" value="rejected" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-bold text-red-600 hover:bg-red-50">Reject</button>
                                    <?php elseif ($booking['status'] === 'accepted'): ?>
                                        <button name="status" value="completed" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-blue-800">Complete</button>
                                    <?php else: ?>
                                        <span class="text-xs text-gray-400">No action</span>
                                    <?php endif; ?>
                                    <?php if (!empty($booking['customer_id'])): ?>
                                        <a href="<?= htmlspecialchars(Router::route('provider.messages')) ?>?customer_id=<?= (int) $booking['customer_id'] ?>" class="rounded-lg border border-green-200 px-3 py-1.5 text-xs font-bold text-green-700 hover:bg-green-50">Message</a>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <?php provider_empty_state('No bookings found', 'Customer requests will appear here when they book your services.'); ?>
<?php endif; ?>

<?php provider_page_end(); ?>
