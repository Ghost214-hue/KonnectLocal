<?php
require_once __DIR__ . '/../../backend/api/admin/admin.php';
require_once __DIR__ . '/admin_layout.php';

$ctx = admin_bootstrap('verification');
$mysqli = $ctx['mysqli'];
$admin_id = (int)$_SESSION['kl_user']['id'];

$provider_id = (int)($_GET['provider_id'] ?? 0);
if (!$provider_id) {
    header('Location: ' . Router::route('admin.verification'));
    exit();
}

// Fetch provider
$stmt = $mysqli->prepare("SELECT id, full_name, business_name, email, phone, id_number, kra_pin, physical_address, county, town, role, is_verified, profile_picture, created_at FROM users WHERE id = ?");
$stmt->bind_param('i', $provider_id);
$stmt->execute();
$res = $stmt->get_result();
$provider = $res->fetch_assoc() ?: [];
$stmt->close();

if (!$provider) {
    header('Location: ' . Router::route('admin.verification'));
    exit();
}

// Fetch documents
$documents = [];
$doc_stmt = $mysqli->prepare("SELECT id, doc_type, file_name, file_path, file_size, mime_type, is_verified, uploaded_at FROM verification_documents WHERE user_id = ? ORDER BY uploaded_at DESC");
$doc_stmt->bind_param('i', $provider_id);
$doc_stmt->execute();
$doc_res = $doc_stmt->get_result();
$documents = $doc_res->fetch_all(MYSQLI_ASSOC);
$doc_stmt->close();

// Fetch services
$services = [];
$svc_check = $mysqli->query("SHOW TABLES LIKE 'services'");
if ($svc_check && $svc_check->num_rows > 0) {
    $svc_stmt = $mysqli->prepare("SELECT id, name, title, service_name, price, status, created_at FROM services WHERE provider_id = ? ORDER BY id DESC");
    $svc_stmt->bind_param('i', $provider_id);
    $svc_stmt->execute();
    $svc_res = $svc_stmt->get_result();
    $services = $svc_res->fetch_all(MYSQLI_ASSOC);
    $svc_stmt->close();
}

// Fetch tracking history
$history = [];
$hist_stmt = $mysqli->prepare("SELECT vt.*, u.full_name AS admin_name FROM verification_tracking vt LEFT JOIN users u ON u.id = vt.verified_by WHERE vt.user_id = ? ORDER BY vt.updated_at DESC");
$hist_stmt->bind_param('i', $provider_id);
$hist_stmt->execute();
$hist_res = $hist_stmt->get_result();
$history = $hist_res->fetch_all(MYSQLI_ASSOC);
$hist_stmt->close();

// Current tracking
$current_tracking = $history[0] ?? [];

admin_page_start('Review Provider', 'verification');
?>

