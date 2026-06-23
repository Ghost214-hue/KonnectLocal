<?php

require_once __DIR__ . '/../../../router/Router.php';
require_once __DIR__ . '/../../config/database.php';

class NavbarManager {
    
    private $user_role;
    private $user_id;
    private $full_name;
    private $email;
    private $current_page;
    private $counts = [];
    private $profile_picture = '';
    
    public function __construct($session_data = null, $current_page = '') {
        if ($session_data) {
            $this->user_role = $session_data['role'] ?? 'customer';
            $this->user_id = $session_data['id'] ?? null;
            $this->full_name = $session_data['full_name'] ?? 'User';
            $this->email = $session_data['email'] ?? '';
            $this->profile_picture = $session_data['profile_picture'] ?? '';
        }
        $this->current_page = $current_page;

        // Preload notification counts
        $this->counts = $this->fetchCounts();
    }

    private function tableExists(string $table): bool {
        global $mysqli;
        $stmt = $mysqli->prepare('SELECT COUNT(*) AS found FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        if (!$stmt) return false;
        $stmt->bind_param('s', $table);
        $stmt->execute();
        $res = $stmt->get_result();
        $row = $res ? $res->fetch_assoc() : null;
        $stmt->close();
        return (int)($row['found'] ?? 0) > 0;
    }

    private function fetchCounts(): array {
        global $mysqli;
        $counts = [
            'messages' => 0,
            'bookings' => 0,
            'reviews' => 0,
            'payments' => 0,
        ];

        if (!$this->user_id) {
            return $counts;
        }

        // Messages addressed to the user
        if ($this->tableExists('messages')) {
            $col_to = 'to_user_id';
            $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM messages WHERE {$col_to} = ?");
            if ($stmt) {
                $stmt->bind_param('i', $this->user_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res ? $res->fetch_assoc() : null;
                $counts['messages'] = (int)($row['c'] ?? 0);
                $stmt->close();
            }
        }

        // Pending bookings for this user (role-aware)
        if ($this->tableExists('bookings')) {
            if ($this->user_role === 'provider') {
                $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE provider_id = ? AND (status = 'pending' OR status = 'accepted')");
                if ($stmt) {
                    $stmt->bind_param('i', $this->user_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $counts['bookings'] = (int)($row['c'] ?? 0);
                    $stmt->close();
                }
            } else {
                $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE customer_id = ? AND (status = 'pending' OR status = 'accepted')");
                if ($stmt) {
                    $stmt->bind_param('i', $this->user_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $counts['bookings'] = (int)($row['c'] ?? 0);
                    $stmt->close();
                }
            }
        }

        // Reviews: for provider, new reviews for them; for customer, reviews they've received (if any)
        if ($this->tableExists('reviews')) {
            if ($this->user_role === 'provider') {
                $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM reviews WHERE reviewee_id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $this->user_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $counts['reviews'] = (int)($row['c'] ?? 0);
                    $stmt->close();
                }
            } else {
                $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM reviews WHERE reviewer_id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $this->user_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $counts['reviews'] = (int)($row['c'] ?? 0);
                    $stmt->close();
                }
            }
        }

        // Payments: for customer, unpaid bookings; for provider, paid bookings not yet paid out (approx)
        if ($this->tableExists('bookings')) {
            if ($this->user_role === 'customer') {
                $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE customer_id = ? AND (payment_status = 'unpaid' OR payment_status IS NULL)");
                if ($stmt) {
                    $stmt->bind_param('i', $this->user_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $counts['payments'] = (int)($row['c'] ?? 0);
                    $stmt->close();
                }
            } elseif ($this->user_role === 'provider') {
                $stmt = $mysqli->prepare("SELECT COUNT(*) AS c FROM bookings WHERE provider_id = ? AND payment_status = 'paid'");
                if ($stmt) {
                    $stmt->bind_param('i', $this->user_id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $row = $res ? $res->fetch_assoc() : null;
                    $counts['payments'] = (int)($row['c'] ?? 0);
                    $stmt->close();
                }
            }
        }

        return $counts;
    }

    /**
     * Get menu items based on user role
     */
    public function getMenuItems() {
        switch ($this->user_role) {
            case 'admin':
                return $this->getAdminMenu();
            case 'provider':
                return $this->getProviderMenu();
            case 'customer':
                return $this->getCustomerMenu();
            default:
                return $this->getCustomerMenu();
        }
    }

    /**
     * Admin Menu Items
     */
    private function getAdminMenu() {
        return [
            [
                'icon' => 'dashboard',
                'label' => 'Dashboard',
                'url' => Router::route('admin.dashboard'),
                'page' => 'dashboard'
            ],
            [
                'icon' => 'users',
                'label' => 'User Management',
                'url' => Router::route('admin.users'),
                'page' => 'users'
            ],
            [
                'icon' => 'check-circle',
                'label' => 'Verification Queue',
                'url' => Router::route('admin.verification'),
                'page' => 'verification',
                'badge' => 'New'
            ],
            [
                'icon' => 'trending-up',
                'label' => 'Revenue & Payouts',
                'url' => Router::route('admin.revenue'),
                'page' => 'revenue'
            ],
            [
                'icon' => 'shield',
                'label' => 'Moderation',
                'url' => Router::route('admin.moderation'),
                'page' => 'moderation'
            ],
            [
                'icon' => 'settings',
                'label' => 'Platform Settings',
                'url' => Router::route('admin.settings'),
                'page' => 'settings',
                'class' => 'border-t border-gray-200 pt-4 mt-4'
            ],
        ];
    }

    /**
     * Provider Menu Items
     */
    private function getProviderMenu() {
        return [
            [
                'icon' => 'home',
                'label' => 'Overview',
                'url' => Router::route('provider.dashboard'),
                'page' => 'overview'
            ],
            [
                'icon' => 'calendar',
                'label' => 'Bookings',
                'url' => Router::route('provider.bookings'),
                'page' => 'bookings',
                'badge' => $this->counts['bookings'] > 0 ? $this->counts['bookings'] : null
            ],
            [
                'icon' => 'briefcase',
                'label' => 'My Services',
                'url' => Router::route('provider.services'),
                'page' => 'services'
            ],
            [
                'icon' => 'bar-chart-2',
                'label' => 'Analytics',
                'url' => Router::route('provider.analytics'),
                'page' => 'analytics'
            ],
            [
                'icon' => 'message-circle',
                'label' => 'Messages',
                'url' => Router::route('provider.messages'),
                'page' => 'messages',
                'badge' => $this->counts['messages'] > 0 ? $this->counts['messages'] : null
            ],
            [
                'icon' => 'star',
                'label' => 'Reviews',
                'url' => Router::route('provider.reviews'),
                'page' => 'reviews',
                'badge' => $this->counts['reviews'] > 0 ? $this->counts['reviews'] : null
            ],
            [
                'icon' => 'settings',
                'label' => 'Settings',
                'url' => Router::route('provider.settings'),
                'page' => 'settings',
                'class' => 'border-t border-gray-200 pt-4 mt-4'
            ],
        ];
    }

    /**
     * Customer Menu Items
     */
    private function getCustomerMenu() {
        return [
            [
                'icon' => 'home',
                'label' => 'Overview',
                'url' => Router::route('customer.dashboard'),
                'page' => 'overview'
            ],
            [
                'icon' => 'calendar',
                'label' => 'My Bookings',
                'url' => Router::route('customer.bookings'),
                'page' => 'bookings',
                'badge' => $this->counts['bookings'] > 0 ? $this->counts['bookings'] : null
            ],
            [
                'icon' => 'heart',
                'label' => 'Saved Pros',
                'url' => Router::route('customer.saved'),
                'page' => 'saved'
            ],
            [
                'icon' => 'message-circle',
                'label' => 'Messages',
                'url' => Router::route('customer.messages'),
                'page' => 'messages',
                'badge' => $this->counts['messages'] > 0 ? $this->counts['messages'] : null
            ],
            [
                'icon' => 'star',
                'label' => 'Reviews',
                'url' => Router::route('customer.reviews'),
                'page' => 'reviews',
                'badge' => $this->counts['reviews'] > 0 ? $this->counts['reviews'] : null
            ],
            [
                'icon' => 'credit-card',
                'label' => 'Payments',
                'url' => Router::route('customer.payments'),
                'page' => 'payments',
                'badge' => $this->counts['payments'] > 0 ? $this->counts['payments'] : null
            ],
            [
                'icon' => 'settings',
                'label' => 'Settings',
                'url' => Router::route('customer.settings'),
                'page' => 'settings',
                'class' => 'border-t border-gray-200 pt-4 mt-4'
            ],
        ];
    }

    /**
     * Check if menu item is active
     */
    public function isActive($page) {
        return strtolower($this->current_page) === strtolower($page);
    }

    /**
     * Get user info for navbar header
     */
    public function getUserInfo() {
        return [
            'full_name' => $this->full_name,
            'email' => $this->email,
            'role' => $this->user_role,
            'role_label' => ucfirst($this->user_role),
            'profile_picture' => $this->profile_picture
        ];
    }

    /**
     * Get role label with icon
     */
    public function getRoleLabel() {
        $labels = [
            'admin' => ['label' => 'Administrator', 'icon' => '🛡️'],
            'provider' => ['label' => 'Service Provider', 'icon' => '🔧'],
            'customer' => ['label' => 'Customer', 'icon' => '🏠']
        ];
        return $labels[$this->user_role] ?? ['label' => 'User', 'icon' => '👤'];
    }

    /**
     * Get SVG icon by name
     */
    public static function getIcon($name) {
        $icons = [
            'dashboard' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-3m0 0l7-4 7 4M5 9v10a1 1 0 001 1h12a1 1 0 001-1V9M9 21h6a2 2 0 002-2V9l-7-4-7 4v10a2 2 0 002 2z"></path></svg>',
            'users' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 8.048M12 4.354a4 4 0 110 8.048m0-8.048A4 4 0 008.646 8a4 4 0 108.708 0A4 4 0 0012 4.354zm0 11.5h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
            'check-circle' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
            'trending-up' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8L5.343 18.682a1 1 0 01-1.414-1.414L14.586 7.586"></path></svg>',
            'shield' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m7.268-4.894a10 10 0 1-14.536 14.536M9.172 9.172L21 21M6.863 6.863l12.12 12.12"></path></svg>',
            'settings' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>',
            'home' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-3m0 0l7-4 7 4M5 9v10a1 1 0 001 1h12a1 1 0 001-1V9M9 21h6a2 2 0 002-2V9l-7-4-7 4v10a2 2 0 002 2z"></path></svg>',
            'calendar' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>',
            'briefcase' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"></path></svg>',
            'bar-chart-2' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>',
            'message-circle' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>',
            'star' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>',
            'heart' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>',
            'credit-card' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h.01M11 15h.01M15 15h.01M4 20h16a1 1 0 001-1V5a1 1 0 00-1-1H4a1 1 0 00-1 1v14a1 1 0 001 1z"></path></svg>',
            'logout' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>',
        ];
        return $icons[$name] ?? '';
    }
}
