<?php

namespace App\Controllers;

use App\Models\ProductModel;

class HomeController extends BaseController
{
    private ProductModel $productModel;

    public function __construct(ProductModel $productModel)
    {
        $this->productModel = $productModel;
    }

    public function index(): void
    {
        $recentIds = array_slice(array_map('intval', $_SESSION['recently_viewed'] ?? []), 0, 4);
        $recentMap = $this->productModel->getProductsByIds($recentIds, true);
        $recentlyViewed = [];
        foreach ($recentIds as $rid) {
            if (isset($recentMap[$rid])) {
                $recentlyViewed[] = $recentMap[$rid];
            }
        }
        $wishlistIds = current_user() ? $this->productModel->getWishlistIds((int) current_user()['id']) : [];

        $this->render('home', [
            'pageTitle'        => APP_NAME,
            'categories'       => $this->productModel->getCategories(),
            'featuredProducts' => $this->productModel->getProducts(['featured_only' => true, 'limit' => 8]),
            'recentlyViewed'   => $recentlyViewed,
            'wishlistIds'      => $wishlistIds,
        ]);
    }
}
