<?php

require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('verification');
$mysqli = $ctx['mysqli'];
$queue = admin_get_verification_queue($mysqli, 100);

// Separate items by source
$verifications = array_filter($queue, fn($i) => $i['source'] === 'verification' || $i['source'] === 'user');
$pending_services = array_filter($queue, fn($i) => $i['source'] === 'service');

/**
 * Normalize a stored document reference into a browser-loadable URL.
 * Some rows store a full root-relative path (from provider_verification.php's
 * uploader), others store only a bare filename — this makes both work and
 * fixes the "Object not found" 404 on the raw filename case.
 */
function kl_doc_url(string $doc): string {
    $doc = trim($doc);
    if ($doc === '') return '';
    if (preg_match('#^https?://#i', $doc)) return $doc;   // already absolute
    if ($doc[0] === '/') return $doc;                      // already root-relative
    // bare filename fallback — assume it lives in the verification uploads folder
    return '/KonnectLocal/frontend/assets/uploads/verification/' . ltrim($doc, '/');
}

admin_page_start('Verification Queue', 'verification');
?>
<div class="mb-8">
    <h1 class="text-2xl font-extrabold text-white">Verification & Approval Queue</h1>
    <p class="text-sm text-emerald-100 mt-1">Approve or reject pending provider verifications and service listings.</p>
</div>

<?php if (isset($_SESSION['success_message'])): ?>
<div class="bg-green-50 text-green-800 border border-green-200 rounded-xl px-4 py-3 mb-6 text-sm font-semibold">
    <?= htmlspecialchars($_SESSION['success_message']) ?>
    <?php unset($_SESSION['success_message']); ?>
</div>
<?php endif; ?>

<!-- PENDING SERVICES -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-8">
    <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-amber-50 to-yellow-50">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-amber-500 flex items-center justify-center">
                <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900">Services Pending Approval</h2>
                <p class="text-xs text-gray-500">New services added by providers that need admin review before appearing to customers.</p>
            </div>
            <?php if (count($pending_services) > 0): ?>
                <span class="ml-auto shrink-0 bg-amber-100 text-amber-800 text-xs font-bold px-3 py-1.5 rounded-full">
                    <?= count($pending_services) ?> pending
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="p-6">
        <?php if (empty($pending_services)): ?>
            <div class="flex flex-col items-center py-10 text-center">
                <div class="w-14 h-14 rounded-2xl bg-gray-100 flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-600">All services reviewed</p>
                <p class="text-xs text-gray-400 mt-1">No services pending approval.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($pending_services as $item): ?>
                    <div class="border border-gray-200 rounded-xl p-5 hover:border-amber-300 hover:shadow-sm transition-all">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-2 mb-1">
                                    <h3 class="font-bold text-gray-900 text-base truncate">
                                        <?= htmlspecialchars($item['service_name'] ?? 'Unnamed Service') ?>
                                    </h3>
                                    <span class="shrink-0 bg-amber-100 text-amber-700 text-xs font-semibold px-2 py-0.5 rounded-full">Pending</span>
                                </div>
                                <p class="text-xs text-gray-500 mb-1">
                                    By <strong><?= htmlspecialchars($item['provider_name'] ?? 'Unknown Provider') ?></strong>
                                    <?php if (!empty($item['price'])): ?>
                                        · Ksh <?= number_format((float)$item['price'], 0) ?>
                                    <?php endif; ?>
                                </p>
                                <?php if (!empty($item['description'])): ?>
                                    <p class="text-sm text-gray-600 mt-2"><?= htmlspecialchars($item['description']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($item['documents'])): ?>
                                    <?php $docs = json_decode($item['documents'], true); if (json_last_error() === JSON_ERROR_NONE && is_array($docs) && count($docs) > 0): ?>
                                    <div class="mt-3 p-3 bg-blue-50 rounded-lg border border-blue-100">
                                        <p class="text-xs font-semibold text-gray-700 mb-2">Verification Documents (<?= count($docs) ?>)</p>
                                        <div class="flex flex-wrap gap-2">
                                            <?php foreach ($docs as $doc): ?>
                                                <a href="<?= htmlspecialchars(kl_doc_url($doc)) ?>" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 text-xs font-semibold px-3 py-1.5 bg-white text-blue-700 rounded-lg border border-blue-200 hover:bg-blue-100 transition">View Document</a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <form method="post">
                                    <input type="hidden" name="action" value="verify_service">
                                    <input type="hidden" name="service_id" value="<?= (int)($item['service_id'] ?? $item['item_id'] ?? 0) ?>">
                                    <button name="approve" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-black text-sm font-semibold rounded-lg transition shadow-sm">Approve ✓</button>
                                </form>
                                <form method="post">
                                    <input type="hidden" name="action" value="verify_service">
                                    <input type="hidden" name="service_id" value="<?= (int)($item['service_id'] ?? $item['item_id'] ?? 0) ?>">
                                    <button name="reject" class="px-4 py-2 bg-red-50 hover:bg-red-100 text-red-600 text-sm font-semibold rounded-lg border border-red-200 transition">Reject ✕</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- PROVIDER VERIFICATIONS -->
