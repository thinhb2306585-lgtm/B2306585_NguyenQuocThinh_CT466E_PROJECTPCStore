<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\UserModel;
use Exception;

class CartController extends BaseController
{
    private ProductModel $productModel;
    private OrderModel $orderModel;
    private UserModel $userModel;

    public function __construct(ProductModel $productModel, OrderModel $orderModel, UserModel $userModel)
    {
        $this->productModel = $productModel;
        $this->orderModel = $orderModel;
        $this->userModel = $userModel;
    }

    public function handle(string $action): void
    {
        $this->requireLogin('Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng và thanh toán.');
        $uid = (int) current_user()['id'];
        $freshUser = $this->userModel->findActiveById($uid);
        if (!$freshUser) {
            $this->clearUserSession();
            set_flash('danger', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ quản trị viên.');
            $this->redirect('/?page=auth');
        }
        $_SESSION['user'] = $freshUser;
        $_SESSION['cart'] = $_SESSION['cart'] ?? [];

        if ($action === 'add') {
            $this->requirePostWithCsrf('/?page=cart');
            $pid = (int) ($_POST['product_id'] ?? 0);
            $qty = max(1, (int) ($_POST['quantity'] ?? 1));

            $product = $pid > 0 ? $this->productModel->getProductById($pid, true) : null;
            if (!$product) {
                set_flash('danger', 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
                $this->redirect('/?page=catalog');
            }
            $stock = (int) $product['stock_qty'];
            if ($stock <= 0) {
                set_flash('warning', 'Sản phẩm "' . $product['name'] . '" hiện đang hết hàng.');
                $this->redirect('/?page=product&id=' . $pid);
            }

            $currentInCart = (int) ($_SESSION['cart'][$pid] ?? 0);
            $newQty = min($stock, $currentInCart + $qty);
            $_SESSION['cart'][$pid] = $newQty;

            if ($currentInCart + $qty > $stock) {
                set_flash('warning', 'Đã cập nhật tối đa ' . $stock . ' sản phẩm (theo số lượng tồn kho hiện có).');
            } else {
                set_flash('success', 'Đã thêm "' . $product['name'] . '" vào giỏ hàng.');
            }
            $this->redirect('/?page=cart');
        }

        if ($action === 'update') {
            $this->requirePostWithCsrf('/?page=cart');
            $pid = (int) ($_POST['product_id'] ?? 0);
            $qty = (int) ($_POST['quantity'] ?? 1);

            if ($qty <= 0) {
                unset($_SESSION['cart'][$pid]);
            } else {
                $product = $this->productModel->getProductById($pid, true);
                if (!$product || (int) $product['stock_qty'] <= 0) {
                    unset($_SESSION['cart'][$pid]);
                    set_flash('warning', 'Sản phẩm đã hết hàng và được gỡ khỏi giỏ.');
                } else {
                    $stock = (int) $product['stock_qty'];
                    $_SESSION['cart'][$pid] = min($stock, $qty);
                    if ($qty > $stock) {
                        set_flash('warning', 'Số lượng vượt quá tồn kho. Đã tự điều chỉnh về ' . $stock . '.');
                    }
                }
            }
            $this->redirect('/?page=cart');
        }

        if ($action === 'remove') {
            $this->requirePostWithCsrf('/?page=cart');
            $pid = (int) ($_POST['product_id'] ?? 0);
            unset($_SESSION['cart'][$pid]);
            $this->redirect('/?page=cart');
        }

        if ($action === 'clear') {
            $this->requirePostWithCsrf('/?page=cart');
            $_SESSION['cart'] = [];
            unset($_SESSION['coupon_code']);
            set_flash('info', 'Đã xóa toàn bộ sản phẩm trong giỏ hàng.');
            $this->redirect('/?page=cart');
        }

        // Nạp toàn bộ sản phẩm trong giỏ bằng 1 truy vấn duy nhất (tránh N+1)
        $productsMap = $this->productModel->getProductsByIds(array_keys($_SESSION['cart']), true);
        $cartItems = [];
        $subtotal = 0.0;

        foreach ($_SESSION['cart'] as $pid => $qty) {
            $pid = (int) $pid;
            $qty = (int) $qty;
            if (!isset($productsMap[$pid]) || (int) $productsMap[$pid]['stock_qty'] <= 0) {
                unset($_SESSION['cart'][$pid]);
                continue;
            }
            $p = $productsMap[$pid];
            $safeQty = min($qty, (int) $p['stock_qty']);
            $_SESSION['cart'][$pid] = $safeQty;
            $lineTotal = (float) $p['final_price'] * $safeQty;
            $subtotal += $lineTotal;
            $cartItems[] = [
                'product'    => $p,
                'quantity'   => $safeQty,
                'line_total' => $lineTotal,
            ];
        }

        if ($action === 'coupon') {
            $this->requirePostWithCsrf('/?page=cart');
            $code = trim((string) ($_POST['coupon_code'] ?? ''));
            if ($code === '') {
                unset($_SESSION['coupon_code']);
                set_flash('info', 'Đã gỡ mã giảm giá.');
                $this->redirect('/?page=cart');
            }
            $coupon = $this->orderModel->findValidCoupon($code, $subtotal);
            if ($coupon) {
                $_SESSION['coupon_code'] = $coupon['code'];
                set_flash('success', 'Áp dụng mã giảm giá "' . $coupon['code'] . '" thành công!');
            } else {
                unset($_SESSION['coupon_code']);
                set_flash('danger', 'Mã giảm giá không hợp lệ, đã hết lượt hoặc đơn hàng chưa đạt giá trị tối thiểu.');
            }
            $this->redirect('/?page=cart');
        }

        $appliedCoupon = !empty($_SESSION['coupon_code'])
            ? $this->orderModel->findValidCoupon($_SESSION['coupon_code'], $subtotal)
            : null;
        if (!empty($_SESSION['coupon_code']) && !$appliedCoupon) {
            unset($_SESSION['coupon_code']);
        }
        $discount = $this->orderModel->calculateDiscount($appliedCoupon, $subtotal);
        $total    = max(0.0, $subtotal - $discount);

        if ($action === 'checkout') {
            $this->requirePostWithCsrf('/?page=cart');
            if (empty($cartItems)) {
                set_flash('warning', 'Giỏ hàng đang trống.');
                $this->redirect('/?page=cart');
            }

            try {
                $orderCode = $this->orderModel->createOrder([
                    'user_id'          => current_user()['id'] ?? null,
                    'recipient_name'   => trim((string) ($_POST['recipient_name'] ?? '')),
                    'phone'            => trim((string) ($_POST['phone'] ?? '')),
                    'email'            => trim((string) ($_POST['email'] ?? '')),
                    'shipping_address' => trim((string) ($_POST['shipping_address'] ?? '')),
                    'subtotal'         => $subtotal,
                    'discount_amount'  => $discount,
                    'coupon_code'      => $appliedCoupon['code'] ?? null,
                    'total_amount'     => $total,
                    'payment_method'   => (string) ($_POST['payment_method'] ?? 'cod'),
                    'is_full_pc_build' => !empty($_POST['is_full_pc_build']),
                    'note'             => trim((string) ($_POST['note'] ?? '')),
                ], $cartItems);

                $_SESSION['cart'] = [];
                unset($_SESSION['coupon_code']);
                // Ghi nhận đơn vừa đặt trong session để khách xem đầy đủ đơn của chính mình
                $_SESSION['recent_order_codes'] = $_SESSION['recent_order_codes'] ?? [];
                $_SESSION['recent_order_codes'][] = strtoupper($orderCode);

                $payMethod = (string) ($_POST['payment_method'] ?? 'cod');
                $_SESSION['order_success_modal'] = [
                    'title'          => 'Đặt hàng thành công!',
                    'subtitle'       => 'Cảm ơn bạn đã mua sắm tại PCStore.vn. Đơn hàng đã được ghi nhận và đang chờ cửa hàng xác nhận.',
                    'order_code'     => $orderCode,
                    'total_amount'   => $total,
                    'payment_method' => $payMethod,
                    'payment_status' => 'unpaid',
                    'txn_ref'        => null,
                ];

                set_flash('success', 'Đặt hàng thành công! Mã đơn hàng của bạn là: ' . $orderCode);
                $this->redirect('/?page=orders&order_code=' . urlencode($orderCode));
            } catch (Exception $e) {
                set_flash('danger', 'Lỗi đặt hàng: ' . $e->getMessage());
                $this->redirect('/?page=cart');
            }
        }

        // Nạp sổ địa chỉ mặc định của người dùng từ bảng user_addresses nếu đã đăng nhập
        $user = current_user();
        $savedAddresses = [];
        $defaultAddressText = '';
        $defaultRecipient = $user['full_name'] ?? '';
        $defaultPhone = $user['phone'] ?? '';

        if ($user) {
            $savedAddresses = $this->userModel->getAddressesByUser((int) $user['id']);
            $defaultAddr = $savedAddresses[0] ?? null;
            if ($defaultAddr) {
                $defaultAddressText = $this->userModel->formatFullAddress($defaultAddr);
                $defaultRecipient   = $defaultAddr['recipient_name'];
                $defaultPhone       = $defaultAddr['phone'];
            }
        }

        $now = time();
        $activeCoupons = array_values(array_filter($this->orderModel->getAllCoupons(), static function ($c) use ($now): bool {
            if (empty($c['is_active']) || (int) $c['used_count'] >= (int) $c['max_uses']) {
                return false;
            }
            if (!empty($c['expires_at'])) {
                $expTs = strtotime((string) $c['expires_at']);
                if ($expTs !== false && $expTs < $now) {
                    return false;
                }
            }
            return true;
        }));

        $this->render('cart', [
            'pageTitle'          => 'Giỏ Hàng & Thanh Toán — ' . APP_NAME,
            'cartItems'          => $cartItems,
            'subtotal'           => $subtotal,
            'discount'           => $discount,
            'total'              => $total,
            'appliedCoupon'      => $appliedCoupon,
            'activeCoupons'      => $activeCoupons,
            'savedAddresses'     => $savedAddresses,
            'defaultAddressText' => $defaultAddressText,
            'defaultRecipient'   => $defaultRecipient,
            'defaultPhone'       => $defaultPhone,
        ]);
    }
}
