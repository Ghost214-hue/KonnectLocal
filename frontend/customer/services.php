<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('book-service');
$service_id = (int)($_GET['service_id'] ?? 0);
$service = $service_id ? customer_get_service($ctx['mysqli'], $service_id) : null;

if (!$service) {
    customer_page_start('Book Service', 'book-service');
    customer_empty_state('Service not found', 'This service is no longer available. Please browse other services.');
    customer_page_end();
    exit;
}

// Get provider info with rating
$provider_id = (int)($service['provider_id'] ?? $service['user_id'] ?? 0);
$provider = $provider_id ? customer_get_provider($ctx['mysqli'], $provider_id) : [];
$provider_name = trim((string)($provider['full_name'] ?? ''));
if ($provider_name === '') {
    $provider_name = trim((string)(($provider['firstname'] ?? '') . ' ' . ($provider['lastname'] ?? '')));
}
if ($provider_name === '') {
    $provider_name = 'Provider';
}
$provider_initial = strtoupper(substr($provider_name, 0, 1));
$provider_picture = trim((string)($provider['profile_picture'] ?? ''));
if ($provider_picture !== '' && strpos($provider_picture, '/KonnectLocal/') !== 0 && strpos($provider_picture, 'http') !== 0) {
    $provider_picture = '/KonnectLocal/frontend/assets/uploads/avatars/' . ltrim($provider_picture, '/');
}
$service_title = $service['title'] ?? $service['name'] ?? $service['service_name'] ?? 'Service';
$service_price = (float)($service['price'] ?? $service['base_price'] ?? $service['hourly_rate'] ?? 0);

customer_page_start('Book Service', 'book-service');
?>

<div class="mb-8">
    <a href="javascript:history.back()" class="text-sm text-green-600 font-medium hover:text-green-700 mb-4 inline-block">← Back</a>
</div>

