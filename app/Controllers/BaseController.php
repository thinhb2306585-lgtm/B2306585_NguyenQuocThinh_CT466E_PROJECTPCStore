<?php

namespace App\Controllers;

abstract class BaseController
{
    protected function render(string $view, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require __DIR__ . '/../Views/layouts/header.php';
        require __DIR__ . '/../Views/' . $view . '.php';
        require __DIR__ . '/../Views/layouts/footer.php';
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
