<?php

namespace App\Services;

use App\Models\OrderModel;
use App\Models\ProductModel;

class ChatbotService
{
    private ProductModel $productModel;
    private OrderModel $orderModel;
    private AutoBuildService $autoBuildService;

    public function __construct(
        ProductModel $productModel,
        OrderModel $orderModel,
        AutoBuildService $autoBuildService
    ) {
        $this->productModel = $productModel;
        $this->orderModel = $orderModel;
        $this->autoBuildService = $autoBuildService;
    }

    public function reply(string $message): array
    {
        $raw = trim($message);
        if ($raw === '') {
            return [
                'reply'   => 'Bạn hãy nhập câu hỏi nhé! Ví dụ: "Build PC Gaming 15 triệu", "Tìm RTX 4060", hoặc "Mã giảm giá hiện có".',
                'items'   => [],
                'actions' => [],
            ];
        }

        $lower = mb_strtolower($raw, 'UTF-8');

        // 0. Tra cứu nhanh đơn hàng theo mã (ORD-...) hoặc cấu hình đã lưu (PC-...)
        if (preg_match('/\b(ORD-[A-Z0-9-]{4,})\b/i', $raw, $om)) {
            $orderCode = strtoupper($om[1]);
            $order = $this->orderModel->getOrderByCode($orderCode);
            if (!$order) {
                return [
                    'reply'   => 'Mình không tìm thấy đơn hàng mang mã ' . $orderCode . '. Bạn kiểm tra lại ký tự mã đơn hoặc vào trang Tra cứu đơn hàng nhé.',
                    'items'   => [],
                    'actions' => [
                        ['label' => 'Mở trang Tra cứu đơn hàng', 'url' => '/?page=orders', 'primary' => true],
                    ],
                ];
            }

            $itemRows = [];
            foreach (array_slice($order['items'] ?? [], 0, 4) as $it) {
                $itemRows[] = [
                    'label' => $it['product_name'] . ' (x' . (int) $it['quantity'] . ')',
                    'price' => format_vnd((float) $it['unit_price'] * (int) $it['quantity']),
                    'url'   => '/?page=orders&order_code=' . urlencode($order['order_code']),
                ];
            }

            $curUser = current_user();
            $isPrivileged = is_admin()
                || ($curUser && (int) ($order['user_id'] ?? 0) === (int) $curUser['id'])
                || in_array(strtoupper((string) $order['order_code']), $_SESSION['recent_order_codes'] ?? [], true);
            $displayRecipient = $isPrivileged
                ? (string) $order['recipient_name']
                : mask_text((string) $order['recipient_name']);
            $displayPhone = $isPrivileged
                ? (string) $order['phone']
                : mask_phone((string) $order['phone']);

            return [
                'reply' => sprintf(
                    "Thông tin đơn hàng %s:\n• Trạng thái: %s\n• Thanh toán: %s (%s)\n• Tổng tiền: %s (%d sản phẩm)\n• Người nhận: %s (%s)",
                    $order['order_code'],
                    order_status_label((string) $order['order_status']),
                    payment_status_label((string) $order['payment_status']),
                    payment_method_label((string) ($order['payment_method'] ?? 'cod')),
                    format_vnd($order['total_amount']),
                    count($order['items'] ?? []),
                    $displayRecipient,
                    $displayPhone
                ),
                'items'   => $itemRows,
                'actions' => [
                    ['label' => 'Xem chi tiết & Serial bảo hành', 'url' => '/?page=orders&order_code=' . urlencode($order['order_code']), 'primary' => true],
                ],
            ];
        }

        if (preg_match('/\b(PC-[A-Z0-9]{4,})\b/i', $raw, $bm)) {
            $shareCode = strtoupper($bm[1]);
            $saved = $this->orderModel->loadSavedBuildByCode($shareCode);
            if ($saved) {
                return [
                    'reply' => sprintf(
                        "Đã tìm thấy cấu hình đã lưu %s (%s):\n• Tổng dự kiến: %s • Công suất ước tính: %dW\n• Số linh kiện: %d món.",
                        $saved['share_code'],
                        $saved['title'],
                        format_vnd($saved['total_price']),
                        (int) $saved['estimated_wattage'],
                        count($saved['items'] ?? [])
                    ),
                    'items'   => [],
                    'actions' => [
                        ['label' => 'Nạp cấu hình vào PC Builder', 'url' => '/?page=builder&action=load_code&code=' . urlencode($saved['share_code']), 'primary' => true],
                    ],
                ];
            }
        }

        // 1. Kiểm tra yêu cầu tự động gợi ý cấu hình PC theo ngân sách
        $budget = $this->extractBudget($lower);
        $isBuildIntent = $budget !== null
            || preg_match('/\b(build|cấu hình|cau hinh|lắp pc|lap pc|lắp máy|lap may|tư vấn pc|tu van pc|gợi ý pc)\b/u', $lower);

        if ($isBuildIntent) {
            $budget = $budget ?? 15000000.0;
            $budget = max(8000000.0, min(60000000.0, $budget));

            $purpose = 'gaming';
            if (preg_match('/(văn phòng|van phong|học tập|hoc tap|sinh viên|sinh vien|word|excel|code|lập trình|lap trinh)/u', $lower)) {
                $purpose = 'office';
            } elseif (preg_match('/(đồ họa|do hoa|render|3d|dựng phim|dung phim|premiere|blender|edit|stream|workstation)/u', $lower)) {
                $purpose = 'workstation';
            }

            $platform = 'all';
            if (preg_match('/\b(intel|i3|i5|i7|i9|lga1700)\b/u', $lower)) {
                $platform = 'Intel';
            } elseif (preg_match('/\b(amd|ryzen|am4|am5)\b/u', $lower)) {
                $platform = 'AMD';
            }

            $result = $this->autoBuildService->generateAutoBuild($budget, $purpose, $platform);
            $eval = $result['evaluation'];
            $items = [];
            foreach (pc_component_slots() as $slotKey => $meta) {
                if (!empty($result['build'][$slotKey]['product'])) {
                    $p = $result['build'][$slotKey]['product'];
                    $items[] = [
                        'label' => $meta['short_code'] . ': ' . $p['name'],
                        'price' => format_vnd($p['final_price']),
                        'url'   => '/?page=product&id=' . (int) $p['id'],
                    ];
                }
            }

            $purposeLabel = match ($purpose) {
                'office'      => 'Văn phòng / Học tập',
                'workstation' => 'Đồ họa / Render 3D',
                default       => 'Chơi game (Gaming)',
            };

            $builderUrl = sprintf(
                '/?page=builder&action=autobuild&budget=%d&purpose=%s&platform=%s',
                (int) $budget,
                urlencode($purpose),
                urlencode($platform)
            );

            return [
                'reply' => sprintf(
                    'Mình đã lên sẵn cấu hình %s (%s) theo ngân sách %s từ kho hàng hiện có (tương thích 100%%). Tổng dự kiến: %s • Công suất ước tính: %dW (nguồn khuyên dùng %dW):',
                    $purposeLabel,
                    $platform === 'all' ? 'Tối ưu Intel/AMD' : $platform,
                    format_vnd($budget),
                    format_vnd($eval['total_price']),
                    (int) $eval['total_tdp'],
                    (int) $eval['recommended_psu']
                ),
                'items'   => $items,
                'actions' => [
                    ['label' => 'Mở cấu hình này trong PC Builder', 'url' => $builderUrl, 'primary' => true],
                ],
            ];
        }

        // 2. Hỏi mã giảm giá / khuyến mãi
        if (preg_match('/(mã giảm|ma giam|coupon|voucher|khuyến mãi|khuyen mai|giảm giá|giam gia)/u', $lower)) {
            $now = time();
            $coupons = array_filter($this->orderModel->getAllCoupons(), static function ($c) use ($now): bool {
                if (empty($c['is_active']) || (int) $c['used_count'] >= (int) $c['max_uses']) {
                    return false;
                }
                if (!empty($c['expires_at'])) {
                    $expTs = strtotime((string) $c['expires_at']);
                    if ($expTs !== false && $expTs < $now) {
                        return false;
                    }
                }
                return true;
            });
            if (empty($coupons)) {
                return [
                    'reply'   => 'Hiện tại chưa có mã giảm giá nào đang hoạt động.',
                    'items'   => [],
                    'actions' => [],
                ];
            }

            $items = [];
            foreach (array_slice($coupons, 0, 5) as $cp) {
                $val = $cp['discount_type'] === 'percent'
                    ? 'Giảm ' . $cp['discount_value'] . '%'
                    : 'Giảm ' . format_vnd($cp['discount_value']);
                $items[] = [
                    'label' => $cp['code'] . ' — ' . $val . ' (đơn từ ' . format_vnd($cp['min_order_amount']) . ')',
                    'price' => 'Còn ' . ((int) $cp['max_uses'] - (int) $cp['used_count']) . ' lượt',
                    'url'   => '/?page=cart',
                ];
            }

            return [
                'reply'   => 'Các mã giảm giá đang áp dụng tại PCStore.vn (nhập ở trang Giỏ hàng):',
                'items'   => $items,
                'actions' => [
                    ['label' => 'Đi tới Giỏ hàng', 'url' => '/?page=cart', 'primary' => true],
                ],
            ];
        }

        // 3. Hỏi bảo hành / đơn hàng / thanh toán / lắp ráp
        if (preg_match('/(bảo hành|bao hanh|serial|đơn hàng|don hang|thanh toán|thanh toan|vnpay|vietqr|cod|lắp ráp|lap rap|giao hàng|giao hang)/u', $lower)) {
            return [
                'reply' => "• Bảo hành: Chính hãng 12–84 tháng tùy linh kiện, quản lý bằng mã Serial Number (S/N) điện tử theo từng đơn.\n• Thanh toán: Hỗ trợ COD khi nhận hàng, chuyển khoản VietQR và VNPay.\n• Lắp ráp: Miễn phí lắp ráp & đi dây gọn khi đặt trọn bộ PC (cần đăng nhập trước khi thêm giỏ hàng).",
                'items' => [],
                'actions' => [
                    ['label' => 'Tra cứu đơn hàng & bảo hành', 'url' => '/?page=orders', 'primary' => true],
                ],
            ];
        }

        // 4. Hỏi về tương thích phần cứng (Socket / DDR4 / DDR5 / Nguồn)
        if (preg_match('/(tương thích|tuong thich|lắp được không|lap duoc khong|ddr4.*ddr5|ddr5.*ddr4|chọn nguồn|chon nguon|socket)/u', $lower)) {
            return [
                'reply' => "Khi ghép linh kiện PC bạn cần lưu ý 5 điểm chính:\n1. CPU và Mainboard phải trùng Socket (LGA1700, AM4 hoặc AM5).\n2. RAM DDR4 chỉ cắm được trên Main DDR4, RAM DDR5 chỉ cắm trên Main DDR5.\n3. Kích thước Mainboard (ATX / Micro-ATX) và chiều dài VGA phải vừa vỏ Case.\n4. Tản nhiệt khí cần thấp hơn giới hạn nắp hông Case; tản nước AIO cần khớp kích thước Radiator (240/360mm).\n5. Công suất nguồn nên lớn hơn Tổng TDP x 1.3 + 80W.\n\nBạn có thể vào trang Xây dựng PC để hệ thống tự lọc linh kiện tương thích 100%!",
                'items' => [],
                'actions' => [
                    ['label' => 'Mở công cụ Xây dựng PC', 'url' => '/?page=builder', 'primary' => true],
                ],
            ];
        }

        // 5. Tìm kiếm linh kiện thực tế trong PostgreSQL
        $filters = ['sort' => 'price_asc'];
        $typeKeywords = [
            'cpu'       => '/\b(cpu|vi xử lý|vi xu ly|chip|intel|ryzen|i3|i5|i7)\b/u',
            'mainboard' => '/\b(mainboard|main|bo mạch chủ|bo mach chu|h610|b760|z790|b550|b650)\b/u',
            'ram'       => '/\b(ram|bộ nhớ|ddr4|ddr5)\b/u',
            'vga'       => '/\b(vga|card|gpu|rtx|rx 6600|rx6600|đồ họa)\b/u',
            'storage'   => '/\b(ssd|hdd|ổ cứng|o cung|nvme)\b/u',
            'psu'       => '/\b(psu|nguồn|nguon|watt|550w|650w|750w)\b/u',
            'case'      => '/\b(case|vỏ máy|vo may|vỏ thùng|nzxt|macube)\b/u',
            'cooler'    => '/\b(tản nhiệt|tan nhiet|cooler|aio|ag400|ak620)\b/u',
        ];

        // Thử tìm trực tiếp theo từ khóa sạch trước
        $cleanKw = trim((string) preg_replace('/\b(tìm|tim|mua|xem|giá|gia|bao nhiêu|bao nhieu|có|co|không|khong|bán|ban|cho|mình|minh|tôi|toi|shop|ơi|oi|linh kiện|linh kien|sản phẩm|san pham|loại|loai|nào|nao)\b/u', ' ', $lower));
        $cleanKw = trim((string) preg_replace('/\s+/', ' ', $cleanKw));

        $products = [];
        if ($cleanKw !== '' && mb_strlen($cleanKw) >= 2) {
            $products = $this->productModel->getProducts(['keyword' => $cleanKw, 'sort' => 'price_asc']);
        }

        // Nếu không khớp nguyên cụm từ khóa, tìm theo nhóm linh kiện
        if (empty($products)) {
            foreach ($typeKeywords as $compType => $pattern) {
                if (preg_match($pattern, $lower)) {
                    $filters['component_type'] = $compType;
                    if (preg_match('/\bddr4\b/u', $lower)) {
                        $filters['ram_type'] = 'DDR4';
                    } elseif (preg_match('/\bddr5\b/u', $lower)) {
                        $filters['ram_type'] = 'DDR5';
                    }
                    if (preg_match('/\b(lga1700|am4|am5)\b/u', $lower, $sm)) {
                        $filters['socket'] = strtoupper($sm[1]);
                    }
                    $products = $this->productModel->getProducts($filters);
                    break;
                }
            }
        }

        if (!empty($products)) {
            $items = [];
            foreach (array_slice($products, 0, 4) as $p) {
                $items[] = [
                    'label' => $p['name'] . ' (Còn ' . (int) $p['stock_qty'] . ')',
                    'price' => format_vnd($p['final_price']),
                    'url'   => '/?page=product&id=' . (int) $p['id'],
                ];
            }
            $moreParams = ['page' => 'catalog'];
            if (!empty($filters['component_type']) && !empty($products[0]['category_id'])) {
                $moreParams['category_id'] = (int) $products[0]['category_id'];
            } elseif ($cleanKw !== '') {
                $moreParams['q'] = $cleanKw;
            }
            if (!empty($filters['socket'])) {
                $moreParams['socket'] = $filters['socket'];
            }
            if (!empty($filters['ram_type'])) {
                $moreParams['ram_type'] = $filters['ram_type'];
            }
            $moreUrl = '/?' . http_build_query($moreParams);

            return [
                'reply'   => 'Mình tìm thấy ' . count($products) . ' linh kiện phù hợp trong kho (hiển thị 4 sản phẩm tiêu biểu):',
                'items'   => $items,
                'actions' => [
                    ['label' => 'Xem thêm trong danh mục', 'url' => $moreUrl, 'primary' => false],
                ],
            ];
        }

        // 6. Chào hỏi / Hướng dẫn mặc định
        return [
            'reply' => "Chào bạn! Mình là trợ lý tư vấn linh kiện PCStore.vn. Bạn có thể hỏi mình:\n• \"Build PC Gaming 15 triệu\" hoặc \"PC đồ họa 35tr Intel\"\n• \"Tìm RTX 4060\", \"RAM DDR5\", \"CPU AMD AM5\"\n• Nhập mã đơn hàng (vd: \"ORD-20261117-001\") để tra cứu nhanh\n• \"Mã giảm giá hiện có\" hoặc \"Chính sách bảo hành\"",
            'items' => [],
            'actions' => [
                ['label' => 'Thử Build PC Gaming 15tr', 'url' => '/?page=builder&action=autobuild&budget=15000000&purpose=gaming&platform=all', 'primary' => true],
            ],
        ];
    }

    private function extractBudget(string $text): ?float
    {
        // Dạng "15tr", "15.5 triệu", "20 củ", "25m"
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*(triệu|trieu|tr|củ|cu|m)\b/u', $text, $m)) {
            $num = (float) str_replace(',', '.', $m[1]);
            if ($num >= 5 && $num <= 150) {
                return $num * 1000000;
            }
        }
        // Dạng "15000000" hoặc "15.000.000"
        if (preg_match('/\b(\d{1,2}[.,]\d{3}[.,]\d{3}|\d{7,8})\b/u', $text, $m)) {
            $num = (float) preg_replace('/[.,]/', '', $m[1]);
            if ($num >= 5000000 && $num <= 150000000) {
                return $num;
            }
        }
        return null;
    }
}
