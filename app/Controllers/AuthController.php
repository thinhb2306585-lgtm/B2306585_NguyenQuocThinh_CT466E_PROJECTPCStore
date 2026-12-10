<?php

namespace App\Controllers;

use App\Core\RateLimiter;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\UserModel;
use App\Models\WarrantyModel;
use App\Services\GoogleOAuthService;
use Exception;

class AuthController extends BaseController
{
    private UserModel $userModel;
    private ?OrderModel $orderModel;
    private ?ProductModel $productModel;
    private ?WarrantyModel $warrantyModel;
    private RateLimiter $rateLimiter;

    public function __construct(
        UserModel $userModel,
        ?OrderModel $orderModel = null,
        ?RateLimiter $rateLimiter = null,
        ?ProductModel $productModel = null,
        ?WarrantyModel $warrantyModel = null
    ) {
        $this->userModel = $userModel;
        $this->orderModel = $orderModel;
        $this->rateLimiter = $rateLimiter ?? new RateLimiter();
        $this->productModel = $productModel;
        $this->warrantyModel = $warrantyModel;
    }

    public function handle(string $action): void
    {
        if ($action === 'logout') {
            $this->requirePostWithCsrf('/?page=home');
            unset(
                $_SESSION['user'],
                $_SESSION['cart'],
                $_SESSION['coupon_code'],
                $_SESSION['pc_build'],
                $_SESSION['pc_build_meta'],
                $_SESSION['compare_ids'],
                $_SESSION['recent_order_codes'],
                $_SESSION['last_share_code'],
                $_SESSION['recently_viewed'],
                $_SESSION['intended_url'],
                $_SESSION['google_oauth_state']
            );
            session_regenerate_id(true);
            set_flash('info', 'Đã đăng xuất khỏi hệ thống.');
            $this->redirect('/?page=home');
        }

        if ($action === 'google_login') {
            $google = new GoogleOAuthService();
            if (!$google->isConfigured()) {
                set_flash('warning', 'Tính năng Đăng nhập bằng Google chưa được cấu hình (cần điền GOOGLE_CLIENT_ID và GOOGLE_CLIENT_SECRET trong tệp .env).');
                $this->redirect('/?page=auth');
            }
            // Google OAuth chỉ chấp nhận https://localhost (không chấp nhận subdomain *.localhost)
            // Nếu đang truy cập từ pcstore.localhost, tự chuyển sang https://localhost trước khi tạo OAuth state để đồng bộ cookie phiên
            $redirectHost = strtolower((string) (parse_url($google->getRedirectUri(), PHP_URL_HOST) ?? ''));
            $currentHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            if ($redirectHost === 'localhost' && $currentHost !== '' && $currentHost !== 'localhost') {
                $this->redirect('https://localhost/?page=auth&action=google_login');
            }
            $state = bin2hex(random_bytes(32));
            $_SESSION['google_oauth_state'] = $state;
            $this->redirect($google->getAuthorizationUrl($state));
        }

        if ($action === 'google_callback') {
            $google = new GoogleOAuthService();
            if (!$google->isConfigured()) {
                set_flash('warning', 'Tính năng Đăng nhập bằng Google chưa được cấu hình.');
                $this->redirect('/?page=auth');
            }

            if (!empty($_GET['error'])) {
                unset($_SESSION['google_oauth_state']);
                set_flash('info', 'Bạn đã hủy đăng nhập bằng tài khoản Google.');
                $this->redirect('/?page=auth');
            }

            $returnedState = (string) ($_GET['state'] ?? '');
            $expectedState = (string) ($_SESSION['google_oauth_state'] ?? '');
            unset($_SESSION['google_oauth_state']);

            if ($returnedState === '' || $expectedState === '' || !hash_equals($expectedState, $returnedState)) {
                set_flash('danger', 'Phiên xác thực Google (OAuth state) không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
                $this->redirect('/?page=auth');
            }

            $code = trim((string) ($_GET['code'] ?? ''));
            if ($code === '') {
                set_flash('danger', 'Không nhận được mã xác thực từ Google.');
                $this->redirect('/?page=auth');
            }

            try {
                $profile = $google->fetchUserFromCode($code);
                $user = $this->userModel->findOrCreateGoogleUser($profile['email'], $profile['full_name']);
                $intended = (string) ($_SESSION['intended_url'] ?? '');
                unset($_SESSION['intended_url']);
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                set_flash('success', 'Đăng nhập bằng Google thành công! Xin chào ' . $user['full_name'] . '.');
                if ($intended !== '' && str_starts_with($intended, '/?') && !str_contains($intended, 'page=auth') && !preg_match('/[\r\n]/', $intended)) {
                    $this->redirect($intended);
                }
                $this->redirect(is_admin() ? '/?page=admin' : '/?page=home');
            } catch (Exception $e) {
                log_error('Google OAuth callback error', ['message' => $e->getMessage()]);
                set_flash('danger', $e->getMessage());
                $this->redirect('/?page=auth');
            }
        }

        if ($action === 'login') {
            $this->requirePostWithCsrf('/?page=auth');

            $emailInput = strtolower(trim((string) ($_POST['email'] ?? '')));
            $ip = RateLimiter::clientIp();
            $emailKey = 'login_email:' . $ip . ':' . $emailInput;
            $ipKey = 'login_ip:' . $ip;

            $waitEmail = $this->rateLimiter->retryAfter($emailKey, 5, 300);
            $waitIp = $this->rateLimiter->retryAfter($ipKey, 15, 300);
            $wait = max($waitEmail, $waitIp);
            if ($wait > 0) {
                set_flash('danger', 'Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau ' . RateLimiter::formatWaitTime($wait) . '.');
                $this->redirect('/?page=auth&tab=login');
            }

            $user = $this->userModel->authenticate($emailInput, (string) ($_POST['password'] ?? ''));
            if ($user) {
                $this->rateLimiter->clear($emailKey);
                $intended = (string) ($_SESSION['intended_url'] ?? '');
                unset($_SESSION['intended_url']);
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                set_flash('success', 'Xin chào ' . $user['full_name'] . '!');
                if ($intended !== '' && str_starts_with($intended, '/?') && !str_contains($intended, 'page=auth') && !preg_match('/[\r\n]/', $intended)) {
                    $this->redirect($intended);
                }
                $this->redirect('/?page=' . (in_array($user['role'], ['admin', 'staff'], true) ? 'admin' : 'home'));
            }

            $attempts = $this->rateLimiter->hit($emailKey, 300);
            $this->rateLimiter->hit($ipKey, 300);
            $remaining = max(0, 5 - $attempts);
            if ($remaining === 0) {
                set_flash('danger', 'Email hoặc mật khẩu không chính xác. Tài khoản tạm khóa đăng nhập trong 5 phút để bảo vệ an toàn.');
            } else {
                set_flash('danger', 'Email hoặc mật khẩu không chính xác (hoặc tài khoản đã bị khóa). Còn ' . $remaining . ' lần thử.');
            }
            $this->redirect('/?page=auth&tab=login');
        }

        if ($action === 'register') {
            $this->requirePostWithCsrf('/?page=auth&tab=register');
            $regKey = 'register_ip:' . RateLimiter::clientIp();
            $waitReg = $this->rateLimiter->retryAfter($regKey, 5, 900);
            if ($waitReg > 0) {
                set_flash('danger', 'Bạn đã tạo quá nhiều tài khoản từ địa chỉ này. Vui lòng thử lại sau ' . RateLimiter::formatWaitTime($waitReg) . '.');
                $this->redirect('/?page=auth&tab=register');
            }

            try {
                $user = $this->userModel->register(
                    (string) ($_POST['full_name'] ?? ''),
                    (string) ($_POST['email'] ?? ''),
                    (string) ($_POST['phone'] ?? ''),
                    (string) ($_POST['password'] ?? '')
                );
                if ($user) {
                    $this->rateLimiter->hit($regKey, 900);
                    $intended = (string) ($_SESSION['intended_url'] ?? '');
                    unset($_SESSION['intended_url']);
                    session_regenerate_id(true);
                    $_SESSION['user'] = $user;
                    set_flash('success', 'Đăng ký tài khoản thành công!');
                    if ($intended !== '' && str_starts_with($intended, '/?') && !str_contains($intended, 'page=auth') && !preg_match('/[\r\n]/', $intended)) {
                        $this->redirect($intended);
                    }
                    $this->redirect('/?page=home');
                }
                set_flash('danger', 'Email này đã được sử dụng trong hệ thống.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=auth&tab=register');
        }

        $activeTab = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
        $this->render('auth', [
            'pageTitle' => ($activeTab === 'register' ? 'Đăng ký' : 'Đăng nhập') . ' — ' . APP_NAME,
            'activeTab' => $activeTab,
        ]);
    }

    public function profile(string $action): void
    {
        $this->requireLogin();
        $uid = (int) current_user()['id'];
        $freshUser = $this->userModel->findActiveById($uid);
        if (!$freshUser) {
            unset($_SESSION['user'], $_SESSION['cart'], $_SESSION['coupon_code'], $_SESSION['pc_build'], $_SESSION['pc_build_meta'], $_SESSION['compare_ids']);
            set_flash('danger', 'Tài khoản của bạn đã bị khóa hoặc không còn tồn tại.');
            $this->redirect('/?page=auth');
        }
        $_SESSION['user'] = $freshUser;
        $user = $freshUser;

        if ($action === 'add_address') {
            $this->requirePostWithCsrf('/?page=profile&tab=account');
            try {
                $this->userModel->saveAddress($uid, $_POST);
                set_flash('success', 'Đã lưu địa chỉ giao hàng mới vào Sổ địa chỉ.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=profile&tab=account');
        }

        if ($action === 'delete_address') {
            $this->requirePostWithCsrf('/?page=profile&tab=account');
            $addrId = (int) ($_POST['address_id'] ?? 0);
            if ($addrId > 0) {
                $this->userModel->deleteAddress($uid, $addrId);
                set_flash('info', 'Đã xóa địa chỉ giao hàng.');
            }
            $this->redirect('/?page=profile&tab=account');
        }

        if ($action === 'change_password') {
            $this->requirePostWithCsrf('/?page=profile&tab=account');
            try {
                $this->userModel->changePassword(
                    $uid,
                    (string) ($_POST['current_password'] ?? ''),
                    (string) ($_POST['new_password'] ?? ''),
                    (string) ($_POST['confirm_password'] ?? '')
                );
                set_flash('success', 'Đã đổi mật khẩu thành công!');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=profile&tab=account');
        }

        if ($action === 'cancel_order' && $this->orderModel) {
            $returnTo = $this->sanitizeLocalUrl((string) ($_POST['return_to'] ?? '/?page=profile'), '/?page=profile');
            if (!str_starts_with($returnTo, '/?page=orders') && !str_starts_with($returnTo, '/?page=profile')) {
                $returnTo = '/?page=profile';
            }
            $this->requirePostWithCsrf($returnTo);
            try {
                $orderId = (int) ($_POST['order_id'] ?? 0);
                $code = $this->orderModel->cancelOrderByUser($orderId, $uid);
                set_flash('success', 'Đã hủy đơn hàng ' . $code . ' và tự động hoàn lại tồn kho sản phẩm.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect($returnTo);
        }

        $this->render('profile', [
            'pageTitle'        => 'Hồ sơ & Quản lý tài khoản — ' . APP_NAME,
            'user'             => $user,
            'addresses'        => $this->userModel->getAddressesByUser($uid),
            'myOrders'         => $this->orderModel ? $this->orderModel->getOrdersByUserId($uid) : [],
            'savedBuilds'      => $this->orderModel ? $this->orderModel->getSavedBuildsByUser($uid) : [],
            'wishlistProducts' => $this->productModel ? $this->productModel->getWishlistProducts($uid) : [],
            'warrantyClaims'   => $this->warrantyModel ? $this->warrantyModel->getClaimsByUser($uid) : [],
        ]);
    }
}
