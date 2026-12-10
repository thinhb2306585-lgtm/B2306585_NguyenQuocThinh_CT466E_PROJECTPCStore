<?php

namespace App\Services;

use Exception;

class GoogleOAuthService
{
    private const AUTH_URL     = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL    = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function isConfigured(): bool
    {
        return defined('GOOGLE_CLIENT_ID')
            && defined('GOOGLE_CLIENT_SECRET')
            && GOOGLE_CLIENT_ID !== ''
            && GOOGLE_CLIENT_SECRET !== ''
            && !str_contains(GOOGLE_CLIENT_ID, 'your_')
            && !str_contains(GOOGLE_CLIENT_SECRET, 'your_');
    }

    public function getRedirectUri(): string
    {
        $configured = defined('GOOGLE_REDIRECT_URI') ? trim((string) GOOGLE_REDIRECT_URI) : '';
        $dynamic    = rtrim((string) BASE_URL, '/') . '/?page=auth&action=google_callback';
        if ($configured === '') {
            return $dynamic;
        }
        $cfgHost = strtolower((string) (parse_url($configured, PHP_URL_HOST) ?? ''));
        $curHost = strtolower((string) (parse_url((string) BASE_URL, PHP_URL_HOST) ?? ''));
        // Nếu cùng môi trường localhost, tự khớp đúng host hiện tại (localhost hoặc pcstore.localhost) để giữ cookie session state
        if (in_array($cfgHost, ['localhost', 'pcstore.localhost'], true) && in_array($curHost, ['localhost', 'pcstore.localhost'], true)) {
            return $dynamic;
        }
        return $configured;
    }

    public function getAuthorizationUrl(string $state): string
    {
        $params = [
            'client_id'     => GOOGLE_CLIENT_ID,
            'redirect_uri'  => $this->getRedirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ];
        return self::AUTH_URL . '?' . http_build_query($params);
    }

    /**
     * Đổi authorization code lấy access_token và thông tin người dùng đã xác minh từ Google.
     *
     * @return array{email: string, full_name: string, sub: string}
     */
    public function fetchUserFromCode(string $code): array
    {
        $tokenPayload = http_build_query([
            'code'          => $code,
            'client_id'     => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'redirect_uri'  => $this->getRedirectUri(),
            'grant_type'    => 'authorization_code',
        ]);

        $tokenData = $this->httpJsonRequest(self::TOKEN_URL, 'POST', $tokenPayload, [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
        ]);

        $accessToken = (string) ($tokenData['access_token'] ?? '');
        if ($accessToken === '') {
            $errDesc = (string) ($tokenData['error_description'] ?? $tokenData['error'] ?? 'Không nhận được access_token từ Google.');
            throw new Exception('Xác thực Google thất bại: ' . $errDesc);
        }

        $profile = $this->httpJsonRequest(self::USERINFO_URL, 'GET', null, [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
        ]);

        $email = strtolower(trim((string) ($profile['email'] ?? '')));
        $verified = !empty($profile['email_verified']);
        $fullName = trim((string) ($profile['name'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Không thể lấy địa chỉ email hợp lệ từ tài khoản Google.');
        }
        if (!$verified) {
            throw new Exception('Tài khoản Google này chưa được xác minh email.');
        }
        if ($fullName === '') {
            $fullName = explode('@', $email)[0];
        }

        return [
            'email'     => $email,
            'full_name' => $fullName,
            'sub'       => (string) ($profile['sub'] ?? ''),
        ];
    }

    private function httpJsonRequest(string $url, string $method, ?string $body, array $headers): array
    {
        if (!function_exists('curl_init')) {
            throw new Exception('Máy chủ PHP chưa bật phần mở rộng cURL để kết nối Google OAuth.');
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new Exception('Không thể khởi tạo kết nối HTTPS tới Google.');
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];
        if (defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        if ($method === 'POST') {
            $opts[CURLOPT_POST] = true;
            $opts[CURLOPT_POSTFIELDS] = (string) $body;
        }

        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new Exception('Lỗi kết nối tới máy chủ Google: ' . $curlErr);
        }

        $decoded = json_decode((string) $raw, true);
        if (!is_array($decoded)) {
            throw new Exception('Phản hồi từ Google không hợp lệ (HTTP ' . $httpCode . ').');
        }
        if ($httpCode >= 400) {
            $msg = (string) ($decoded['error_description'] ?? $decoded['error'] ?? ('HTTP ' . $httpCode));
            throw new Exception('Google từ chối yêu cầu: ' . $msg);
        }

        return $decoded;
    }
}
