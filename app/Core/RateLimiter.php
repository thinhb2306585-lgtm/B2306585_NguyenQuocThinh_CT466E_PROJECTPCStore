<?php

namespace App\Core;

/**
 * Giới hạn tần suất yêu cầu theo cửa sổ trượt (Sliding Window Rate Limiter)
 * Lưu trạng thái nguyên tử (flock) ngoài webroot để chống brute-force đăng nhập & spam API.
 */
class RateLimiter
{
    private string $storageDir;

    public function __construct(?string $storageDir = null)
    {
        $defaultDir = defined('APP_STORAGE_DIR')
            ? APP_STORAGE_DIR . DIRECTORY_SEPARATOR . 'ratelimit'
            : dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'ratelimit';

        $this->storageDir = $storageDir ?: $defaultDir;
        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0755, true);
        }
    }

    public static function clientIp(): string
    {
        $ip = trim((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'));
        return $ip !== '' ? $ip : '127.0.0.1';
    }

    private function filePath(string $key): string
    {
        return $this->storageDir . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }

    /**
     * Kiểm tra số giây còn lại phải chờ (0 nếu chưa vượt giới hạn)
     */
    public function retryAfter(string $key, int $maxAttempts, int $windowSeconds): int
    {
        $path = $this->filePath($key);
        if (!is_file($path)) {
            return 0;
        }

        $now = time();
        $cutoff = $now - $windowSeconds;
        $fh = @fopen($path, 'c+');
        if (!$fh) {
            return 0;
        }

        try {
            if (!flock($fh, LOCK_SH)) {
                return 0;
            }
            $raw = stream_get_contents($fh);
            $timestamps = json_decode($raw ?: '[]', true);
            if (!is_array($timestamps)) {
                return 0;
            }

            $recent = array_values(array_filter(
                array_map('intval', $timestamps),
                static fn(int $ts): bool => $ts > $cutoff
            ));

            if (count($recent) < $maxAttempts) {
                return 0;
            }

            sort($recent);
            $oldest = $recent[0];
            return max(1, ($oldest + $windowSeconds) - $now);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /**
     * Ghi nhận 1 lần thử (đăng nhập sai hoặc gọi API) và trả về tổng số lần trong cửa sổ hiện tại
     */
    public function hit(string $key, int $windowSeconds): int
    {
        $path = $this->filePath($key);
        $now = time();
        $cutoff = $now - $windowSeconds;

        $fh = @fopen($path, 'c+');
        if (!$fh) {
            return 1;
        }

        try {
            if (!flock($fh, LOCK_EX)) {
                return 1;
            }
            $raw = stream_get_contents($fh);
            $timestamps = json_decode($raw ?: '[]', true);
            if (!is_array($timestamps)) {
                $timestamps = [];
            }

            $recent = array_values(array_filter(
                array_map('intval', $timestamps),
                static fn(int $ts): bool => $ts > $cutoff
            ));
            $recent[] = $now;

            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($recent));
            fflush($fh);

            return count($recent);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /**
     * Xóa bộ đếm (khi đăng nhập thành công)
     */
    public function clear(string $key): void
    {
        $path = $this->filePath($key);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public static function formatWaitTime(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds . ' giây';
        }
        $mins = intdiv($seconds, 60);
        $secs = $seconds % 60;
        return $secs > 0 ? ($mins . ' phút ' . $secs . ' giây') : ($mins . ' phút');
    }
}
