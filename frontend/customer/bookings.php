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
    <h1 class="text-2xl font-extrabold text-white">My Bookings</h1>
    <p class="text-sm text-emerald-100 mt-1">View and manage your booking requests and upcoming jobs.</p>
</div>

<?php if (!empty($bookings)): ?>
    <div class="card-elevated p-6">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-white/60 border border-white/10 text-xs uppercase text-gray-900">
                    <tr>
                        <th class="text-left px-5 py-3 font-bold">Service / Provider</th>
                        <th class="text-left px-5 py-3 font-bold">Date</th>
                        <th class="text-left px-5 py-3 font-bold">Amount</th>
                        <th class="text-left px-5 py-3 font-bold">Status</th>
                        <th class="text-right px-5 py-3 font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/10">
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td class="px-5 py-4">
                                <p class="font-semibold text-black"><?= htmlspecialchars($b['provider_name'] ?? 'Provider') ?></p>
                                <p class="text-xs text-gray-900"><?= htmlspecialchars($b['service_name'] ?? '') ?></p>
                            </td>
                            <td class="px-5 py-4 text-gray-900"><?= htmlspecialchars(date('d M Y', strtotime($b['booking_date']))) ?></td>
                            <td class="px-5 py-4 font-semibold text-black"><?= customer_money((float) $b['total_amount']) ?></td>
                            <td class="px-5 py-4">
    <?php
    $status = htmlspecialchars($b['status'] ?? 'pending');
    $pill_class = match($status) {
        'pending' => 'pill-pending',
        'completed', 'done', 'finished' => 'pill-completed',
        default => 'pill-pending'
    };
    ?>
    <span class="pill <?= $pill_class ?>"><?= $status ?></span>
</td>
                            <td class="px-5 py-4 text-right">
                                <?php if (!empty($b['provider_id'])): ?>
                                    <a href="<?= htmlspecialchars(Router::route('customer.messages')) ?>?provider_id=<?= (int) $b['provider_id'] ?>" class="inline-flex items-center justify-center rounded-lg bg-green-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-green-800">Message</a>
                                <?php else: ?>
                                    <span class="text-xs text-gray-400">No provider</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <div class="card-modern p-8 text-center">
        <div class="text-6xl mb-4">📅</div>
        <h2 class="text-2xl font-bold text-black mb-3">No bookings yet</h2>
        <p class="text-gray-900 mb-6">Book services and they will appear here.</p>
        <a href="<?= htmlspecialchars(Router::route('services')) ?>" class="btn-primary !px-4 !py-2 !text-sm">Book a Service →</a>
    </div>
<?php endif; ?>

<?php customer_page_end(); ?>
