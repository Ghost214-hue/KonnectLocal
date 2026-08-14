<?php

function provider_page_start(string $title, string $active_page): void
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
<body class="kl-page-bg m-0 flex min-h-screen w-full">
<div class="kl-overlay" id="klOverlay" onclick="klToggleSidebar()"></div>
<?php require __DIR__ . '/../components/navabar.php'; ?>
<?php if (isset($_SESSION['success_message'])): ?>
    <div class="flex items-center gap-3 bg-gradient-to-r from-emerald-50 to-green-50 text-emerald-800 border border-emerald-200 rounded-2xl px-5 py-4 mb-6 text-sm font-semibold shadow-sm">
        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
        <span><?= htmlspecialchars($_SESSION['success_message']) ?></span>
        <?php unset($_SESSION['success_message']); ?>
    </div>
<?php endif; ?>
<?php if (isset($_SESSION['error_message'])): ?>
    <div class="flex items-center gap-3 bg-gradient-to-r from-red-50 to-rose-50 text-red-800 border border-red-200 rounded-2xl px-5 py-4 mb-6 text-sm font-semibold shadow-sm">
        <svg class="w-5 h-5 text-red-500 shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.28 7.22a.75.75 0 00-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 101.06 1.06L10 11.06l1.72 1.72a.75.75 0 101.06-1.06L11.06 10l1.72-1.72a.75.75 0 00-1.06-1.06L10 8.94 8.28 7.22z" clip-rule="evenodd"/></svg>
        <span><?= htmlspecialchars($_SESSION['error_message']) ?></span>
        <?php unset($_SESSION['error_message']); ?>
    </div>
<?php endif; ?>
<?php
}

function provider_page_end(): void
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

function provider_empty_state(string $title, string $message): void
{
    ?>
    <div class="card-modern p-12 text-center">
        <div class="text-5xl mb-4">📋</div>
        <p class="text-lg font-bold text-gray-900"><?= htmlspecialchars($title) ?></p>
        <p class="text-sm text-gray-500 mt-2"><?= htmlspecialchars($message) ?></p>
    </div>
    <?php
}