<div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
    <div class="px-6 py-5 border-b border-gray-100 bg-gradient-to-r from-blue-50 to-indigo-50">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-lg bg-blue-500 flex items-center justify-center">
                <svg class="w-5 h-5 text-black" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-lg font-bold text-gray-900">Provider Verifications</h2>
                <p class="text-xs text-gray-500">Background checks, ID documents, and professional credentials.</p>
            </div>
            <?php if (count($verifications) > 0): ?>
                <span class="ml-auto shrink-0 bg-blue-100 text-blue-800 text-xs font-bold px-3 py-1.5 rounded-full">
                    <?= count($verifications) ?> pending
                </span>
            <?php endif; ?>
        </div>
    </div>

    <div class="p-6">
        <?php if (empty($verifications)): ?>
            <div class="flex flex-col items-center py-10 text-center">
                <div class="w-14 h-14 rounded-2xl bg-gray-100 flex items-center justify-center mb-4">
                    <svg class="w-7 h-7 text-gray-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 8.048M12 4.354a4 4 0 110 8.048"/>
                    </svg>
                </div>
                <p class="text-sm font-semibold text-gray-600">All providers verified</p>
                <p class="text-xs text-gray-400 mt-1">No pending provider verifications.</p>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($verifications as $item): ?>
                    <?php
                        $docs = (!empty($item['documents'])) ? json_decode($item['documents'], true) : [];
                        $has_docs = (json_last_error() === JSON_ERROR_NONE && is_array($docs) && count($docs) > 0);
                    ?>
                    <div class="border border-gray-200 rounded-xl p-4 hover:border-blue-300 hover:shadow-sm transition-all">
                        <div class="flex items-start justify-between gap-4">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-100 to-indigo-100 flex items-center justify-center text-sm font-bold text-blue-700 shrink-0">
                                    <?= strtoupper(substr($item['full_name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-gray-900 truncate">
                                        <?= htmlspecialchars($item['full_name'] ?? 'Unknown User') ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        Type: <?= htmlspecialchars(ucfirst($item['type'] ?? 'profile')) ?>
                                        · Status: <span class="text-amber-600 font-semibold"><?= htmlspecialchars($item['status']) ?></span>
                                    </p>

                                    <?php if ($has_docs): ?>
                                    <div class="mt-2 p-2.5 bg-blue-50 rounded-lg border border-blue-100">
                                        <p class="text-xs font-semibold text-gray-700 mb-1.5">Verification Documents (<?= count($docs) ?>)</p>
                                        <div class="flex flex-wrap gap-1.5">
                                            <?php foreach ($docs as $doc): ?>
                                                <a href="<?= htmlspecialchars(kl_doc_url($doc)) ?>" target="_blank" rel="noopener" class="text-xs font-semibold px-2.5 py-1 bg-white text-blue-700 rounded-lg border border-blue-200 hover:bg-blue-100 transition">View Document</a>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="flex gap-2 shrink-0">
                                <form method="post">
                                    <input type="hidden" name="action" value="verify_user">
                                    <input type="hidden" name="user_id" value="<?= (int)($item['user_id'] ?? 0) ?>">
                                    <button name="approve" class="px-3 py-1.5 bg-green-600 hover:bg-green-700 text-black text-xs font-semibold rounded-lg transition">Approve</button>
                                </form>
                                <form method="post">
                                    <input type="hidden" name="action" value="verify_user">
                                    <input type="hidden" name="user_id" value="<?= (int)($item['user_id'] ?? 0) ?>">
                                    <button name="reject" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 text-xs font-semibold rounded-lg border border-red-200 transition">Reject</button>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php admin_page_end(); ?>