<!-- Two-Step Booking Flow -->
<div class="max-w-4xl mx-auto">
    <!-- Step Indicator -->
    <div class="flex items-center gap-4 mb-8">
        <div class="flex-1">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-green-600 text-white flex items-center justify-center font-bold text-sm step-indicator" id="step-1-indicator">1</div>
                <div>
                    <div class="text-sm font-semibold text-gray-900">Booking Details</div>
                    <div class="text-xs text-gray-500">Service & schedule</div>
                </div>
            </div>
            <div class="h-1 bg-gray-200 mt-4 step-line" id="step-line-1"></div>
        </div>
        <div class="flex-1">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gray-300 text-white flex items-center justify-center font-bold text-sm step-indicator" id="step-2-indicator">2</div>
                <div>
                    <div class="text-sm font-semibold text-gray-900">Payment</div>
                    <div class="text-xs text-gray-500">Confirm & pay</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Step 1: Service & Booking Details -->
    <div id="step-1" class="space-y-6">
        <!-- Service Card with Provider Profile -->
        <div class="card-elevated overflow-hidden">
            <div class="grid gap-0 md:grid-cols-5">
                <div class="p-6 md:col-span-3">
                    <div class="text-xs font-bold uppercase tracking-wide text-green-700 mb-3">Service request</div>
                    <h2 class="text-2xl font-extrabold text-gray-950 mb-3">
                        <?= htmlspecialchars($service_title) ?>
                    </h2>

                    <?php if (!empty($service['description'])): ?>
                        <p class="text-sm leading-relaxed text-gray-600">
                            <?= htmlspecialchars($service['description']) ?>
                        </p>
                    <?php endif; ?>

                    <div class="mt-6 rounded-xl border border-green-100 bg-green-50/80 p-4">
                        <div class="text-xs font-semibold uppercase tracking-wide text-green-700">Total service cost</div>
                        <div class="mt-1 text-3xl font-extrabold text-green-700">
                            Ksh <?= number_format($service_price, 0) ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($provider)): ?>
                <div class="border-t border-gray-100 bg-gray-50/80 p-6 md:col-span-2 md:border-l md:border-t-0">
                    <div class="flex items-start gap-4">
                        <div class="kl-avatar md shrink-0">
                            <?php if ($provider_picture !== ''): ?>
                                <img src="<?= htmlspecialchars($provider_picture, ENT_QUOTES) ?>" alt="<?= htmlspecialchars($provider_name, ENT_QUOTES) ?>" class="kl-avatar-img md" />
                            <?php else: ?>
                                <?= htmlspecialchars($provider_initial) ?>
                            <?php endif; ?>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="text-xs font-bold uppercase tracking-wide text-gray-500">Provider</div>
                            <h3 class="mt-1 truncate text-lg font-bold text-gray-950">
                                <?= htmlspecialchars($provider_name) ?>
                            </h3>

                            <?php if (($provider['rating'] ?? null) !== null && (int)($provider['review_count'] ?? 0) > 0): ?>
                                <div class="mt-2 flex items-center gap-1 text-sm">
                                    <span class="text-yellow-500">★</span>
                                    <span class="font-bold text-gray-900"><?= htmlspecialchars((string)$provider['rating']) ?></span>
                                    <span class="text-gray-500">(<?= (int)$provider['review_count'] ?> review<?= (int)$provider['review_count'] === 1 ? '' : 's' ?>)</span>
                                </div>
                            <?php else: ?>
                                <div class="mt-2 text-sm text-gray-500">No reviews yet</div>
                            <?php endif; ?>

                            <div class="mt-4 space-y-1 text-xs text-gray-600">
                                <?php if (!empty($provider['email'])): ?>
                                    <div class="truncate">Email: <?= htmlspecialchars($provider['email']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($provider['phone'])): ?>
                                    <div>Phone: <?= htmlspecialchars($provider['phone']) ?></div>
                                <?php endif; ?>
                                <?php if (empty($provider['email']) && empty($provider['phone'])): ?>
                                    <div>Contact provider after booking.</div>
                                <?php endif; ?>
                            </div>

                            <a href="<?= htmlspecialchars(Router::route('customer.messages')) ?>?provider_id=<?= (int)$provider_id ?>" class="mt-5 inline-flex w-full items-center justify-center rounded-lg bg-green-600 px-3 py-2 text-xs font-bold text-white transition hover:bg-green-800">
                                Message Provider
                            </a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Booking Form -->
        <form method="post" id="booking-form" class="card-elevated p-6">
            <input type="hidden" name="action" value="request_service">
            <input type="hidden" name="service_id" value="<?= (int)$service['id'] ?>">

            <div class="mb-5 flex flex-col gap-1">
                <h3 class="text-lg font-extrabold text-gray-950">Schedule your booking</h3>
                <p class="text-sm text-gray-500">Choose when you need the service and add any useful details.</p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Booking Date *</label>
                    <input type="date" name="booking_date" required 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent"
                           min="<?= date('Y-m-d') ?>">
                    <p class="text-xs text-gray-500 mt-1">Select a date from today onwards</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Booking Time (Optional)</label>
                    <input type="time" name="booking_time" 
                           class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Preferred time for the service</p>
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Message (Optional)</label>
                    <textarea name="message" rows="3" 
                              class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent resize-none"
                              placeholder="Add any special requests or details..."></textarea>
                    <p class="text-xs text-gray-500 mt-1">Let the provider know any specific requirements</p>
                </div>
            </div>

            <div class="flex gap-3 pt-6 border-t border-gray-100 mt-6">
                <a href="services.php" class="px-6 py-3 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Cancel
                </a>
                <button type="button" onclick="goToPayment()" class="flex-1 px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition">
                    Next: Review & Payment →
                </button>
            </div>
        </form>
    </div>

    <!-- Step 2: Payment Review -->
    <div id="step-2" class="space-y-6 hidden">
        <!-- Order Summary -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-6">Order Summary</h3>

            <div class="space-y-4 pb-6 border-b border-gray-100">
                <div class="flex justify-between items-start">
                    <div>
                        <div class="font-semibold text-gray-900">
                            <?= htmlspecialchars($service_title) ?>
                        </div>
                        <div class="text-xs text-gray-500 mt-1">
                            📅 <span id="summary-date"></span>
                            <span id="summary-time-wrap" style="display:none;">at <span id="summary-time"></span></span>
                        </div>
                    </div>
                    <div class="text-right">
                        <div class="font-bold text-gray-900">
                            Ksh <?= number_format($service_price, 0) ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($provider)): ?>
                <div class="flex items-center gap-2 pt-2">
                    <div class="kl-avatar sm">
                        <?= htmlspecialchars($provider_initial) ?>
                    </div>
                    <div class="text-sm">
                        <div class="font-medium text-gray-900">
                            <?= htmlspecialchars($provider_name) ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <div class="space-y-3 pt-6">
                <div class="flex justify-between text-sm text-gray-600">
                    <span>Service Cost</span>
                    <span>Ksh <?= number_format($service_price, 0) ?></span>
                </div>
                <div class="flex justify-between text-lg font-bold text-gray-900 pt-3 border-t border-gray-100">
                    <span>Total</span>
                    <span class="text-green-600">Ksh <?= number_format($service_price, 0) ?></span>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
            <h3 class="text-lg font-bold text-gray-900 mb-4">Payment Method</h3>

            <div class="space-y-3">
                <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 payment-method-option" data-status="paid">
                    <input type="radio" name="payment_method" value="paid" class="w-4 h-4 text-green-600" checked>
                    <div class="ml-3 flex-1">
                        <div class="font-medium text-gray-900">M-Pesa / Card Payment</div>
                        <div class="text-xs text-gray-500">Pay now using M-Pesa or card</div>
                    </div>
                    <span class="text-green-600 font-semibold">Recommended</span>
                </label>

                <label class="flex items-center p-4 border border-gray-300 rounded-lg cursor-pointer hover:bg-gray-50 payment-method-option" data-status="unpaid">
                    <input type="radio" name="payment_method" value="unpaid" class="w-4 h-4 text-gray-400">
                    <div class="ml-3 flex-1">
                        <div class="font-medium text-gray-900">Pay Later</div>
                        <div class="text-xs text-gray-500">Discuss payment with provider</div>
                    </div>
                </label>
            </div>

            <input type="hidden" name="payment_status" id="payment_status" value="paid">
        </div>

        <!-- Terms -->
        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <div class="flex gap-3">
                <div class="text-lg">ℹ️</div>
                <div class="text-xs text-gray-700">
                    By confirming this booking, you agree to our terms of service. The provider will contact you to confirm details. You can message them anytime.
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <form method="post" id="payment-form">
            <input type="hidden" name="action" value="request_service">
            <input type="hidden" name="service_id" value="<?= (int)$service['id'] ?>">
            <input type="hidden" name="booking_date" id="form_booking_date" value="">
            <input type="hidden" name="booking_time" id="form_booking_time" value="">
            <input type="hidden" name="message" id="form_message" value="">
            <input type="hidden" name="payment_status" id="form_payment_status" value="paid">

            <div class="flex gap-3 pt-6">
                <button type="button" onclick="goToBooking()" class="px-6 py-3 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ← Back to Details
                </button>
                <button type="submit" class="flex-1 px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition">
                    Confirm Booking
                </button>
            </div>
        </form>
    </div>
