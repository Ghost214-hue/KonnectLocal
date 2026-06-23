<?php
require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('settings');

admin_page_start('Admin Settings', 'settings');
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Admin Settings</h1>
    <p class="text-sm text-gray-500 mt-1">Manage admin-level settings and preferences.</p>
</div>

<div class="bg-white rounded-xl shadow-sm p-6">
    <p class="text-sm text-gray-500">No settings configured. Add site-wide configuration controls here.</p>
</div>

<?php admin_page_end(); ?>
