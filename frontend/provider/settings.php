<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('settings');
$profile = $ctx['profile'];

provider_page_start('Provider Settings', 'settings');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Profile Settings</h1>
    <p class="text-sm text-gray-500 mt-1">Keep your provider identity and contact information current.</p>
</div>

<div class="bg-white rounded-xl shadow-sm p-6 max-w-3xl">
    <form method="post" class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <input type="hidden" name="action" value="save_profile">
        <div class="md:col-span-2">
            <label class="block text-sm font-bold text-gray-700 mb-2" for="full_name">Full name</label>
            <input id="full_name" name="full_name" value="<?= htmlspecialchars($profile['full_name'] ?? '') ?>" class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:border-green-500 focus:outline-none" required>
        </div>
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-2" for="email">Email</label>
            <input id="email" type="email" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>" class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:border-green-500 focus:outline-none" required>
        </div>
        <div>
            <label class="block text-sm font-bold text-gray-700 mb-2" for="phone">Phone</label>
            <input id="phone" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>" class="w-full rounded-lg border border-gray-200 px-4 py-2.5 text-sm focus:border-green-500 focus:outline-none">
        </div>
        <div class="md:col-span-2 flex justify-end">
            <button class="rounded-lg bg-green-600 px-5 py-2.5 text-sm font-bold text-white hover:bg-green-800">Save changes</button>
        </div>
    </form>
</div>

<?php provider_page_end(); ?>
