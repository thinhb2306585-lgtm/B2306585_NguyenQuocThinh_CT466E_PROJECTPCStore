<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\UserModel;
use App\Models\WarrantyModel;
use Exception;

class OrderController extends BaseController
{
    private OrderModel $orderModel;
    private ?WarrantyModel $warrantyModel;
    private ?UserModel $userModel;

    public function __construct(
        OrderModel $orderModel,
        ?WarrantyModel $warrantyModel = null,
        ?UserModel $userModel = null
    ) {
        $this->orderModel = $orderModel;
        $this->warrantyModel = $warrantyModel;
        $this->userModel = $userModel;
    }

    public function handle(string $action = 'index'): void
    {
        if ($action === 'claim_warranty' && $this->warrantyModel) {
            $returnTo = $this->sanitizeLocalUrl((string) ($_POST['return_to'] ?? '/?page=orders'), '/?page=orders');
            if (!str_starts_with($returnTo, '/?page=orders') && !str_starts_with($returnTo, '/?page=profile')) {
                $returnTo = '/?page=orders';
            }
            $this->requireLogin('Vui lòng đăng nhập để gửi yêu cầu bảo hành.');
            $this->requirePostWithCsrf($returnTo);

            $uid = (int) current_user()['id'];
            if ($this->userModel) {
                $fresh = $this->userModel->findActiveById($uid);
                if (!$fresh) {
                    $this->clearUserSession();
                    set_flash('danger', 'Tài khoản của bạn đã bị khóa.');
                    $this->redirect('/?page=auth');
                }
                $_SESSION['user'] = $fresh;
            }

            try {
                $claimCode = $this->warrantyModel->createClaim(
                    $uid,
                    (int) ($_POST['order_id'] ?? 0),
                    (int) ($_POST['order_item_id'] ?? 0),
                    (string) ($_POST['issue_description'] ?? '')
                );
                set_flash('success', 'Đã tiếp nhận yêu cầu bảo hành! Mã phiếu của bạn là: ' . $claimCode . '. Theo dõi tiến độ ngay tại trang Đơn hàng hoặc Hồ sơ.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect($returnTo);
        }

        if ($action === 'invoice') {
            $orderCode = trim((string) ($_GET['order_code'] ?? ''));
            $lookupPhone = trim((string) ($_GET['phone'] ?? ''));
            $found = $orderCode !== '' ? $this->orderModel->getOrderByCode($orderCode) : null;
            if (!$found) {
                set_flash('warning', 'Không tìm thấy đơn hàng để xuất hóa đơn.');
                $this->redirect('/?page=orders');
            }

            $user = current_user();
            $isOwner = $user && (int) ($found['user_id'] ?? 0) === (int) $user['id'];
            $isRecentGuest = in_array(strtoupper($found['order_code']), $_SESSION['recent_order_codes'] ?? [], true);
            $phoneMatches = $lookupPhone !== ''
                && preg_replace('/\D+/', '', $lookupPhone) === preg_replace('/\D+/', '', (string) $found['phone']);

            if (!(is_admin() || $isOwner || $isRecentGuest || $phoneMatches)) {
                set_flash('warning', 'Vui lòng đăng nhập chủ đơn hàng hoặc xác thực đúng SĐT để xem/in hóa đơn.');
                $this->redirect('/?page=orders&order_code=' . urlencode($found['order_code']));
            }

            $this->render('invoice', [
                'pageTitle' => 'Hóa đơn #' . $found['order_code'] . ' — ' . APP_NAME,
                'order'     => $found,
            ]);
            return;
        }

        $this->index();
    }

    public function index(): void
    {
        $orderCode = trim((string) ($_GET['order_code'] ?? ''));
        $lookupPhone = trim((string) ($_GET['phone'] ?? ''));
        $user = current_user();
        $orders = [];

        if ($orderCode !== '') {
            $found = $this->orderModel->getOrderByCode($orderCode);
            if ($found) {
                $isOwner = $user && (int) ($found['user_id'] ?? 0) === (int) $user['id'];
                $isRecentGuest = in_array(strtoupper($found['order_code']), $_SESSION['recent_order_codes'] ?? [], true);
                $phoneMatches = $lookupPhone !== ''
                    && preg_replace('/\D+/', '', $lookupPhone) === preg_replace('/\D+/', '', (string) $found['phone']);

                // Bảo vệ quyền riêng tư (chống IDOR): Chỉ hiện đủ SĐT & địa chỉ nếu là Chủ đơn / Admin / Khách vừa đặt / Khớp SĐT xác thực
                $found['privacy_masked'] = !(is_admin() || $isOwner || $isRecentGuest || $phoneMatches);
                $orders[] = $found;
            }
        } elseif ($user) {
            $orders = $this->orderModel->getOrdersByUserId((int) $user['id']);
            foreach ($orders as &$o) {
                $o['privacy_masked'] = false;
            }
        }

        $orderIds = array_map(fn($o) => (int) $o['id'], $orders);
        $claimsByItem = $this->warrantyModel ? $this->warrantyModel->getClaimsByOrderIds($orderIds) : [];
        $orderSuccessModal = $_SESSION['order_success_modal'] ?? null;
        unset($_SESSION['order_success_modal']);

        $this->render('orders', [
            'pageTitle'         => 'Tra cứu Đơn hàng & Bảo hành — ' . APP_NAME,
            'orders'            => $orders,
            'orderCode'         => $orderCode,
            'lookupPhone'       => $lookupPhone,
            'claimsByItem'      => $claimsByItem,
            'orderSuccessModal' => $orderSuccessModal,
        ]);
    }
}
