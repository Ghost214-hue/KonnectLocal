<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/customer/customer.php';
require_once __DIR__ . '/customer_layout.php';

$ctx = customer_bootstrap('messages');

// Get provider_id from URL if user wants to start/continue conversation with specific provider
$provider_id = (int)($_GET['provider_id'] ?? 0);

// Get all unique conversations (grouped by provider)
$all_messages = customer_get_messages($ctx['mysqli'], $ctx['customer_id']);

// Group messages by provider_id to get unique conversations
$conversations = [];
$message_count = [];

foreach ($all_messages as $msg) {
    $pid = (int)$msg['provider_id'];
    if (!isset($conversations[$pid])) {
        $conversations[$pid] = [
            'provider_id' => $pid,
            'provider_name' => $msg['provider_name'],
            'provider_picture' => $msg['provider_picture'] ?? '',
            'last_message' => $msg['message'],
            'last_created' => $msg['created_at'],
            'messages' => []
        ];
    }
    $conversations[$pid]['messages'][] = $msg;
    $message_count[$pid] = ($message_count[$pid] ?? 0) + 1;
}

// Sort conversations by most recent while preserving keys so lookup by id works
uasort($conversations, function($a, $b) {
    return strtotime($b['last_created'] ?? 0) - strtotime($a['last_created'] ?? 0);
});

// If provider_id is set, get that specific provider's full conversation
$active_conversation = null;
$active_provider = null;

if ($provider_id > 0) {
    if (isset($conversations[$provider_id])) {
        $active_conversation = $conversations[$provider_id];
    }
    // Get provider profile even if no messages yet
    $active_provider = customer_get_provider($ctx['mysqli'], $provider_id);
}

customer_page_start('Messages', 'messages');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Messages</h1>
    <p class="text-sm text-gray-500 mt-1">Conversations with service providers about your bookings.</p>
</div>

<?php if (!customer_table_exists($ctx['mysqli'], 'messages')): ?>
    <?php customer_empty_state('Messages not available', 'The messaging system is not yet configured.'); ?>
