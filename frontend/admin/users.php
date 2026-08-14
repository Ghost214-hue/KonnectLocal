<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('users');
$mysqli = $ctx['mysqli'];
$users = admin_get_users($mysqli, 200);

// Detect whether the `is_suspended` column exists (used for the suspend/reactivate toggle)
$has_is_suspended = false;
$scol = $mysqli->query("SHOW COLUMNS FROM `users` LIKE 'is_suspended'");
if ($scol && $scol->num_rows > 0) $has_is_suspended = true;

// Calculate stats
$total_users = count($users);
$active_users = count(array_filter($users, fn($u) => !((int)($u['is_suspended'] ?? 0))));
$role_stats = array_count_values(array_column($users, 'role'));

admin_page_start('User Management', 'users');
?>

<!-- Header -->
<div class="mb-8">
    <h1 class="text-3xl font-bold text-white">User Management</h1>
    <p class="text-emerald-100 mt-1">Oversee all registered users and manage platform access.</p>
</div>

<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
    <!-- Total Users -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 hover:border-blue-300 hover:shadow-lg transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600 font-medium">Total Users</p>
                <p class="text-3xl font-bold text-gray-900 mt-2"><?= $total_users ?></p>
            </div>
            <div class="w-12 h-12 rounded-lg bg-blue-100 flex items-center justify-center text-xl">👥</div>
        </div>
    </div>

    <!-- Active Users -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 hover:border-green-300 hover:shadow-lg transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600 font-medium">Active Users</p>
                <p class="text-3xl font-bold text-green-600 mt-2"><?= $active_users ?></p>
            </div>
            <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center text-xl">✓</div>
        </div>
        <p class="text-xs text-gray-500 mt-3"><?= round(($active_users / $total_users) * 100) ?>% active</p>
    </div>

    <!-- Providers -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 hover:border-purple-300 hover:shadow-lg transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600 font-medium">Providers</p>
                <p class="text-3xl font-bold text-purple-600 mt-2"><?= $role_stats['provider'] ?? 0 ?></p>
            </div>
            <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center text-xl">🛠️</div>
        </div>
    </div>

    <!-- Customers -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 hover:border-orange-300 hover:shadow-lg transition">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-sm text-gray-600 font-medium">Customers</p>
                <p class="text-3xl font-bold text-orange-600 mt-2"><?= $role_stats['customer'] ?? 0 ?></p>
            </div>
            <div class="w-12 h-12 rounded-lg bg-orange-100 flex items-center justify-center text-xl">🛒</div>
        </div>
    </div>
</div>

<!-- Search & Filter -->
<div class="mb-6 flex flex-col sm:flex-row gap-3">
    <input type="text" id="userSearch" placeholder="Search by name or email..." 
           class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
    <select id="roleFilter" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
        <option value="">All Roles</option>
        <option value="admin">Admin</option>
        <option value="provider">Provider</option>
        <option value="customer">Customer</option>
    </select>
    <select id="statusFilter" class="px-4 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent text-sm">
        <option value="">All Status</option>
        <option value="active">Active</option>
        <option value="inactive">Inactive</option>
    </select>
</div>

