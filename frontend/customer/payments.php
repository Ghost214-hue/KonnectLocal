<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('payments');
$payments = customer_get_payments($ctx['mysqli'], $ctx['customer_id']);

customer_page_start('Payments', 'payments');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Payments</h1>
    <p class="text-sm text-gray-500 mt-1">View your payment history for completed bookings.</p>
</div>

<?php if (!customer_table_exists($ctx['mysqli'], 'payments')): ?>
    <?php customer_empty_state('Payments table not found', 'Payments history is not available without a payments table.'); ?>
<?php elseif (!empty($payments)): ?>
    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="text-left px-5 py-3 font-bold">Reference</th>
                        <th class="text-left px-5 py-3 font-bold">Amount</th>
                        <th class="text-left px-5 py-3 font-bold">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td class="px-5 py-4"><?= htmlspecialchars($p['reference'] ?? $p['id']) ?></td>
                            <td class="px-5 py-4 font-semibold text-gray-900"><?= customer_money((float) ($p['amount'] ?? 0)) ?></td>
                            <td class="px-5 py-4 text-gray-600"><?= htmlspecialchars($p['created_at'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php else: ?>
    <?php customer_empty_state('No payments yet', 'You will see completed payment records here.'); ?>
<?php endif; ?>

<?php customer_page_end(); ?>
