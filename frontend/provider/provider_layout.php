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
<body class="kl-body">
<div class="kl-overlay" id="klOverlay" onclick="klToggleSidebar()"></div>
<?php require __DIR__ . '/../components/navabar.php'; ?>
<?php if (isset($_SESSION['success_message'])): ?>
    <div class="bg-green-50 text-green-800 border border-green-200 rounded-xl px-4 py-3 mb-6 text-sm font-semibold">
        <?= htmlspecialchars($_SESSION['success_message']) ?>
        <?php unset($_SESSION['success_message']); ?>
    </div>
<?php endif; ?>
<?php
}

function provider_page_end(): void
{
    ?>
        </div>
    </div>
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
    <div class="bg-white rounded-xl shadow-sm p-8 text-center text-gray-500">
        <p class="text-sm font-bold text-gray-900"><?= htmlspecialchars($title) ?></p>
        <p class="text-sm mt-2"><?= htmlspecialchars($message) ?></p>
    </div>
    <?php
}
