<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\UserModel;

class ProductController extends BaseController
{
    private ProductModel $productModel;
    private ?UserModel $userModel;

    public function __construct(ProductModel $productModel, ?UserModel $userModel = null)
    {
        $this->productModel = $productModel;
        $this->userModel = $userModel;
    }

    private function verifyActiveCustomer(): int
    {
        $uid = (int) current_user()['id'];
        if ($this->userModel) {
            $fresh = $this->userModel->findActiveById($uid);
            if (!$fresh) {
                unset($_SESSION['user'], $_SESSION['cart'], $_SESSION['coupon_code']);
                set_flash('danger', 'Tài khoản của bạn đã bị khóa.');
                $this->redirect('/?page=auth');
            }
            $_SESSION['user'] = $fresh;
        }
        return $uid;
    }

    public function catalog(string $action = 'index'): void
    {
        if ($action === 'suggest') {
            header('Content-Type: application/json; charset=utf-8');
            $q = trim((string) ($_GET['q'] ?? ''));
            if (mb_strlen($q) < 1) {
                echo json_encode(['items' => []], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $rows = $this->productModel->searchSuggestions($q, 6);
            $items = array_map(fn($p) => [
                'id'            => (int) $p['id'],
                'name'          => $p['name'],
                'sku'           => $p['sku'],
                'category_name' => $p['category_name'],
                'price_fmt'     => format_vnd($p['final_price']),
                'stock_qty'     => (int) $p['stock_qty'],
                'image_url'     => product_image_url($p),
                'url'           => '/?page=product&id=' . (int) $p['id'],
            ], $rows);
            echo json_encode(['items' => $items], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $perPage = 12;
        $currentPage = max(1, (int) ($_GET['p'] ?? 1));

        $minPrice = $_GET['min_price'] ?? '';
        $maxPrice = $_GET['max_price'] ?? '';
        if ($minPrice !== '' && $maxPrice !== '' && (float) $minPrice > (float) $maxPrice) {
            [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
        }

        $filters = [
            'category_id' => $_GET['category_id'] ?? null,
            'brand_id'    => $_GET['brand_id'] ?? null,
            'keyword'     => $_GET['q'] ?? null,
            'socket'      => $_GET['socket'] ?? null,
            'ram_type'    => $_GET['ram_type'] ?? null,
            'min_price'   => $minPrice,
            'max_price'   => $maxPrice,
            'sort'        => $_GET['sort'] ?? 'default',
        ];

        $totalProducts = $this->productModel->countProducts($filters);
        $totalPages = max(1, (int) ceil($totalProducts / $perPage));
        if ($currentPage > $totalPages) {
            $currentPage = $totalPages;
        }

        $queryFilters = $filters;
        $queryFilters['limit'] = $perPage;
        $queryFilters['offset'] = ($currentPage - 1) * $perPage;

        $wishlistIds = current_user() ? $this->productModel->getWishlistIds((int) current_user()['id']) : [];

        $this->render('catalog', [
            'pageTitle'     => 'Danh mục Linh kiện PC — ' . APP_NAME,
            'filters'       => $filters,
            'categories'    => $this->productModel->getCategories(),
            'brands'        => $this->productModel->getBrands(),
            'products'      => $this->productModel->getProducts($queryFilters),
            'totalProducts' => $totalProducts,
            'currentPage'   => $currentPage,
            'totalPages'    => $totalPages,
            'compareIds'    => $_SESSION['compare_ids'] ?? [],
            'wishlistIds'   => $wishlistIds,
        ]);
    }

    public function detail(string $action): void
    {
        if ($action === 'wishlist_toggle') {
            $returnTo = $this->sanitizeLocalUrl((string) ($_POST['return_to'] ?? '/?page=catalog'), '/?page=catalog');
            $this->requireLogin('Vui lòng đăng nhập để lưu sản phẩm yêu thích.');
            $this->requirePostWithCsrf($returnTo);
            $uid = $this->verifyActiveCustomer();
            $pid = (int) ($_POST['product_id'] ?? 0);
            $prod = $pid > 0 ? $this->productModel->getProductById($pid, true) : null;
            if (!$prod) {
                set_flash('warning', 'Không tìm thấy sản phẩm.');
                $this->redirect($returnTo);
            }
            try {
                $added = $this->productModel->toggleWishlist($uid, $pid);
                set_flash('success', $added ? 'Đã thêm "' . $prod['name'] . '" vào danh sách yêu thích.' : 'Đã bỏ "' . $prod['name'] . '" khỏi danh sách yêu thích.');
            } catch (\Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect($returnTo);
        }

        $id = (int) ($_GET['id'] ?? 0);
        $product = $this->productModel->getProductById($id, true);
        if (!$product) {
            set_flash('warning', 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
            $this->redirect('/?page=catalog');
        }

        // Lưu lịch sử sản phẩm vừa xem trong phiên (tối đa 6 sản phẩm gần nhất)
        $recentIds = array_values(array_filter(
            array_map('intval', $_SESSION['recently_viewed'] ?? []),
            fn($vid) => $vid > 0 && $vid !== $id
        ));
        array_unshift($recentIds, $id);
        $_SESSION['recently_viewed'] = array_slice($recentIds, 0, 6);

        if ($action === 'review') {
            $this->requireLogin();
            $this->requirePostWithCsrf('/?page=product&id=' . $id);
            $uid = $this->verifyActiveCustomer();
            $rating  = (int) ($_POST['rating'] ?? 5);
            $comment = trim((string) ($_POST['comment'] ?? ''));
            if ($comment !== '') {
                $this->productModel->addReview($id, $uid, $rating, $comment);
                set_flash('success', 'Cảm ơn bạn đã gửi đánh giá sản phẩm!');
            } else {
                set_flash('warning', 'Vui lòng nhập nội dung đánh giá.');
            }
            $this->redirect('/?page=product&id=' . $id);
        }

        $compatibleGroup = $this->productModel->getCompatibleSuggestions($product, 4);
        $relatedProducts = $this->productModel->getRelatedProducts((int) $product['category_id'], (int) $product['id'], 4);
        // Nếu gợi ý tương thích đã chính là "Sản phẩm cùng danh mục" thì không lặp lại 2 lần
        if ($compatibleGroup['title'] === 'Sản phẩm cùng danh mục') {
            $relatedProducts = [];
        }

        $otherRecentIds = array_values(array_filter($_SESSION['recently_viewed'], fn($vid) => $vid !== $id));
        $recentMap = $this->productModel->getProductsByIds($otherRecentIds, true);
        $recentlyViewed = [];
        foreach (array_slice($otherRecentIds, 0, 4) as $rid) {
            if (isset($recentMap[$rid])) {
                $recentlyViewed[] = $recentMap[$rid];
            }
        }

        $wishlistIds = current_user() ? $this->productModel->getWishlistIds((int) current_user()['id']) : [];

        $this->render('product_detail', [
            'pageTitle'       => $product['name'] . ' — ' . APP_NAME,
            'product'         => $product,
            'reviews'         => $this->productModel->getReviews($id),
            'compatibleGroup' => $compatibleGroup,
            'relatedProducts' => $relatedProducts,
            'recentlyViewed'  => $recentlyViewed,
            'compareIds'      => $_SESSION['compare_ids'] ?? [],
            'isWishlisted'    => in_array($id, $wishlistIds, true),
        ]);
    }
}
