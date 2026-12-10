<?php

namespace App\Controllers;

use App\Core\RateLimiter;
use App\Services\ChatbotService;

class ChatbotController extends BaseController
{
    private ChatbotService $chatbotService;
    private RateLimiter $rateLimiter;

    public function __construct(ChatbotService $chatbotService, ?RateLimiter $rateLimiter = null)
    {
        $this->chatbotService = $chatbotService;
        $this->rateLimiter = $rateLimiter ?? new RateLimiter();
    }

    public function ask(): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method Not Allowed'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $chatKey = 'chat_ip:' . RateLimiter::clientIp();
        $wait = $this->rateLimiter->retryAfter($chatKey, 30, 60);
        if ($wait > 0) {
            http_response_code(429);
            echo json_encode([
                'reply'   => 'Bạn đang gửi tin nhắn hơi nhanh. Vui lòng đợi ' . RateLimiter::formatWaitTime($wait) . ' rồi tiếp tục nhé.',
                'items'   => [],
                'actions' => [],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $this->rateLimiter->hit($chatKey, 60);

        $rawBody = file_get_contents('php://input');
        $payload = json_decode($rawBody ?: '{}', true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $token = $payload['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!verify_csrf($token)) {
            http_response_code(403);
            echo json_encode([
                'reply'   => 'Phiên làm việc đã hết hạn. Bạn vui lòng tải lại trang (F5) để tiếp tục trò chuyện.',
                'items'   => [],
                'actions' => [],
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $message = trim((string) ($payload['message'] ?? ''));
        $response = $this->chatbotService->reply($message);
        echo json_encode($response, JSON_UNESCAPED_UNICODE);
        exit;
    }
}
