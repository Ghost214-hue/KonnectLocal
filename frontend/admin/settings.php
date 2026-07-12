<?php
require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('settings');
$mysqli = $ctx['mysqli'];

$settings = [];
$res = $mysqli->query("SELECT setting_key, setting_value FROM site_settings");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_settings'])) {
    $csrf_token = $_POST['kl_csrf_token'] ?? '';
    if (!hash_equals($_SESSION['kl_csrf_token'] ?? '', $csrf_token)) {
        $error = 'Invalid CSRF token.';
    } else {
        $fields = [
            'site_name', 'site_email', 'maintenance_mode', 'allow_registration',
            'require_email_verification', 'booking_cancellation_hours',
            'platform_commission', 'currency', 'timezone'
        ];

        foreach ($fields as $field) {
            $value = $_POST[$field] ?? '';
            $stmt = $mysqli->prepare("INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            if ($stmt) {
                $stmt->bind_param('ss', $field, $value);
                $stmt->execute();
                $stmt->close();
            }
        }
        $success = 'Settings saved successfully.';
        // Reload settings
        $res = $mysqli->query("SELECT setting_key, setting_value FROM site_settings");
        $settings = [];
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $settings[$row['setting_key']] = $row['setting_value'];
            }
        }
    }
}

$get = function($k, $d = '') use ($settings) {
    return $settings[$k] ?? $d;
};

admin_page_start('Platform Settings', 'settings');
?>

<div class="mb-6">
    <h1 class="text-2xl font-extrabold text-gray-900">Admin Settings</h1>
    <p class="text-sm text-gray-500 mt-1">Manage admin-level settings and preferences.</p>
</div>

<?php if (!empty($success)): ?>
    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm font-semibold">
        <?= htmlspecialchars($success) ?>
    </div>
<?php endif; ?>
<?php if (!empty($error)): ?>
    <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-semibold">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<form method="POST" action="" class="space-y-6">
    <input type="hidden" name="kl_csrf_token" value="<?= htmlspecialchars($_SESSION['kl_csrf_token'] ?? '') ?>">

    <!-- General Settings -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">General</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label>
                <input type="text" name="site_name" value="<?= htmlspecialchars($get('site_name')) ?>" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Support Email</label>
                <input type="email" name="site_email" value="<?= htmlspecialchars($get('site_email')) ?>" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Timezone</label>
                <select name="timezone" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 outline-none">
                    <?php
                    $zones = ['Africa/Nairobi','Africa/Lagos','Africa/Cairo','Africa/Accra','Africa/Johannesburg','UTC'];
                    foreach ($zones as $tz) {
                        echo '<option value="'.htmlspecialchars($tz).'"'.($get('timezone') === $tz ? ' selected' : '').'>'.htmlspecialchars($tz).'</option>';
                    }
                    ?>
                </select>
            </div>
        </div>
    </div>

    <!-- Registration Settings -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Registration & Access</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Allow New Registrations</label>
                <select name="allow_registration" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 outline-none">
                    <option value="1" <?= $get('allow_registration') === '1' ? 'selected' : '' ?>>Yes</option>
                    <option value="0" <?= $get('allow_registration') === '0' ? 'selected' : '' ?>>No</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Require Email Verification</label>
                <select name="require_email_verification" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 outline-none">
                    <option value="1" <?= $get('require_email_verification') === '1' ? 'selected' : '' ?>>Yes</option>
                    <option value="0" <?= $get('require_email_verification') === '0' ? 'selected' : '' ?>>No</option>
                </select>
            </div>
        </div>
    </div>

    <!-- Booking & Payment Settings -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Booking & Payments</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Cancellation Window (hours)</label>
                <input type="number" name="booking_cancellation_hours" value="<?= htmlspecialchars($get('booking_cancellation_hours')) ?>" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Platform Commission (%)</label>
                <input type="number" name="platform_commission" value="<?= htmlspecialchars($get('platform_commission')) ?>" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200 outline-none transition">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Currency</label>
                <select name="currency" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 outline-none">
                    <?php foreach (['KES','USD','GBP','EUR','INR','NGN','GHS','ZAR'] as $cur): ?>
                        <option value="<?= $cur ?>" <?= $get('currency') === $cur ? 'selected' : '' ?>><?= $cur ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>

    <!-- System Settings -->
    <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">System</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Maintenance Mode</label>
                <select name="maintenance_mode" class="w-full p-3 rounded-lg border border-gray-200 bg-gray-50 focus:bg-white focus:border-emerald-500 outline-none">
                    <option value="1" <?= $get('maintenance_mode') === '1' ? 'selected' : '' ?>>Enabled</option>
                    <option value="0" <?= $get('maintenance_mode') === '0' ? 'selected' : '' ?>>Disabled</option>
                </select>
            </div>
        </div>
    </div>

    <div class="flex items-center gap-3">
        <button type="submit" name="save_settings" class="bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-3 px-6 rounded-xl transition">Save Changes</button>
        <a href="<?= htmlspecialchars(Router::route('admin.dashboard')) ?>" class="text-sm text-gray-500 hover:text-gray-700">Cancel</a>
    </div>
</form>

<?php admin_page_end(); ?>


