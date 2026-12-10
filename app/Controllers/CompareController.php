<?php

namespace App\Controllers;

use App\Models\ProductModel;

class CompareController extends BaseController
{
    private ProductModel $productModel;

    public function __construct(ProductModel $productModel)
    {
        $this->productModel = $productModel;
    }

    public function handle(string $action): void
    {
        $_SESSION['compare_ids'] = array_values(array_unique(array_filter(
            array_map('intval', $_SESSION['compare_ids'] ?? []),
            fn($v) => $v > 0
        )));

        $returnTo = $this->sanitizeLocalUrl((string) ($_POST['return_to'] ?? '/?page=compare'), '/?page=compare');

        if ($action === 'add') {
            $this->requirePostWithCsrf($returnTo);
            $pid = (int) ($_POST['product_id'] ?? 0);
            $product = $pid > 0 ? $this->productModel->getProductById($pid, true) : null;

            if (!$product) {
                set_flash('warning', 'Không tìm thấy sản phẩm để thêm vào danh sách so sánh.');
                $this->redirect($returnTo);
            }

            if (in_array($pid, $_SESSION['compare_ids'], true)) {
                set_flash('info', '"' . $product['name'] . '" đã có trong danh sách so sánh.');
                $this->redirect($returnTo);
            }

            if (!empty($_SESSION['compare_ids'])) {
                $existingMap = $this->productModel->getProductsByIds($_SESSION['compare_ids'], true);
                // Loại bỏ các sản phẩm đã ngừng bán hoặc bị xóa khỏi danh sách so sánh
                $_SESSION['compare_ids'] = array_values(array_filter(
                    $_SESSION['compare_ids'],
                    fn($cid) => isset($existingMap[$cid])
                ));
                if (count($_SESSION['compare_ids']) >= 3) {
                    set_flash('warning', 'Chỉ có thể so sánh tối đa 3 linh kiện cùng lúc. Hãy bỏ bớt 1 sản phẩm trước.');
                    $this->redirect($returnTo);
                }
                $first = reset($existingMap);
                if ($first && $first['component_type'] !== $product['component_type']) {
                    set_flash(
                        'warning',
                        'Danh sách so sánh hiện đang chứa nhóm "' . $first['category_name'] . '". Hãy xóa danh sách cũ trước khi so sánh "' . $product['category_name'] . '".'
                    );
                    $this->redirect($returnTo);
                }
            }

            $_SESSION['compare_ids'][] = $pid;
            set_flash('success', 'Đã thêm "' . $product['name'] . '" vào bảng so sánh (' . count($_SESSION['compare_ids']) . '/3).');
            $this->redirect($returnTo);
        }

        if ($action === 'remove') {
            $this->requirePostWithCsrf($returnTo);
            $pid = (int) ($_POST['product_id'] ?? 0);
            $_SESSION['compare_ids'] = array_values(array_filter($_SESSION['compare_ids'], fn($id) => $id !== $pid));
            set_flash('info', 'Đã gỡ sản phẩm khỏi danh sách so sánh.');
            $this->redirect($returnTo);
        }

        if ($action === 'clear') {
            $this->requirePostWithCsrf('/?page=compare');
            $_SESSION['compare_ids'] = [];
            set_flash('info', 'Đã xóa toàn bộ danh sách so sánh.');
            $this->redirect('/?page=compare');
        }

        $productsMap = $this->productModel->getProductsByIds($_SESSION['compare_ids'], true);
        $products = [];
        $validIds = [];
        foreach ($_SESSION['compare_ids'] as $cid) {
            if (isset($productsMap[$cid])) {
                $products[] = $productsMap[$cid];
                $validIds[] = $cid;
            }
        }
        $_SESSION['compare_ids'] = $validIds;

        // Gom toàn bộ khóa thông số JSONB từ các sản phẩm đang so sánh
        $allSpecKeys = [];
        $minPrice = null;
        $maxWarranty = null;
        foreach ($products as $p) {
            $price = (float) $p['final_price'];
            $warranty = (int) $p['warranty_months'];
            if ($minPrice === null || $price < $minPrice) {
                $minPrice = $price;
            }
            if ($maxWarranty === null || $warranty > $maxWarranty) {
                $maxWarranty = $warranty;
            }
            foreach (array_keys($p['specs_arr'] ?? []) as $k) {
                $allSpecKeys[$k] = true;
            }
        }

        // Gợi ý thêm sản phẩm cùng loại nếu chưa đủ 3 sản phẩm
        $suggestions = [];
        if (!empty($products) && count($products) < 3) {
            $sameCat = $this->productModel->getProducts([
                'component_type' => $products[0]['component_type'],
                'sort'           => 'price_asc',
                'limit'          => 8,
            ]);
            foreach ($sameCat as $cand) {
                if (!in_array((int) $cand['id'], $validIds, true)) {
                    $suggestions[] = $cand;
                }
            }
            $suggestions = array_slice($suggestions, 0, 4);
        }

        $this->render('compare', [
            'pageTitle'   => 'So sánh linh kiện PC — ' . APP_NAME,
            'products'    => $products,
            'specKeys'    => array_keys($allSpecKeys),
            'minPrice'    => $minPrice,
            'maxWarranty' => $maxWarranty,
            'suggestions' => $suggestions,
        ]);
    }
}
