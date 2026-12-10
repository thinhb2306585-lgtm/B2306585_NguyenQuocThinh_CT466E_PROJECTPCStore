<?php
declare(strict_types=1);

// Các HTTP Security Headers bảo vệ trình duyệt (Clickjacking, MIME Sniffing, Referrer)
header_remove('X-Powered-By');
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

// Thiết lập Cookie Session an toàn (HttpOnly, SameSite=Lax, tự động bật Secure khi chạy HTTPS)
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443)
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');
session_cache_limiter('');
session_set_cookie_params([
    'httponly' => true,
    'secure'   => $isHttps,
    'samesite' => 'Lax',
]);
session_start();

// Mặc định tắt cache cho tài nguyên động nhạy cảm (API, giỏ hàng, đơn hàng, quản trị)
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Vary: Cookie, Accept-Encoding');

require_once __DIR__ . '/../app/Config/config.php';
require_once __DIR__ . '/../app/Core/Helpers.php';

// Autoloader chuẩn PSR-4 cho namespace App\*
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = __DIR__ . '/../app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\BuilderController;
use App\Controllers\CartController;
use App\Controllers\ChatbotController;
use App\Controllers\CompareController;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Controllers\PaymentController;
use App\Controllers\ProductController;
use App\Models\AuditLogModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\UserModel;
use App\Models\WarrantyModel;
use App\Services\AutoBuildService;
use App\Services\ChatbotService;
use App\Services\CompatibilityService;

// Khởi tạo Dependency Injection (Models & Services)
$productModel         = new ProductModel();
$orderModel           = new OrderModel();
$userModel            = new UserModel();
$warrantyModel        = new WarrantyModel();
$auditLogModel        = new AuditLogModel();
$compatibilityService = new CompatibilityService();
$autoBuildService     = new AutoBuildService($productModel, $compatibilityService);
$chatbotService       = new ChatbotService($productModel, $orderModel, $autoBuildService);

$page   = (string) ($_GET['page'] ?? 'home');
$action = (string) ($_GET['action'] ?? 'index');

// Điều hướng Front Controller theo kiến trúc MVC
match ($page) {
    'home'    => (new HomeController($productModel))->index(),
    'catalog' => (new ProductController($productModel, $userModel))->catalog($action),
    'product' => (new ProductController($productModel, $userModel))->detail($action),
    'compare' => (new CompareController($productModel))->handle($action),
    'builder' => (new BuilderController($productModel, $orderModel, $compatibilityService, $autoBuildService))->handle($action),
    'cart'    => (new CartController($productModel, $orderModel, $userModel))->handle($action),
    'vnpay'   => (new PaymentController($orderModel, $userModel))->vnpay($action),
    'orders'  => (new OrderController($orderModel, $warrantyModel, $userModel))->handle($action),
    'auth'    => (new AuthController($userModel, $orderModel, null, $productModel, $warrantyModel))->handle($action),
    'profile' => (new AuthController($userModel, $orderModel, null, $productModel, $warrantyModel))->profile($action),
    'admin'   => (new AdminController($productModel, $orderModel, $userModel, $warrantyModel, $auditLogModel))->handle($action),
    'chat'    => (new ChatbotController($chatbotService))->ask(),
    default   => (function (): never {
        header('Location: /?page=home');
        exit;
    })(),
};
