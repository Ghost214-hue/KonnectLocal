<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('reviews');
$reviews = provider_get_reviews($ctx['mysqli'], $ctx['provider_id']);
$analytics = $ctx['analytics'];

provider_page_start('Provider Reviews', 'reviews');
?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-5 mb-6">
    <div class="welcome-banner lg:col-span-2 !mb-0">
        <div>
            <h2>Customer Reviews</h2>
            <p>Use feedback to build trust and improve service quality.</p>
        </div>
        <span class="bg-white/20 rounded-lg px-4 py-2 text-sm font-semibold whitespace-nowrap"><?= $analytics['reviews_count'] ?> Reviews</span>
    </div>
    <div class="stat-card-amber bg-white rounded-xl shadow-sm p-6">
        <p class="text-xs font-semibold text-gray-400 uppercase tracking-wide">Average Rating</p>
        <p class="text-4xl font-extrabold text-gray-900 mt-3"><?= $analytics['rating'] ?: '-' ?></p>
        <p class="text-sm text-gray-400 mt-1">out of 5.0</p>
    </div>
</div>

<?php if (!provider_table_exists($ctx['mysqli'], 'reviews')): ?>
    <?php provider_empty_state('Reviews table not found', 'Add a reviews table to collect ratings and customer feedback.'); ?>
<?php elseif (!empty($reviews)): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($reviews as $review): ?>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($review['customer_name']) ?></p>
                        <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars(date('d M Y', strtotime($review['created_at']))) ?></p>
                    </div>
                    <span class="rounded-lg bg-amber-50 px-3 py-1 text-sm font-bold text-amber-700"><?= htmlspecialchars($review['rating']) ?> / 5</span>
                </div>
                <p class="text-sm text-gray-500 mt-4"><?= htmlspecialchars($review['comment'] ?: 'No comment provided.') ?></p>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php provider_empty_state('No reviews yet', 'Completed jobs can later become customer reviews here.'); ?>
<?php endif; ?>

<?php provider_page_end(); ?>