<div class="max-w-5xl">
    <!-- Back link -->
    <a href="<?= htmlspecialchars(Router::route('admin.verification')) ?>" class="inline-flex items-center gap-1 text-sm text-gray-500 hover:text-gray-700 mb-6">&larr; Back to Verification Queue</a>

    <!-- Success/Error -->
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-xl px-4 py-3 mb-6 text-sm font-semibold flex items-center gap-2">
        <svg class="w-5 h-5 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <?= htmlspecialchars($_SESSION['success_message']); unset($_SESSION['success_message']); ?>
    </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="bg-red-50 text-red-800 border border-red-200 rounded-xl px-4 py-3 mb-6 text-sm font-semibold"><?= htmlspecialchars($_SESSION['error_message']); unset($_SESSION['error_message']); ?></div>
    <?php endif; ?>

    <!-- Provider Header -->
    <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden mb-6">
        <div class="bg-gradient-to-r from-slate-800 to-slate-900 px-6 py-8">
            <div class="flex items-center gap-5">
                <?php if (!empty($provider['profile_picture'])): ?>
                    <img src="<?= htmlspecialchars($provider['profile_picture']) ?>" class="w-20 h-20 rounded-2xl object-cover border-4 border-white/20">
                <?php else: ?>
                    <div class="w-20 h-20 rounded-2xl bg-white/10 border-4 border-white/20 flex items-center justify-center text-3xl font-bold text-white"><?= strtoupper(substr($provider['full_name'] ?? 'P', 0, 1)) ?></div>
                <?php endif; ?>
                <div class="text-white">
                    <h1 class="text-2xl font-extrabold"><?= htmlspecialchars($provider['full_name'] ?? 'Unknown') ?></h1>
                    <?php if (!empty($provider['business_name'])): ?><p class="text-slate-300 text-sm"><?= htmlspecialchars($provider['business_name']) ?></p><?php endif; ?>
                    <div class="flex items-center gap-3 mt-2">
                        <span class="px-3 py-1 rounded-full text-xs font-bold <?= ($provider['is_verified'] ?? 0) ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-300' ?>">
                            <?= ($provider['is_verified'] ?? 0) ? 'Verified' : 'Unverified' ?>
                        </span>
                        <span class="text-slate-400 text-xs">Joined <?= date('d M Y', strtotime($provider['created_at'] ?? 'now')) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT: Profile Info + Documents -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Profile Info -->
            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                    <h2 class="text-base font-bold text-gray-900">Provider Profile</h2>
                </div>
                <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                    <div><span class="text-gray-500">Full Name</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['full_name'] ?? '-') ?></p></div>
                    <?php if (!empty($provider['business_name'])): ?><div><span class="text-gray-500">Business Name</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['business_name']) ?></p></div><?php endif; ?>
                    <div><span class="text-gray-500">Email</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['email'] ?? '-') ?></p></div>
                    <div><span class="text-gray-500">Phone</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['phone'] ?? '-') ?></p></div>
                    <div><span class="text-gray-500">National ID</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['id_number'] ?? '-') ?></p></div>
                    <div><span class="text-gray-500">KRA PIN</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['kra_pin'] ?? '-') ?></p></div>
                    <div><span class="text-gray-500">County</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['county'] ?? '-') ?></p></div>
                    <div><span class="text-gray-500">Town</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['town'] ?? '-') ?></p></div>
                    <div class="sm:col-span-2"><span class="text-gray-500">Physical Address</span><p class="font-semibold text-gray-900"><?= htmlspecialchars($provider['physical_address'] ?? '-') ?></p></div>
                </div>
            </div>

            <!-- Documents -->
            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
                    <h2 class="text-base font-bold text-gray-900">Uploaded Documents</h2>
                    <span class="text-xs text-gray-500"><?= count($documents) ?> file(s)</span>
                </div>
                <div class="p-6">
                    <?php if (empty($documents)): ?>
                        <div class="text-center py-8 text-gray-400 text-sm">No documents uploaded.</div>
                    <?php else: ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <?php foreach ($documents as $doc): ?>
                            <div class="border border-gray-200 rounded-xl p-4 hover:border-blue-300 transition">
                                <div class="flex items-start gap-3">
                                    <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 <?= strpos($doc['mime_type'] ?? '', 'pdf') !== false ? 'bg-red-50 text-red-500' : 'bg-blue-50 text-blue-500' ?>">
                                        <?php if (strpos($doc['mime_type'] ?? '', 'pdf') !== false): ?>
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                                        <?php else: ?>
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        <?php endif; ?>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-gray-900 truncate"><?= htmlspecialchars($doc['file_name']) ?></p>
                                        <p class="text-xs text-gray-500 mt-0.5">
                                            <?= $doc['doc_type'] ?> &middot; <?= $doc['file_size'] ? round($doc['file_size']/1024, 1).' KB' : '' ?>
                                            &middot; <?= date('d M Y', strtotime($doc['uploaded_at'] ?? 'now')) ?>
                                        </p>
                                        <div class="mt-2 flex gap-2">
                                            <a href="<?= htmlspecialchars($doc['file_path']) ?>" target="_blank" rel="noopener" class="text-xs font-semibold px-3 py-1.5 bg-blue-50 text-blue-700 rounded-lg border border-blue-200 hover:bg-blue-100 transition">Preview</a>
                                            <a href="<?= htmlspecialchars($doc['file_path']) ?>" download class="text-xs font-semibold px-3 py-1.5 bg-gray-50 text-gray-700 rounded-lg border border-gray-200 hover:bg-gray-100 transition">Download</a>
                                        </div>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded text-xs font-bold <?= $doc['is_verified'] ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                        <?= $doc['is_verified'] ? 'Verified' : 'Pending' ?>
                                    </span>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Services by this provider -->
            <?php if (!empty($services)): ?>
            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                    <h2 class="text-base font-bold text-gray-900">Services (<?= count($services) ?>)</h2>
                </div>
                <div class="p-6">
                    <div class="space-y-3">
                        <?php foreach ($services as $svc): ?>
                        <div class="flex items-center justify-between p-3 border border-gray-100 rounded-xl">
                            <div>
                                <p class="text-sm font-semibold text-gray-900"><?= htmlspecialchars($svc['name'] ?? $svc['title'] ?? $svc['service_name'] ?? 'Service') ?></p>
                                <p class="text-xs text-gray-500"><?= date('d M Y', strtotime($svc['created_at'])) ?> &middot; Ksh <?= number_format((float)($svc['price'] ?? 0), 0) ?></p>
                            </div>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-full <?= ($svc['status'] ?? '') === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' ?>">
                                <?= htmlspecialchars(ucfirst($svc['status'] ?? 'pending')) ?>
                            </span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Audit Trail -->
            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
                    <h2 class="text-base font-bold text-gray-900">Verification History</h2>
                </div>
                <div class="p-6">
                    <?php if (empty($history)): ?>
                        <div class="text-center py-8 text-gray-400 text-sm">No verification history yet.</div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($history as $entry): ?>
                            <div class="flex gap-3 pb-4 border-b border-gray-100 last:border-0 last:pb-0">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-slate-100 to-slate-200 flex items-center justify-center text-xs font-bold text-slate-600 shrink-0 mt-0.5">
                                    <?= strtoupper(substr($entry['admin_name'] ?? 'A', 0, 1)) ?>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-gray-900">
                                        <?php
                                        $status_labels = ['approved'=>'Approved','rejected'=>'Rejected','additional_docs_requested'=>'Requested additional docs','pending'=>'Pending'];
                                        echo $status_labels[$entry['status']] ?? ucfirst($entry['status']);
                                        ?>
                                        <span class="text-xs font-normal text-gray-500">by <?= htmlspecialchars($entry['admin_name'] ?? 'System') ?></span>
                                    </p>
                                    <p class="text-xs text-gray-500"><?= date('d M Y H:i', strtotime($entry['updated_at'])) ?></p>
                                    <?php if (!empty($entry['admin_notes'])): ?><p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($entry['admin_notes']) ?></p><?php endif; ?>
                                    <?php if (!empty($entry['rejection_reason'])): ?><p class="text-sm text-red-600 mt-1">Reason: <?= htmlspecialchars($entry['rejection_reason']) ?></p><?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT: Verification Actions -->
        <div class="space-y-6">
            <!-- Checklist -->
            <div class="bg-white rounded-2xl border border-gray-200 overflow-hidden sticky top-24">
                <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-violet-50 to-purple-50">
                    <h2 class="text-base font-bold text-gray-900">Verification Actions</h2>
                    <p class="text-xs text-gray-500">Complete each item before approving.</p>
                </div>

                <form method="post" action="<?= htmlspecialchars('/KonnectLocal/backend/api/admin/verify.php') ?>" class="p-6 space-y-5">
                    <input type="hidden" name="user_id" value="<?= $provider_id ?>">

                    <!-- Checklist -->
                    <div>
                        <p class="text-xs font-bold text-gray-700 uppercase tracking-wider mb-3">Verification Checklist</p>
                        <div class="space-y-2.5">
                            <?php
                            $checklist_items = [
                                'id_document' => '☐ Identity Document Verified',
                                'business_registration' => '☐ Business Registration Verified',
                                'kra_pin' => '☐ KRA PIN Verified',
                                'qualifications' => '☐ Professional Qualifications Verified',
                                'insurance' => '☐ Insurance Verified',
                                'police_clearance' => '☐ Police Clearance Verified',
                                'phone_confirmed' => '☐ Phone Number Confirmed',
                                'email_verified' => '☐ Email Verified',
                            ];
                            $checked_items = json_decode($current_tracking['checklist'] ?? '[]', true) ?: [];
                            foreach ($checklist_items as $key => $label):
                                $checked = in_array($key, $checked_items);
                            ?>
                            <label class="flex items-center gap-3 p-2.5 rounded-lg border <?= $checked ? 'border-emerald-200 bg-emerald-50' : 'border-gray-100 bg-gray-50' ?> cursor-pointer hover:border-emerald-200 transition">
                                <input type="checkbox" name="checklist[]" value="<?= $key ?>" <?= $checked ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                <span class="text-sm <?= $checked ? 'font-semibold text-emerald-800' : 'text-gray-700' ?>"><?= $label ?></span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Admin Notes -->
                    <div>
                        <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Admin Notes</label>
                        <textarea name="admin_notes" rows="3" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-emerald-500 focus:border-transparent resize-none" placeholder="Internal verification notes..."><?= htmlspecialchars($current_tracking['admin_notes'] ?? '') ?></textarea>
                    </div>

                    <!-- Action Buttons -->
                    <div class="space-y-3 pt-4 border-t border-gray-100">
                        <button type="submit" name="action" value="approve_provider" class="w-full px-4 py-3 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl transition shadow-sm text-sm" <?= empty($documents) ? 'disabled title="No documents uploaded"' : '' ?>>
                            ✅ Approve Provider
                        </button>

                        <!-- Reject reason -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Rejection Reason</label>
                            <textarea name="rejection_reason" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-red-500 focus:border-transparent resize-none" placeholder="Reason for rejection..."><?= htmlspecialchars($current_tracking['rejection_reason'] ?? '') ?></textarea>
                        </div>
                        <button type="submit" name="action" value="reject_provider" class="w-full px-4 py-3 bg-red-50 hover:bg-red-100 text-red-700 font-bold rounded-xl border border-red-200 transition text-sm">
                            ✕ Reject Provider
                        </button>

                        <!-- Request additional docs -->
                        <div class="pt-3 border-t border-gray-100">
                            <label class="block text-xs font-bold text-gray-700 uppercase tracking-wider mb-2">Request Additional Documents</label>
                            <textarea name="requested_documents" rows="2" class="w-full px-3 py-2 border border-gray-200 rounded-lg text-sm focus:ring-2 focus:ring-amber-500 focus:border-transparent resize-none" placeholder="Specify which documents/corrections are needed..."><?= htmlspecialchars($current_tracking['requested_docs'] ?? '') ?></textarea>
                            <button type="submit" name="action" value="request_docs" class="w-full mt-2 px-4 py-2.5 bg-amber-50 hover:bg-amber-100 text-amber-700 font-bold rounded-xl border border-amber-200 transition text-sm">
                                📄 Request Additional Documents
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php admin_page_end(); ?>