<?php

namespace App\Models;

use App\Config\Database;
use Exception;
use PDO;

class OrderModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findValidCoupon(string $code, float $subtotal): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM coupons
             WHERE UPPER(code) = UPPER(:code)
               AND is_active = TRUE
               AND used_count < max_uses
               AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)
             LIMIT 1'
        );
        $stmt->execute([':code' => trim($code)]);
        $coupon = $stmt->fetch();

        if (!$coupon || $subtotal < (float) $coupon['min_order_amount']) {
            return null;
        }

        return $coupon;
    }

    public function calculateDiscount(?array $coupon, float $subtotal): float
    {
        if (!$coupon) {
            return 0.0;
        }

        if ($coupon['discount_type'] === 'percent') {
            $discount = $subtotal * ((float) $coupon['discount_value'] / 100);
            if (!empty($coupon['max_discount_amount'])) {
                $discount = min($discount, (float) $coupon['max_discount_amount']);
            }
            return round($discount);
        }

        return min($subtotal, (float) $coupon['discount_value']);
    }

    /**
     * Tạo đơn hàng mới trong Transaction ACID của PostgreSQL:
     * - Kiểm tra & trừ tồn kho nguyên tử
     * - Kiểm tra & tăng used_count Coupon nguyên tử (chống Race Condition)
     * - Sinh mã Serial bảo hành theo từng đơn vị sản phẩm
     */
    public function createOrder(array $orderData, array $cartItems): string
    {
        $paymentMethod = $orderData['payment_method'] ?? 'cod';
        if (!in_array($paymentMethod, ['cod', 'bank_transfer', 'vnpay'], true)) {
            throw new Exception('Phương thức thanh toán không hợp lệ.');
        }

        if (trim((string) ($orderData['recipient_name'] ?? '')) === ''
            || trim((string) ($orderData['phone'] ?? '')) === ''
            || trim((string) ($orderData['shipping_address'] ?? '')) === '') {
            throw new Exception('Vui lòng nhập đầy đủ Họ tên, Số điện thoại và Địa chỉ nhận hàng.');
        }

        $email = trim((string) ($orderData['email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Địa chỉ Email không hợp lệ.');
        }

        $this->db->beginTransaction();

        try {
            $orderCode = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

            if (!empty($orderData['coupon_code'])) {
                $stmtCoupon = $this->db->prepare(
                    'UPDATE coupons
                     SET used_count = used_count + 1
                     WHERE UPPER(code) = UPPER(:code)
                       AND is_active = TRUE
                       AND used_count < max_uses
                       AND (expires_at IS NULL OR expires_at > CURRENT_TIMESTAMP)'
                );
                $stmtCoupon->execute([':code' => $orderData['coupon_code']]);
                if ($stmtCoupon->rowCount() === 0) {
                    throw new Exception('Mã giảm giá "' . $orderData['coupon_code'] . '" đã hết lượt sử dụng hoặc hết hạn.');
                }
            }

            $stmtOrder = $this->db->prepare(
                'INSERT INTO orders (
                    order_code, user_id, recipient_name, phone, email, shipping_address,
                    subtotal, discount_amount, coupon_code, total_amount,
                    payment_method, payment_status, order_status, is_full_pc_build, note
                ) VALUES (
                    :order_code, :user_id, :recipient_name, :phone, :email, :shipping_address,
                    :subtotal, :discount_amount, :coupon_code, :total_amount,
                    :payment_method, :payment_status, :order_status, :is_full_pc_build, :note
                ) RETURNING id'
            );

            $stmtOrder->execute([
                ':order_code'       => $orderCode,
                ':user_id'          => $orderData['user_id'] ?? null,
                ':recipient_name'   => trim($orderData['recipient_name']),
                ':phone'            => trim($orderData['phone']),
                ':email'            => trim((string) ($orderData['email'] ?? '')),
                ':shipping_address' => trim($orderData['shipping_address']),
                ':subtotal'         => $orderData['subtotal'],
                ':discount_amount'  => $orderData['discount_amount'],
                ':coupon_code'      => $orderData['coupon_code'] ?? null,
                ':total_amount'     => $orderData['total_amount'],
                ':payment_method'   => $paymentMethod,
                ':payment_status'   => 'unpaid',
                ':order_status'     => 'pending',
                ':is_full_pc_build' => !empty($orderData['is_full_pc_build']) ? 'true' : 'false',
                ':note'             => trim((string) ($orderData['note'] ?? '')),
            ]);

            $orderId = (int) $stmtOrder->fetchColumn();

            $stmtItem = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_sku, product_name, unit_price, quantity, warranty_months, serial_number)
                 VALUES (:order_id, :product_id, :sku, :name, :price, :qty, :warranty, :sn)'
            );

            $stmtStock = $this->db->prepare(
                'UPDATE products SET stock_qty = stock_qty - :qty_sub WHERE id = :id AND is_active = TRUE AND stock_qty >= :qty_min'
            );

            foreach ($cartItems as $item) {
                $p = $item['product'];
                $qty = (int) $item['quantity'];

                $stmtStock->execute([':qty_sub' => $qty, ':qty_min' => $qty, ':id' => $p['id']]);
                if ($stmtStock->rowCount() === 0) {
                    throw new Exception('Sản phẩm "' . $p['name'] . '" không đủ số lượng tồn kho hoặc đã ngừng kinh doanh.');
                }

                $baseSn = 'SN-' . strtoupper(substr(md5($orderCode . '-' . $p['id']), 0, 6));
                if ($qty === 1) {
                    $serialText = $baseSn;
                } elseif ($qty <= 5) {
                    $sns = [];
                    for ($i = 1; $i <= $qty; $i++) {
                        $sns[] = sprintf('%s-%02d', $baseSn, $i);
                    }
                    $serialText = implode(', ', $sns);
                } else {
                    $serialText = sprintf('%s-01 .. %s-%02d (%d SP)', $baseSn, $baseSn, $qty, $qty);
                }

                $stmtItem->execute([
                    ':order_id'   => $orderId,
                    ':product_id' => $p['id'],
                    ':sku'        => $p['sku'],
                    ':name'       => $p['name'],
                    ':price'      => $p['final_price'],
                    ':qty'        => $qty,
                    ':warranty'   => $p['warranty_months'],
                    ':sn'         => $serialText,
                ]);
            }

            $this->db->commit();
            return $orderCode;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Nạp hàng loạt order_items cho danh sách orders bằng 1 câu SQL duy nhất (chống N+1 query)
     */
    private function attachItemsToOrders(array $orders): array
    {
        if (empty($orders)) {
            return [];
        }

        $orderIds = array_map(fn($o) => (int) $o['id'], $orders);
        $placeholders = implode(',', array_fill(0, count($orderIds), '?'));

        $stmt = $this->db->prepare("SELECT * FROM order_items WHERE order_id IN ($placeholders) ORDER BY id ASC");
        $stmt->execute($orderIds);
        $allItems = $stmt->fetchAll();

        $groupedItems = [];
        foreach ($allItems as $it) {
            $groupedItems[(int) $it['order_id']][] = $it;
        }

        foreach ($orders as &$order) {
            $order['items'] = $groupedItems[(int) $order['id']] ?? [];
        }
        return $orders;
    }

    public function getOrdersByUserId(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE user_id = :uid ORDER BY created_at DESC');
        $stmt->execute([':uid' => $userId]);
        return $this->attachItemsToOrders($stmt->fetchAll());
    }

    public function getOrderByCode(string $orderCode): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE UPPER(order_code) = UPPER(:code) LIMIT 1');
        $stmt->execute([':code' => trim($orderCode)]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $attached = $this->attachItemsToOrders([$row]);
        return $attached[0] ?? null;
    }

    public function getAllOrders(): array
    {
        $stmt = $this->db->query('SELECT * FROM orders ORDER BY created_at DESC');
        return $this->attachItemsToOrders($stmt->fetchAll());
    }

    /**
     * Cập nhật trạng thái đơn hàng an toàn trong Transaction:
     * - Chặn thay đổi đơn đã hủy hoặc hủy đơn đã hoàn thành
     * - Tự động hoàn tồn kho sản phẩm và hoàn lượt dùng Coupon khi hủy đơn
     */
    public function updateOrderStatus(int $orderId, string $newStatus, string $newPaymentStatus): void
    {
        $validStatuses = ['pending', 'confirmed', 'assembling', 'shipping', 'completed', 'cancelled'];
        $validPayments = ['unpaid', 'paid', 'refunded'];

        if (!in_array($newStatus, $validStatuses, true) || !in_array($newPaymentStatus, $validPayments, true)) {
            throw new Exception('Trạng thái đơn hàng hoặc thanh toán không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->prepare('SELECT * FROM orders WHERE id = :id FOR UPDATE');
            $stmtLock->execute([':id' => $orderId]);
            $order = $stmtLock->fetch();

            if (!$order) {
                throw new Exception('Không tìm thấy đơn hàng #' . $orderId);
            }

            $oldStatus = $order['order_status'];
            if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                throw new Exception('Không thể khôi phục đơn hàng đã hủy (tồn kho đã được hoàn lại).');
            }
            if ($oldStatus === 'completed' && $newStatus === 'cancelled') {
                throw new Exception('Không thể hủy đơn hàng đã hoàn thành giao nhận.');
            }

            // Nếu chuyển sang trạng thái HỦY ĐƠN -> hoàn tồn kho & hoàn lượt dùng Coupon
            if ($oldStatus !== 'cancelled' && $newStatus === 'cancelled') {
                $stmtItems = $this->db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid');
                $stmtItems->execute([':oid' => $orderId]);
                $items = $stmtItems->fetchAll();

                $stmtRestore = $this->db->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid');
                foreach ($items as $it) {
                    if (!empty($it['product_id'])) {
                        $stmtRestore->execute([
                            ':qty' => (int) $it['quantity'],
                            ':pid' => (int) $it['product_id'],
                        ]);
                    }
                }

                if (!empty($order['coupon_code'])) {
                    $stmtCoupon = $this->db->prepare(
                        'UPDATE coupons SET used_count = GREATEST(0, used_count - 1) WHERE UPPER(code) = UPPER(:code)'
                    );
                    $stmtCoupon->execute([':code' => $order['coupon_code']]);
                }

                if ($order['payment_status'] === 'paid' && $newPaymentStatus === 'paid') {
                    $newPaymentStatus = 'refunded';
                }
            }

            $stmtUpd = $this->db->prepare(
                'UPDATE orders SET order_status = :status, payment_status = :pstatus WHERE id = :id'
            );
            $stmtUpd->execute([
                ':status'  => $newStatus,
                ':pstatus' => $newPaymentStatus,
                ':id'      => $orderId,
            ]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Khách hàng tự hủy đơn hàng ở trạng thái "Chờ xác nhận" (pending):
     * - Kiểm tra đúng chủ sở hữu đơn hàng và trạng thái pending
     * - Tự động hoàn tồn kho sản phẩm và hoàn lượt dùng Coupon trong cùng Transaction ACID
     */
    public function cancelOrderByUser(int $orderId, int $userId): string
    {
        $this->db->beginTransaction();
        try {
            $stmtLock = $this->db->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :uid FOR UPDATE');
            $stmtLock->execute([':id' => $orderId, ':uid' => $userId]);
            $order = $stmtLock->fetch();

            if (!$order) {
                throw new Exception('Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
            }
            if ($order['order_status'] !== 'pending') {
                throw new Exception('Chỉ có thể tự hủy đơn hàng khi đang ở trạng thái Chờ xác nhận.');
            }

            $stmtItems = $this->db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id = :oid');
            $stmtItems->execute([':oid' => $orderId]);
            $items = $stmtItems->fetchAll();

            $stmtRestore = $this->db->prepare('UPDATE products SET stock_qty = stock_qty + :qty WHERE id = :pid');
            foreach ($items as $it) {
                if (!empty($it['product_id'])) {
                    $stmtRestore->execute([
                        ':qty' => (int) $it['quantity'],
                        ':pid' => (int) $it['product_id'],
                    ]);
                }
            }

            if (!empty($order['coupon_code'])) {
                $stmtCoupon = $this->db->prepare(
                    'UPDATE coupons SET used_count = GREATEST(0, used_count - 1) WHERE UPPER(code) = UPPER(:code)'
                );
                $stmtCoupon->execute([':code' => $order['coupon_code']]);
            }

            $newPayStatus = $order['payment_status'] === 'paid' ? 'refunded' : $order['payment_status'];
            $stmtUpd = $this->db->prepare(
                "UPDATE orders SET order_status = 'cancelled', payment_status = :pstatus WHERE id = :id"
            );
            $stmtUpd->execute([
                ':pstatus' => $newPayStatus,
                ':id'      => $orderId,
            ]);

            $this->db->commit();
            return (string) $order['order_code'];
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Xác nhận thanh toán thành công từ Cổng VNPay Sandbox trong Transaction ACID
     */
    public function markOrderPaidViaVnpay(string $orderCode, int $userId, string $txnRef): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM orders WHERE UPPER(order_code) = UPPER(:code) AND user_id = :uid FOR UPDATE'
            );
            $stmt->execute([':code' => trim($orderCode), ':uid' => $userId]);
            $order = $stmt->fetch();

            if (!$order) {
                throw new Exception('Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
            }
            if ($order['order_status'] === 'cancelled') {
                throw new Exception('Đơn hàng này đã bị hủy nên không thể thanh toán.');
            }
            if ($order['payment_method'] !== 'vnpay') {
                throw new Exception('Đơn hàng này không sử dụng phương thức thanh toán VNPay.');
            }
            if ($order['payment_status'] === 'paid') {
                $this->db->commit();
                return $order;
            }

            $nextStatus = $order['order_status'] === 'pending' ? 'confirmed' : $order['order_status'];

            // Dùng SAVEPOINT để tương thích kể cả khi người dùng chưa chạy 03_upgrade_v2.sql
            $this->db->exec('SAVEPOINT sp_vnpay_cols');
            try {
                $upd = $this->db->prepare(
                    "UPDATE orders
                     SET payment_status = 'paid',
                         order_status = :status,
                         payment_txn_ref = :txn,
                         paid_at = CURRENT_TIMESTAMP
                     WHERE id = :id"
                );
                $upd->execute([
                    ':status' => $nextStatus,
                    ':txn'    => $txnRef,
                    ':id'     => (int) $order['id'],
                ]);
                $this->db->exec('RELEASE SAVEPOINT sp_vnpay_cols');
            } catch (\PDOException $e) {
                if ($e->getCode() === '42703') {
                    $this->db->exec('ROLLBACK TO SAVEPOINT sp_vnpay_cols');
                    $updFallback = $this->db->prepare(
                        "UPDATE orders SET payment_status = 'paid', order_status = :status WHERE id = :id"
                    );
                    $updFallback->execute([
                        ':status' => $nextStatus,
                        ':id'     => (int) $order['id'],
                    ]);
                } else {
                    throw $e;
                }
            }

            $this->db->commit();
            $order['payment_status'] = 'paid';
            $order['order_status'] = $nextStatus;
            $order['payment_txn_ref'] = $txnRef;
            return $order;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getCategoryRevenueStats(): array
    {
        $stmt = $this->db->query(
            "SELECT c.name AS category_name,
                    COALESCE(SUM(oi.quantity), 0) AS units_sold,
                    COALESCE(SUM(oi.unit_price * oi.quantity), 0) AS revenue
             FROM order_items oi
             JOIN orders o ON oi.order_id = o.id
             JOIN products p ON oi.product_id = p.id
             JOIN categories c ON p.category_id = c.id
             WHERE o.order_status != 'cancelled'
             GROUP BY c.id, c.name
             ORDER BY revenue DESC"
        );
        return $stmt->fetchAll();
    }

    public function getTopSellingProducts(int $limit = 6): array
    {
        $lim = max(1, min(20, $limit));
        $stmt = $this->db->query(
            sprintf(
                "SELECT oi.product_id,
                        oi.product_sku,
                        oi.product_name,
                        SUM(oi.quantity) AS total_qty,
                        SUM(oi.unit_price * oi.quantity) AS total_revenue
                 FROM order_items oi
                 JOIN orders o ON oi.order_id = o.id
                 WHERE o.order_status != 'cancelled'
                 GROUP BY oi.product_id, oi.product_sku, oi.product_name
                 ORDER BY total_qty DESC, total_revenue DESC
                 LIMIT %d",
                $lim
            )
        );
        return $stmt->fetchAll();
    }

    public function getAdminTabCounts(bool $isSuperAdmin): array
    {
        $safeCount = function (string $sql): int {
            try {
                return (int) $this->db->query($sql)->fetchColumn();
            } catch (\PDOException $e) {
                if ($e->getCode() === '42P01') {
                    return 0;
                }
                throw $e;
            }
        };

        return [
            'orders'   => $safeCount('SELECT COUNT(*) FROM orders'),
            'products' => $safeCount('SELECT COUNT(*) FROM products'),
            'taxonomy' => $safeCount('SELECT COUNT(*) FROM categories') + $safeCount('SELECT COUNT(*) FROM brands'),
            'warranty' => $safeCount('SELECT COUNT(*) FROM warranty_claims'),
            'coupons'  => $safeCount('SELECT COUNT(*) FROM coupons'),
            'reviews'  => $safeCount('SELECT COUNT(*) FROM reviews'),
            'users'    => $isSuperAdmin ? $safeCount('SELECT COUNT(*) FROM users') : 0,
            'audit'    => $isSuperAdmin ? $safeCount('SELECT COUNT(*) FROM admin_audit_logs') : 0,
        ];
    }

    public function getDashboardStats(bool $includeCharts = true): array
    {
        $totalRevenue    = (float) $this->db->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE order_status != 'cancelled'")->fetchColumn();
        $totalOrders     = (int) $this->db->query('SELECT COUNT(*) FROM orders')->fetchColumn();
        $totalProducts   = (int) $this->db->query('SELECT COUNT(*) FROM products WHERE is_active = TRUE')->fetchColumn();
        $lowStockCount   = (int) $this->db->query('SELECT COUNT(*) FROM products WHERE is_active = TRUE AND stock_qty <= 10')->fetchColumn();

        return [
            'total_revenue'    => $totalRevenue,
            'total_orders'     => $totalOrders,
            'total_products'   => $totalProducts,
            'low_stock_count'  => $lowStockCount,
            'monthly_revenue'  => $includeCharts ? $this->db->query('SELECT * FROM v_monthly_revenue LIMIT 12')->fetchAll() : [],
            'category_revenue' => $includeCharts ? $this->getCategoryRevenueStats() : [],
            'top_products'     => $includeCharts ? $this->getTopSellingProducts(6) : [],
        ];
    }

    // ==================== QUẢN LÝ MÃ GIẢM GIÁ (COUPONS) ====================
    public function getAllCoupons(): array
    {
        return $this->db->query('SELECT * FROM coupons ORDER BY id DESC')->fetchAll();
    }

    public function createCoupon(array $data): void
    {
        $code = strtoupper(trim((string) ($data['code'] ?? '')));
        $desc = trim((string) ($data['description'] ?? ''));
        $type = $data['discount_type'] ?? 'fixed';
        $val  = (float) ($data['discount_value'] ?? 0);
        $minOrder = max(0, (float) ($data['min_order_amount'] ?? 0));
        $maxDisc  = isset($data['max_discount_amount']) && $data['max_discount_amount'] !== '' ? (float) $data['max_discount_amount'] : null;
        $maxUses  = max(1, (int) ($data['max_uses'] ?? 100));
        $expiresRaw = trim((string) ($data['expires_at'] ?? ''));
        $expires = null;
        if ($expiresRaw !== '') {
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiresRaw)) {
                throw new Exception('Ngày hết hạn mã giảm giá không đúng định dạng YYYY-MM-DD.');
            }
            $expires = $expiresRaw . ' 23:59:59';
        }

        if ($code === '' || !in_array($type, ['percent', 'fixed'], true) || $val <= 0) {
            throw new Exception('Vui lòng nhập Mã giảm giá và Giá trị giảm hợp lệ.');
        }
        if ($type === 'percent' && $val > 100) {
            throw new Exception('Phần trăm giảm giá không được vượt quá 100%.');
        }

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount_amount, max_uses, expires_at)
                 VALUES (:code, :desc, :type, :val, :min_order, :max_disc, :max_uses, :expires)'
            );
            $stmt->execute([
                ':code'      => $code,
                ':desc'      => $desc,
                ':type'      => $type,
                ':val'       => $val,
                ':min_order' => $minOrder,
                ':max_disc'  => $maxDisc,
                ':max_uses'  => $maxUses,
                ':expires'   => $expires,
            ]);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new Exception('Mã giảm giá "' . $code . '" đã tồn tại trong hệ thống.');
            }
            throw $e;
        }
    }

    public function toggleCouponActive(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE coupons SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function deleteCoupon(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM coupons WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // ==================== LƯU / TẢI BỘ CẤU HÌNH PC ====================
    public function savePcBuild(?int $userId, string $title, string $purpose, array $eval, array $buildItems): string
    {
        $shareCode = 'PC-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO saved_builds (user_id, share_code, title, purpose, total_price, estimated_wattage, compatibility_status)
                 VALUES (:uid, :code, :title, :purpose, :price, :watt, :status) RETURNING id'
            );
            $stmt->execute([
                ':uid'     => $userId,
                ':code'    => $shareCode,
                ':title'   => $title ?: 'Cấu hình PC ' . date('d/m/Y'),
                ':purpose' => $purpose,
                ':price'   => $eval['total_price'],
                ':watt'    => $eval['total_tdp'],
                ':status'  => $eval['is_compatible'] ? 'compatible' : 'conflict',
            ]);
            $buildId = (int) $stmt->fetchColumn();

            $stmtItem = $this->db->prepare(
                'INSERT INTO saved_build_items (build_id, component_type, product_id, quantity) VALUES (:bid, :type, :pid, :qty)'
            );
            foreach ($buildItems as $slot => $item) {
                if (!empty($item['product']['id'])) {
                    $stmtItem->execute([
                        ':bid'  => $buildId,
                        ':type' => $slot,
                        ':pid'  => $item['product']['id'],
                        ':qty'  => (int) ($item['quantity'] ?? 1),
                    ]);
                }
            }
            $this->db->commit();
            return $shareCode;
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function loadSavedBuildByCode(string $shareCode): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM saved_builds WHERE UPPER(share_code) = UPPER(:code) LIMIT 1');
        $stmt->execute([':code' => trim($shareCode)]);
        $build = $stmt->fetch();
        if (!$build) {
            return null;
        }

        $stmtItems = $this->db->prepare('SELECT * FROM saved_build_items WHERE build_id = :bid');
        $stmtItems->execute([':bid' => $build['id']]);
        $build['items'] = $stmtItems->fetchAll();
        return $build;
    }

    public function getSavedBuildsByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT sb.*,
                    (SELECT COUNT(*) FROM saved_build_items sbi WHERE sbi.build_id = sb.id) AS item_count
             FROM saved_builds sb
             WHERE sb.user_id = :uid
             ORDER BY sb.created_at DESC
             LIMIT 20'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }
}
