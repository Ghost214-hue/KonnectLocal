<?php
require_once __DIR__ . '/../backend/api/customer/customer.php'; // provides helpers + $mysqli
require_once __DIR__ . '/../router/Router.php';

$home_url   = Router::route('home');
$signin_url = Router::route('auth.signin');
$signup_url = Router::route('auth.signup');
$search_url = Router::route('search');

$term     = trim($_GET['service'] ?? '');
$location = trim($_GET['location'] ?? '');
$has_query = ($term !== '' || $location !== '');
$results  = $has_query ? customer_search_services($mysqli, $term, $location) : [];

$is_customer = ($_SESSION['kl_user']['role'] ?? '') === 'customer';

function total_results(array $r): int { return count($r); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $has_query ? htmlspecialchars($term. ' near '.$location) : 'Find a Pro' ?> - KonnectLocal</title>
    <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="kl-page-bg text-slate-100 min-h-screen">

    <!-- NAVBAR -->
    <nav class="sticky top-0 z-50 border-b border-white/10 bg-slate-900/40 shadow-[0_12px_35px_rgba(0,0,0,0.35)] backdrop-blur-2xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between">
            <a href="<?= htmlspecialchars($home_url) ?>" class="text-2xl font-extrabold tracking-tight text-white">Konnect<span class="text-emerald-400">Local</span></a>
            <div class="flex items-center gap-4">
                <a href="<?= htmlspecialchars($signin_url) ?>" class="text-sm font-semibold text-slate-200 hover:text-white transition">Sign In</a>
                <a href="<?= htmlspecialchars($signup_url) ?>" class="btn-primary !px-4 !py-2 !text-sm">Sign Up</a>
            </div>
        </div>
    </nav>
<!-- SEARCH BAR -->
    <section class="px-4 py-10">
        <div class="kl-hero-surface max-w-4xl mx-auto p-8">
            <h1 class="text-2xl md:text-3xl font-bold mb-1"><?= $has_query ? 'Results for ' . htmlspecialchars($term) : 'Find a local pro' ?></h1>
            <p class="text-green-100 mb-6"><?= $has_query ? htmlspecialchars($location !== '' ? 'near '.$location : '') : 'Search services, pros, or categories' ?></p>
            <form method="get" action="<?= htmlspecialchars($search_url) ?>" class="rounded-2xl border border-white/25 bg-white/18 shadow-[0_20px_60px_rgba(2,44,34,0.35),inset_0_1px_0_rgba(255,255,255,0.25)] backdrop-blur-2xl overflow-hidden flex flex-col md:flex-row">
                <div class="flex-1 flex items-center px-5 py-3 border-b md:border-b-0 md:border-r border-white/20">
                    <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <input type="text" name="service" value="<?= htmlspecialchars($term) ?>" placeholder="What service do you need?" class="w-full bg-transparent outline-none text-white placeholder:text-emerald-200/60">
                </div>
                <div class="flex-1 flex items-center px-5 py-3">
                    <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <input type="text" name="location" value="<?= htmlspecialchars($location) ?>" placeholder="Location (optional)" class="w-full bg-transparent outline-none text-white placeholder:text-emerald-200/60">
                </div>
                <button type="submit" class="btn-primary shrink-0 !py-3 md:!px-8">Search →</button>
            </form>
        </div>
    </section>
<!-- RESULTS -->
    <main class="max-w-7xl mx-auto px-4 py-12">
        <?php if ($has_query): ?>
            <p class="text-sm text-emerald-100 mb-6"><?= total_results($results) ?> professional<?= total_results($results) === 1 ? '' : 's' ?> found<?= $location !== '' ? ' near '.htmlspecialchars($location) : '' ?>.</p>
        <?php endif; ?>

        <?php if ($has_query && empty($results)): ?>
            <div class="card-glass p-12 text-center">
                <div class="text-5xl mb-4">🔍</div>
                <p class="text-lg font-bold text-black">No results found</p>
                <p class="text-sm text-gray-900 mt-2">Try a different service or check back later. Location filtering is applied only when provider location data is available.</p>
                <a href="<?= htmlspecialchars($home_url) ?>" class="btn-primary inline-block mt-6">Browse popular categories</a>
            </div>
        <?php elseif (!$has_query): ?>
            <div class="card-glass p-12 text-center">
                <div class="text-5xl mb-4">🗺️</div>
                <p class="text-lg font-bold text-black">Search our community</p>
                <p class="text-sm text-gray-900 mt-2">Describe the service you need (and optionally a location) to start browsing trusted local pros.</p>
                <a href="<?= htmlspecialchars($home_url) . '#categories' ?>" class="btn-secondary inline-block mt-6">Browse categories instead</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($results as $row):
                    $serviceName  = $row['service_name'] ?? 'Service';
                    $providerName = $row['provider_name'] ?? 'Provider';
                    $price        = (float)($row['price'] ?? 0);
                    $category     = $row['category'] ?? '';
                    $description  = $row['description'] ?? '';
                    $rating       = isset($row['rating']) ? (float)$row['rating'] : null;
                    $reviewCount  = (int)($row['review_count'] ?? 0);
                    $service_id   = (int)($row['id'] ?? 0);
                    $book_url = Router::makeSignInUrl(Router::getRouteMap()['customer.services'] . '?service_id=' . $service_id);
                ?>
                <div class="card-modern overflow-hidden flex flex-col">
                    <div class="h-24 bg-gradient-to-br from-emerald-900 via-emerald-600 to-orange-300"></div>
                    <div class="p-5 flex-1 flex flex-col">
                        <?php if ($category !== ''): ?>
                            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-300 mb-1"><?= htmlspecialchars($category) ?></span>
                        <?php endif; ?>
                        <h3 class="font-bold text-xl text-black"><?= htmlspecialchars($serviceName) ?></h3>
                        <p class="text-gray-900 text-sm mb-2">By <span class="font-medium text-gray-900"><?= htmlspecialchars($providerName) ?></span></p>
                        <?php if ($rating !== null): ?>
                            <div class="flex items-center gap-1 mb-3">
                                <span class="text-amber-400"><?= str_repeat('★', max(1, (int)round($rating))) ?></span>
                                <span class="text-sm font-medium text-gray-900"><?= number_format($rating, 1) ?></span>
                                <span class="text-gray-900 text-sm">(<?= $reviewCount ?> review<?= $reviewCount === 1 ? '' : 's' ?>)</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($description !== ''): ?>
                            <p class="text-gray-900 text-sm mb-4"><?= htmlspecialchars($description) ?></p>
                        <?php endif; ?>
                        <div class="flex justify-between items-center mt-auto pt-4 border-t border-white/10">
                            <span class="text-2xl font-bold text-emerald-300">
                                Ksh <?= number_format($price) ?><span class="text-sm font-normal text-gray-900">.00</span>
                            </span>
                            <a href="<?= htmlspecialchars($book_url) ?>" class="btn-primary !px-4 !py-2 !text-sm">Book now</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>
<footer class="bg-gray-900 text-gray-300 py-8">
        <div class="max-w-7xl mx-auto px-4 flex flex-col md:flex-row items-center justify-between gap-4 text-sm">
            <p>&copy; 2025 KonnectLocal. All rights reserved.</p>
            <div class="flex gap-6">
                <a href="<?= htmlspecialchars($home_url) ?>#how-it-works" class="hover:text-white">How it works</a>
                <a href="<?= htmlspecialchars($signup_url) ?>" class="hover:text-white">Become a pro</a>
            </div>
        </div>
    </footer>
</body>
</html>