<?php else: ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Conversations List -->
    <div class="lg:col-span-1">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
            <div class="p-4 border-b border-gray-100 bg-gradient-to-r from-green-50 to-transparent">
                <h2 class="text-sm font-bold text-gray-900">Conversations</h2>
                <?php if (count($conversations) > 0): ?>
                    <p class="text-xs text-gray-500 mt-1"><?= count($conversations) ?> active chat<?= count($conversations) != 1 ? 's' : '' ?></p>
                <?php endif; ?>
            </div>

            <?php if (empty($conversations)): ?>
                <div class="p-6 text-center text-gray-500">
                    <div class="text-4xl mb-2">💬</div>
                    <p class="text-sm">No conversations yet</p>
                    <p class="text-xs text-gray-400 mt-2">Book a service to start messaging providers</p>
                </div>
            <?php else: ?>
                <div class="divide-y divide-gray-100 max-h-96 overflow-y-auto">
                    <?php foreach ($conversations as $conv): ?>
                        <a href="?provider_id=<?= (int)$conv['provider_id'] ?>" 
                           class="block p-4 hover:bg-green-50 transition conversation-item <?= ($provider_id == $conv['provider_id']) ? 'bg-green-50 border-l-4 border-green-600' : '' ?>">
                            <div class="flex items-start gap-3">
                                        <div class="kl-avatar sm flex-shrink-0">
                                            <?php if (!empty($conv['provider_picture'])): ?>
                                                <img src="<?= htmlspecialchars($conv['provider_picture']) ?>" alt="<?= htmlspecialchars($conv['provider_name']) ?>" class="kl-avatar-img">
                                            <?php else: ?>
                                                <?= strtoupper(substr($conv['provider_name'] ?? 'P', 0, 1)) ?>
                                            <?php endif; ?>
                                        </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="font-semibold text-gray-900 truncate text-sm">
                                            <?= htmlspecialchars($conv['provider_name']) ?>
                                        </div>
                                        <span class="text-xs text-gray-400 flex-shrink-0">
                                            <?= date('M d', strtotime($conv['last_created'] ?? 'now')) ?>
                                        </span>
                                    </div>
                                    <p class="text-xs text-gray-500 truncate mt-1">
                                        <?= htmlspecialchars(substr($conv['last_message'], 0, 40)) ?>...
                                    </p>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Chat View -->
    <div class="lg:col-span-2">
        <?php if ($provider_id > 0 && $active_provider): ?>
            <!-- Provider Profile Header -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden mb-6">
                <div class="p-6 bg-gradient-to-br from-green-50 to-white">
                    <div class="flex items-start gap-4">
                        <div class="kl-avatar lg">
                            <?php if (!empty($active_provider['profile_picture'])): ?>
                                <img src="<?= htmlspecialchars($active_provider['profile_picture']) ?>" alt="<?= htmlspecialchars($active_provider['full_name'] ?? 'Provider') ?>" class="kl-avatar-img lg">
                            <?php else: ?>
                                <?= strtoupper(substr($active_provider['full_name'] ?? 'P', 0, 1)) ?>
                            <?php endif; ?>
                        </div>
                        <div class="flex-1">
                            <h2 class="text-xl font-bold text-gray-900 mb-1">
                                <?= htmlspecialchars($active_provider['full_name'] ?? 'Provider') ?>
                            </h2>

                            <!-- Rating Section -->
                            <?php if ($active_provider['rating'] !== null && $active_provider['review_count'] > 0): ?>
                                <div class="flex items-center gap-3 mb-3">
                                    <div class="flex items-center gap-1">
                                        <span class="text-yellow-400 text-lg">★</span>
                                        <span class="font-semibold text-gray-900"><?= $active_provider['rating'] ?></span>
                                        <span class="text-xs text-gray-500">(<?= $active_provider['review_count'] ?> review<?= $active_provider['review_count'] != 1 ? 's' : '' ?>)</span>
                                    </div>
                                </div>
                            <?php elseif ($active_provider['review_count'] == 0): ?>
                                <div class="text-xs text-gray-500 mb-3">⭐ New provider - No reviews yet</div>
                            <?php endif; ?>

                            <!-- Contact Info -->
                            <div class="space-y-1 text-xs text-gray-600">
                                <?php if (!empty($active_provider['email'])): ?>
                                    <div>📧 <?= htmlspecialchars($active_provider['email']) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($active_provider['phone'])): ?>
                                    <div>📱 <?= htmlspecialchars($active_provider['phone']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Close Chat Button (mobile) -->
                        <a href="messages.php" class="lg:hidden text-gray-400 hover:text-gray-600 text-2xl leading-none">×</a>
                    </div>
                </div>
            </div>

            <!-- Messages Thread -->
            <?php if ($active_conversation && !empty($active_conversation['messages'])): ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-6 space-y-4 max-h-96 overflow-y-auto">
                    <?php foreach (array_reverse($active_conversation['messages']) as $msg): ?>
                        <div class="flex <?= ($msg['sender_id'] == $ctx['customer_id']) ? 'justify-end' : 'justify-start' ?>">
                            <div class="max-w-xs px-4 py-3 rounded-lg <?= ($msg['sender_id'] == $ctx['customer_id']) ? 'bg-green-600 text-white' : 'bg-gray-100 text-gray-900' ?>">
                                <p class="text-sm">
                                    <?= htmlspecialchars($msg['message']) ?>
                                </p>
                                <p class="text-xs <?= ($msg['sender_id'] == $ctx['customer_id']) ? 'text-green-100' : 'text-gray-500' ?> mt-2">
                                    <?= date('g:i A', strtotime($msg['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-8 text-center mb-6">
                    <div class="text-4xl mb-3">👋</div>
                    <p class="text-gray-600 font-medium">No messages yet</p>
                    <p class="text-sm text-gray-500 mt-1">Start the conversation by sending a message below</p>
                </div>
            <?php endif; ?>

            <!-- Message Input Form -->
            <form method="post" class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
                <input type="hidden" name="action" value="send_message">
                <input type="hidden" name="to_user_id" value="<?= (int)$provider_id ?>">

                <div class="flex gap-3">
                    <textarea name="message" rows="3" 
                              class="flex-1 px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent resize-none"
                              placeholder="Type your message..."></textarea>
                    <button type="submit" class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition h-fit">
                        Send
                    </button>
                </div>
            </form>

        <?php else: ?>
            <!-- No Conversation Selected / Empty State -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-12 text-center">
                <div class="text-6xl mb-4">💬</div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Select a conversation</h2>
                <p class="text-gray-600 mb-6">Choose a provider from the list to view and send messages</p>

                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 inline-block text-left">
                    <p class="text-sm text-gray-700"><strong>💡 Tip:</strong> When you book a service, a conversation will be automatically created with the provider. You can then message them here anytime.</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php endif; ?>

<style>
.kl-avatar {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
    color: white;
    background: linear-gradient(135deg, #10b981, #059669);
    border-radius: 8px;
}

.kl-avatar.sm {
    width: 32px;
    height: 32px;
    font-size: 12px;
}

.kl-avatar.lg {
    width: 64px;
    height: 64px;
    font-size: 28px;
}

.kl-avatar-img {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    object-fit: cover;
}

.kl-avatar-img.lg {
    width: 64px;
    height: 64px;
    border-radius: 10px;
    object-fit: cover;
}

.conversation-item {
    cursor: pointer;
}
</style>

<?php customer_page_end(); ?>