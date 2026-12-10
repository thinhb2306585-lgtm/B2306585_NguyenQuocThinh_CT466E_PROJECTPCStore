<?php

namespace App\Controllers;

use App\Models\AuditLogModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\UserModel;
use App\Models\WarrantyModel;
use Exception;

class AdminController extends BaseController
{
    private ProductModel $productModel;
    private OrderModel $orderModel;
    private UserModel $userModel;
    private ?WarrantyModel $warrantyModel;
    private ?AuditLogModel $auditLogModel;

    public function __construct(
        ProductModel $productModel,
        OrderModel $orderModel,
        UserModel $userModel,
        ?WarrantyModel $warrantyModel = null,
        ?AuditLogModel $auditLogModel = null
    ) {
        $this->productModel = $productModel;
        $this->orderModel = $orderModel;
        $this->userModel = $userModel;
        $this->warrantyModel = $warrantyModel;
        $this->auditLogModel = $auditLogModel;
    }

    private function logAction(array $actor, string $action, string $targetType, ?string $targetId, string $details): void
    {
        if ($this->auditLogModel) {
            $this->auditLogModel->record($actor, $action, $targetType, $targetId, $details);
        }
    }

    public function handle(string $action): void
    {
        $this->requireAdmin();
        $currentAdminId = (int) current_user()['id'];

        // Xác thực lại trạng thái hoạt động & vai trò mới nhất từ CSDL (chặn phiên cũ nếu tài khoản vừa bị khóa/hạ quyền)
        $freshUser = $this->userModel->findActiveById($currentAdminId);
        if (!$freshUser || !in_array($freshUser['role'], ['admin', 'staff'], true)) {
            $this->clearUserSession();
            set_flash('danger', 'Phiên quản trị không còn hiệu lực (tài khoản đã bị khóa hoặc thay đổi phân quyền).');
            $this->redirect('/?page=auth');
        }
        $_SESSION['user'] = $freshUser;

        $tab = $_GET['tab'] ?? $_POST['tab'] ?? 'orders';

        if ($action === 'update_order') {
            $this->requirePostWithCsrf('/?page=admin&tab=orders');
            try {
                $oid = (int) ($_POST['order_id'] ?? 0);
                $st = (string) ($_POST['order_status'] ?? 'pending');
                $pst = (string) ($_POST['payment_status'] ?? 'unpaid');
                $this->orderModel->updateOrderStatus($oid, $st, $pst);
                $this->logAction($freshUser, 'update_order', 'order', (string) $oid, "Đổi trạng thái đơn #{$oid} -> {$st} / thanh toán: {$pst}");
                $msg = $st === 'cancelled'
                    ? 'Đã hủy đơn hàng và tự động hoàn lại tồn kho sản phẩm + lượt dùng Coupon.'
                    : 'Đã cập nhật trạng thái đơn hàng thành công.';
                set_flash('success', $msg);
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=orders');
        }

        if ($action === 'create_product') {
            $this->requirePostWithCsrf('/?page=admin&tab=products');
            try {
                $postData = $_POST;
                $uploaded = $this->handleImageUpload();
                if ($uploaded !== null) {
                    $postData['thumbnail'] = $uploaded;
                }
                $newId = $this->productModel->createProduct($postData);
                $this->logAction($freshUser, 'create_product', 'product', (string) $newId, 'Thêm linh kiện mới: ' . trim((string) ($postData['name'] ?? '')) . ' (SKU: ' . trim((string) ($postData['sku'] ?? '')) . ')');
                set_flash('success', 'Đã thêm linh kiện mới vào PostgreSQL thành công (ID #' . $newId . ').');
            } catch (Exception $e) {
                set_flash('danger', 'Lỗi thêm sản phẩm: ' . $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=products');
        }

        if ($action === 'update_product') {
            $this->requirePostWithCsrf('/?page=admin&tab=products');
            try {
                $pid = (int) ($_POST['product_id'] ?? 0);
                $postData = $_POST;
                $uploaded = $this->handleImageUpload();
                if ($uploaded !== null) {
                    $postData['thumbnail'] = $uploaded;
                    $postData['_uploaded_thumbnail'] = true;
                }
                $this->productModel->updateProduct($pid, $postData);
                $this->logAction($freshUser, 'update_product', 'product', (string) $pid, 'Cập nhật linh kiện #' . $pid . ': ' . trim((string) ($postData['name'] ?? '')) . ' — Giá: ' . format_vnd($postData['price'] ?? 0));
                set_flash('success', 'Đã cập nhật thông tin linh kiện #' . $pid . '.');
            } catch (Exception $e) {
                set_flash('danger', 'Lỗi cập nhật sản phẩm: ' . $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=products');
        }

        if ($action === 'toggle_product') {
            $this->requirePostWithCsrf('/?page=admin&tab=products');
            $pid = (int) ($_POST['product_id'] ?? 0);
            $this->productModel->toggleProductActive($pid);
            $this->logAction($freshUser, 'toggle_product', 'product', (string) $pid, 'Đổi trạng thái ẩn/hiện sản phẩm #' . $pid);
            set_flash('info', 'Đã thay đổi trạng thái kinh doanh của sản phẩm #' . $pid . '.');
            $this->redirect('/?page=admin&tab=products');
        }

        if ($action === 'delete_product') {
            $this->requireSuperAdmin('/?page=admin&tab=products');
            $this->requirePostWithCsrf('/?page=admin&tab=products');
            $pid = (int) ($_POST['product_id'] ?? 0);
            $hardDeleted = $this->productModel->deleteProduct($pid);
            $this->logAction($freshUser, 'delete_product', 'product', (string) $pid, $hardDeleted ? "Xóa vĩnh viễn sản phẩm #{$pid}" : "Ẩn sản phẩm #{$pid} (đã có lịch sử đơn)");
            if ($hardDeleted) {
                set_flash('success', 'Đã xóa vĩnh viễn sản phẩm #' . $pid . '.');
            } else {
                set_flash('warning', 'Sản phẩm #' . $pid . ' đã phát sinh đơn hàng nên được chuyển sang trạng thái Ngừng kinh doanh để bảo toàn lịch sử bảo hành.');
            }
            $this->redirect('/?page=admin&tab=products');
        }

        if ($action === 'create_coupon') {
            $this->requirePostWithCsrf('/?page=admin&tab=coupons');
            try {
                $this->orderModel->createCoupon($_POST);
                $this->logAction($freshUser, 'create_coupon', 'coupon', strtoupper(trim((string) ($_POST['code'] ?? ''))), 'Tạo mã giảm giá mới');
                set_flash('success', 'Đã tạo mã giảm giá mới thành công.');
            } catch (Exception $e) {
                set_flash('danger', 'Lỗi tạo mã giảm giá: ' . $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=coupons');
        }

        if ($action === 'toggle_coupon') {
            $this->requirePostWithCsrf('/?page=admin&tab=coupons');
            $cid = (int) ($_POST['coupon_id'] ?? 0);
            $this->orderModel->toggleCouponActive($cid);
            $this->logAction($freshUser, 'toggle_coupon', 'coupon', (string) $cid, 'Đổi trạng thái bật/tắt coupon #' . $cid);
            set_flash('info', 'Đã đổi trạng thái mã giảm giá.');
            $this->redirect('/?page=admin&tab=coupons');
        }

        if ($action === 'delete_coupon') {
            $this->requireSuperAdmin('/?page=admin&tab=coupons');
            $this->requirePostWithCsrf('/?page=admin&tab=coupons');
            $cid = (int) ($_POST['coupon_id'] ?? 0);
            $this->orderModel->deleteCoupon($cid);
            $this->logAction($freshUser, 'delete_coupon', 'coupon', (string) $cid, 'Xóa mã giảm giá #' . $cid);
            set_flash('success', 'Đã xóa mã giảm giá.');
            $this->redirect('/?page=admin&tab=coupons');
        }

        if ($action === 'toggle_user') {
            $this->requireSuperAdmin('/?page=admin&tab=orders');
            $this->requirePostWithCsrf('/?page=admin&tab=users');
            try {
                $targetUid = (int) ($_POST['user_id'] ?? 0);
                $this->userModel->toggleUserActive($targetUid, $currentAdminId);
                $this->logAction($freshUser, 'toggle_user', 'user', (string) $targetUid, 'Khóa/mở khóa tài khoản #' . $targetUid);
                set_flash('info', 'Đã cập nhật trạng thái hoạt động của tài khoản.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=users');
        }

        if ($action === 'update_user_role') {
            $this->requireSuperAdmin('/?page=admin&tab=orders');
            $this->requirePostWithCsrf('/?page=admin&tab=users');
            try {
                $targetUid = (int) ($_POST['user_id'] ?? 0);
                $newRole = (string) ($_POST['role'] ?? 'customer');
                $this->userModel->updateUserRole($targetUid, $newRole, $currentAdminId);
                $this->logAction($freshUser, 'update_user_role', 'user', (string) $targetUid, "Đổi vai trò tài khoản #{$targetUid} -> {$newRole}");
                set_flash('success', 'Đã cập nhật phân quyền người dùng.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=users');
        }

        if ($action === 'delete_review') {
            $this->requireSuperAdmin('/?page=admin&tab=reviews');
            $this->requirePostWithCsrf('/?page=admin&tab=reviews');
            $rid = (int) ($_POST['review_id'] ?? 0);
            if ($rid > 0) {
                $this->productModel->deleteReview($rid);
                $this->logAction($freshUser, 'delete_review', 'review', (string) $rid, 'Xóa đánh giá sản phẩm #' . $rid);
                set_flash('success', 'Đã xóa đánh giá #' . $rid . '.');
            }
            $this->redirect('/?page=admin&tab=reviews');
        }

        if ($action === 'create_category') {
            $this->requirePostWithCsrf('/?page=admin&tab=taxonomy');
            try {
                $catId = $this->productModel->createCategory($_POST);
                $this->logAction($freshUser, 'create_category', 'category', (string) $catId, 'Thêm danh mục: ' . trim((string) ($_POST['name'] ?? '')));
                set_flash('success', 'Đã thêm danh mục mới thành công.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=taxonomy');
        }

        if ($action === 'delete_category') {
            $this->requireSuperAdmin('/?page=admin&tab=taxonomy');
            $this->requirePostWithCsrf('/?page=admin&tab=taxonomy');
            try {
                $catId = (int) ($_POST['category_id'] ?? 0);
                $this->productModel->deleteCategory($catId);
                $this->logAction($freshUser, 'delete_category', 'category', (string) $catId, 'Xóa danh mục #' . $catId);
                set_flash('success', 'Đã xóa danh mục #' . $catId . '.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=taxonomy');
        }

        if ($action === 'create_brand') {
            $this->requirePostWithCsrf('/?page=admin&tab=taxonomy');
            try {
                $bid = $this->productModel->createBrand($_POST);
                $this->logAction($freshUser, 'create_brand', 'brand', (string) $bid, 'Thêm thương hiệu: ' . trim((string) ($_POST['name'] ?? '')));
                set_flash('success', 'Đã thêm thương hiệu mới thành công.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=taxonomy');
        }

        if ($action === 'delete_brand') {
            $this->requireSuperAdmin('/?page=admin&tab=taxonomy');
            $this->requirePostWithCsrf('/?page=admin&tab=taxonomy');
            try {
                $bid = (int) ($_POST['brand_id'] ?? 0);
                $this->productModel->deleteBrand($bid);
                $this->logAction($freshUser, 'delete_brand', 'brand', (string) $bid, 'Xóa thương hiệu #' . $bid);
                set_flash('success', 'Đã xóa thương hiệu #' . $bid . '.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=taxonomy');
        }

        if ($action === 'update_warranty' && $this->warrantyModel) {
            $this->requirePostWithCsrf('/?page=admin&tab=warranty');
            try {
                $claimId = (int) ($_POST['claim_id'] ?? 0);
                $status = (string) ($_POST['status'] ?? 'received');
                $note = (string) ($_POST['admin_note'] ?? '');
                $this->warrantyModel->updateClaimStatus($claimId, $status, $note);
                $this->logAction($freshUser, 'update_warranty', 'warranty_claim', (string) $claimId, "Cập nhật phiếu BH #{$claimId} -> {$status}");
                set_flash('success', 'Đã cập nhật tiến độ phiếu bảo hành #' . $claimId . '.');
            } catch (Exception $e) {
                set_flash('danger', $e->getMessage());
            }
            $this->redirect('/?page=admin&tab=warranty');
        }

        if ($action === 'export_orders_csv') {
            $this->requireSuperAdmin('/?page=admin&tab=orders');
            $this->logAction($freshUser, 'export_orders_csv', 'order', 'all', 'Xuất file báo cáo CSV toàn bộ đơn hàng');
            $this->exportOrdersCsv();
        }

        if (in_array($tab, ['users', 'audit'], true) && !is_super_admin()) {
            set_flash('warning', 'Khu vực này chỉ dành cho Quản trị viên (Admin).');
            $this->redirect('/?page=admin&tab=orders');
        }

        $editProduct = null;
        if (!empty($_GET['edit_product_id'])) {
            $editProduct = $this->productModel->getProductById((int) $_GET['edit_product_id'], false);
            $tab = 'products';
        }

        $allowedTabs = is_super_admin()
            ? ['orders', 'products', 'taxonomy', 'warranty', 'coupons', 'reviews', 'users', 'audit']
            : ['orders', 'products', 'taxonomy', 'warranty', 'coupons', 'reviews'];
        $activeTab = in_array($tab, $allowedTabs, true) ? $tab : 'orders';
        $super = is_super_admin();

        // Tối ưu hiệu năng: Chỉ chạy COUNT(*) nhẹ cho badge tab và chỉ nạp dữ liệu bảng của đúng tab đang mở
        $this->render('admin', [
            'pageTitle'            => 'Quản Trị Hệ Thống — ' . APP_NAME,
            'activeTab'            => $activeTab,
            'isSuperAdmin'         => $super,
            'tabCounts'            => $this->orderModel->getAdminTabCounts($super),
            'stats'                => $this->orderModel->getDashboardStats($activeTab === 'orders'),
            'allOrders'            => $activeTab === 'orders' ? $this->orderModel->getAllOrders() : [],
            'allProducts'          => $activeTab === 'products' ? $this->productModel->getAllProductsForAdmin() : [],
            'allCoupons'           => $activeTab === 'coupons' ? $this->orderModel->getAllCoupons() : [],
            'allUsers'             => ($activeTab === 'users' && $super) ? $this->userModel->getAllUsers() : [],
            'allReviews'           => $activeTab === 'reviews' ? $this->productModel->getAllReviews() : [],
            'allWarrantyClaims'    => ($activeTab === 'warranty' && $this->warrantyModel) ? $this->warrantyModel->getAllClaimsForAdmin() : [],
            'auditLogs'            => ($activeTab === 'audit' && $super && $this->auditLogModel) ? $this->auditLogModel->getRecent(100) : [],
            'categories'           => $activeTab === 'products' ? $this->productModel->getCategories() : [],
            'brands'               => $activeTab === 'products' ? $this->productModel->getBrands() : [],
            'categoriesWithCounts' => $activeTab === 'taxonomy' ? $this->productModel->getCategoriesWithCounts() : [],
            'brandsWithCounts'     => $activeTab === 'taxonomy' ? $this->productModel->getBrandsWithCounts() : [],
            'editProduct'          => $editProduct,
        ]);
    }

    private function handleImageUpload(): ?string
    {
        if (empty($_FILES['image_file']) || ($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        $file = $_FILES['image_file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Tải ảnh lên thất bại (Mã lỗi: ' . (int) $file['error'] . ').');
        }

        $maxBytes = 3 * 1024 * 1024; // 3MB
        if (($file['size'] ?? 0) > $maxBytes) {
            throw new Exception('Ảnh sản phẩm vượt quá dung lượng tối đa 3MB.');
        }

        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $mime = null;
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']) ?: null;
        } elseif (function_exists('getimagesize')) {
            $imgInfo = @getimagesize($file['tmp_name']);
            $mime = $imgInfo['mime'] ?? null;
        }

        if (!$mime || !isset($allowedMimes[$mime])) {
            throw new Exception('Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WEBP.');
        }

        $uploadDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'products';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new Exception('Không thể tạo thư mục lưu ảnh sản phẩm.');
        }

        $filename = 'prod_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $allowedMimes[$mime];
        $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destPath)) {
            throw new Exception('Không thể lưu tệp ảnh đã tải lên.');
        }

        return '/uploads/products/' . $filename;
    }

    private function exportOrdersCsv(): never
    {
        $orders = $this->orderModel->getAllOrders();
        $filename = 'pcstore_don_hang_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM để Excel mở tiếng Việt không bị lỗi font
        fwrite($out, "\xEF\xBB\xBF");

        $safeCell = static function (mixed $v): string {
            $str = (string) ($v ?? '');
            if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $str;
            }
            return $str;
        };

        fputcsv($out, [
            'Mã đơn hàng',
            'Ngày đặt',
            'Khách hàng',
            'Số điện thoại',
            'Email',
            'Địa chỉ giao hàng',
            'Số sản phẩm',
            'Mã giảm giá',
            'Giảm giá (VND)',
            'Tổng tiền (VND)',
            'Phương thức TT',
            'Mã giao dịch',
            'Trạng thái TT',
            'Trạng thái đơn',
        ]);

        foreach ($orders as $ord) {
            fputcsv($out, [
                $safeCell($ord['order_code']),
                $safeCell($ord['created_at']),
                $safeCell($ord['recipient_name']),
                $safeCell($ord['phone']),
                $safeCell($ord['email']),
                $safeCell($ord['shipping_address']),
                count($ord['items'] ?? []),
                $safeCell($ord['coupon_code'] ?? ''),
                (float) ($ord['discount_amount'] ?? 0),
                (float) ($ord['total_amount'] ?? 0),
                $safeCell(payment_method_label((string) $ord['payment_method'])),
                $safeCell($ord['payment_txn_ref'] ?? ''),
                $safeCell(payment_status_label((string) $ord['payment_status'])),
                $safeCell(order_status_label((string) $ord['order_status'])),
            ]);
        }

        fclose($out);
        exit;
    }
}
