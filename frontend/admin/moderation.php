<?php
require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('moderation');
$mysqli = $ctx['mysqli'];

admin_page_start('Moderation', 'moderation');
?>
<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Moderation</h1>
    <p class="text-sm text-gray-500 mt-1">Review reported content and take action.</p>
</div>

<div class="bg-white rounded-xl shadow-sm p-6">
    <p class="text-sm text-gray-500">No moderation items are implemented yet. Integrate reported content tables and display here.</p>
</div>

<?php admin_page_end(); ?>
