<?php

namespace App\Controllers;

use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Services\AutoBuildService;
use App\Services\CompatibilityService;

class BuilderController extends BaseController
{
    private ProductModel $productModel;
    private OrderModel $orderModel;
    private CompatibilityService $compatibilityService;
    private AutoBuildService $autoBuildService;

    public function __construct(
        ProductModel $productModel,
        OrderModel $orderModel,
        CompatibilityService $compatibilityService,
        AutoBuildService $autoBuildService
    ) {
        $this->productModel = $productModel;
        $this->orderModel = $orderModel;
        $this->compatibilityService = $compatibilityService;
        $this->autoBuildService = $autoBuildService;
    }

    public function handle(string $action): void
    {
        $_SESSION['pc_build'] = $_SESSION['pc_build'] ?? [];
        $_SESSION['pc_build_meta'] = $_SESSION['pc_build_meta'] ?? [
            'budget'   => 25000000,
            'purpose'  => 'gaming',
            'platform' => 'all',
        ];

        $validSlots = array_keys(pc_component_slots());

        if ($action === 'select') {
            $this->requirePostWithCsrf('/?page=builder');
            $slot = trim((string) ($_POST['slot'] ?? ''));
            $pid  = (int) ($_POST['product_id'] ?? 0);

            if (!in_array($slot, $validSlots, true) || $pid <= 0) {
                set_flash('danger', 'Thông tin khe linh kiện không hợp lệ.');
                $this->redirect('/?page=builder');
            }

            $product = $this->productModel->getProductById($pid, true);
            if (!$product) {
                set_flash('danger', 'Linh kiện không tồn tại hoặc đã ngừng kinh doanh.');
                $this->redirect('/?page=builder');
            }
            if ((int) $product['stock_qty'] <= 0) {
                set_flash('warning', 'Linh kiện "' . $product['name'] . '" hiện đang hết hàng.');
                $this->redirect('/?page=builder');
            }
            if ($product['component_type'] !== $slot) {
                set_flash('danger', 'Không thể gắn linh kiện loại ' . strtoupper($product['component_type']) . ' vào khe ' . strtoupper($slot) . '.');
                $this->redirect('/?page=builder');
            }

            $_SESSION['pc_build'][$slot] = ['product_id' => $pid, 'quantity' => 1];
            unset($_SESSION['last_share_code']);
            set_flash('info', 'Đã cập nhật "' . $product['name'] . '" vào khe ' . strtoupper($slot) . '.');
            $this->redirect('/?page=builder');
        }

        if ($action === 'remove') {
            $this->requirePostWithCsrf('/?page=builder');
            $slot = trim((string) ($_POST['slot'] ?? ''));
            if (in_array($slot, $validSlots, true)) {
                unset($_SESSION['pc_build'][$slot], $_SESSION['last_share_code']);
            }
            $this->redirect('/?page=builder');
        }

        if ($action === 'update_qty') {
            $this->requirePostWithCsrf('/?page=builder');
            $slot = trim((string) ($_POST['slot'] ?? ''));
            if (!in_array($slot, ['ram', 'storage'], true) || empty($_SESSION['pc_build'][$slot]['product_id'])) {
                set_flash('warning', 'Chỉ hỗ trợ điều chỉnh số lượng cho khe RAM và Ổ cứng SSD.');
                $this->redirect('/?page=builder');
            }
            $pid = (int) $_SESSION['pc_build'][$slot]['product_id'];
            $product = $this->productModel->getProductById($pid, true);
            if (!$product) {
                unset($_SESSION['pc_build'][$slot]);
                $this->redirect('/?page=builder');
            }

            $curQty = max(1, (int) ($_SESSION['pc_build'][$slot]['quantity'] ?? 1));
            if (isset($_POST['delta'])) {
                $targetQty = $curQty + (int) $_POST['delta'];
            } else {
                $targetQty = (int) ($_POST['quantity'] ?? $curQty);
            }
            $maxQty = min(4, max(1, (int) $product['stock_qty']));
            $newQty = max(1, min($maxQty, $targetQty));

            $_SESSION['pc_build'][$slot]['quantity'] = $newQty;
            unset($_SESSION['last_share_code']);
            set_flash('info', 'Đã cập nhật số lượng ' . strtoupper($slot) . ' thành x' . $newQty . ' (hệ thống đã tự kiểm tra lại khe cắm & nguồn).');
            $this->redirect('/?page=builder');
        }

        if ($action === 'clear') {
            $this->requirePostWithCsrf('/?page=builder');
            $_SESSION['pc_build'] = [];
            unset($_SESSION['last_share_code']);
            set_flash('secondary', 'Đã làm mới toàn bộ Bộ cấu hình PC.');
            $this->redirect('/?page=builder');
        }

        if ($action === 'autobuild') {
            $budget   = max(7000000, min(120000000, (float) ($_REQUEST['budget'] ?? 15000000)));
            $purpose  = (string) ($_REQUEST['purpose'] ?? 'gaming');
            $platform = (string) ($_REQUEST['platform'] ?? 'all');

            $autoResult = $this->autoBuildService->generateAutoBuild($budget, $purpose, $platform);
            $_SESSION['pc_build'] = [];
            unset($_SESSION['last_share_code']);
            foreach ($autoResult['build'] as $slotKey => $item) {
                $_SESSION['pc_build'][$slotKey] = [
                    'product_id' => (int) $item['product']['id'],
                    'quantity'   => 1,
                ];
            }
            $_SESSION['pc_build_meta'] = [
                'budget'   => (int) $budget,
                'purpose'  => in_array($purpose, ['gaming', 'workstation', 'office'], true) ? $purpose : 'gaming',
                'platform' => in_array($platform, ['all', 'Intel', 'AMD'], true) ? $platform : 'all',
            ];
            set_flash('success', $autoResult['summary']);
            // Áp dụng mẫu PRG (Post/Redirect/Get) để F5 không chạy lại autobuild
            $this->redirect('/?page=builder');
        }

        if ($action === 'load_code') {
            $code = trim((string) ($_GET['code'] ?? ''));
            $saved = $code !== '' ? $this->orderModel->loadSavedBuildByCode($code) : null;
            if ($saved) {
                $_SESSION['pc_build'] = [];
                foreach ($saved['items'] as $it) {
                    if (in_array($it['component_type'], $validSlots, true)) {
                        $_SESSION['pc_build'][$it['component_type']] = [
                            'product_id' => (int) $it['product_id'],
                            'quantity'   => max(1, (int) $it['quantity']),
                        ];
                    }
                }
                $_SESSION['pc_build_meta']['purpose'] = $saved['purpose'] ?? 'gaming';
                $_SESSION['last_share_code'] = $saved['share_code'];
                set_flash('success', 'Đã tải thành công cấu hình chia sẻ: ' . $saved['title'] . ' (' . $saved['share_code'] . ')');
            } else {
                set_flash('danger', 'Không tìm thấy mã chia sẻ cấu hình "' . $code . '".');
            }
            $this->redirect('/?page=builder');
        }

        // Nạp toàn bộ sản phẩm trong session bằng 1 truy vấn duy nhất (tránh N+1)
        $sessionIds = array_map(fn($m) => (int) ($m['product_id'] ?? 0), $_SESSION['pc_build']);
        $productsMap = $this->productModel->getProductsByIds($sessionIds, true);

        $currentBuild = [];
        foreach ($_SESSION['pc_build'] as $slotKey => $meta) {
            $pid = (int) ($meta['product_id'] ?? 0);
            if (in_array($slotKey, $validSlots, true) && isset($productsMap[$pid])) {
                $currentBuild[$slotKey] = [
                    'product'  => $productsMap[$pid],
                    'quantity' => max(1, (int) ($meta['quantity'] ?? 1)),
                ];
            } else {
                unset($_SESSION['pc_build'][$slotKey]);
            }
        }

        $evaluation = $this->compatibilityService->evaluateBuild($currentBuild);

        if ($action === 'save_share') {
            $this->requirePostWithCsrf('/?page=builder');
            if (empty($currentBuild)) {
                set_flash('warning', 'Cấu hình đang trống, chưa thể lưu.');
                $this->redirect('/?page=builder');
            }
            $uid = current_user()['id'] ?? null;
            $purpose = $_SESSION['pc_build_meta']['purpose'] ?? 'gaming';
            $customTitle = trim((string) ($_POST['build_title'] ?? ''));
            $title = $customTitle !== '' ? mb_substr($customTitle, 0, 120) : ('Cấu hình PC ' . date('d/m H:i'));
            $shareCode = $this->orderModel->savePcBuild($uid, $title, $purpose, $evaluation, $currentBuild);
            $_SESSION['last_share_code'] = $shareCode;
            set_flash('success', 'Đã lưu cấu hình! Mã chia sẻ của bạn là: ' . $shareCode . ' — bạn có thể bấm Copy Link bên dưới để gửi cho bạn bè.');
            $this->redirect('/?page=builder');
        }

        if ($action === 'add_all_to_cart') {
            $this->requirePostWithCsrf('/?page=builder');
            $this->requireLogin('Vui lòng đăng nhập để thêm bộ cấu hình vào giỏ hàng và thanh toán.');
            if (empty($currentBuild)) {
                set_flash('warning', 'Vui lòng chọn ít nhất 1 linh kiện trước khi thêm vào giỏ hàng.');
                $this->redirect('/?page=builder');
            }
            if (!$evaluation['is_compatible'] && empty($_POST['force_add'])) {
                set_flash('danger', 'Cấu hình đang có lỗi xung đột phần cứng! Vui lòng xử lý các lỗi màu đỏ trước khi đặt mua.');
                $this->redirect('/?page=builder');
            }

            $_SESSION['cart'] = $_SESSION['cart'] ?? [];
            $addedCount = 0;
            foreach ($currentBuild as $item) {
                $p = $item['product'];
                $pid = (int) $p['id'];
                $stock = (int) $p['stock_qty'];
                if ($stock <= 0) {
                    continue;
                }
                $newQty = min($stock, ($_SESSION['cart'][$pid] ?? 0) + (int) $item['quantity']);
                $_SESSION['cart'][$pid] = $newQty;
                $addedCount++;
            }
            if ($addedCount === 0) {
                set_flash('warning', 'Các linh kiện trong cấu hình hiện đều đã hết hàng.');
                $this->redirect('/?page=builder');
            }
            set_flash('success', 'Đã thêm toàn bộ ' . $addedCount . ' linh kiện từ Bộ cấu hình vào Giỏ hàng!');
            $this->redirect('/?page=cart');
        }

        // Danh sách ứng viên cho từng khe kèm kết quả kiểm tra tương thích
        $groupedAll = $this->productModel->getAllActiveGroupedByComponent();
        $slotCandidates = [];
        foreach (pc_component_slots() as $slotKey => $slotMeta) {
            $list = $groupedAll[$slotKey] ?? [];
            foreach ($list as &$cand) {
                $cand['compat_check'] = $this->compatibilityService->checkCandidateForSlot($slotKey, $cand, $currentBuild);
            }
            $slotCandidates[$slotKey] = $list;
        }

        $this->render('builder', [
            'pageTitle'      => 'Bộ Cấu Hình PC Tự Động & Kiểm Tra Tương Thích — ' . APP_NAME,
            'currentBuild'   => $currentBuild,
            'evaluation'     => $evaluation,
            'slotCandidates' => $slotCandidates,
            'buildMeta'      => $_SESSION['pc_build_meta'],
            'lastShareCode'  => $_SESSION['last_share_code'] ?? null,
        ]);
    }
}
