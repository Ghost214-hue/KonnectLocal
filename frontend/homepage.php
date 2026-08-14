<?php
require_once __DIR__ . '/../router/Router.php';
require_once __DIR__ . '/../backend/api/customer/customer.php'; // public helpers + $mysqli

$home_url = Router::route('home');
$signin_url = Router::route('auth.signin');
$signup_url = Router::route('auth.signup');
$search_url = Router::route('search');

// Approved jobs (services) that admins have reviewed — only these are shown publicly.
$featured_services = customer_list_services($mysqli, 6);
// Attach provider ratings for display.
foreach ($featured_services as $i => $svc) {
    $pid = (int)($svc['provider_id'] ?? 0);
    $featured_services[$i]['rating'] = null;
    $featured_services[$i]['review_count'] = 0;
    if ($pid > 0) {
        $prov = customer_get_provider($mysqli, $pid);
        $featured_services[$i]['rating'] = $prov['rating'] ?? null;
        $featured_services[$i]['review_count'] = $prov['review_count'] ?? 0;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KonnectLocal - Trusted local services</title>
    <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
</head>
<body class="kl-page-bg relative min-h-screen overflow-x-hidden text-slate-100 antialiased">

    <!-- Ambient glow orbs -->
    <div class="pointer-events-none fixed inset-0 -z-10 overflow-hidden">
        <div class="kl-orb kl-orb--emerald -top-16 -left-10"></div>
        <div class="kl-orb kl-orb--cyan top-1/3 -right-20"></div>
        <div class="kl-orb kl-orb--violet -bottom-24 left-1/3"></div>
    </div>

    <!-- ==================== NAVBAR ==================== -->
    <nav class="sticky top-0 z-50 border-b border-white/10 bg-slate-900/40 shadow-[0_12px_35px_rgba(0,0,0,0.35)] backdrop-blur-2xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex-shrink-0">
                    <a href="<?= htmlspecialchars($home_url) ?>" class="text-2xl font-extrabold tracking-tight text-white">Konnect<span class="text-emerald-400">Local</span></a>
                </div>

                <!-- Desktop Navigation Links -->
                <div class="hidden md:flex items-center space-x-8">
                    <a href="<?= htmlspecialchars($signup_url) ?>" class="text-sm font-medium text-emerald-100 hover:text-emerald-300 transition">Become a Pro</a>
                    <a href="#how-it-works" class="text-sm font-medium text-emerald-100 hover:text-emerald-300 transition">How It Works</a>
                    <a href="#help" class="text-sm font-medium text-emerald-100 hover:text-emerald-300 transition">Help</a>
                </div>

                <!-- Auth Buttons -->
                <div class="hidden md:flex items-center space-x-4">
                    <a href="<?= htmlspecialchars($signin_url) ?>" class="text-sm font-semibold text-slate-200 hover:text-white transition">Sign In</a>
                    <a href="<?= htmlspecialchars($signup_url) ?>" class="btn-primary !px-4 !py-2 !text-sm">Sign Up</a>
                </div>

                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="btn-icon" aria-label="Toggle menu">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        <!-- Mobile menu (hidden by default) -->
        <div id="mobile-menu" class="hidden md:hidden border-t border-white/10 bg-slate-900/60 px-4 pt-2 pb-3 space-y-1 backdrop-blur-xl">
            <a href="<?= htmlspecialchars($signup_url) ?>" class="block py-2 text-sm font-medium text-emerald-100 hover:text-emerald-300">Become a Pro</a>
            <a href="#how-it-works" class="block py-2 text-sm font-medium text-emerald-100 hover:text-emerald-300">How It Works</a>
            <a href="#help" class="block py-2 text-sm font-medium text-emerald-100 hover:text-emerald-300">Help</a>
            <div class="divider-glass my-2"></div>
            <a href="<?= htmlspecialchars($signin_url) ?>" class="block py-2 text-sm font-medium text-slate-200 hover:text-emerald-300">Sign In</a>
            <a href="<?= htmlspecialchars($signup_url) ?>" class="btn-primary block text-center !py-2.5 !text-sm">Sign Up</a>
        </div>
    </nav>

    <!-- ==================== HERO SECTION ==================== -->
    <section class="kl-hero-surface max-w-7xl mx-4 sm:mx-6 lg:mx-auto mt-8 px-6 py-16 md:py-20 text-center">
        <div class="pointer-events-none absolute inset-0 -z-0 opacity-60">
            <div class="kl-orb kl-orb--emerald -top-10 right-0"></div>
            <div class="kl-orb kl-orb--cyan bottom-0 -left-10"></div>
        </div>
        <div class="relative z-10">
            <p class="inline-flex items-center gap-2 rounded-full border border-emerald-300/30 bg-emerald-400/10 px-4 py-1.5 text-xs font-bold uppercase tracking-widest text-emerald-200">
                Trusted local pros
            </p>
            <h1 class="mt-5 text-4xl md:text-5xl font-black text-white leading-tight">
                Trusted local pros at <span class="text-gradient-hero">your doorstep</span>
            </h1>
            <p class="mt-4 text-lg md:text-xl text-emerald-100">Find skilled professionals for plumbing, electrical, cleaning, and more</p>

            <!-- Search Box -->
            <div class="max-w-3xl mx-auto mt-10 rounded-3xl border border-white/15 bg-white/[0.08] p-2 shadow-glass backdrop-blur-2xl flex flex-col md:flex-row md:items-center">
                <div class="flex-1 flex items-center gap-3 px-4 py-2.5">
                    <svg class="w-5 h-5 shrink-0 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" id="service-input" placeholder="What service do you need?" class="w-full bg-transparent outline-none text-white placeholder:text-emerald-200/70">
                </div>
                <div class="divider-glass md:hidden"></div>
                <div class="flex-1 flex items-center gap-3 px-4 py-2.5 md:border-l md:border-white/10">
                    <svg class="w-5 h-5 shrink-0 text-emerald-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    <input type="text" id="location-input" placeholder="Your location" class="w-full bg-transparent outline-none text-white placeholder:text-emerald-200/70">
                </div>
                <button id="search-btn" class="btn-primary shrink-0 !py-3 md:!px-8">Find a Pro →</button>
            </div>

            <!-- Trust badges -->
            <div class="flex flex-wrap justify-center gap-x-8 gap-y-3 mt-8 text-sm text-emerald-100">
                <span class="flex items-center gap-2"><span class="text-emerald-400">✓</span> 10k+ jobs completed</span>
                <span class="flex items-center gap-2"><span class="text-emerald-400">✓</span> 500+ verified pros</span>
                <span class="flex items-center gap-2"><span class="text-emerald-400">✓</span> 98% satisfaction rate</span>
            </div>
        </div>
    </section>

    <!-- ==================== POPULAR CATEGORIES ==================== -->
    <section id="categories" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h2 class="text-3xl font-bold text-white mb-8">Popular categories</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <?php foreach ([['Plumbing','💧','1,240 pros'],['Electrical','⚡','850 pros'],['Cleaning','🧹','2,100 pros'],['Handyman','🔨','1,500 pros']] as [$cat,$icon,$count]): ?>
            <div class="category-card card-elevated cursor-pointer p-6 text-center" data-category="<?= htmlspecialchars($cat) ?>">
                <div class="text-4xl mb-3"><?= $icon ?></div>
                <h3 class="font-bold text-gray-900"><?= htmlspecialchars($cat) ?></h3>
                <p class="text-sm text-gray-500"><?= htmlspecialchars($count) ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- ==================== APPROVED JOBS / SERVICES ==================== -->
    <section id="featured-pros" class="py-16 px-4 border-t border-white/10">
        <div class="max-w-7xl mx-auto">
            <div class="flex items-end justify-between mb-8 flex-wrap gap-4">
                <div>
                    <h2 class="text-3xl font-bold text-white">Explore services</h2>
                    <p class="text-emerald-100 text-sm mt-1">Trusted, admin-approved work from local pros.</p>
                </div>
                <a href="<?= htmlspecialchars($search_url) ?>" class="btn-ghost !py-2.5 !px-5 !text-sm">View all →</a>
            </div>

            <?php if (empty($featured_services)): ?>
                <div class="card-glass p-12 text-center">
                    <div class="text-5xl mb-4">🛠️</div>
                    <p class="text-lg font-bold text-gray-900">No approved services yet</p>
                    <p class="text-sm text-gray-500 mt-2">Services appear here once approved by our team. Check back soon.</p>
                    <a href="<?= htmlspecialchars($signup_url) ?>" class="btn-primary inline-block mt-6">Become a Pro</a>
                </div>
            <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php foreach ($featured_services as $svc):
                    $service_name = $svc['service_name'] ?? $svc['name'] ?? 'Service';
                    $provider_name = $svc['provider_name'] ?? 'Provider';
                    $price = (float)($svc['price'] ?? 0);
                    $category = $svc['category'] ?? '';
                    $description = $svc['description'] ?? '';
                    $rating = $svc['rating'] ?? null;
                    $review_count = (int)($svc['review_count'] ?? 0);
                    $service_id = (int)($svc['id'] ?? 0);
                    $book_url = Router::makeSignInUrl(Router::getRouteMap()['customer.services'] . '?service_id=' . $service_id);
                ?>
                <div class="card-elevated overflow-hidden flex flex-col">
                    <div class="h-32 bg-gradient-to-br from-emerald-400 via-emerald-600 to-teal-600"></div>
                    <div class="p-5 flex-1 flex flex-col">
                        <?php if ($category !== ''): ?>
                            <span class="text-xs font-semibold uppercase tracking-wider text-emerald-300 mb-1"><?= htmlspecialchars($category) ?></span>
                        <?php endif; ?>
                        <h3 class="font-bold text-xl text-black"><?= htmlspecialchars($service_name) ?></h3>
                        <p class="text-gray-900 text-sm mb-2">By <span class="font-medium text-gray-900"><?= htmlspecialchars($provider_name) ?></span></p>
                        <?php if ($rating !== null): ?>
                            <div class="flex items-center gap-1 mb-3">
                                <span class="text-amber-400"><?= str_repeat('★', max(1, (int)round((float)$rating))) ?></span>
                                <span class="text-sm font-medium text-gray-900"><?= number_format((float)$rating, 1) ?></span>
                                <span class="text-gray-900 text-sm">(<?= $review_count ?> review<?= $review_count === 1 ? '' : 's' ?>)</span>
                            </div>
                        <?php endif; ?>
                        <?php if ($description !== ''): ?>
                            <p class="text-gray-900 text-sm mb-4"><?= htmlspecialchars($description) ?></p>
                        <?php endif; ?>
                        <div class="flex justify-between items-center mt-auto pt-4 border-t border-white/10">
                            <span class="text-2xl font-bold text-emerald-300">Ksh <?= number_format($price) ?><span class="text-sm font-normal text-gray-900">.00</span></span>
                            <a href="<?= htmlspecialchars($book_url) ?>" class="btn-primary !px-4 !py-2 !text-sm">Book now →</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- ==================== HOW IT WORKS ==================== -->
    <section id="how-it-works" class="py-16 px-4 border-t border-white/10">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl font-bold text-center text-white mb-12">How KonnectLocal works</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                <div class="card-elevated p-8">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-emerald-400 to-emerald-700 text-2xl font-bold text-black shadow-bevel">1</div>
                    <h3 class="text-xl font-semibold text-black mb-2">Search & filter</h3>
                    <p class="text-gray-900">Tell us what you need and where</p>
                </div>
                <div class="card-elevated p-8">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-teal-400 to-teal-700 text-2xl font-bold text-black shadow-bevel">2</div>
                    <h3 class="text-xl font-semibold text-black mb-2">Book & schedule</h3>
                    <p class="text-gray-900">Choose a pro and pick a time</p>
                </div>
                <div class="card-elevated p-8">
                    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-2xl bg-gradient-to-br from-cyan-400 to-cyan-700 text-2xl font-bold text-black shadow-bevel">3</div>
                    <h3 class="text-xl font-semibold text-black mb-2">Get it done</h3>
                    <p class="text-gray-900">Pay securely after the job is complete</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer id="help" class="border-t border-white/10 bg-slate-950/50 py-12 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h3 class="text-white text-lg font-bold mb-4">Konnect<span class="text-emerald-400">Local</span></h3>
                <p class="text-sm text-emerald-100">Connecting you with trusted local professionals.</p>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4">For customers</h4>
                <ul class="space-y-2 text-sm text-emerald-100">
                    <li><a href="#how-it-works" class="hover:text-emerald-300 transition">How it works</a></li>
                    <li><a href="#featured-pros" class="hover:text-emerald-300 transition">Browse pros</a></li>
                    <li><a href="#help" class="hover:text-emerald-300 transition">Help center</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4">For pros</h4>
                <ul class="space-y-2 text-sm text-emerald-100">
                    <li><a href="<?= htmlspecialchars($signup_url) ?>" class="hover:text-emerald-300 transition">Become a pro</a></li>
                    <li><a href="#how-it-works" class="hover:text-emerald-300 transition">Pricing</a></li>
                    <li><a href="#featured-pros" class="hover:text-emerald-300 transition">Success stories</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4">Legal</h4>
                <ul class="space-y-2 text-sm text-emerald-100">
                    <li><a href="#legal-terms" class="hover:text-emerald-300 transition" onclick="openLegal(event, 'terms')">Terms of service</a></li>
                    <li><a href="#legal-terms" class="hover:text-emerald-300 transition" onclick="openLegal(event, 'privacy')">Privacy policy</a></li>
                    <li><a href="#legal-terms" class="hover:text-emerald-300 transition" onclick="openLegal(event, 'cookie')">Cookie policy</a></li>
                </ul>
            </div>
        </div>
        <div class="max-w-7xl mx-auto px-4 mt-8 pt-6 text-center text-sm text-emerald-100 border-t border-white/10">
            <p>&copy; 2025 KonnectLocal. All rights reserved.</p>
        </div>
    </footer>

    <!-- ==================== LEGAL MODAL ==================== -->
    <div id="legal-modal" class="hidden fixed inset-0 z-[60] flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closeLegal()"></div>
        <div class="relative card-glass max-w-lg w-full max-h-[80vh] flex flex-col overflow-hidden">
            <div class="flex items-center justify-between px-6 py-4 border-b border-white/10">
                <h3 id="legal-title" class="text-lg font-bold text-black">Terms of Service</h3>
                <button type="button" onclick="closeLegal()" class="text-gray-900 hover:text-black text-2xl leading-none" aria-label="Close">&times;</button>
            </div>
            <div id="legal-body" class="px-6 py-4 overflow-y-auto text-sm text-gray-900 space-y-3"></div>
            <div class="px-6 py-4 border-t border-white/10">
                <button type="button" onclick="closeLegal()" class="btn-primary w-full !py-2.5">Close</button>
            </div>
        </div>
    </div>

    <!-- ==================== JAVASCRIPT ==================== -->
    <script>
        const LEGAL_CONTENT = {
            terms: { title: 'Terms of Service', body: '<p>Welcome to KonnectLocal. By using our platform you agree to connect with vetted local professionals for services. This is a sample Terms of Service document — replace it with your own legal text before launch.</p>' },
            privacy: { title: 'Privacy Policy', body: '<p>KonnectLocal respects your privacy. We collect only the information needed to connect you with local pros and to keep your account secure. This is a sample Privacy Policy — replace it with your own legal text before launch.</p>' },
            cookie: { title: 'Cookie Policy', body: '<p>KonnectLocal uses cookies to remember your preferences and improve the experience. You can disable cookies in your browser at any time. This is a sample Cookie Policy — replace it with your own legal text before launch.</p>' }
        };

        function openLegal(e, key) {
            e.preventDefault();
            const data = LEGAL_CONTENT[key];
            document.getElementById('legal-title').textContent = data.title;
            document.getElementById('legal-body').innerHTML = data.body;
            document.getElementById('legal-modal').classList.remove('hidden');
        }

        function closeLegal() {
            document.getElementById('legal-modal').classList.add('hidden');
        }

        // Mobile menu toggle
        const menuBtn = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        if (menuBtn) {
            menuBtn.addEventListener('click', () => { mobileMenu.classList.toggle('hidden'); });
        }

        // Search functionality
        const searchBtn = document.getElementById('search-btn');
        const serviceInput = document.getElementById('service-input');
        const locationInput = document.getElementById('location-input');

        function performSearch() {
            const service = (serviceInput ? serviceInput.value : '').trim();
            const location = (locationInput ? locationInput.value : '').trim();
            if (!service) { alert('Please enter a service you need.'); return; }
            const base = window.location.origin + window.location.pathname.replace(/frontend.*$/, 'frontend/search.php');
            const params = new URLSearchParams({ service: service });
            if (location) params.set('location', location);
            window.location.href = base + '?' + params.toString();
        }

        if (searchBtn) searchBtn.addEventListener('click', performSearch);
        if (locationInput) locationInput.addEventListener('keypress', (e) => { if (e.key === 'Enter') performSearch(); });

        // Category cards: pre-fill service input
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', () => {
                if (!serviceInput) return;
                const category = card.getAttribute('data-category');
                serviceInput.value = category;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    </script>
</body>
</html>
