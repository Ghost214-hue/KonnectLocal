<?php
require_once __DIR__ . '/../router/Router.php';

$home_url = Router::route('home');
$signin_url = Router::route('auth.signin');
$signup_url = Router::route('auth.signup');
$customer_bookings_path = Router::getRouteMap()['customer.bookings'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>KonnectLocal - Trusted local services</title>
    <link href="/KonnectLocal/frontend/assets/css/output.css" rel="stylesheet">
    <!-- Lucide Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Oxygen',
                'Ubuntu', 'Cantarell', 'Fira Sans', 'Droid Sans', 'Helvetica Neue', sans-serif;
        }
        .transition-smooth {
            transition: all 0.2s ease;
        }
    </style>
</head>
<body class="bg-white">

    <!-- ==================== NAVBAR ==================== -->
    <nav class="bg-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <!-- Logo -->
                <div class="flex-shrink-0">
                    <a href="<?= htmlspecialchars($home_url) ?>" class="text-2xl font-bold text-green-600">KonnectLocal</a>
                </div>
                
                <!-- Desktop Navigation Links -->
                <div class="hidden md:flex space-x-8">
                    <a href="#" class="text-gray-700 hover:text-green-600 transition">Become a Pro</a>
                    <a href="#" class="text-gray-700 hover:text-green-600 transition">How It Works</a>
                    <a href="#" class="text-gray-700 hover:text-green-600 transition">Help</a>
                </div>
                
                <!-- Auth Buttons -->
                <div class="hidden md:flex items-center space-x-4">
                    <a href="<?= htmlspecialchars($signin_url) ?>" class="text-gray-700 hover:text-green-600 transition">Sign In</a>
                    <a href="<?= htmlspecialchars($signup_url) ?>" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">Sign Up</a>
                </div>
                
                <!-- Mobile menu button -->
                <div class="md:hidden">
                    <button id="mobile-menu-button" class="text-gray-500 hover:text-green-600 focus:outline-none">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Mobile menu (hidden by default) -->
        <div id="mobile-menu" class="hidden md:hidden bg-white border-t px-4 pt-2 pb-3 space-y-1">
            <a href="#" class="block py-2 text-gray-700 hover:text-green-600">Become a Pro</a>
            <a href="#" class="block py-2 text-gray-700 hover:text-green-600">How It Works</a>
            <a href="#" class="block py-2 text-gray-700 hover:text-green-600">Help</a>
            <hr class="my-2">
            <a href="<?= htmlspecialchars($signin_url) ?>" class="block py-2 text-gray-700 hover:text-green-600">Sign In</a>
            <a href="<?= htmlspecialchars($signup_url) ?>" class="block py-2 bg-green-600 text-white text-center rounded-lg hover:bg-green-700">Sign Up</a>
        </div>
    </nav>

    <!-- ==================== HERO SECTION ==================== -->
    <section class="bg-gradient-to-r from-green-600 to-green-700 text-white py-20 px-4">
        <div class="max-w-6xl mx-auto text-center">
            <h1 class="text-4xl md:text-5xl font-bold mb-4">Trusted local pros at your doorstep</h1>
            <p class="text-lg md:text-xl text-green-100 mb-10">Find skilled professionals for plumbing, electrical, cleaning, and more</p>
            
            <!-- Search Box (TaskRabbit style) -->
            <div class="max-w-3xl mx-auto bg-white rounded-full shadow-lg overflow-hidden flex flex-col md:flex-row">
                <div class="flex-1 flex items-center px-5 py-3 border-b md:border-b-0 md:border-r border-gray-200">
                    <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                    <input type="text" id="service-input" placeholder="What service do you need?" class="w-full outline-none text-gray-800">
                </div>
                <div class="flex-1 flex items-center px-5 py-3">
                    <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                    </svg>
                    <input type="text" id="location-input" placeholder="Your location" class="w-full outline-none text-gray-800">
                </div>
                <button id="search-btn" class="bg-green-600 text-white font-semibold px-8 py-3 md:py-0 hover:bg-green-700 transition">
                    Find a Pro →
                </button>
            </div>
            
            <!-- Trust badges -->
            <div class="flex flex-wrap justify-center gap-6 mt-8 text-sm">
                <span class="flex items-center gap-1">✓ 10k+ jobs completed</span>
                <span class="flex items-center gap-1">✓ 500+ verified pros</span>
                <span class="flex items-center gap-1">✓ 98% satisfaction rate</span>
            </div>
        </div>
    </section>

    <!-- ==================== POPULAR CATEGORIES ==================== -->
    <section class="max-w-7xl mx-auto px-4 py-16">
        <h2 class="text-3xl font-bold text-gray-900 mb-8">Popular categories</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <!-- Category cards (clickable) -->
            <div class="category-card bg-gray-50 border border-gray-200 rounded-xl p-6 text-center hover:shadow-md transition cursor-pointer" data-category="Plumbing">
                <div class="text-4xl mb-3">💧</div>
                <h3 class="font-bold text-gray-900">Plumbing</h3>
                <p class="text-sm text-gray-600">1,240 pros</p>
            </div>
            <div class="category-card bg-gray-50 border border-gray-200 rounded-xl p-6 text-center hover:shadow-md transition cursor-pointer" data-category="Electrical">
                <div class="text-4xl mb-3">⚡</div>
                <h3 class="font-bold text-gray-900">Electrical</h3>
                <p class="text-sm text-gray-600">850 pros</p>
            </div>
            <div class="category-card bg-gray-50 border border-gray-200 rounded-xl p-6 text-center hover:shadow-md transition cursor-pointer" data-category="Cleaning">
                <div class="text-4xl mb-3">🧹</div>
                <h3 class="font-bold text-gray-900">Cleaning</h3>
                <p class="text-sm text-gray-600">2,100 pros</p>
            </div>
            <div class="category-card bg-gray-50 border border-gray-200 rounded-xl p-6 text-center hover:shadow-md transition cursor-pointer" data-category="Handyman">
                <div class="text-4xl mb-3">🔨</div>
                <h3 class="font-bold text-gray-900">Handyman</h3>
                <p class="text-sm text-gray-600">1,500 pros</p>
            </div>
        </div>
    </section>

    <!-- ==================== FEATURED PROFESSIONALS ==================== -->
    <section class="bg-gray-50 py-16 px-4 border-t border-gray-200">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl font-bold text-gray-900 mb-8">Featured professionals</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Pro 1 -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition">
                    <div class="h-32 bg-gradient-to-r from-blue-400 to-blue-500"></div>
                    <div class="p-5">
                        <h3 class="font-bold text-xl text-gray-900">David Miller</h3>
                        <p class="text-gray-600 text-sm mb-2">Master Plumber • 12 yrs exp</p>
                        <div class="flex items-center gap-1 mb-3">
                            <span class="text-yellow-400">★★★★★</span>
                            <span class="text-sm font-medium">4.9</span>
                            <span class="text-gray-500 text-sm">(128 reviews)</span>
                        </div>
                        <p class="text-gray-700 text-sm mb-4">Leak repairs, pipe installation, water heater service.</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-green-600">$45<span class="text-sm font-normal">/hr</span></span>
                            <button class="book-btn bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition" data-pro="David Miller">Book now</button>
                        </div>
                    </div>
                </div>
                <!-- Pro 2 -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition">
                    <div class="h-32 bg-gradient-to-r from-green-400 to-green-500"></div>
                    <div class="p-5">
                        <h3 class="font-bold text-xl text-gray-900">Sarah Jenkins</h3>
                        <p class="text-gray-600 text-sm mb-2">Professional Cleaner • 5 yrs exp</p>
                        <div class="flex items-center gap-1 mb-3">
                            <span class="text-yellow-400">★★★★★</span>
                            <span class="text-sm font-medium">5.0</span>
                            <span class="text-gray-500 text-sm">(84 reviews)</span>
                        </div>
                        <p class="text-gray-700 text-sm mb-4">Deep cleaning, eco-friendly products, move-in/out.</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-green-600">$30<span class="text-sm font-normal">/hr</span></span>
                            <button class="book-btn bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition" data-pro="Sarah Jenkins">Book now</button>
                        </div>
                    </div>
                </div>
                <!-- Pro 3 -->
                <div class="bg-white rounded-xl shadow-md overflow-hidden hover:shadow-lg transition">
                    <div class="h-32 bg-gradient-to-r from-yellow-400 to-yellow-500"></div>
                    <div class="p-5">
                        <h3 class="font-bold text-xl text-gray-900">Marcus Chen</h3>
                        <p class="text-gray-600 text-sm mb-2">Licensed Electrician • 8 yrs exp</p>
                        <div class="flex items-center gap-1 mb-3">
                            <span class="text-yellow-400">★★★★☆</span>
                            <span class="text-sm font-medium">4.8</span>
                            <span class="text-gray-500 text-sm">(156 reviews)</span>
                        </div>
                        <p class="text-gray-700 text-sm mb-4">Wiring, lighting fixtures, panel upgrades.</p>
                        <div class="flex justify-between items-center">
                            <span class="text-2xl font-bold text-green-600">$55<span class="text-sm font-normal">/hr</span></span>
                            <button class="book-btn bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition" data-pro="Marcus Chen">Book now</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== HOW IT WORKS ==================== -->
    <section class="bg-green-600 text-white py-16 px-4">
        <div class="max-w-7xl mx-auto">
            <h2 class="text-3xl font-bold text-center mb-12">How KonnectLocal works</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center">
                <div>
                    <div class="w-16 h-16 bg-white bg-opacity-30 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">1</div>
                    <h3 class="text-xl font-semibold mb-2">Search & filter</h3>
                    <p class="text-green-100">Tell us what you need and where</p>
                </div>
                <div>
                    <div class="w-16 h-16 bg-white bg-opacity-30 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">2</div>
                    <h3 class="text-xl font-semibold mb-2">Book & schedule</h3>
                    <p class="text-green-100">Choose a pro and pick a time</p>
                </div>
                <div>
                    <div class="w-16 h-16 bg-white bg-opacity-30 rounded-full flex items-center justify-center text-2xl font-bold mx-auto mb-4">3</div>
                    <h3 class="text-xl font-semibold mb-2">Get it done</h3>
                    <p class="text-green-100">Pay securely after the job is complete</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ==================== FOOTER ==================== -->
    <footer class="bg-gray-900 text-gray-300 py-12">
        <div class="max-w-7xl mx-auto px-4 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div>
                <h3 class="text-white text-lg font-bold mb-4">KonnectLocal</h3>
                <p class="text-sm">Connecting you with trusted local professionals.</p>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4">For customers</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white">How it works</a></li>
                    <li><a href="#" class="hover:text-white">Browse pros</a></li>
                    <li><a href="#" class="hover:text-white">Help center</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4">For pros</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white">Become a pro</a></li>
                    <li><a href="#" class="hover:text-white">Pricing</a></li>
                    <li><a href="#" class="hover:text-white">Success stories</a></li>
                </ul>
            </div>
            <div>
                <h4 class="text-white font-semibold mb-4">Legal</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="#" class="hover:text-white">Terms of service</a></li>
                    <li><a href="#" class="hover:text-white">Privacy policy</a></li>
                    <li><a href="#" class="hover:text-white">Cookie policy</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-gray-800 mt-8 pt-6 text-center text-sm">
            <p>&copy; 2025 KonnectLocal. All rights reserved.</p>
        </div>
    </footer>

    <!-- ==================== JAVASCRIPT ==================== -->
    <script>
        // Mobile menu toggle
        const menuBtn = document.getElementById('mobile-menu-button');
        const mobileMenu = document.getElementById('mobile-menu');
        if (menuBtn) {
            menuBtn.addEventListener('click', () => {
                mobileMenu.classList.toggle('hidden');
            });
        }

        // Search functionality
        const searchBtn = document.getElementById('search-btn');
        const serviceInput = document.getElementById('service-input');
        const locationInput = document.getElementById('location-input');
        
        function performSearch() {
            const service = serviceInput.value.trim();
            const location = locationInput.value.trim();
            if (!service || !location) {
                alert('Please enter both service and location.');
                return;
            }
            // Redirect to search results (placeholder – you'll build search.html later)
            window.location.href = `/search?service=${encodeURIComponent(service)}&location=${encodeURIComponent(location)}`;
        }
        
        searchBtn.addEventListener('click', performSearch);
        
        // Allow Enter key on location input
        locationInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') performSearch();
        });
        
        // Category cards: pre-fill service input
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', () => {
                const category = card.getAttribute('data-category');
                serviceInput.value = category;
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
        
        // "Book now" buttons – use router redirect flow
        function encodeRoute(route) {
            return encodeURIComponent(btoa(unescape(encodeURIComponent(route))));
        }

        document.querySelectorAll('.book-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const proName = btn.getAttribute('data-pro');
                const target = `<?= htmlspecialchars($customer_bookings_path, ENT_QUOTES) ?>?pro=${encodeURIComponent(proName)}`;
                const encodedTarget = encodeRoute(target);
                window.location.href = `/KonnectLocal/router/redirect.php?to=${encodedTarget}`;
            });
        });
    </script>
</body>
</html>
