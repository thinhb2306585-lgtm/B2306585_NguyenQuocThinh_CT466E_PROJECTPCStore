<?php

namespace App\Models;

use App\Config\Database;
use App\Core\RateLimiter;
use PDO;
use PDOException;

class AuditLogModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function record(array $actor, string $action, string $targetType, ?string $targetId = null, string $details = ''): void
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO admin_audit_logs (actor_id, actor_email, actor_role, action, target_type, target_id, details, ip_address)
                 VALUES (:actor_id, :actor_email, :actor_role, :action, :target_type, :target_id, :details, :ip)'
            );
            $stmt->execute([
                ':actor_id'    => isset($actor['id']) ? (int) $actor['id'] : null,
                ':actor_email' => (string) ($actor['email'] ?? 'unknown'),
                ':actor_role'  => (string) ($actor['role'] ?? 'staff'),
                ':action'      => $action,
                ':target_type' => $targetType,
                ':target_id'   => $targetId,
                ':details'     => mb_substr(trim($details), 0, 500),
                ':ip'          => RateLimiter::clientIp(),
            ]);
        } catch (PDOException $e) {
            // Không làm gián đoạn nghiệp vụ quản trị nếu người dùng chưa chạy 03_upgrade_v2.sql
            if ($e->getCode() !== '42P01') {
                $logFile = defined('APP_LOG_FILE') ? APP_LOG_FILE : (dirname(__DIR__, 2) . '/storage/logs/app.log');
                @file_put_contents($logFile, '[' . date('Y-m-d H:i:s') . '] AuditLog Error: ' . $e->getMessage() . "\n", FILE_APPEND | LOCK_EX);
            }
        }
    }

    public function getRecent(int $limit = 100): array
    {
        $lim = max(1, min(300, $limit));
        try {
            $stmt = $this->db->query(
                sprintf('SELECT * FROM admin_audit_logs ORDER BY created_at DESC, id DESC LIMIT %d', $lim)
            );
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            if ($e->getCode() === '42P01') {
                return [];
            }
            throw $e;
        }
    }
}
