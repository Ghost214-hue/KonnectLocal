<?php

class Router {
    public static function getRouteMap(): array {
        return [
            'home' => '/KonnectLocal/frontend/homepage.php',
            'search' => '/KonnectLocal/frontend/search.php',
            'auth.signin' => '/KonnectLocal/frontend/auth/signin.php',
            'auth.signup' => '/KonnectLocal/frontend/auth/signup.php',
            'auth.logout' => '/KonnectLocal/backend/api/auth/logout.php',
            'auth.dashboard' => '/KonnectLocal/frontend/auth/Dashboard.php',
            'admin.dashboard' => '/KonnectLocal/frontend/admin/dashboard.php',
            'admin.users' => '/KonnectLocal/frontend/admin/users.php',
            'admin.verification' => '/KonnectLocal/frontend/admin/verification.php',
            'admin.revenue' => '/KonnectLocal/frontend/admin/revenue.php',
            'admin.moderation' => '/KonnectLocal/frontend/admin/moderation.php',
            'admin.settings' => '/KonnectLocal/frontend/admin/settings.php',
            'provider.dashboard' => '/KonnectLocal/frontend/provider/dashboard.php',
            'provider.bookings' => '/KonnectLocal/frontend/provider/bookings.php',
            'provider.services' => '/KonnectLocal/frontend/provider/services.php',
            'provider.analytics' => '/KonnectLocal/frontend/provider/analytics.php',
            'provider.messages' => '/KonnectLocal/frontend/provider/messages.php',
            'provider.reviews' => '/KonnectLocal/frontend/provider/reviews.php',
            'provider.settings' => '/KonnectLocal/frontend/provider/settings.php',
            'customer.dashboard' => '/KonnectLocal/frontend/customer/dashboard.php',
            'customer.bookings' => '/KonnectLocal/frontend/customer/bookings.php',
            'customer.services' => '/KonnectLocal/frontend/customer/services.php',
            'customer.saved' => '/KonnectLocal/frontend/customer/saved.php',
            'customer.messages' => '/KonnectLocal/frontend/customer/messages.php',
            'customer.reviews' => '/KonnectLocal/frontend/customer/reviews.php',
            'customer.payments' => '/KonnectLocal/frontend/customer/payments.php',
            'customer.settings' => '/KonnectLocal/frontend/customer/settings.php',
        ];
    }

    public static function getPublicRoutes(): array {
        return [
            self::getRouteMap()['home'],
            self::getRouteMap()['auth.signin'],
            self::getRouteMap()['auth.signup'],
        ];
    }

    public static function encode(string $path): string {
        // Use URL-safe base64 (base64url) without padding to avoid characters
        // that may be decoded by Apache (like '/') which break rewrite rules.
        $b64 = base64_encode($path);
        $b64url = strtr(rtrim($b64, '='), '+/', '-_');
        return $b64url;
    }

    public static function decode(string $encoded): ?string {
        $encoded = trim($encoded);
        if ($encoded === '') {
            return null;
        }
        // Try base64url (no padding) first.
        $b64 = strtr($encoded, '-_', '+/');
        $mod4 = strlen($b64) % 4;
        if ($mod4 > 0) {
            $b64 .= str_repeat('=', 4 - $mod4);
        }
        $decoded = base64_decode($b64, true);
        if ($decoded !== false) {
            return $decoded;
        }

        // Fallback: support legacy rawurlencoded base64 strings.
        $decoded2 = base64_decode(rawurldecode($encoded), true);
        return $decoded2 === false ? null : $decoded2;
    }

    public static function isEncoded(string $value): bool {
        return self::decode($value) !== null;
    }

    public static function normalizePath(string $path): string {
        $path = trim($path);
        if ($path === '') {
            return '';
        }

        if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
            return '';
        }

        if (strpos($path, '/KonnectLocal/') === 0) {
            return $path;
        }

        if (strpos($path, '/frontend/') === 0) {
            return '/KonnectLocal' . $path;
        }

        if (strpos($path, 'frontend/') === 0) {
            return '/KonnectLocal/' . $path;
        }

        return $path;
    }

    public static function resolve(string $value): ?string {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $map = self::getRouteMap();
        if (isset($map[$value])) {
            return $map[$value];
        }

        $decoded = self::decode($value);
        if ($decoded !== null && self::isAllowedPath($decoded)) {
            return $decoded;
        }

        $normalized = self::normalizePath($value);
        if ($normalized !== '' && self::isAllowedPath($normalized)) {
            return $normalized;
        }

        return null;
    }

    public static function resolveForRedirect(string $target): ?string {
        $resolved = self::resolve($target);
        if ($resolved !== null) {
            return $resolved;
        }

        $normalized = self::normalizePath($target);
        return self::isAllowedPath($normalized) ? $normalized : null;
    }

    public static function isAllowedPath(string $path): bool {
        $path = self::normalizePath($path);
        if ($path === '') {
            return false;
        }

        $basePath = parse_url($path, PHP_URL_PATH) ?: $path;
        $allowed = array_values(self::getRouteMap());

        return in_array($basePath, $allowed, true);
    }

    public static function isPublicPath(string $path): bool {
        $path = self::normalizePath($path);
        $basePath = parse_url($path, PHP_URL_PATH) ?: $path;
        return in_array($basePath, self::getPublicRoutes(), true);
    }

    public static function getRoleDashboard(?string $role): string {
        switch ($role) {
            case 'admin':
                return self::getRouteMap()['admin.dashboard'];
            case 'provider':
                return self::getRouteMap()['provider.dashboard'];
            case 'customer':
                return self::getRouteMap()['customer.dashboard'];
            default:
                return self::getRouteMap()['auth.signin'];
        }
    }

    public static function makeSignInUrl(?string $target = null): string {
        $url = self::makeRedirectUrl('auth.signin');
        if (empty($target)) {
            return $url;
        }

        $separator = strpos($url, '?') === false ? '?' : '&';
        return $url . $separator . 'redirect=' . self::encode($target);
    }

    public static function makeRedirectUrl(string $target): string {
        $resolved = self::resolveForRedirect($target);
        if ($resolved === null) {
            $resolved = self::getRouteMap()['home'];
        }

        // Return a pretty URL using the base64-encoded path as a single path segment.
        // Apache's .htaccess will rewrite this to router/redirect.php?to=<encoded>.
        return '/KonnectLocal/' . self::encode($resolved);
    }

    public static function route(string $name): string {
        return self::makeRedirectUrl($name);
    }
}
