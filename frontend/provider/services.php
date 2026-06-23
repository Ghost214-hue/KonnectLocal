<?php
require_once __DIR__ . '/../../backend/api/provider/provider.php';
require_once __DIR__ . '/provider_layout.php';

$ctx = provider_bootstrap('services');
$services = provider_get_services($ctx['mysqli'], $ctx['provider_id']);
$has_services_table = provider_table_exists($ctx['mysqli'], 'services');

provider_page_start('Provider Services', 'services');
?>

<!-- Profile Header Banner -->
<div class="bg-gradient-to-r from-green-600 to-emerald-600 rounded-2xl mb-8 overflow-hidden">
    <div class="px-6 py-8 sm:px-8 sm:py-10">
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-6">
            <!-- Provider Info -->
            <div class="flex items-end gap-5">
                <!-- Avatar -->
                <div class="relative">
                    <?php if (!empty($ctx['profile']['profile_picture'])): ?>
                        <img src="<?= htmlspecialchars($ctx['profile']['profile_picture']) ?>" 
                             alt="Profile" 
                             class="w-24 h-24 rounded-xl object-cover border-4 border-white shadow-lg">
                    <?php else: ?>
                        <div class="w-24 h-24 rounded-xl bg-white/20 border-4 border-white flex items-center justify-center text-4xl font-bold text-white shadow-lg">
                            <?= strtoupper(substr($ctx['profile']['full_name'] ?? 'P', 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Provider Details -->
                <div class="pb-1">
                    <h1 class="text-2xl sm:text-3xl font-bold text-white">
                        <?= htmlspecialchars($ctx['profile']['full_name'] ?? 'Service Provider') ?>
                    </h1>
                    <p class="text-green-50 text-sm sm:text-base mt-1">
                        📍 Local Services Provider
                    </p>
                </div>
            </div>

            <!-- CTA Button -->
            <?php if ($has_services_table): ?>
                <button type="button" id="openAddService" class="shrink-0 px-6 py-3 bg-white hover:bg-gray-100 text-green-600 font-bold rounded-lg transition shadow-lg">
                    + Add Service
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Page Description -->
<div class="mb-8">
    <h2 class="text-xl font-bold text-gray-900 mb-1">My Services</h2>
    <p class="text-gray-600">List the work you offer so customers can compare, discover, and book you.</p>
</div>

<?php if (!$has_services_table): ?>
    <div class="bg-white rounded-xl border border-gray-200 p-12 text-center">
        <div class="text-5xl mb-3">⚙️</div>
        <h2 class="text-xl font-bold text-gray-900 mb-2">Services table not found</h2>
        <p class="text-gray-600">Create a services table to enable provider service listings with descriptions and pricing.</p>
    </div>
<?php else: ?>

    <!-- Add Service Modal -->
    <div id="addServiceModal" class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
        <div id="addServiceOverlay" class="fixed inset-0 bg-black/40 backdrop-blur-sm"></div>
        <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg z-50">
            <div class="flex items-center justify-between p-6 border-b border-gray-100">
                <h3 class="text-xl font-bold text-gray-900">Add New Service</h3>
                <button type="button" id="closeAddService" class="text-gray-400 hover:text-gray-600 text-2xl leading-none transition">×</button>
            </div>

            <form method="post" enctype="multipart/form-data" class="p-6 space-y-5">
                <input type="hidden" name="action" value="add_service">

                <div>
                    <label class="block text-sm font-semibold text-gray-900 mb-2" for="name">Service Name *</label>
                    <input id="name" name="name" type="text" required 
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm"
                           placeholder="e.g., Plumbing Repair">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-900 mb-2" for="category">Category</label>
                    <input id="category" name="category" type="text" 
                           class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm"
                           placeholder="e.g., General service">
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-2" for="price">Price (Ksh) *</label>
                        <input id="price" name="price" type="number" min="0" step="100" required
                               class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm"
                               placeholder="e.g., 2500">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-gray-900 mb-2" for="status">Status</label>
                        <select id="status" name="status" class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-900 mb-2" for="description">Description</label>
                    <textarea id="description" name="description" rows="4" 
                              class="w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-transparent text-sm resize-none"
                              placeholder="Describe what this service includes..."></textarea>
                </div>

                <div class="flex gap-3 pt-4 border-t border-gray-100">
                    <button type="button" id="cancelAddService" class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg text-gray-700 font-semibold hover:bg-gray-50 transition">
                        Cancel
                    </button>
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg transition">
                        Add Service
                    </button>
                </div>
            </form>
            <div class="px-6 pb-6 text-xs text-gray-500">
                <p class="mb-2 font-semibold">Optional verification documents</p>
                <p class="text-sm mb-2">If you are submitting a new service that requires verification (licenses, certificates, ID), attach files here and an admin will review them.</p>
                <input type="file" name="verification_docs[]" multiple accept="image/*,application/pdf" class="mt-2" />
            </div>
        </div>
    </div>

    <!-- Services Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($services)): ?>
            <div class="md:col-span-2 lg:col-span-3">
                <div class="bg-white rounded-xl border-2 border-dashed border-gray-300 p-12 text-center">
                    <div class="text-6xl mb-4">📋</div>
                    <h3 class="text-lg font-bold text-gray-900 mb-2">No services added yet</h3>
                    <p class="text-gray-600 mb-8 max-w-sm mx-auto">
                        Start building your portfolio by adding your first service. Customers will see it on your profile and can book you directly.
                    </p>
                    <button type="button" id="openAddServiceEmpty" class="px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-bold rounded-lg transition">
                        + Add Your First Service
                    </button>
                </div>
                
            </div>
        <?php else: ?>
            <?php foreach ($services as $service): ?>
                <?php
                    $name = provider_service_value($service, ['name', 'title', 'service_name'], 'Service');
                    $price = provider_service_value($service, ['price', 'base_price', 'hourly_rate'], '0');
                    $status = provider_service_value($service, ['status'], 'active');
                    $description = provider_service_value($service, ['description'], '');
                    $category = provider_service_value($service, ['category'], 'General service');
                ?>
                <div class="group bg-white rounded-xl border border-gray-200 hover:border-green-400 hover:shadow-xl transition-all duration-300 overflow-hidden flex flex-col">
                    <!-- Top accent bar -->
                    <div class="h-1 bg-gradient-to-r from-green-400 to-emerald-500"></div>

                    <!-- Content -->
                    <div class="p-6 flex flex-col flex-1">
                        <!-- Header -->
                        <div class="mb-4">
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <h3 class="text-lg font-bold text-gray-900 group-hover:text-green-600 transition line-clamp-2">
                                    <?= htmlspecialchars($name) ?>
                                </h3>
                                <span class="shrink-0 px-2.5 py-1 rounded-full text-xs font-semibold whitespace-nowrap <?= $status === 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600' ?>">
                                    <?= htmlspecialchars($status) ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-500">
                                🏷️ <?= htmlspecialchars($category) ?>
                            </p>
                        </div>

                        <!-- Description -->
                        <?php if (!empty($description)): ?>
                            <p class="text-sm text-gray-600 mb-5 flex-1 line-clamp-3 leading-relaxed">
                                <?= htmlspecialchars($description) ?>
                            </p>
                        <?php else: ?>
                            <p class="text-sm text-gray-400 mb-5 flex-1 italic">
                                No description yet
                            </p>
                        <?php endif; ?>

                        <!-- Divider -->
                        <div class="border-t border-gray-100 pt-5 mb-5">
                            <p class="text-xs text-gray-500 uppercase tracking-wide mb-2">Price</p>
                            <p class="text-3xl font-black text-green-600">
                                Ksh <span class="text-2xl"><?= number_format((float)$price, 0) ?></span>
                            </p>
                        </div>

                        <!-- Actions -->
                        <div class="flex gap-2">
                            <button class="flex-1 px-3 py-2.5 text-sm font-semibold text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                                ✏️ Edit
                            </button>
                            <button class="flex-1 px-3 py-2.5 text-sm font-semibold text-red-600 border border-red-200 rounded-lg hover:bg-red-50 transition">
                                🗑️ Delete
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

<?php endif; ?>

<style>
/* Modal animations */
#addServiceModal {
    transition: opacity 0.3s ease;
    opacity: 0;
}

