<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('saved');
$services = customer_list_services($ctx['mysqli'], 50);

customer_page_start('Browse Services', 'saved');
?>

<div class="mb-6">
	<h1 class="text-2xl font-extrabold text-gray-900">Browse Services</h1>
	<p class="text-sm text-gray-500 mt-1">Explore services added by local providers and request bookings.</p>
</div>

<?php if (empty($services)): ?>
	<?php customer_empty_state('No services found', 'No provider services are available yet.'); ?>
<?php else: ?>
	<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
		<?php foreach ($services as $s): ?>
			<div class="bg-white rounded-xl shadow-sm p-6">
				<div class="flex items-start justify-between gap-3">
					<div class="flex items-center gap-3">
						<?php if (!empty($s['provider_picture'])): ?>
							<img src="<?= htmlspecialchars($s['provider_picture']) ?>" alt="Provider" class="w-10 h-10 rounded-md object-cover">
						<?php else: ?>
							<div class="kl-avatar sm"><?= strtoupper(substr($s['provider_name'] ?? 'P', 0, 1)) ?></div>
						<?php endif; ?>
						<div>
							<p class="text-base font-bold text-gray-900"><?= htmlspecialchars($s['service_name'] ?? 'Service') ?></p>
							<p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($s['provider_name'] ?? 'Provider') ?></p>
						</div>
					</div>
					<div class="text-right">
						<p class="text-lg font-extrabold text-gray-900"><?= customer_money((float) $s['price']) ?></p>
						<a href="<?= Router::makeRedirectUrl('/KonnectLocal/frontend/customer/services.php?service_id=' . urlencode($s['id'])) ?>" class="text-sm font-semibold text-green-600 mt-2 block">Request</a>
					</div>
				</div>
				<p class="text-sm text-gray-500 mt-4"><?= htmlspecialchars(substr($s['description'] ?? '', 0, 160)) ?></p>
			</div>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php customer_page_end(); ?>
