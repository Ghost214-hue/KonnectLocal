<?php
require_once __DIR__ . '/router/Router.php';

// Redirect to the encoded homepage route using the router helper
header('Location: ' . Router::route('home'));
exit();
?>