#addServiceModal:not(.hidden) {
    opacity: 1;
}

#addServiceOverlay {
    transition: opacity 0.3s ease;
}

/* Prevent scroll when modal open */
body.modal-open {
    overflow: hidden;
}

/* Truncate text */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.line-clamp-3 {
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Smooth hover effects */
.group:hover {
    transform: translateY(-2px);
}
</style>

<script>
(function() {
    const modal = document.getElementById('addServiceModal');
    const openBtns = document.querySelectorAll('#openAddService, #openAddServiceEmpty');
    const closeBtns = document.querySelectorAll('#closeAddService, #cancelAddService');
    const overlay = document.getElementById('addServiceOverlay');

    function openModal() {
        modal.classList.remove('hidden');
        document.body.classList.add('modal-open');
        setTimeout(() => {
            modal.style.opacity = '1';
        }, 10);
    }

    function closeModal() {
        modal.style.opacity = '0';
        setTimeout(() => {
            modal.classList.add('hidden');
            document.body.classList.remove('modal-open');
        }, 300);
    }

    openBtns.forEach(btn => {
        if (btn) btn.addEventListener('click', openModal);
    });

    closeBtns.forEach(btn => {
        if (btn) btn.addEventListener('click', closeModal);
    });

    if (overlay) overlay.addEventListener('click', closeModal);
    
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
})();
</script>

<?php provider_page_end(); ?>