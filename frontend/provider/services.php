<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('services');
$mysqli = $ctx['mysqli'];
$services = provider_get_services($mysqli, $ctx['provider_id']);
$has_services_table = provider_table_exists($mysqli, 'services');

provider_page_start('Provider Services', 'services');
?>

<!-- Profile Header Banner -->
<div class="bg-gradient-to-r from-green-600 to-emerald-600 rounded-2xl mb-8 overflow-hidden">
    <div class="px-6 py-8 sm:px-8 sm:py-10">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
            <div class="flex items-end gap-5">
                <?php if (!empty($ctx['profile']['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($ctx['profile']['profile_picture']) ?>" alt="Profile" class="w-24 h-24 rounded-xl object-cover border-4 border-white shadow-lg">
                <?php else: ?>
                    <div class="w-24 h-24 rounded-xl bg-white/20 border-4 border-white flex items-center justify-center text-4xl font-bold text-white shadow-lg">
                        <?= strtoupper(substr($ctx['profile']['full_name'] ?? 'P', 0, 1)) ?>
                    </div>
                <?php endif; ?>
                <div class="pb-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-white">
                        <?= htmlspecialchars($ctx['profile']['full_name'] ?? 'Service Provider') ?>
                    </h1>
                    <p class="text-green-50 text-sm sm:text-base mt-1">📍 Local Services Provider</p>
                </div>
            </div>
            <?php if ($has_services_table): ?>
                <button type="button" id="openAddService" class="shrink-0 px-6 py-3 bg-white hover:bg-gray-100 text-green-600 font-bold rounded-lg transition shadow-lg">
                    + Add Service
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="mb-8">
    <h2 class="text-xl font-bold text-white mb-1">My Services</h2>
    <p class="text-emerald-100">List the work you offer so customers can compare, discover, and book you.</p>
</div>

<?php if (!$has_services_table): ?>
    <div class="bg-white rounded-xl border border-gray-200 p-12 text-center">
        <div class="text-5xl mb-3">⚙️</div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">Services table not found</h2>
        <p class="text-gray-600">Create a services table to enable provider service listings with descriptions and pricing.</p>
    </div>
<?php else: ?>

<!-- Add Service Modal -->
<div id="addServiceModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4" style="opacity: 0; transition: opacity 0.25s ease;">
    <div id="addServiceOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg z-50 overflow-hidden">
        <div class="bg-gradient-to-r from-emerald-500 to-green-600 px-6 py-5 text-white">
            <div class="flex items-center justify-between">
                <div><h3 class="text-xl font-bold">Add New Service</h3><p class="text-emerald-100 text-sm mt-1">Fill in the details below.</p></div>
                <button type="button" id="closeAddService" class="w-8 h-8 rounded-lg bg-white/20 hover:bg-white/30 flex items-center justify-center text-white transition text-lg font-bold">×</button>
            </div>
        </div>
        <form method="post" class="p-6 space-y-5">
            <input type="hidden" name="action" value="add_service">
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Service Name <span class="text-red-500">*</span></label>
                <input name="name" type="text" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm" placeholder="e.g., Plumbing Repair"></div>
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Category <span class="text-red-500">*</span></label>
                <select name="category" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm bg-white">
                    <option value="">Select...</option><option value="Plumbing">Plumbing</option><option value="Electrical">Electrical</option><option value="Cleaning">Cleaning</option><option value="Carpentry">Carpentry</option><option value="Painting">Painting</option><option value="Gardening">Gardening</option><option value="IT & Tech">IT & Tech</option><option value="General">General</option>
                </select></div>
            <div class="grid grid-cols-2 gap-4">
                <div><label class="block text-sm font-semibold text-gray-900 mb-2">Price (Ksh) <span class="text-red-500">*</span></label>
                    <input name="price" type="number" min="0" step="100" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm" placeholder="e.g., 2500"></div>
                <div><label class="block text-sm font-semibold text-gray-900 mb-2">Status</label>
                    <select name="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm bg-white">
                        <option value="pending">Pending (needs approval)</option><option value="active">Active</option><option value="inactive">Inactive</option>
                    </select></div>
            </div>
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Description <span class="text-red-500">*</span></label>
                <textarea name="description" rows="4" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm resize-none" placeholder="Describe what this service includes..."></textarea></div>
            <div class="flex gap-3 pt-4 border-t border-gray-100">
                <button type="button" id="cancelAddService" class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg text-gray-700 font-semibold hover:bg-gray-50 transition">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-lg transition shadow-sm">Add Service</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Service Modal -->
<div id="editServiceModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4" style="opacity: 0; transition: opacity 0.25s ease;">
    <div id="editServiceOverlay" class="fixed inset-0 bg-black/50 backdrop-blur-sm"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg z-50 overflow-hidden">
        <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-5 text-white">
            <div class="flex items-center justify-between">
                <div><h3 class="text-xl font-bold">Edit Service</h3><p class="text-blue-100 text-sm mt-1">Update your service details.</p></div>
                <button type="button" id="closeEditService" class="w-8 h-8 rounded-lg bg-white/20 hover:bg-white/30 flex items-center justify-center text-white transition text-lg font-bold">×</button>
            </div>
        </div>
        <form method="post" class="p-6 space-y-5">
            <input type="hidden" name="action" value="update_service">
            <input type="hidden" name="service_id" id="edit_service_id" value="">
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Service Name <span class="text-red-500">*</span></label>
                <input name="name" id="edit_name" type="text" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm"></div>
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Category <span class="text-red-500">*</span></label>
                <select name="category" id="edit_category" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm bg-white">
                    <option value="">Select...</option><option value="Plumbing">Plumbing</option><option value="Electrical">Electrical</option><option value="Cleaning">Cleaning</option><option value="Carpentry">Carpentry</option><option value="Painting">Painting</option><option value="Gardening">Gardening</option><option value="IT & Tech">IT & Tech</option><option value="General">General</option>
                </select></div>
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Price (Ksh) <span class="text-red-500">*</span></label>
                <input name="price" id="edit_price" type="number" min="0" step="100" required class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm"></div>
            <div><label class="block text-sm font-semibold text-gray-900 mb-2">Description</label>
                <textarea name="description" id="edit_description" rows="4" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-emerald-500 focus:border-transparent text-sm resize-none"></textarea></div>
            <div class="flex gap-3 pt-4 border-t border-gray-100">
                <button type="button" id="cancelEditService" class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg text-gray-700 font-semibold hover:bg-gray-50 transition">Cancel</button>
                <button type="submit" class="flex-1 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-lg transition shadow-sm">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Services Grid -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php if (empty($services)): ?>
        <div class="md:col-span-2 lg:col-span-3">
            <div class="bg-white rounded-xl border-2 border-dashed border-gray-300 p-12 text-center">
                <div class="text-6xl mb-4">📋</div>
                <h3 class="text-lg font-bold text-gray-900 mb-2">No services added yet</h3>
                <p class="text-gray-600 mb-8 max-w-sm mx-auto">Start building your portfolio by adding your first service.</p>
                <button type="button" id="openAddServiceEmpty" class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition">+ Add Your First Service</button>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($services as $service): ?>
            <?php
                $name = provider_service_value($service, ['name', 'title', 'service_name'], 'Service');
                $price = provider_service_value($service, ['price', 'base_price', 'hourly_rate'], '0');
                $status = provider_service_value($service, ['status'], 'active');
                $description = provider_service_value($service, ['description'], '');
                $category = provider_service_value($service, ['category'], 'General');
                $sid = $service['id'];
            ?>
            <div class="group bg-white rounded-xl border border-gray-200 hover:border-emerald-400 hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col">
                <div class="h-1 bg-gradient-to-r from-emerald-400 to-green-500"></div>
                <div class="p-6 flex flex-col flex-1">
                    <div class="mb-4">
                        <div class="flex items-start justify-between gap-3 mb-2">
                            <h3 class="text-lg font-bold text-gray-900 group-hover:text-emerald-600 transition"><?= htmlspecialchars($name) ?></h3>
                            <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold <?= $status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($status === 'pending' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600') ?>"><?= htmlspecialchars(ucfirst($status)) ?></span>
                        </div>
                        <p class="text-sm text-gray-500">🏷️ <?= htmlspecialchars($category) ?></p>
                    </div>
                    <?php if (!empty($description)): ?>
                        <p class="text-sm text-gray-600 mb-5 flex-1 leading-relaxed"><?= htmlspecialchars($description) ?></p>
                    <?php else: ?>
                        <p class="text-sm text-gray-400 mb-5 flex-1 italic">No description yet</p>
                    <?php endif; ?>
                    <div class="border-t border-gray-100 pt-5 mb-5">
                        <p class="text-xs text-gray-500 uppercase tracking-wide mb-2">Price</p>
                        <p class="text-3xl font-black text-emerald-600">Ksh <span class="text-2xl"><?= number_format((float)$price, 0) ?></span></p>
                    </div>
                    <div class="flex gap-2">
                        <button onclick="openEditModal(<?= $sid ?>, '<?= htmlspecialchars(addslashes($name)) ?>', '<?= htmlspecialchars(addslashes($category)) ?>', '<?= htmlspecialchars(addslashes($price)) ?>', '<?= htmlspecialchars(addslashes($description)) ?>')" class="flex-1 px-3 py-2.5 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition cursor-pointer">✏️ Edit</button>
                        <form method="post" onsubmit="return confirm('Remove this service? Services with booking history will be archived instead.')" class="flex-1">
                            <input type="hidden" name="action" value="delete_service">
                            <input type="hidden" name="service_id" value="<?= $sid ?>">
                            <button type="submit" class="w-full px-3 py-2.5 text-sm font-semibold text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition cursor-pointer">🗑 Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php provider_page_end(); ?>

<script>
// Add Service Modal
(function() {
    const modal = document.getElementById('addServiceModal');
    const openBtns = document.querySelectorAll('#openAddService, #openAddServiceEmpty');
    const closeBtns = document.querySelectorAll('#closeAddService, #cancelAddService');
    const overlay = document.getElementById('addServiceOverlay');
    function open() { modal.classList.remove('hidden'); document.body.classList.add('modal-open'); setTimeout(() => { modal.style.opacity = '1'; }, 10); }
    function close() { modal.style.opacity = '0'; setTimeout(() => { modal.classList.add('hidden'); document.body.classList.remove('modal-open'); }, 250); }
    openBtns.forEach(b => { if (b) b.addEventListener('click', open); });
    closeBtns.forEach(b => { if (b) b.addEventListener('click', close); });
    if (overlay) overlay.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });
})();

// Edit Service Modal
function openEditModal(id, name, category, price, description) {
    document.getElementById('edit_service_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_category').value = category;
    document.getElementById('edit_price').value = price;
    document.getElementById('edit_description').value = description;

    const modal = document.getElementById('editServiceModal');
    modal.classList.remove('hidden');
    document.body.classList.add('modal-open');
    setTimeout(() => { modal.style.opacity = '1'; }, 10);
}

(function() {
    const modal = document.getElementById('editServiceModal');
    const closeBtns = document.querySelectorAll('#closeEditService, #cancelEditService');
    const overlay = document.getElementById('editServiceOverlay');
    function close() { modal.style.opacity = '0'; setTimeout(() => { modal.classList.add('hidden'); document.body.classList.remove('modal-open'); }, 250); }
    closeBtns.forEach(b => { if (b) b.addEventListener('click', close); });
    if (overlay) overlay.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !modal.classList.contains('hidden')) close(); });
})();
</script>
