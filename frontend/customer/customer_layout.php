<?php

function customer_page_start(string $title, string $active_page): void
{
    $GLOBALS['active_page'] = $active_page;
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - KonnectLocal</title>
    <link rel="stylesheet" href="/KonnectLocal/frontend/assets/css/output.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="m-0 flex min-h-screen w-full" style="background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 40%, #f0f9ff 70%, #fdf4ff 100%);">
<div class="kl-overlay" id="klOverlay" onclick="klToggleSidebar()"></div>
<?php require __DIR__ . '/../components/navabar.php'; ?>
<?php if (isset($_SESSION['success_message'])): ?>
    <div class="flex items-center gap-3 bg-gradient-to-r from-emerald-50 to-green-50 text-emerald-800 border border-emerald-200 rounded-2xl px-5 py-4 mb-6 text-sm font-semibold shadow-sm">
        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span><?= htmlspecialchars($_SESSION['success_message']) ?></span>
        <?php unset($_SESSION['success_message']); ?>
    </div>
<?php endif; ?>
<?php
}

function customer_page_end(): void
{
    ?>
        </div><!-- /.kl-content -->
    </div><!-- /.kl-main -->
<script>
function klToggleSidebar() {
    document.getElementById('klSidebar').classList.toggle('open');
    document.getElementById('klOverlay').classList.toggle('show');
}
</script>
</body>
</html>
<?php
}

function customer_empty_state(string $title, string $message): void
{
    ?>
    <div class="bg-white/70 backdrop-blur-sm rounded-2xl border border-gray-100 shadow-sm p-12 text-center">
        <div class="text-5xl mb-4">🔍</div>
        <p class="text-lg font-bold text-gray-900"><?= htmlspecialchars($title) ?></p>
        <p class="text-sm text-gray-500 mt-2"><?= htmlspecialchars($message) ?></p>
    </div>
    <?php
}