<?php
require_once __DIR__ . '/../../router/Router.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

session_destroy();
header('Location: ' . Router::makeRedirectUrl('auth.signin'));
exit();
