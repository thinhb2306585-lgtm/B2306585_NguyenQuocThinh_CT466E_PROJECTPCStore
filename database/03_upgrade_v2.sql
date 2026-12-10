-- PCStore.vn - Database Migration v2 (wishlists, VNPay refs, warranty_claims, admin_audit_logs)

SET client_encoding = 'UTF8';

-- 1. BẢNG SẢN PHẨM YÊU THÍCH (wishlists)
CREATE TABLE IF NOT EXISTS wishlists (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    product_id INT NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, product_id)
);

CREATE INDEX IF NOT EXISTS idx_wishlists_user ON wishlists(user_id);

-- 2. BỔ SUNG CỘT MÃ GIAO DỊCH & THỜI ĐIỂM THANH TOÁN CHO BẢNG orders (VNPay Sandbox)
ALTER TABLE orders ADD COLUMN IF NOT EXISTS payment_txn_ref VARCHAR(80);
ALTER TABLE orders ADD COLUMN IF NOT EXISTS paid_at TIMESTAMP;

-- 3. BẢNG PHIẾU YÊU CẦU BẢO HÀNH THEO SERIAL (warranty_claims)
CREATE TABLE IF NOT EXISTS warranty_claims (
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

CREATE INDEX IF NOT EXISTS idx_warranty_claims_user ON warranty_claims(user_id);
CREATE INDEX IF NOT EXISTS idx_warranty_claims_order ON warranty_claims(order_id);

DO $$
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM pg_trigger WHERE tgname = 'trg_warranty_claims_updated_at'
    ) THEN
        CREATE TRIGGER trg_warranty_claims_updated_at
        BEFORE UPDATE ON warranty_claims
        FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();
    END IF;
END $$;

-- 4. BẢNG NHẬT KÝ HOẠT ĐỘNG QUẢN TRỊ (admin_audit_logs)
CREATE TABLE IF NOT EXISTS admin_audit_logs (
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

CREATE INDEX IF NOT EXISTS idx_audit_logs_created ON admin_audit_logs(created_at DESC);
