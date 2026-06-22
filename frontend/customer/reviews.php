<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('reviews');
$reviews = customer_get_reviews($ctx['mysqli'], $ctx['customer_id']);
$pending = customer_get_reviewable_bookings($ctx['mysqli'], $ctx['customer_id']);

customer_page_start('My Reviews', 'reviews');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">My Reviews</h1>
    <p class="text-sm text-gray-500 mt-1">Reviews you left for providers after completing jobs.</p>
</div>

<?php if (!customer_table_exists($ctx['mysqli'], 'reviews')): ?>
    <?php customer_empty_state('Reviews table not found', 'Add a reviews table to allow leaving feedback for providers.'); ?>
<?php elseif (!empty($reviews) || !empty($pending)): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($reviews as $r): ?>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($r['provider_name'] ?? 'Provider') ?></p>
                        <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars(date('d M Y', strtotime($r['created_at'] ?? date('Y-m-d')))) ?></p>
                    </div>
                    <span class="rounded-lg bg-amber-50 px-3 py-1 text-sm font-bold text-amber-700"><?= htmlspecialchars($r['rating']) ?> / 5</span>
                </div>
                <p class="text-sm text-gray-500 mt-4"><?= htmlspecialchars($r['comment'] ?? '') ?></p>
            </div>
        <?php endforeach; ?>

        <?php foreach ($pending as $p): ?>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($p['provider_name'] ?? 'Provider') ?></p>
                        <p class="text-xs text-gray-400 mt-1">Completed on <?= htmlspecialchars(date('d M Y', strtotime($p['booking_date'] ?? date('Y-m-d')))) ?></p>
                        <p class="text-xs text-gray-500 mt-1">Service: <?= htmlspecialchars($p['service_title'] ?? '') ?></p>
                    </div>
                    <span class="rounded-lg bg-emerald-50 px-3 py-1 text-sm font-bold text-emerald-700">Leave review</span>
                </div>
                <form method="post" class="mt-4">
                    <input type="hidden" name="action" value="submit_review">
                    <input type="hidden" name="booking_id" value="<?= (int)$p['id'] ?>">
                    <div class="flex items-center gap-3">
                        <label class="text-sm">Rating</label>
                        <select name="rating" required class="p-2 border rounded">
                            <option value="">Choose</option>
                            <option value="5">5</option>
                            <option value="4">4</option>
                            <option value="3">3</option>
                            <option value="2">2</option>
                            <option value="1">1</option>
                        </select>
                    </div>
                    <label class="block mt-3">
                        <div class="text-xs text-gray-600">Comment</div>
                        <textarea name="comment" rows="3" class="w-full p-2 border rounded" placeholder="Share your experience"></textarea>
                    </label>
                    <div class="mt-3 text-right">
                        <button type="submit" class="px-3 py-1 bg-green-600 text-white rounded">Submit Review</button>
                    </div>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php customer_empty_state('No reviews yet', 'Leave a review after a booking completes.'); ?>
<?php endif; ?>

<?php customer_page_end(); ?>