</div>

<style>
.kl-avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: white;
    background: linear-gradient(135deg, #10b981, #059669);
}

.kl-avatar.sm {
    width: 32px;
    height: 32px;
    font-size: 12px;
    border-radius: 6px;
}

.kl-avatar.md {
    width: 48px;
    height: 48px;
    font-size: 18px;
    border-radius: 8px;
}

.kl-avatar-img {
    width: 100%;
    height: 100%;
    border-radius: inherit;
    object-fit: cover;
}

.step-line {
    transition: background-color 0.3s ease;
}

.step-line.active {
    background-color: #10b981;
}

.payment-method-option input[type="radio"]:checked + * {
    color: #10b981;
}

.payment-method-option input[type="radio"]:checked ~ span {
    color: #10b981;
}
</style>

<script>
function goToPayment() {
    const form = document.getElementById('booking-form');
    const bookingDate = form.querySelector('input[name="booking_date"]').value;
    const bookingTime = form.querySelector('input[name="booking_time"]').value;
    const message = form.querySelector('textarea[name="message"]').value;

    if (!bookingDate) {
        alert('Please select a booking date');
        return;
    }

    // Update payment form with booking data
    document.getElementById('form_booking_date').value = bookingDate;
    document.getElementById('form_booking_time').value = bookingTime;
    document.getElementById('form_message').value = message;

    // Update summary
    const dateObj = new Date(bookingDate);
    document.getElementById('summary-date').textContent = dateObj.toLocaleDateString('en-US', { 
        weekday: 'short', 
        month: 'short', 
        day: 'numeric',
        year: 'numeric'
    });

    if (bookingTime) {
        document.getElementById('summary-time').textContent = bookingTime;
        document.getElementById('summary-time-wrap').style.display = 'inline';
    } else {
        document.getElementById('summary-time-wrap').style.display = 'none';
    }

    // Switch to step 2
    document.getElementById('step-1').classList.add('hidden');
    document.getElementById('step-2').classList.remove('hidden');

    // Update step indicators
    document.getElementById('step-1-indicator').classList.remove('bg-green-600');
    document.getElementById('step-1-indicator').classList.add('bg-green-600');
    document.getElementById('step-2-indicator').classList.remove('bg-gray-300');
    document.getElementById('step-2-indicator').classList.add('bg-green-600');
    document.getElementById('step-line-1').classList.add('active');

    window.scrollTo(0, 0);
}

function goToBooking() {
    document.getElementById('step-1').classList.remove('hidden');
    document.getElementById('step-2').classList.add('hidden');

    document.getElementById('step-2-indicator').classList.remove('bg-green-600');
    document.getElementById('step-2-indicator').classList.add('bg-gray-300');
    document.getElementById('step-line-1').classList.remove('active');

    window.scrollTo(0, 0);
}

// Payment method selection
document.querySelectorAll('.payment-method-option').forEach(option => {
    option.addEventListener('click', function() {
        const status = this.dataset.status;
        document.getElementById('form_payment_status').value = status;
        document.getElementById('payment_status').value = status;
    });
});
</script>

<?php customer_page_end(); ?>
