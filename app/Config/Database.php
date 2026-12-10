<?php

namespace App\Config;

use PDO;
use PDOException;

class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $dsn = sprintf(
                'pgsql:host=%s;port=%s;dbname=%s',
                DB_HOST,
                DB_PORT,
                DB_NAME
            );

            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                $logDir = defined('APP_LOG_FILE') ? dirname(APP_LOG_FILE) : (dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'logs');
                if (!is_dir($logDir)) {
                    @mkdir($logDir, 0755, true);
                }
                $logFile = defined('APP_LOG_FILE') ? APP_LOG_FILE : ($logDir . DIRECTORY_SEPARATOR . 'app.log');
                @file_put_contents(
                    $logFile,
                    sprintf("[%s] DB Connection Error: %s\n", date('Y-m-d H:i:s'), $e->getMessage()),
                    FILE_APPEND | LOCK_EX
                );

                http_response_code(500);
                echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Lỗi hệ thống — PCStore.vn</title></head>';
                echo '<body style="font-family:system-ui,-apple-system,sans-serif;background:#F3F4F6;color:#111827;margin:0;padding:48px 16px;">';
                echo '<div style="max-width:620px;margin:0 auto;background:#fff;border:1px solid #E5E7EB;border-radius:10px;overflow:hidden;">';
                echo '<div style="background:#2563EB;color:#fff;padding:16px 20px;font-weight:700;font-size:16px;">Hệ thống đang tạm gián đoạn kết nối dữ liệu</div>';
                echo '<div style="padding:20px;font-size:14px;line-height:1.6;">';
                echo '<p style="margin:0 0 12px;">Không thể kết nối tới cơ sở dữ liệu vào lúc này. Vui lòng thử lại sau hoặc liên hệ quản trị viên.</p>';
                if (defined('APP_DEBUG') && APP_DEBUG) {
                    echo '<div style="padding:10px 12px;background:#FEF2F2;border:1px solid #FECACA;border-radius:6px;color:#991B1B;font-size:12px;font-family:monospace;">';
                    echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
                    echo '</div>';
                } else {
                    echo '<p style="margin:0;color:#6B7280;font-size:12px;">Chi tiết kỹ thuật đã được ghi nhận an toàn vào nhật ký máy chủ (<code>storage/logs/app.log</code>).</p>';
                }
                echo '</div></div></body></html>';
                exit;
            }
        }

        return self::$instance;
    }
}
