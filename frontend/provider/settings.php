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
    <form method="post" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <input type="hidden" name="action" value="save_profile">
        <div class="md:col-span-2 flex items-center gap-4">
            <?php if (!empty($profile['profile_picture'])): ?>
                <img id="profile_preview" src="<?= htmlspecialchars($profile['profile_picture']) ?>" class="w-24 h-24 rounded-md object-cover">
            <?php else: ?>
                <div id="profile_preview" class="kl-avatar lg"><?= strtoupper(substr($profile['full_name'] ?? 'P', 0, 1)) ?></div>
            <?php endif; ?>

            <div class="flex-1">
                <label class="block text-sm font-bold text-gray-700 mb-2" for="profile_picture">Profile picture</label>
                <input id="profile_picture" type="file" name="profile_picture" accept="image/*" class="text-sm">
                <p class="text-xs text-gray-500 mt-1">Optional. JPG, PNG, GIF, WEBP.</p>
            </div>
        </div>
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

<script>
document.getElementById('profile_picture')?.addEventListener('change', function(e){
    const file = this.files && this.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function(ev){
        const prev = document.getElementById('profile_preview');
        if (prev) {
            prev.outerHTML = '<img id="profile_preview" src="'+ ev.target.result +'" class="w-24 h-24 rounded-md object-cover">';
        }
    };
    reader.readAsDataURL(file);
});
</script>
