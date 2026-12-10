-- PCStore.vn - PostgreSQL Database Schema (Tables, JSONB GIN Index, Views, Triggers)

SET client_encoding = 'UTF8';

-- Xóa các đối tượng cũ nếu chạy lại script
DROP VIEW IF EXISTS v_product_catalog CASCADE;
DROP VIEW IF EXISTS v_monthly_revenue CASCADE;
DROP TABLE IF EXISTS admin_audit_logs CASCADE;
DROP TABLE IF EXISTS warranty_claims CASCADE;
DROP TABLE IF EXISTS wishlists CASCADE;
DROP TABLE IF EXISTS reviews CASCADE;
DROP TABLE IF EXISTS order_items CASCADE;
DROP TABLE IF EXISTS orders CASCADE;
DROP TABLE IF EXISTS coupons CASCADE;
DROP TABLE IF EXISTS saved_build_items CASCADE;
DROP TABLE IF EXISTS saved_builds CASCADE;
DROP TABLE IF EXISTS product_images CASCADE;
DROP TABLE IF EXISTS products CASCADE;
DROP TABLE IF EXISTS brands CASCADE;
DROP TABLE IF EXISTS categories CASCADE;
DROP TABLE IF EXISTS user_addresses CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- ============================================================================
-- 1. BẢNG NGƯỜI DÙNG (users)
-- ============================================================================
CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    role VARCHAR(20) NOT NULL DEFAULT 'customer' CHECK (role IN ('customer', 'staff', 'admin')),
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 2. BẢNG SỔ ĐỊA CHỈ GIAO HÀNG (user_addresses)
-- ============================================================================
CREATE TABLE user_addresses (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    province VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    ward VARCHAR(100) NOT NULL,
    street_address VARCHAR(255) NOT NULL,
    is_default BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 3. BẢNG DANH MỤC LINH KIỆN (categories)
-- component_type dùng cho Bộ cấu hình PC tự động (cpu, mainboard, ram, vga, storage, psu, case, cooler, accessory)
-- ============================================================================
CREATE TABLE categories (
    id SERIAL PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    slug VARCHAR(150) NOT NULL UNIQUE,
    component_type VARCHAR(30) NOT NULL CHECK (
        component_type IN ('cpu', 'mainboard', 'ram', 'vga', 'storage', 'psu', 'case', 'cooler', 'monitor', 'accessory')
    ),
    icon_class VARCHAR(60) DEFAULT 'bi-cpu',
    sort_order INT NOT NULL DEFAULT 0,
    spec_schema JSONB NOT NULL DEFAULT '{}'::jsonb,
    description TEXT
);

-- ============================================================================
-- 4. BẢNG THƯƠNG HIỆU / HÃNG SẢN XUẤT (brands)
-- ============================================================================
CREATE TABLE brands (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    country VARCHAR(80),
    logo_url VARCHAR(255)
);

-- ============================================================================
-- 5. BẢNG SẢN PHẨM LINH KIỆN (products)
-- Sử dụng cột specs kiểu JSONB để lưu trữ thông số kỹ thuật chuyên sâu phục vụ
-- lọc sản phẩm và kiểm tra tính tương thích tự động trong PC Builder.
-- ============================================================================
CREATE TABLE products (
    id SERIAL PRIMARY KEY,
    category_id INT NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    brand_id INT NOT NULL REFERENCES brands(id) ON DELETE RESTRICT,
    sku VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    price NUMERIC(14, 0) NOT NULL CHECK (price >= 0),
    sale_price NUMERIC(14, 0) CHECK (sale_price IS NULL OR (sale_price >= 0 AND sale_price <= price)),
    stock_qty INT NOT NULL DEFAULT 0 CHECK (stock_qty >= 0),
    warranty_months INT NOT NULL DEFAULT 36,
    tdp_watts INT NOT NULL DEFAULT 0,
    specs JSONB NOT NULL DEFAULT '{}'::jsonb,
    short_desc VARCHAR(500),
    description TEXT,
    thumbnail VARCHAR(255),
    is_featured BOOLEAN NOT NULL DEFAULT FALSE,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Đánh chỉ mục GIN trên cột JSONB specs giúp truy vấn thông số kỹ thuật siêu tốc
CREATE INDEX idx_products_specs_gin ON products USING GIN (specs);
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_brand ON products(brand_id);
CREATE INDEX idx_products_price ON products(price);

-- ============================================================================
-- 6. BẢNG HÌNH ẢNH PHỤ CỦA SẢN PHẨM (product_images)
-- ============================================================================
CREATE TABLE product_images (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    image_url VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0
);

-- ============================================================================
-- 7. BẢNG CẤU HÌNH PC ĐÃ LƯU / CHIA SẺ (saved_builds)
-- ============================================================================
CREATE TABLE saved_builds (
    id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users(id) ON DELETE SET NULL,
    share_code VARCHAR(32) NOT NULL UNIQUE,
    title VARCHAR(200) NOT NULL,
    purpose VARCHAR(50) DEFAULT 'gaming',
    total_price NUMERIC(14, 0) NOT NULL DEFAULT 0,
    estimated_wattage INT NOT NULL DEFAULT 0,
    compatibility_status VARCHAR(30) NOT NULL DEFAULT 'compatible',
    notes TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 8. BẢNG CHI TIẾT LINH KIỆN TRONG BỘ CẤU HÌNH (saved_build_items)
-- ============================================================================
CREATE TABLE saved_build_items (
    id SERIAL PRIMARY KEY,
    build_id INT NOT NULL REFERENCES saved_builds(id) ON DELETE CASCADE,
    component_type VARCHAR(30) NOT NULL,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    quantity INT NOT NULL DEFAULT 1 CHECK (quantity > 0)
);

-- ============================================================================
-- 9. BẢNG MÃ GIẢM GIÁ / KHUYẾN MÃI (coupons)
-- ============================================================================
CREATE TABLE coupons (
    id SERIAL PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    description VARCHAR(255),
    discount_type VARCHAR(20) NOT NULL CHECK (discount_type IN ('percent', 'fixed')),
    discount_value NUMERIC(14, 0) NOT NULL CHECK (discount_value > 0),
    min_order_amount NUMERIC(14, 0) NOT NULL DEFAULT 0,
    max_discount_amount NUMERIC(14, 0),
    max_uses INT NOT NULL DEFAULT 100 CHECK (max_uses > 0),
    used_count INT NOT NULL DEFAULT 0 CHECK (used_count >= 0 AND used_count <= max_uses),
    expires_at TIMESTAMP,
    is_active BOOLEAN NOT NULL DEFAULT TRUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 10. BẢNG ĐƠN HÀNG (orders)
-- ============================================================================
CREATE TABLE orders (
    id SERIAL PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT REFERENCES users(id) ON DELETE SET NULL,
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    email VARCHAR(150),
    shipping_address TEXT NOT NULL,
    subtotal NUMERIC(14, 0) NOT NULL DEFAULT 0,
    discount_amount NUMERIC(14, 0) NOT NULL DEFAULT 0,
    coupon_code VARCHAR(40),
    total_amount NUMERIC(14, 0) NOT NULL DEFAULT 0,
    payment_method VARCHAR(30) NOT NULL DEFAULT 'cod' CHECK (payment_method IN ('cod', 'bank_transfer', 'vnpay')),
    payment_status VARCHAR(30) NOT NULL DEFAULT 'unpaid' CHECK (payment_status IN ('unpaid', 'paid', 'refunded')),
    payment_txn_ref VARCHAR(80),
    paid_at TIMESTAMP,
    order_status VARCHAR(30) NOT NULL DEFAULT 'pending' CHECK (
        order_status IN ('pending', 'confirmed', 'assembling', 'shipping', 'completed', 'cancelled')
    ),
    is_full_pc_build BOOLEAN NOT NULL DEFAULT FALSE,
    note TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 11. BẢNG CHI TIẾT ĐƠN HÀNG (order_items)
-- ============================================================================
CREATE TABLE order_items (
    id SERIAL PRIMARY KEY,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INT REFERENCES products(id) ON DELETE SET NULL,
    product_sku VARCHAR(60) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    unit_price NUMERIC(14, 0) NOT NULL,
    quantity INT NOT NULL CHECK (quantity > 0),
    warranty_months INT NOT NULL DEFAULT 36,
    serial_number VARCHAR(120)
);

-- ============================================================================
-- 12. BẢNG ĐÁNH GIÁ & NHẬN XÉT SẢN PHẨM (reviews)
-- ============================================================================
CREATE TABLE reviews (
    id SERIAL PRIMARY KEY,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ============================================================================
-- 13. BẢNG SẢN PHẨM YÊU THÍCH (wishlists)
-- ============================================================================
CREATE TABLE wishlists (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, product_id)
);
CREATE INDEX idx_wishlists_user ON wishlists(user_id);

-- ============================================================================
-- 14. BẢNG PHIẾU YÊU CẦU BẢO HÀNH RMA THEO SERIAL (warranty_claims)
-- ============================================================================
CREATE TABLE warranty_claims (
    id SERIAL PRIMARY KEY,
    claim_code VARCHAR(32) NOT NULL UNIQUE,
    order_id INT NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    order_item_id INT NOT NULL REFERENCES order_items(id) ON DELETE CASCADE,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    serial_number VARCHAR(120) NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    issue_description TEXT NOT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'received' CHECK (
        status IN ('received', 'inspecting', 'repairing', 'resolved', 'rejected')
    ),
    admin_note TEXT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_warranty_claims_user ON warranty_claims(user_id);
CREATE INDEX idx_warranty_claims_order ON warranty_claims(order_id);

-- ============================================================================
-- 15. BẢNG NHẬT KÝ HOẠT ĐỘNG QUẢN TRỊ (admin_audit_logs)
-- ============================================================================
CREATE TABLE admin_audit_logs (
    id SERIAL PRIMARY KEY,
    actor_id INT REFERENCES users(id) ON DELETE SET NULL,
    actor_email VARCHAR(150) NOT NULL,
    actor_role VARCHAR(20) NOT NULL,
    action VARCHAR(80) NOT NULL,
    target_type VARCHAR(50) NOT NULL,
    target_id VARCHAR(60),
    details TEXT,
    ip_address VARCHAR(64),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_audit_logs_created ON admin_audit_logs(created_at DESC);

-- ============================================================================
-- TRIGGER TỰ ĐỘNG CẬP NHẬT updated_at KHI CHỈNH SỬA DỮ LIỆU
-- ============================================================================
CREATE OR REPLACE FUNCTION fn_set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_users_updated_at
BEFORE UPDATE ON users
FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_products_updated_at
BEFORE UPDATE ON products
FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_orders_updated_at
BEFORE UPDATE ON orders
FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

CREATE TRIGGER trg_warranty_claims_updated_at
BEFORE UPDATE ON warranty_claims
FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

-- ============================================================================
-- VIEW 1: DANH MỤC SẢN PHẨM ĐẦY ĐỦ (KÈM TÊN DANH MỤC, HÃNG, GIÁ BÁN THỰC TẾ)
-- ============================================================================
CREATE OR REPLACE VIEW v_product_catalog AS
SELECT 
    p.id,
    p.sku,
    p.name,
    p.slug,
    p.category_id,
    c.name AS category_name,
    c.slug AS category_slug,
    c.component_type,
    p.brand_id,
    b.name AS brand_name,
    p.price,
    p.sale_price,
    COALESCE(p.sale_price, p.price) AS final_price,
    CASE 
        WHEN p.sale_price IS NOT NULL AND p.price > 0 AND p.sale_price < p.price
        THEN ROUND(((p.price - p.sale_price) / p.price) * 100)
        ELSE 0 
    END AS discount_percent,
    p.stock_qty,
    p.warranty_months,
    p.tdp_watts,
    p.specs,
    p.short_desc,
    p.description,
    p.thumbnail,
    p.is_featured,
    p.is_active,
    COALESCE((SELECT ROUND(AVG(r.rating)::numeric, 1) FROM reviews r WHERE r.product_id = p.id), 5.0) AS avg_rating,
    (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS review_count
FROM products p
JOIN categories c ON p.category_id = c.id
JOIN brands b ON p.brand_id = b.id;

-- ============================================================================
-- VIEW 2: THỐNG KÊ DOANH THU THEO THÁNG (PHỤC VỤ ADMIN DASHBOARD)
-- ============================================================================
CREATE OR REPLACE VIEW v_monthly_revenue AS
SELECT 
    TO_CHAR(created_at, 'YYYY-MM') AS revenue_month,
    COUNT(id) AS total_orders,
    SUM(CASE WHEN order_status != 'cancelled' THEN total_amount ELSE 0 END) AS net_revenue
FROM orders
GROUP BY TO_CHAR(created_at, 'YYYY-MM')
ORDER BY revenue_month DESC;
