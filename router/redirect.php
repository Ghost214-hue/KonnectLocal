<?php
require_once __DIR__ . '/Router.php';
session_start();

$encoded = $_GET['to'] ?? '';
$target = Router::resolve($encoded);
$user_role = $_SESSION['kl_user']['role'] ?? null;

if (!$target) {
    $target = $user_role ? Router::getRoleDashboard($user_role) : Router::getRouteMap()['home'];
}

if (!isset($_SESSION['kl_user']) && !Router::isPublicPath($target)) {
    header('Location: ' . Router::makeSignInUrl($target));
    exit();
}

$basePath = parse_url($target, PHP_URL_PATH) ?: $target;
$query = parse_url($target, PHP_URL_QUERY);
if ($query) {
    parse_str($query, $queryParams);
    $_GET = array_merge($_GET, $queryParams);
    $_REQUEST = array_merge($_REQUEST, $queryParams);
}

$prefix = '/KonnectLocal/';
if (strpos($basePath, $prefix) !== 0) {
    http_response_code(404);
    exit('Route not found.');
}

$file = dirname(__DIR__) . '/' . substr($basePath, strlen($prefix));
if (!is_file($file)) {
    http_response_code(404);
    exit('Route file not found.');
}

require $file;
