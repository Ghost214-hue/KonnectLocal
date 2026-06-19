<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('services');
$saved = customer_get_saved($ctx['mysqli'], $ctx['customer_id']);

$requested_service_id = (int)($_GET['service_id'] ?? 0);
$requested_service = $requested_service_id ? customer_get_service($ctx['mysqli'], $requested_service_id) : null;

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

<?php if (!empty($_SESSION['success_message'])): ?>
    <div class="mb-4 text-green-700"><?= htmlspecialchars($_SESSION['success_message']) ?></div>
    <?php unset($_SESSION['success_message']); ?>
<?php elseif (!empty($_SESSION['error_message'])): ?>
    <div class="mb-4 text-red-700"><?= htmlspecialchars($_SESSION['error_message']) ?></div>
    <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

<?php if ($requested_service): ?>
    <!-- Booking modal -->
    <div id="booking-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl p-6">
            <h2 class="text-xl font-bold mb-2"><?= htmlspecialchars($requested_service['title'] ?? ($requested_service['service_name'] ?? 'Service')) ?></h2>
            <p class="text-sm text-gray-500 mb-4">Provider: <?= htmlspecialchars($requested_service['provider_name'] ?? '') ?></p>
            <form method="post">
                <input type="hidden" name="action" value="request_service">
                <input type="hidden" name="service_id" value="<?= (int)$requested_service['id'] ?>">
                <input type="hidden" name="payment_status" id="payment_status" value="unpaid">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <label class="block">
                        <div class="text-xs text-gray-600">Booking date</div>
                        <input type="date" name="booking_date" required class="mt-1 p-2 border rounded w-full">
                    </label>
                    <label class="block">
                        <div class="text-xs text-gray-600">Booking time</div>
                        <input type="time" name="booking_time" class="mt-1 p-2 border rounded w-full">
                    </label>
                    <div class="mt-4 flex items-center justify-end gap-3">
                        <a href="/KonnectLocal/frontend/customer/saved.php" class="px-4 py-2 rounded border">Cancel</a>
                        <button type="button" id="open-payment" class="px-4 py-2 bg-green-600 text-white rounded">Request & Pay</button>
                    </div>
                </label>
                <div class="mt-4 flex items-center justify-end gap-3">
                    <a href="/KonnectLocal/frontend/customer/saved.php" class="px-4 py-2 rounded border">Cancel</a>
                    <button type="submit" class="px-4 py-2 bg-green-600 text-white rounded">Request Booking</button>
        <script>
        document.getElementById('booking-modal').scrollIntoView();
        (function(){
            var open = document.getElementById('open-payment');
            var modal = document.createElement('div');
            modal.innerHTML = '\n            <div id="payment-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">\n                <div class="bg-white rounded-lg shadow-lg w-full max-w-lg p-6">\n                    <h3 class="text-lg font-bold mb-2">Payment</h3>\n                    <p class="text-sm text-gray-600 mb-4">Choose a payment method to complete the booking. (Simulation)</p>\n                    <div class="flex gap-3">\n                        <button id="pay-simulate" class="px-4 py-2 bg-green-600 text-white rounded">Simulate Pay (mark paid)</button>\n                        <button id="pay-unpaid" class="px-4 py-2 border rounded">Continue without paying</button>\n                        <button id="pay-cancel" class="px-4 py-2 rounded" style="background:#eee">Cancel</button>\n                    </div>\n                </div>\n            </div>';
            document.body.appendChild(modal);
            var paymentModal = document.getElementById('payment-modal');
            open.addEventListener('click', function(){ paymentModal.classList.remove('hidden'); });
            document.getElementById('pay-cancel').addEventListener('click', function(){ paymentModal.classList.add('hidden'); });
            document.getElementById('pay-unpaid').addEventListener('click', function(){ document.getElementById('payment_status').value = 'unpaid'; paymentModal.querySelector('form')?.submit(); /* fallback */; document.querySelector('form[method=post]').submit(); });
            document.getElementById('pay-simulate').addEventListener('click', function(){ document.getElementById('payment_status').value = 'paid'; document.querySelector('form[method=post]').submit(); });
        })();
        </script>
            </form>
        </div>
    </div>
    <script>document.getElementById('booking-modal').scrollIntoView();</script>
<?php endif; ?>
<?php customer_page_end(); ?>
