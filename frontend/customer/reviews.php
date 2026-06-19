<?php
require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('reviews');
$reviews = customer_get_reviews($ctx['mysqli'], $ctx['customer_id']);

customer_page_start('My Reviews', 'reviews');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">My Reviews</h1>
    <p class="text-sm text-gray-500 mt-1">Reviews you left for providers after completing jobs.</p>
</div>

<?php if (!customer_table_exists($ctx['mysqli'], 'reviews')): ?>
    <?php customer_empty_state('Reviews table not found', 'Add a reviews table to allow leaving feedback for providers.'); ?>
<?php elseif (!empty($reviews)): ?>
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
    </div>
<?php else: ?>
    <?php customer_empty_state('No reviews yet', 'Leave a review after a booking completes.'); ?>
<?php endif; ?>

<?php customer_page_end(); ?>