<!-- Users Table -->
<div class="bg-white rounded-xl border border-gray-200 overflow-hidden shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50 border-b border-gray-200">
                    <th class="px-6 py-4 text-left font-semibold text-gray-700">User</th>
                    <th class="px-6 py-4 text-left font-semibold text-gray-700">Email</th>
                    <th class="px-6 py-4 text-left font-semibold text-gray-700">Role</th>
                    <th class="px-6 py-4 text-left font-semibold text-gray-700">Status</th>
                    <th class="px-6 py-4 text-left font-semibold text-gray-700">Joined</th>
                    <th class="px-6 py-4 text-right font-semibold text-gray-700">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($users as $u): ?>
                    <tr class="hover:bg-gray-50 transition user-row" 
                        data-role="<?= htmlspecialchars($u['role'] ?? '') ?>"
                                                data-status="<?= ((int)($u['is_suspended'] ?? 0) === 1) ? 'inactive' : 'active' ?>">
                        
                        <!-- User Info -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-black font-bold text-sm">
                                    <?= strtoupper(substr($u['full_name'] ?? 'U', 0, 1)) ?>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">
                                        <?= htmlspecialchars($u['full_name'] ?? 'Unknown') ?>
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        ID: <?= (int)$u['id'] ?>
                                    </p>
                                </div>
                            </div>
                        </td>

                        <!-- Email -->
                        <td class="px-6 py-4">
                            <p class="text-gray-600 break-all">
                                <?= htmlspecialchars($u['email'] ?? '-') ?>
                            </p>
                        </td>

                        <!-- Role Badge -->
                        <td class="px-6 py-4">
                            <?php
                                $role = htmlspecialchars($u['role'] ?? 'user');
                                $role_colors = [
                                    'admin' => 'bg-red-100 text-red-800',
                                    'provider' => 'bg-purple-100 text-purple-800',
                                    'customer' => 'bg-blue-100 text-blue-800',
                                ];
                                $colors = $role_colors[$role] ?? 'bg-gray-100 text-gray-800';
                            ?>
                            <span class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $colors ?>">
                                <?= ucfirst($role) ?>
                            </span>
                        </td>

                        <!-- Status -->
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-2">
                                                                <div class="w-2 h-2 rounded-full <?= ((int)($u['is_suspended'] ?? 0) === 1) ? 'bg-gray-400' : 'bg-green-500' ?>"></div>
                                <span class="text-sm font-medium <?= ((int)($u['is_suspended'] ?? 0) === 1) ? 'text-gray-600' : 'text-green-700' ?>">
                                    <?= ((int)($u['is_suspended'] ?? 0) === 1) ? 'Inactive' : 'Active' ?>
                                </span>
                            </div>
                        </td>

                        <!-- Joined Date -->
                        <td class="px-6 py-4">
                            <span class="text-gray-600">
                                <?php
                                    $date = $u['created_at'] ?? '';
                                    echo $date ? date('M d, Y', strtotime($date)) : '-';
                                ?>
                            </span>
                        </td>

                        <!-- Actions -->
                        <td class="px-6 py-4 text-right">
                            <div class="flex items-center justify-end gap-2">
                                                                <?php
                                    $suspended = ((int)($u['is_suspended'] ?? 0) === 1);
                                    $user_json = htmlspecialchars(json_encode([
                                        'id'        => (int)$u['id'],
                                        'name'      => $u['full_name'] ?? '',
                                        'email'     => $u['email'] ?? '',
                                        'role'      => $u['role'] ?? '',
                                        'joined'    => $u['created_at'] ? date('M d, Y', strtotime($u['created_at'])) : '-',
                                        'suspended' => $suspended ? 1 : 0,
                                    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                                    $delName = addslashes(htmlspecialchars($u['full_name'] ?? 'this user'));
                                ?>
                                <!-- View details (modal) -->
                                <button type="button" title="View details"
                                        class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition view-details-btn"
                                        data-user="<?= $user_json ?>"
                                        onclick="openUserDetails(this)">
                                    👁️
                                </button>

                                <!-- Suspend / Activate toggle -->
                                <?php if ($has_is_suspended): ?>
                                <form method="post" style="display:inline"
                                      onsubmit="return confirm('<?= $suspended ? 'Reactivate' : 'Suspend' ?> this user? This action is reversible.');">
                                    <input type="hidden" name="action" value="user_suspend">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <input type="hidden" name="suspend" value="<?= $suspended ? 0 : 1 ?>">
                                    <button type="submit"
                                            title="<?= $suspended ? 'Reactivate' : 'Suspend' ?>"
                                            class="p-2 <?= $suspended ? 'text-gray-600 hover:bg-gray-50' : 'text-green-600 hover:bg-green-50' ?> rounded-lg transition">
                                        <?= $suspended ? '○' : '✓' ?>
                                    </button>
                                </form>
                                <?php else: ?>
                                <button disabled title="Toggle not supported: missing is_suspended column" class="p-2 text-gray-400 rounded-lg opacity-60 cursor-not-allowed">N/A</button>
                                <?php endif; ?>

                                <!-- Delete (confirmed; removes user + own services) -->
                                <form method="post" style="display:inline"
                                      onsubmit="return confirm('Delete <?= $delName ?>? This removes the user and their services. This cannot be undone.');">
                                    <input type="hidden" name="action" value="user_delete">
                                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                    <button type="submit" title="Delete" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition">🗑️</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Empty State -->
    <?php if (empty($users)): ?>
        <div class="p-12 text-center">
            <div class="text-4xl mb-3">👥</div>
            <h3 class="text-lg font-bold text-gray-900 mb-2">No users found</h3>
            <p class="text-gray-600">There are no users registered on the platform yet.</p>
        </div>
    <?php endif; ?>
</div>

<!-- Results Counter -->
<div class="mt-4 text-sm text-gray-600">
    Showing <span id="resultCount"><?= count($users) ?></span> of <?= $total_users ?> users
</div>

<style>
/* Smooth transitions */
.transition {
    transition: all 0.2s ease;
}

/* Role badge styling */
.bg-red-100 { background-color: #fee2e2; }
.text-red-800 { color: #991b1b; }

.bg-purple-100 { background-color: #f3e8ff; }
.text-purple-800 { color: #6b21a8; }

.bg-blue-100 { background-color: #dbeafe; }
.text-blue-800 { color: #1e40af; }

.bg-orange-100 { background-color: #fed7aa; }
.text-orange-800 { color: #92400e; }

/* Table hover effect */
tbody tr:hover {
    background-color: #f9fafb;
}

/* Avatar gradient */
.bg-gradient-to-br {
    background: linear-gradient(135deg, var(--tw-gradient-stops));
}

/* Search animation */
input, select {
    transition: all 0.2s ease;
}

input:focus, select:focus {
    box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}
</style>

<script>
// Search and filter functionality
const searchInput = document.getElementById('userSearch');
const roleFilter = document.getElementById('roleFilter');
const statusFilter = document.getElementById('statusFilter');
const resultCount = document.getElementById('resultCount');
const userRows = document.querySelectorAll('.user-row');

function filterUsers() {
    const searchTerm = searchInput.value.toLowerCase();
    const selectedRole = roleFilter.value;
    const selectedStatus = statusFilter.value;
    let visibleCount = 0;

    userRows.forEach(row => {
        const nameEmail = row.textContent.toLowerCase();
        const role = row.getAttribute('data-role');
        const status = row.getAttribute('data-status');

        // Check search term
        const matchesSearch = nameEmail.includes(searchTerm) || searchTerm === '';
        
        // Check role filter
        const matchesRole = selectedRole === '' || role === selectedRole;
        
        // Check status filter
        const matchesStatus = selectedStatus === '' || status === selectedStatus;

        // Show/hide row
        if (matchesSearch && matchesRole && matchesStatus) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // Update result count
    resultCount.textContent = visibleCount;

    // Show empty state if no results
    if (visibleCount === 0) {
        // You could add an empty state message here
    }
}

// Event listeners
searchInput.addEventListener('keyup', filterUsers);
searchInput.addEventListener('change', filterUsers);
roleFilter.addEventListener('change', filterUsers);
statusFilter.addEventListener('change', filterUsers);
</script>

<!-- User details modal -->
<div id="userDetailModal" class="hidden fixed inset-0 z-[70] flex items-center justify-center p-4">
    <div class="absolute inset-0 bg-black/50" onclick="closeUserDetails()"></div>
    <div class="relative card-elevated max-w-lg w-full p-6" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-lg font-bold text-gray-900">User Details</h3>
            <button type="button" onclick="closeUserDetails()" class="text-gray-400 hover:text-gray-700 text-2xl leading-none" aria-label="Close">&times;</button>
        </div>
        <div id="userDetailBody" class="space-y-3 text-sm"></div>
        <div class="mt-6 text-right">
            <button type="button" onclick="closeUserDetails()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-lg transition text-sm">Close</button>
        </div>
    </div>
</div>

<script>
    // Open the "View details" modal — user data is embedded on the button via data-user JSON.
    function openUserDetails(btn) {
        const d = JSON.parse(btn.getAttribute('data-user') || '{}');
        const suspended = d.suspended === 1;
        const body = document.getElementById('userDetailBody');
        const initial = (d.name ? d.name : 'U').substring(0, 1).toUpperCase();
        body.innerHTML =
            '<div class="flex items-center gap-3">' +
            '<div class="w-10 h-10 rounded-lg bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center text-black font-bold">' + initial + '</div>' +
            '<div><div class="font-semibold text-gray-900">' + d.name + '</div>' +
            '<div class="text-xs text-gray-500">Role: ' + d.role + '</div></div></div>' +
            '<div class="grid grid-cols-2 gap-2 pt-2">' +
            '<div class="text-gray-500">Email</div><div class="text-gray-800 break-all">' + d.email + '</div>' +
            '<div class="text-gray-500">Status</div><div class="' + (suspended ? 'text-gray-600' : 'text-green-700 font-semibold') + '">' + (suspended ? 'Inactive (suspended)' : 'Active') + '</div>' +
            '<div class="text-gray-500">Joined</div><div class="text-gray-800">' + d.joined + '</div>' +
            '<div class="text-gray-500">User ID</div><div class="text-gray-800">#' + d.id + '</div>' +
            '</div>';
        document.getElementById('userDetailModal').classList.remove('hidden');
    }
    function closeUserDetails() {
        document.getElementById('userDetailModal').classList.add('hidden');
    }
    document.getElementById('userDetailModal').addEventListener('click', function (e) {
        if (e.target === this) closeUserDetails();
    });
</script>

<?php admin_page_end(); ?>