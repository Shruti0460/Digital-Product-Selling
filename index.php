<?php
require_once 'config.php';

$page = $_GET['page'] ?? 'home';

// Handle page routing
switch ($page) {
    case 'home':
        require_once 'pages/home.php';
        break;
    case 'products':
        require_once 'pages/products.php';
        break;
    case 'product':
        require_once 'pages/product_detail.php';
        break;
    case 'cart':
        require_once 'pages/cart.php';
        break;
    case 'checkout':
        require_once 'pages/checkout.php';
        break;
    case 'login':
        require_once 'pages/login.php';
        break;
    case 'register':
        require_once 'pages/register.php';
        break;
    case 'forgot_password':
        require_once 'pages/forgot_password.php';
        break;
    case 'reset_password':
        require_once 'pages/reset_password.php';
        break;
    case 'dashboard':
        require_once 'pages/dashboard.php';
        break;
    case 'orders':
        require_once 'pages/orders.php';
        break;
    case 'profile':
        require_once 'pages/profile.php';
        break;
    case 'contact':
        require_once 'pages/contact.php';
        break;
    case 'faq':
        require_once 'pages/faq.php';
        break;
    default:
        require_once 'pages/404.php';
        break;
}
?>
