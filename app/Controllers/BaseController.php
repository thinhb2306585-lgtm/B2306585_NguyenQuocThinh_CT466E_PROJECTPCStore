<?php

namespace App\Controllers;

abstract class BaseController
{
    protected function render(string $view, array $data = []): void
    {
        $hasFlash = !empty($_SESSION['flash']);
        $isCacheableView = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET')
            && !$hasFlash
            && in_array($view, ['home', 'catalog', 'product_detail'], true);

        ob_start();
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/layouts/header.php';
        require __DIR__ . '/../Views/' . $view . '.php';
        require __DIR__ . '/../Views/layouts/footer.php';
        $html = (string) ob_get_clean();

        if ($isCacheableView) {
            $etag = 'W/"' . substr(hash('sha256', $html), 0, 16) . '"';
            $lastModTs = $this->resolveLastModifiedTimestamp($view, $data);
            $lastModified = gmdate('D, d M Y H:i:s', $lastModTs) . ' GMT';

            header('Cache-Control: private, no-cache, must-revalidate');
            header('ETag: ' . $etag);
            header('Last-Modified: ' . $lastModified);
            header('Vary: Cookie, Accept-Encoding');

            $ifNoneMatch = trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
            if ($ifNoneMatch !== '') {
                $clientTags = array_map('trim', explode(',', $ifNoneMatch));
                foreach ($clientTags as $clientTag) {
                    if ($clientTag === '*' || $clientTag === $etag || ltrim($clientTag, 'W/') === ltrim($etag, 'W/')) {
                        http_response_code(304);
                        return;
                    }
                }
            }
        } else {
            header('Cache-Control: private, no-store, no-cache, must-revalidate');
            header('Vary: Cookie, Accept-Encoding');
        }

        echo $html;
    }

    private function resolveLastModifiedTimestamp(string $view, array $data): int
    {
        $maxTs = (int) (@filemtime(__DIR__ . '/../Views/' . $view . '.php') ?: time());
        $candidates = [];
        if (!empty($data['product']['updated_at'])) {
            $candidates[] = (string) $data['product']['updated_at'];
        }
        foreach (['products', 'featuredProducts'] as $listKey) {
            if (!empty($data[$listKey]) && is_array($data[$listKey])) {
                foreach ($data[$listKey] as $row) {
                    if (!empty($row['updated_at'])) {
                        $candidates[] = (string) $row['updated_at'];
                    }
                }
            }
        }
        foreach ($candidates as $dt) {
            $ts = strtotime($dt);
            if ($ts !== false && $ts > $maxTs) {
                $maxTs = $ts;
            }
        }
        return $maxTs;
    }

    protected function sanitizeLocalUrl(string $url, string $fallback = '/?page=home'): string
    {
        $clean = trim($url);
        if ($clean === '' || !str_starts_with($clean, '/?') || preg_match('/[\r\n]/', $clean)) {
            return $fallback;
        }
        return $clean;
    }

    protected function redirect(string $url): never
    {
        header('Location: ' . $url);
        exit;
    }

    /**
     * Xóa sạch toàn bộ dữ liệu phiên làm việc của tài khoản hiện tại (dùng khi đăng xuất hoặc bị khóa tài khoản).
     */
    protected function clearUserSession(): void
    {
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
            $_SESSION['google_oauth_state'],
            $_SESSION['order_success_modal']
        );
        session_regenerate_id(true);
    }

    protected function requirePostWithCsrf(string $fallbackUrl = '/?page=home'): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            set_flash('warning', 'Phương thức yêu cầu không hợp lệ.');
            $this->redirect($fallbackUrl);
        }
        if (!verify_csrf($_POST['csrf_token'] ?? null)) {
            set_flash('danger', 'Phiên làm việc (CSRF Token) không hợp lệ hoặc đã hết hạn. Vui lòng thử lại.');
            $this->redirect($fallbackUrl);
        }
    }

    protected function requireLogin(string $message = 'Vui lòng đăng nhập để sử dụng chức năng này.'): void
    {
        if (!current_user()) {
            // Lưu lại URL trước đó để tự động quay về đúng trang sau khi đăng nhập (an toàn chống Open Redirect)
            $intended = null;
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
                $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
                if (str_starts_with($uri, '/?') && !str_contains($uri, 'page=auth') && !preg_match('/[\r\n]/', $uri)) {
                    $intended = $uri;
                }
            } elseif (!empty($_SERVER['HTTP_REFERER'])) {
                $ref = parse_url((string) $_SERVER['HTTP_REFERER']);
                $refHost = strtolower((string) ($ref['host'] ?? ''));
                $curHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
                $curHostOnly = explode(':', $curHost)[0];
                $refQuery = (string) ($ref['query'] ?? '');
                if ($refHost === $curHostOnly && $refQuery !== '' && !str_contains($refQuery, 'page=auth')) {
                    $intended = '/?' . $refQuery;
                }
            }
            if ($intended !== null) {
                $_SESSION['intended_url'] = $intended;
            }
            set_flash('warning', $message);
            $this->redirect('/?page=auth');
        }
    }

    protected function requireAdmin(): void
    {
        if (!is_admin()) {
            set_flash('warning', 'Bạn không có quyền truy cập khu vực quản trị. Vui lòng đăng nhập bằng tài khoản Quản trị viên hoặc Nhân viên.');
            $this->redirect('/?page=auth');
        }
    }

    protected function requireSuperAdmin(string $fallbackUrl = '/?page=admin'): void
    {
        $this->requireAdmin();
        if (!is_super_admin()) {
            set_flash('danger', 'Chức năng này chỉ dành cho Quản trị viên (Admin). Tài khoản Nhân viên (Staff) không có quyền thực hiện.');
            $this->redirect($fallbackUrl);
        }
    }
}
