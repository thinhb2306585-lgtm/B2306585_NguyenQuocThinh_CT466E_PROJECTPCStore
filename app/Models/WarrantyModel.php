<?php

namespace App\Models;

use App\Config\Database;
use Exception;
use PDO;
use PDOException;

class WarrantyModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    /**
     * Khách hàng gửi yêu cầu bảo hành (RMA) cho 1 linh kiện thuộc đơn hàng đã hoàn thành
     */
    public function createClaim(int $userId, int $orderId, int $orderItemId, string $issueDescription): string
    {
        $issue = trim($issueDescription);
        if (mb_strlen($issue) < 10) {
            throw new Exception('Vui lòng mô tả tình trạng lỗi tối thiểu 10 ký tự để kỹ thuật viên hỗ trợ nhanh nhất.');
        }

        $this->db->beginTransaction();
        try {
            $stmtOrder = $this->db->prepare(
                'SELECT id, order_code, user_id, order_status, created_at FROM orders WHERE id = :oid AND user_id = :uid FOR UPDATE'
            );
            $stmtOrder->execute([':oid' => $orderId, ':uid' => $userId]);
            $order = $stmtOrder->fetch();

            if (!$order) {
                throw new Exception('Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
            }
            if ($order['order_status'] !== 'completed') {
                throw new Exception('Chỉ có thể gửi yêu cầu bảo hành cho đơn hàng đã giao hoàn thành.');
            }

            $stmtItem = $this->db->prepare(
                'SELECT * FROM order_items WHERE id = :iid AND order_id = :oid LIMIT 1'
            );
            $stmtItem->execute([':iid' => $orderItemId, ':oid' => $orderId]);
            $item = $stmtItem->fetch();
            if (!$item) {
                throw new Exception('Linh kiện không thuộc đơn hàng này.');
            }

            $warrantyMonths = (int) ($item['warranty_months'] ?? 0);
            if ($warrantyMonths <= 0) {
                throw new Exception('Sản phẩm này không áp dụng chính sách bảo hành.');
            }

            $purchaseTs = strtotime((string) $order['created_at']);
            $expiryTs = $purchaseTs ? strtotime('+' . $warrantyMonths . ' months', $purchaseTs) : 0;
            if ($expiryTs > 0 && time() > $expiryTs) {
                throw new Exception('Sản phẩm "' . $item['product_name'] . '" đã hết thời hạn bảo hành (' . $warrantyMonths . ' tháng).');
            }

            // Kiểm tra đã có phiếu bảo hành đang xử lý cho món này chưa (an toàn trong Transaction khóa FOR UPDATE)
            $stmtExist = $this->db->prepare(
                "SELECT claim_code FROM warranty_claims
                 WHERE order_item_id = :iid AND status IN ('received', 'inspecting', 'repairing')
                 LIMIT 1"
            );
            $stmtExist->execute([':iid' => $orderItemId]);
            $existingCode = $stmtExist->fetchColumn();
            if ($existingCode) {
                throw new Exception('Linh kiện này đang có phiếu bảo hành "' . $existingCode . '" chờ xử lý.');
            }

            $claimCode = 'BH-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $stmtIns = $this->db->prepare(
                'INSERT INTO warranty_claims (claim_code, order_id, order_item_id, user_id, serial_number, product_name, issue_description, status)
                 VALUES (:code, :oid, :iid, :uid, :sn, :pname, :issue, :status)'
            );
            $stmtIns->execute([
                ':code'   => $claimCode,
                ':oid'    => $orderId,
                ':iid'    => $orderItemId,
                ':uid'    => $userId,
                ':sn'     => (string) ($item['serial_number'] ?: 'N/A'),
                ':pname'  => (string) $item['product_name'],
                ':issue'  => $issue,
                ':status' => 'received',
            ]);

            $this->db->commit();
            return $claimCode;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($e->getCode() === '42P01') {
                throw new Exception('Bảng bảo hành chưa được khởi tạo trong cơ sở dữ liệu.');
            }
            throw $e;
        } catch (Exception $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getClaimsByUser(int $userId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT wc.*, o.order_code
                 FROM warranty_claims wc
                 JOIN orders o ON wc.order_id = o.id
                 WHERE wc.user_id = :uid
                 ORDER BY wc.created_at DESC'
            );
            $stmt->execute([':uid' => $userId]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            if ($e->getCode() === '42P01') {
                return [];
            }
            throw $e;
        }
    }

    /**
     * Trả về bản đồ [order_item_id => latest_claim] cho danh sách đơn hàng (chống N+1)
     */
    public function getClaimsByOrderIds(array $orderIds): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $orderIds), fn($v) => $v > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        try {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $stmt = $this->db->prepare(
                "SELECT * FROM warranty_claims WHERE order_id IN ($placeholders) ORDER BY created_at DESC"
            );
            $stmt->execute($cleanIds);
            $rows = $stmt->fetchAll();

            $byItem = [];
            foreach ($rows as $row) {
                $iid = (int) $row['order_item_id'];
                if (!isset($byItem[$iid])) {
                    $byItem[$iid] = $row;
                }
            }
            return $byItem;
        } catch (PDOException $e) {
            if ($e->getCode() === '42P01') {
                return [];
            }
            throw $e;
        }
    }

    public function getAllClaimsForAdmin(): array
    {
        try {
            $stmt = $this->db->query(
                'SELECT wc.*, o.order_code, u.full_name, u.phone AS user_phone, u.email AS user_email
                 FROM warranty_claims wc
                 JOIN orders o ON wc.order_id = o.id
                 JOIN users u ON wc.user_id = u.id
                 ORDER BY wc.created_at DESC'
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            if ($e->getCode() === '42P01') {
                return [];
            }
            throw $e;
        }
    }

    public function updateClaimStatus(int $claimId, string $status, string $adminNote): void
    {
        $valid = ['received', 'inspecting', 'repairing', 'resolved', 'rejected'];
        if (!in_array($status, $valid, true)) {
            throw new Exception('Trạng thái phiếu bảo hành không hợp lệ.');
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE warranty_claims SET status = :status, admin_note = :note WHERE id = :id'
            );
            $stmt->execute([
                ':status' => $status,
                ':note'   => trim($adminNote),
                ':id'     => $claimId,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '42P01') {
                throw new Exception('Bảng bảo hành chưa sẵn sàng trong cơ sở dữ liệu.');
            }
            throw $e;
        }
    }
}
