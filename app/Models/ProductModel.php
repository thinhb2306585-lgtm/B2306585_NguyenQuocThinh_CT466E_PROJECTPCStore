<?php

namespace App\Models;

use App\Config\Database;
use Exception;
use PDO;

class ProductModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function getCategories(): array
    {
        $stmt = $this->db->query('SELECT * FROM categories ORDER BY sort_order ASC, id ASC');
        return $stmt->fetchAll();
    }

    public function getCategoriesWithCounts(): array
    {
        $stmt = $this->db->query(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id
             GROUP BY c.id
             ORDER BY c.sort_order ASC, c.id ASC'
        );
        return $stmt->fetchAll();
    }

    public function createCategory(array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $type = trim((string) ($data['component_type'] ?? 'accessory'));
        $sortOrder = (int) ($data['sort_order'] ?? 10);
        $desc = trim((string) ($data['description'] ?? ''));

        $allowedTypes = ['cpu', 'mainboard', 'ram', 'vga', 'storage', 'psu', 'case', 'cooler', 'monitor', 'accessory'];
        if ($name === '' || !in_array($type, $allowedTypes, true)) {
            throw new Exception('Vui lòng nhập Tên danh mục và chọn Loại linh kiện hợp lệ.');
        }

        $slug = slugify($name) . '-' . random_int(10, 99);
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO categories (name, slug, component_type, sort_order, description)
                 VALUES (:name, :slug, :type, :sort, :desc) RETURNING id'
            );
            $stmt->execute([
                ':name' => $name,
                ':slug' => $slug,
                ':type' => $type,
                ':sort' => $sortOrder,
                ':desc' => $desc,
            ]);
            return (int) $stmt->fetchColumn();
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new Exception('Danh mục hoặc đường dẫn slug đã tồn tại.');
            }
            throw $e;
        }
    }

    public function deleteCategory(int $id): void
    {
        $chk = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $chk->execute([':id' => $id]);
        if ((int) $chk->fetchColumn() > 0) {
            throw new Exception('Không thể xóa danh mục đang chứa sản phẩm. Hãy chuyển sản phẩm sang danh mục khác trước.');
        }
        $stmt = $this->db->prepare('DELETE FROM categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function getBrands(): array
    {
        $stmt = $this->db->query('SELECT * FROM brands ORDER BY name ASC');
        return $stmt->fetchAll();
    }

    public function getBrandsWithCounts(): array
    {
        $stmt = $this->db->query(
            'SELECT b.*, COUNT(p.id) AS product_count
             FROM brands b
             LEFT JOIN products p ON p.brand_id = b.id
             GROUP BY b.id
             ORDER BY b.name ASC'
        );
        return $stmt->fetchAll();
    }

    public function createBrand(array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $country = trim((string) ($data['country'] ?? ''));
        if ($name === '') {
            throw new Exception('Tên thương hiệu không được để trống.');
        }
        $slug = slugify($name);
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO brands (name, slug, country) VALUES (:name, :slug, :country) RETURNING id'
            );
            $stmt->execute([
                ':name'    => $name,
                ':slug'    => $slug,
                ':country' => $country !== '' ? $country : null,
            ]);
            return (int) $stmt->fetchColumn();
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new Exception('Thương hiệu "' . $name . '" đã tồn tại trong hệ thống.');
            }
            throw $e;
        }
    }

    public function deleteBrand(int $id): void
    {
        $chk = $this->db->prepare('SELECT COUNT(*) FROM products WHERE brand_id = :id');
        $chk->execute([':id' => $id]);
        if ((int) $chk->fetchColumn() > 0) {
            throw new Exception('Không thể xóa thương hiệu đang có sản phẩm trong kho.');
        }
        $stmt = $this->db->prepare('DELETE FROM brands WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    // ==================== DANH SÁCH YÊU THÍCH (WISHLIST) ====================
    public function getWishlistIds(int $userId): array
    {
        try {
            $stmt = $this->db->prepare('SELECT product_id FROM wishlists WHERE user_id = :uid ORDER BY created_at DESC');
            $stmt->execute([':uid' => $userId]);
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (\PDOException $e) {
            if ($e->getCode() === '42P01') {
                return [];
            }
            throw $e;
        }
    }

    public function getWishlistProducts(int $userId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT v.*, w.created_at AS wishlisted_at
                 FROM wishlists w
                 JOIN v_product_catalog v ON v.id = w.product_id
                 WHERE w.user_id = :uid AND v.is_active = TRUE
                 ORDER BY w.created_at DESC'
            );
            $stmt->execute([':uid' => $userId]);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$row) {
                $row['specs_arr'] = json_decode($row['specs'] ?? '{}', true) ?: [];
            }
            return $rows;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42P01') {
                return [];
            }
            throw $e;
        }
    }

    public function toggleWishlist(int $userId, int $productId): bool
    {
        try {
            $check = $this->db->prepare('SELECT id FROM wishlists WHERE user_id = :uid AND product_id = :pid LIMIT 1');
            $check->execute([':uid' => $userId, ':pid' => $productId]);
            if ($check->fetch()) {
                $del = $this->db->prepare('DELETE FROM wishlists WHERE user_id = :uid AND product_id = :pid');
                $del->execute([':uid' => $userId, ':pid' => $productId]);
                return false;
            }

            $ins = $this->db->prepare('INSERT INTO wishlists (user_id, product_id) VALUES (:uid, :pid)');
            $ins->execute([':uid' => $userId, ':pid' => $productId]);
            return true;
        } catch (\PDOException $e) {
            if ($e->getCode() === '42P01') {
                throw new Exception('Bảng Yêu thích chưa được khởi tạo trong cơ sở dữ liệu.');
            }
            throw $e;
        }
    }

    private function buildFilterClause(array $filters): array
    {
        $sql = ' WHERE is_active = TRUE';
        $params = [];

        if (!empty($filters['category_id'])) {
            $sql .= ' AND category_id = :category_id';
            $params[':category_id'] = (int) $filters['category_id'];
        }

        if (!empty($filters['component_type'])) {
            $sql .= ' AND component_type = :component_type';
            $params[':component_type'] = $filters['component_type'];
        }

        if (!empty($filters['brand_id'])) {
            $sql .= ' AND brand_id = :brand_id';
            $params[':brand_id'] = (int) $filters['brand_id'];
        }

        if (!empty($filters['exclude_id'])) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = (int) $filters['exclude_id'];
        }

        if (!empty($filters['keyword'])) {
            $kw = '%' . trim((string) $filters['keyword']) . '%';
            $sql .= ' AND (name ILIKE :kw1 OR sku ILIKE :kw2 OR short_desc ILIKE :kw3)';
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
        }

        // Sử dụng toán tử @> (Containment) của PostgreSQL để tận dụng GIN Index (idx_products_specs_gin)
        // Khớp cả CPU/Mainboard (specs.socket) lẫn Tản nhiệt (specs.supported_sockets)
        if (!empty($filters['socket'])) {
            $sock = trim((string) $filters['socket']);
            $sql .= " AND (specs @> jsonb_build_object('socket', CAST(:socket1 AS text)) OR specs @> jsonb_build_object('supported_sockets', jsonb_build_array(CAST(:socket2 AS text))))";
            $params[':socket1'] = $sock;
            $params[':socket2'] = $sock;
        }

        if (!empty($filters['ram_type'])) {
            $sql .= " AND specs @> jsonb_build_object('ram_type', CAST(:ram_type AS text))";
            $params[':ram_type'] = trim((string) $filters['ram_type']);
        }

        if (isset($filters['min_price']) && $filters['min_price'] !== '' && (float) $filters['min_price'] > 0) {
            $sql .= ' AND final_price >= :min_price';
            $params[':min_price'] = (float) $filters['min_price'];
        }

        if (isset($filters['max_price']) && $filters['max_price'] !== '' && (float) $filters['max_price'] > 0) {
            $sql .= ' AND final_price <= :max_price';
            $params[':max_price'] = (float) $filters['max_price'];
        }

        if (!empty($filters['min_psu_wattage'])) {
            $sql .= " AND COALESCE((specs->>'wattage')::int, 0) >= :min_psu_wattage";
            $params[':min_psu_wattage'] = (int) $filters['min_psu_wattage'];
        }

        if (!empty($filters['featured_only'])) {
            $sql .= ' AND is_featured = TRUE';
        }

        if (!empty($filters['in_stock_only'])) {
            $sql .= ' AND stock_qty > 0';
        }

        return [$sql, $params];
    }

    public function countProducts(array $filters = []): int
    {
        [$whereSql, $params] = $this->buildFilterClause($filters);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM v_product_catalog' . $whereSql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function getProducts(array $filters = []): array
    {
        [$whereSql, $params] = $this->buildFilterClause($filters);
        $sql = 'SELECT * FROM v_product_catalog' . $whereSql;

        $sort = $filters['sort'] ?? 'default';
        $sql .= match ($sort) {
            'price_asc'  => ' ORDER BY final_price ASC, id ASC',
            'price_desc' => ' ORDER BY final_price DESC, id ASC',
            default      => ' ORDER BY is_featured DESC, id ASC',
        };

        if (!empty($filters['limit'])) {
            $limit = max(1, min(100, (int) $filters['limit']));
            $offset = max(0, (int) ($filters['offset'] ?? 0));
            $sql .= sprintf(' LIMIT %d OFFSET %d', $limit, $offset);
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as &$row) {
            $row['specs_arr'] = json_decode($row['specs'] ?? '{}', true) ?: [];
        }
        return $rows;
    }

    public function searchSuggestions(string $keyword, int $limit = 6): array
    {
        $clean = trim($keyword);
        if (mb_strlen($clean) < 1) {
            return [];
        }
        return $this->getProducts([
            'keyword' => $clean,
            'sort'    => 'default',
            'limit'   => max(1, min(10, $limit)),
            'offset'  => 0,
        ]);
    }

    /**
     * Gợi ý linh kiện tương thích (tận dụng JSONB GIN index) cho trang chi tiết sản phẩm
     */
    public function getCompatibleSuggestions(array $product, int $limit = 4): array
    {
        $type = $product['component_type'] ?? '';
        $specs = $product['specs_arr'] ?? [];

        if ($type === 'cpu' && !empty($specs['socket'])) {
            return [
                'title'    => 'Mainboard tương thích Socket ' . $specs['socket'],
                'products' => $this->getProducts([
                    'component_type' => 'mainboard',
                    'socket'         => $specs['socket'],
                    'in_stock_only'  => true,
                    'sort'           => 'price_asc',
                    'limit'          => $limit,
                ]),
            ];
        }

        if ($type === 'mainboard' && !empty($specs['socket'])) {
            $cpus = $this->getProducts([
                'component_type' => 'cpu',
                'socket'         => $specs['socket'],
                'in_stock_only'  => true,
                'sort'           => 'price_asc',
                'limit'          => 2,
            ]);
            $rams = !empty($specs['ram_type'])
                ? $this->getProducts([
                    'component_type' => 'ram',
                    'ram_type'       => $specs['ram_type'],
                    'in_stock_only'  => true,
                    'sort'           => 'price_asc',
                    'limit'          => 2,
                ])
                : [];
            return [
                'title'    => 'CPU ' . $specs['socket'] . (!empty($specs['ram_type']) ? ' & RAM ' . $specs['ram_type'] : '') . ' tương thích',
                'products' => array_slice(array_merge($cpus, $rams), 0, $limit),
            ];
        }

        if ($type === 'ram' && !empty($specs['ram_type'])) {
            return [
                'title'    => 'Mainboard hỗ trợ chuẩn RAM ' . $specs['ram_type'],
                'products' => $this->getProducts([
                    'component_type' => 'mainboard',
                    'ram_type'       => $specs['ram_type'],
                    'in_stock_only'  => true,
                    'sort'           => 'price_asc',
                    'limit'          => $limit,
                ]),
            ];
        }

        if ($type === 'vga' && !empty($specs['recommended_psu'])) {
            $minW = (int) $specs['recommended_psu'];
            return [
                'title'    => 'Nguồn máy tính khuyên dùng (từ ' . $minW . 'W)',
                'products' => $this->getProducts([
                    'component_type'  => 'psu',
                    'min_psu_wattage' => $minW,
                    'in_stock_only'   => true,
                    'sort'            => 'price_asc',
                    'limit'           => $limit,
                ]),
            ];
        }

        return [
            'title'    => 'Sản phẩm cùng danh mục',
            'products' => $this->getRelatedProducts((int) $product['category_id'], (int) $product['id'], $limit),
        ];
    }

    public function getRelatedProducts(int $categoryId, int $excludeId, int $limit = 4): array
    {
        return $this->getProducts([
            'category_id' => $categoryId,
            'exclude_id'  => $excludeId,
            'sort'        => 'default',
            'limit'       => $limit,
        ]);
    }

    public function getAllProductsForAdmin(): array
    {
        $stmt = $this->db->query('SELECT * FROM v_product_catalog ORDER BY id DESC');
        $rows = $stmt->fetchAll();
        foreach ($rows as &$row) {
            $row['specs_arr'] = json_decode($row['specs'] ?? '{}', true) ?: [];
        }
        return $rows;
    }

    public function getProductById(int $id, bool $activeOnly = true): ?array
    {
        $sql = 'SELECT * FROM v_product_catalog WHERE id = :id';
        if ($activeOnly) {
            $sql .= ' AND is_active = TRUE';
        }
        $sql .= ' LIMIT 1';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['specs_arr'] = json_decode($row['specs'] ?? '{}', true) ?: [];
        return $row;
    }

    /**
     * Nạp hàng loạt sản phẩm theo danh sách ID bằng 1 câu truy vấn duy nhất (tránh N+1 query)
     */
    public function getProductsByIds(array $ids, bool $activeOnly = true): array
    {
        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn($v) => $v > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
        $sql = "SELECT * FROM v_product_catalog WHERE id IN ($placeholders)";
        if ($activeOnly) {
            $sql .= ' AND is_active = TRUE';
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($cleanIds);
        $rows = $stmt->fetchAll();

        $indexed = [];
        foreach ($rows as $row) {
            $row['specs_arr'] = json_decode($row['specs'] ?? '{}', true) ?: [];
            $indexed[(int) $row['id']] = $row;
        }
        return $indexed;
    }

    public function getAllActiveGroupedByComponent(): array
    {
        $products = $this->getProducts(['sort' => 'price_asc']);
        $grouped = [];
        foreach ($products as $p) {
            if ((int) $p['stock_qty'] <= 0) {
                continue;
            }
            $type = $p['component_type'];
            $grouped[$type][] = $p;
        }
        return $grouped;
    }

    public function getReviews(int $productId): array
    {
        $stmt = $this->db->prepare(
            "SELECT r.*,
                    u.full_name,
                    EXISTS (
                        SELECT 1
                        FROM orders o
                        JOIN order_items oi ON oi.order_id = o.id
                        WHERE o.user_id = r.user_id
                          AND oi.product_id = r.product_id
                          AND o.order_status != 'cancelled'
                    ) AS is_verified_purchase
             FROM reviews r
             JOIN users u ON r.user_id = u.id
             WHERE r.product_id = :pid
             ORDER BY r.created_at DESC"
        );
        $stmt->execute([':pid' => $productId]);
        return $stmt->fetchAll();
    }

    public function getAllReviews(): array
    {
        $stmt = $this->db->query(
            "SELECT r.*,
                    u.full_name,
                    u.email,
                    p.name AS product_name,
                    p.sku AS product_sku,
                    EXISTS (
                        SELECT 1
                        FROM orders o
                        JOIN order_items oi ON oi.order_id = o.id
                        WHERE o.user_id = r.user_id
                          AND oi.product_id = r.product_id
                          AND o.order_status != 'cancelled'
                    ) AS is_verified_purchase
             FROM reviews r
             JOIN users u ON r.user_id = u.id
             JOIN products p ON r.product_id = p.id
             ORDER BY r.created_at DESC"
        );
        return $stmt->fetchAll();
    }

    public function deleteReview(int $reviewId): void
    {
        $stmt = $this->db->prepare('DELETE FROM reviews WHERE id = :id');
        $stmt->execute([':id' => $reviewId]);
    }

    public function addReview(int $productId, int $userId, int $rating, string $comment): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reviews (product_id, user_id, rating, comment) VALUES (:pid, :uid, :rating, :comment)'
        );
        $stmt->execute([
            ':pid'     => $productId,
            ':uid'     => $userId,
            ':rating'  => max(1, min(5, $rating)),
            ':comment' => trim($comment),
        ]);
    }

    private function validateProductPayload(array $data): array
    {
        $sku  = strtoupper(trim((string) ($data['sku'] ?? '')));
        $name = trim((string) ($data['name'] ?? ''));
        $price = (float) ($data['price'] ?? -1);
        $salePrice = isset($data['sale_price']) && $data['sale_price'] !== '' ? (float) $data['sale_price'] : null;
        if ($salePrice === null && isset($data['discount_percent']) && $data['discount_percent'] !== '') {
            $discountPct = (float) $data['discount_percent'];
            if ($discountPct < 0 || $discountPct >= 100) {
                throw new Exception('Phần trăm giảm giá phải nằm trong khoảng 0% đến 99%.');
            }
            if ($discountPct > 0 && $price > 0) {
                $salePrice = round($price * (100 - $discountPct) / 100);
            }
        }
        if ($salePrice !== null && $price > 0 && $salePrice === $price) {
            $salePrice = null;
        }
        $stockQty = (int) ($data['stock_qty'] ?? 0);
        $warranty = (int) ($data['warranty_months'] ?? 36);
        $tdpWatts = max(0, (int) ($data['tdp_watts'] ?? 0));
        $specsRaw = trim((string) ($data['specs_json'] ?? '{}'));
        $thumbnail = isset($data['thumbnail']) ? trim((string) $data['thumbnail']) : null;
        if ($thumbnail === '') {
            $thumbnail = null;
        }
        if ($thumbnail !== null && !preg_match('#^(https?://|/uploads/)#i', $thumbnail)) {
            throw new Exception('Đường dẫn ảnh sản phẩm không hợp lệ (chỉ chấp nhận URL http/https hoặc ảnh tải lên).');
        }

        if ($sku === '' || $name === '') {
            throw new Exception('Mã SKU và Tên linh kiện không được để trống.');
        }
        if ($price < 0) {
            throw new Exception('Giá niêm yết phải lớn hơn hoặc bằng 0.');
        }
        if ($salePrice !== null && ($salePrice < 0 || $salePrice > $price)) {
            throw new Exception('Giá khuyến mãi phải nằm trong khoảng từ 0 đến Giá niêm yết.');
        }
        if ($stockQty < 0) {
            throw new Exception('Số lượng tồn kho không thể nhỏ hơn 0.');
        }
        if ($warranty < 0 || $warranty > 120) {
            throw new Exception('Thời hạn bảo hành phải nằm trong khoảng 0 - 120 tháng.');
        }

        $decodedSpecs = json_decode($specsRaw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($decodedSpecs)) {
            throw new Exception('Thông số kỹ thuật JSONB không đúng định dạng JSON hợp lệ.');
        }

        return [
            'category_id'     => (int) ($data['category_id'] ?? 1),
            'brand_id'        => (int) ($data['brand_id'] ?? 1),
            'sku'             => $sku,
            'name'            => $name,
            'price'           => $price,
            'sale_price'      => $salePrice,
            'stock_qty'       => $stockQty,
            'warranty_months' => $warranty,
            'tdp_watts'       => $tdpWatts,
            'specs_json'      => json_encode($decodedSpecs, JSON_UNESCAPED_UNICODE),
            'short_desc'      => trim((string) ($data['short_desc'] ?? '')),
            'thumbnail'       => $thumbnail,
            'is_featured'     => !empty($data['is_featured']),
        ];
    }

    public function createProduct(array $data): int
    {
        $clean = $this->validateProductPayload($data);
        $slug = slugify($clean['name']) . '-' . random_int(100, 999);

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured)
                 VALUES (:category_id, :brand_id, :sku, :name, :slug, :price, :sale_price, :stock_qty, :warranty_months, :tdp_watts, CAST(:specs AS jsonb), :short_desc, :thumbnail, :is_featured)
                 RETURNING id'
            );
            $stmt->execute([
                ':category_id'     => $clean['category_id'],
                ':brand_id'        => $clean['brand_id'],
                ':sku'             => $clean['sku'],
                ':name'            => $clean['name'],
                ':slug'            => $slug,
                ':price'           => $clean['price'],
                ':sale_price'      => $clean['sale_price'],
                ':stock_qty'       => $clean['stock_qty'],
                ':warranty_months' => $clean['warranty_months'],
                ':tdp_watts'       => $clean['tdp_watts'],
                ':specs'           => $clean['specs_json'],
                ':short_desc'      => $clean['short_desc'],
                ':thumbnail'       => $clean['thumbnail'],
                ':is_featured'     => $clean['is_featured'] ? 'true' : 'false',
            ]);
            return (int) $stmt->fetchColumn();
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new Exception('Mã SKU "' . $clean['sku'] . '" đã tồn tại trong hệ thống.');
            }
            throw $e;
        }
    }

    public function updateProduct(int $id, array $data): void
    {
        $clean = $this->validateProductPayload($data);
        // Ưu tiên checkbox xóa ảnh riêng (trừ khi quản trị viên vừa tải tệp ảnh mới lên)
        if (!empty($data['clear_thumbnail']) && empty($data['_uploaded_thumbnail'])) {
            $updateThumbSql = ', thumbnail = NULL';
        } elseif (array_key_exists('thumbnail', $data) && $clean['thumbnail'] !== null) {
            $updateThumbSql = ', thumbnail = :thumbnail';
        } else {
            $updateThumbSql = '';
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE products
                 SET category_id = :category_id,
                     brand_id = :brand_id,
                     sku = :sku,
                     name = :name,
                     price = :price,
                     sale_price = :sale_price,
                     stock_qty = :stock_qty,
                     warranty_months = :warranty_months,
                     tdp_watts = :tdp_watts,
                     specs = CAST(:specs AS jsonb),
                     short_desc = :short_desc,
                     is_featured = :is_featured'
                . $updateThumbSql
                . ' WHERE id = :id'
            );
            $params = [
                ':category_id'     => $clean['category_id'],
                ':brand_id'        => $clean['brand_id'],
                ':sku'             => $clean['sku'],
                ':name'            => $clean['name'],
                ':price'           => $clean['price'],
                ':sale_price'      => $clean['sale_price'],
                ':stock_qty'       => $clean['stock_qty'],
                ':warranty_months' => $clean['warranty_months'],
                ':tdp_watts'       => $clean['tdp_watts'],
                ':specs'           => $clean['specs_json'],
                ':short_desc'      => $clean['short_desc'],
                ':is_featured'     => $clean['is_featured'] ? 'true' : 'false',
                ':id'              => $id,
            ];
            if (str_contains($updateThumbSql, ':thumbnail')) {
                $params[':thumbnail'] = $clean['thumbnail'];
            }
            $stmt->execute($params);
        } catch (\PDOException $e) {
            if ($e->getCode() === '23505') {
                throw new Exception('Mã SKU "' . $clean['sku'] . '" đã bị trùng với sản phẩm khác.');
            }
            throw $e;
        }
    }

    public function toggleProductActive(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE products SET is_active = NOT is_active WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public function deleteProduct(int $id): bool
    {
        $check = $this->db->prepare('SELECT COUNT(*) FROM order_items WHERE product_id = :id');
        $check->execute([':id' => $id]);
        if ((int) $check->fetchColumn() > 0) {
            // Đã có trong đơn hàng -> chỉ ẩn sản phẩm để bảo toàn lịch sử đơn hàng & bảo hành
            $stmt = $this->db->prepare('UPDATE products SET is_active = FALSE WHERE id = :id');
            $stmt->execute([':id' => $id]);
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return true;
    }
}
