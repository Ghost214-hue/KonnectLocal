<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('messages');
$messages = customer_get_messages($ctx['mysqli'], $ctx['customer_id']);

customer_page_start('Messages', 'messages');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Messages</h1>
    <p class="text-sm text-gray-500 mt-1">Conversations with providers about your bookings and services.</p>
</div>

<?php if (!customer_table_exists($ctx['mysqli'], 'messages')): ?>
    <?php customer_empty_state('Messages table not found', 'Messaging is not available without the messages table.'); ?>
<?php elseif (!empty($messages)): ?>
    <div class="bg-white rounded-xl shadow-sm divide-y divide-gray-100">
        <?php foreach ($messages as $m): ?>
            <div class="p-5 flex items-start gap-4">
                <div class="kl-avatar sm"><?= strtoupper(substr($m['provider_name'] ?? 'P', 0, 1)) ?></div>
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <a class="text-sm font-bold text-gray-900" href="/KonnectLocal/frontend/provider/provider.php?id=<?= (int)($m['provider_id'] ?? 0) ?>"><?= htmlspecialchars($m['provider_name'] ?? 'Provider') ?></a>
                            <div class="text-xs text-gray-400">Provider profile</div>
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-gray-400"><?= htmlspecialchars(date('d M Y', strtotime($m['created_at']))) ?></p>
                            <a href="#" class="text-xs text-green-600 ml-2" onclick="document.getElementById('reply-form-<?= (int)$m['provider_id'] ?>').classList.toggle('hidden'); return false;">Reply</a>
                        </div>
                    </div>
                    <p class="text-sm text-gray-500 mt-2"><?= htmlspecialchars($m['message']) ?></p>
                    <div id="reply-form-<?= (int)$m['provider_id'] ?>" class="mt-3 hidden">
                        <form method="post">
                            <input type="hidden" name="action" value="send_message">
                            <input type="hidden" name="to_user_id" value="<?= (int)($m['provider_id'] ?? 0) ?>">
                            <textarea name="message" rows="3" class="w-full p-2 border rounded" placeholder="Write a reply..."></textarea>
                            <div class="mt-2 text-right">
                                <button type="submit" class="px-3 py-1 bg-green-600 text-white rounded">Send</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php customer_empty_state('No messages yet', 'Start a conversation with a provider after booking a service.'); ?>
<?php endif; ?>

<?php customer_page_end(); ?>
