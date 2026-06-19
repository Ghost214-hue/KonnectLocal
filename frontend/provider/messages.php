<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('messages');
$messages = provider_get_messages($ctx['mysqli'], $ctx['provider_id']);

provider_page_start('Provider Messages', 'messages');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Messages</h1>
    <p class="text-sm text-gray-500 mt-1">Keep track of recent conversations with customers.</p>
</div>

<?php if (!provider_table_exists($ctx['mysqli'], 'messages')): ?>
    <?php provider_empty_state('Messages table not found', 'Add a messages table to enable customer-provider conversations.'); ?>
<?php elseif (!empty($messages)): ?>
    <div class="bg-white rounded-xl shadow-sm divide-y divide-gray-100">
        <?php foreach ($messages as $message): ?>
            <div class="p-5 flex items-start gap-4">
                <div class="kl-avatar sm"><?= strtoupper(substr($message['customer_name'], 0, 1)) ?></div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($message['customer_name']) ?></p>
                        <p class="text-xs text-gray-400"><?= htmlspecialchars(date('d M Y', strtotime($message['created_at']))) ?></p>
                    </div>
                    <p class="text-sm text-gray-500 mt-2"><?= htmlspecialchars($message['message']) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php provider_empty_state('No messages yet', 'Customer conversations will appear here.'); ?>
<?php endif; ?>

<?php provider_page_end(); ?>
