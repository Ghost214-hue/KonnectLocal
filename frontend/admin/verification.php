<?php



require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('verification');
$mysqli = $ctx['mysqli'];
$queue = admin_get_verification_queue($mysqli, 100);

admin_page_start('Verification Queue', 'verification');
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Verification Queue</h1>
    <p class="text-sm text-gray-500 mt-1">Approve or reject pending provider verifications.</p>
</div>

<div class="bg-white rounded-xl shadow-sm p-6">
    <?php if (empty($queue)): ?>
        <p class="text-sm text-gray-500">No pending verifications.</p>
    <?php else: ?>
        <div class="space-y-4">
            <?php foreach ($queue as $item): ?>
                <div class="p-4 border rounded flex items-center justify-between">
                    <div>
                        <div class="font-semibold"><?= htmlspecialchars($item['full_name'] ?? ('User ' . $item['user_id'])) ?></div>
                        <div class="text-xs text-gray-500">Type: <?= htmlspecialchars($item['type'] ?? 'profile') ?> — Status: <?= htmlspecialchars($item['status']) ?></div>
                    </div>
                    <div class="flex gap-2">
                        <form method="post">
                            <input type="hidden" name="action" value="verify_user">
                            <input type="hidden" name="user_id" value="<?= (int)$item['user_id'] ?>">
                            <button name="approve" class="px-3 py-1 rounded bg-green-600 text-white text-sm">Approve</button>
                        </form>
                        <form method="post">
                            <input type="hidden" name="action" value="verify_user">
                            <input type="hidden" name="user_id" value="<?= (int)$item['user_id'] ?>">
                            <button name="reject" class="px-3 py-1 rounded bg-red-600 text-white text-sm">Reject</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php admin_page_end(); ?>
