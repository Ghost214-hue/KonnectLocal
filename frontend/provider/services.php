<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('services');
$services = provider_get_services($ctx['mysqli'], $ctx['provider_id']);
$has_services_table = provider_table_exists($ctx['mysqli'], 'services');

provider_page_start('Provider Services', 'services');
?>

<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-6">
    <div>
        <h1 class="text-2xl font-extrabold text-gray-900">My Services</h1>
        <p class="text-sm text-gray-500 mt-1">List the work you offer so customers can compare and book you.</p>
    </div>
</div>

<?php if (!$has_services_table): ?>
    <?php provider_empty_state('Services table not found', 'Create a services table to enable provider service listings with descriptions and pricing.'); ?>
<?php else: ?>
    <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <div class="flex items-center justify-between mb-4 pb-3 border-b border-gray-100">
            <p class="text-sm font-bold text-gray-900">Add Service</p>
            <button type="button" id="openAddService" class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-800">Add service</button>
        </div>

        <!-- Add Service Modal (hidden by default) -->
        <div id="addServiceModal" class="fixed inset-0 z-50 hidden items-center justify-center">
            <div id="addServiceOverlay" class="fixed inset-0 bg-black/50"></div>
            <div class="relative bg-white rounded-xl shadow-lg w-full max-w-2xl z-60 p-6 mx-4">
                <div class="flex items-start justify-between mb-4">
                    <h3 class="text-lg font-bold text-gray-900">Add Service</h3>
                    <button type="button" id="closeAddService" class="text-gray-500 hover:text-gray-900">&times;</button>
                </div>
                <form method="post" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <input type="hidden" name="action" value="add_service">
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2" for="name">Service name</label>
                        <input id="name" name="name" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:outline-none" required>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2" for="category">Category</label>
                        <input id="category" name="category" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2" for="price">Price</label>
                        <input id="price" name="price" type="number" min="0" step="0.01" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:outline-none">
                    </div>
                    <div class="md:row-span-2 flex items-end">
                        <button class="w-full rounded-lg bg-green-600 px-4 py-2.5 text-sm font-bold text-white hover:bg-green-800">Add service</button>
                    </div>
                    <div class="md:col-span-3">
                        <label class="block text-xs font-bold text-gray-500 uppercase mb-2" for="description">Description</label>
                        <textarea id="description" name="description" rows="3" class="w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:border-green-500 focus:outline-none"></textarea>
                    </div>
                </form>
            </div>
        </div>

        <script>
        (function(){
            var openBtn = document.getElementById('openAddService');
            var modal = document.getElementById('addServiceModal');
            var closeBtn = document.getElementById('closeAddService');
            var overlay = document.getElementById('addServiceOverlay');

            function openModal(){ modal.classList.remove('hidden'); document.body.classList.add('overflow-hidden'); }
            function closeModal(){ modal.classList.add('hidden'); document.body.classList.remove('overflow-hidden'); }

            if(openBtn) openBtn.addEventListener('click', openModal);
            if(closeBtn) closeBtn.addEventListener('click', closeModal);
            if(overlay) overlay.addEventListener('click', closeModal);
            document.addEventListener('keydown', function(e){ if(e.key === 'Escape') closeModal(); });
        })();
        </script>
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        <?php foreach ($services as $service): ?>
            <?php
                $name = provider_service_value($service, ['name', 'title', 'service_name'], 'Service');
                $price = provider_service_value($service, ['price', 'base_price', 'hourly_rate'], '0');
                $status = provider_service_value($service, ['status'], 'active');
            ?>
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-base font-bold text-gray-900"><?= htmlspecialchars($name) ?></p>
                        <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars(provider_service_value($service, ['category'], 'General service')) ?></p>
                    </div>
                    <span class="pill <?= $status === 'active' ? 'pill-completed' : 'pill-pending' ?>"><?= htmlspecialchars($status) ?></span>
                </div>
                <p class="text-sm text-gray-500 mt-4 min-h-[42px]"><?= htmlspecialchars(provider_service_value($service, ['description'], 'No description added yet.')) ?></p>
                <div class="mt-5 pt-4 border-t border-gray-100 flex items-center justify-between">
                    <span class="text-sm text-gray-400">Starting at</span>
                    <span class="text-lg font-extrabold text-gray-900"><?= provider_money((float) $price) ?></span>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if (empty($services)): ?>
            <div class="bg-white rounded-xl shadow-sm p-8 md:col-span-2 xl:col-span-3 text-center">
                <p class="text-sm font-bold text-gray-900">No services listed yet</p>
                <p class="text-sm text-gray-500 mt-2">Your services will show here once they are added to the database.</p>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php provider_page_end(); ?>
