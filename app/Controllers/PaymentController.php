<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\UserModel;
use Exception;

/**
 * Cổng thanh toán VNPay Sandbox mô phỏng phục vụ kiểm thử & trình diễn đồ án
 */
class PaymentController extends BaseController
{
    private OrderModel $orderModel;
    private UserModel $userModel;

    public function __construct(OrderModel $orderModel, UserModel $userModel)
    {
        $this->orderModel = $orderModel;
        $this->userModel = $userModel;
    }

    public function vnpay(string $action): void
    {
        $this->requireLogin('Vui lòng đăng nhập để thực hiện thanh toán VNPay.');
        $uid = (int) current_user()['id'];
        $freshUser = $this->userModel->findActiveById($uid);
        if (!$freshUser) {
            $this->clearUserSession();
            set_flash('danger', 'Tài khoản của bạn đã bị khóa.');
            $this->redirect('/?page=auth');
        }
        $_SESSION['user'] = $freshUser;

        $orderCode = trim((string) ($_GET['order_code'] ?? $_POST['order_code'] ?? ''));
        if ($orderCode === '') {
            set_flash('warning', 'Thiếu mã đơn hàng cần thanh toán.');
            $this->redirect('/?page=orders');
        }

        $order = $this->orderModel->getOrderByCode($orderCode);
        if (!$order || (int) ($order['user_id'] ?? 0) !== $uid) {
            set_flash('danger', 'Không tìm thấy đơn hàng VNPay thuộc tài khoản của bạn.');
            $this->redirect('/?page=orders');
        }
        if ($order['payment_method'] !== 'vnpay') {
            set_flash('info', 'Đơn hàng ' . $order['order_code'] . ' không chọn phương thức VNPay.');
            $this->redirect('/?page=orders&order_code=' . urlencode($order['order_code']));
        }
        if ($order['order_status'] === 'cancelled') {
            set_flash('warning', 'Đơn hàng ' . $order['order_code'] . ' đã bị hủy.');
            $this->redirect('/?page=orders&order_code=' . urlencode($order['order_code']));
        }
        if ($order['payment_status'] === 'paid') {
            set_flash('info', 'Đơn hàng ' . $order['order_code'] . ' đã được thanh toán trước đó.');
            $this->redirect('/?page=orders&order_code=' . urlencode($order['order_code']));
        }

        if ($action === 'confirm') {
            $this->requirePostWithCsrf('/?page=vnpay&order_code=' . urlencode($order['order_code']));
            $cardNumber = preg_replace('/\D+/', '', (string) ($_POST['card_number'] ?? ''));
            $cardHolder = strtoupper(trim((string) ($_POST['card_holder'] ?? '')));
            $issueDate  = trim((string) ($_POST['issue_date'] ?? ''));
            $otp        = trim((string) ($_POST['otp'] ?? ''));

            if ($cardNumber !== '9704198526191432198' || $cardHolder === '' || $issueDate !== '07/15' || $otp !== '123456') {
                set_flash('danger', 'Thông tin thẻ test VNPay hoặc mã OTP chưa chính xác. Hãy bấm nút "Điền nhanh thẻ test NCB" để kiểm thử.');
                $this->redirect('/?page=vnpay&order_code=' . urlencode($order['order_code']));
            }

            try {
                $txnRef = 'VNP' . date('YmdHis') . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
                $this->orderModel->markOrderPaidViaVnpay($order['order_code'], $uid, $txnRef);
                $_SESSION['order_success_modal'] = [
                    'title'          => 'Thanh toán thành công!',
                    'subtitle'       => 'Giao dịch VNPay Sandbox đã được xác nhận. Đơn hàng tự động chuyển sang trạng thái Đã xác nhận.',
                    'order_code'     => $order['order_code'],
                    'total_amount'   => (float) $order['total_amount'],
                    'payment_method' => 'vnpay',
                    'payment_status' => 'paid',
                    'txn_ref'        => $txnRef,
                ];
                set_flash('success', 'Thanh toán VNPay thành công! Mã giao dịch: ' . $txnRef . ' — Đơn hàng đã tự động chuyển sang Đã xác nhận.');
                $this->redirect('/?page=orders&order_code=' . urlencode($order['order_code']));
            } catch (Exception $e) {
                set_flash('danger', 'Lỗi xác nhận thanh toán VNPay: ' . $e->getMessage());
                $this->redirect('/?page=vnpay&order_code=' . urlencode($order['order_code']));
            }
        }

        $this->render('vnpay_sandbox', [
            'pageTitle' => 'Cổng thanh toán VNPay Sandbox — ' . APP_NAME,
            'order'     => $order,
        ]);
    }
}
