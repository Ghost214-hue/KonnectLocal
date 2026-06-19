<?php
require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('services');
$saved = customer_get_saved($ctx['mysqli'], $ctx['customer_id']);

customer_page_start('Browse Services', 'services');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Services</h1>
    <p class="text-sm text-gray-500 mt-1">Browse services offered by local providers and request bookings.</p>
</div>

<?php if (empty($saved)): ?>
    <?php customer_empty_state('No saved services', 'Browse provider services and save favorites to access them quickly.'); ?>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($saved as $s): ?>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-base font-bold text-gray-900"><?= htmlspecialchars($s['service_name']) ?></p>
                        <p class="text-xs text-gray-400 mt-1">Saved service</p>
                    </div>
                    <a href="#" class="text-sm font-semibold text-green-600">Book</a>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php customer_page_end(); ?>
