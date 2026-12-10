# PCStore.vn — Website TMĐT Linh kiện Máy tính & Smart PC Builder

Đồ án Niên luận xây dựng hệ thống website thương mại điện tử kinh doanh linh kiện máy tính tích hợp công cụ xây dựng cấu hình PC kiểm tra tương thích phần cứng tự động (**Smart PC Builder**).

## Công nghệ sử dụng
- **Web Server**: Nginx (HTTP/2 + HTTPS TLS 1.2/1.3, HTTP Caching ETag / Last-Modified / Cache-Control, FastCGI)
- **Backend**: PHP 8 (mô hình MVC, Google OAuth 2.0, bảo mật XSS / SQLi / CSRF / IDOR)
- **Cơ sở dữ liệu**: PostgreSQL 16 (JSONB + chỉ mục GIN, Views, Triggers, giao dịch ACID)
- **Frontend**: HTML5, Tailwind CSS, JavaScript, Chart.js

## Chức năng chính
- **Khách hàng**: Đăng nhập Email hoặc Google OAuth 2.0, tìm kiếm & lọc linh kiện theo thông số JSONB, so sánh tối đa 3 sản phẩm, Smart PC Builder (8 nhóm luật tương thích, tính nguồn PSU, Bottleneck), gợi ý cấu hình tự động (Auto-Build), trợ lý tư vấn Chatbot, giỏ hàng & mã giảm giá, thanh toán COD / VietQR / VNPay Sandbox, hóa đơn kiêm phiếu bảo hành A4 (mã Serial S/N), gửi yêu cầu bảo hành RMA, chế độ Sáng / Tối.
- **Quản trị (RBAC `staff` / `admin`)**: Thống kê doanh thu Chart.js, quản lý sản phẩm & thông số JSONB, quản lý đơn hàng (hủy đơn tự hoàn kho, xuất CSV), xử lý RMA, quản lý danh mục / thương hiệu / mã giảm giá / tài khoản và Nhật ký quản trị (Audit Log).

## Cấu trúc dự án
```text
├── app/          # Config, Controllers, Core, Models, Services, Views
├── config/       # Cấu hình Nginx (HTTP/2 + HTTPS, Caching, Security Headers)
├── database/     # Schema SQL (15 bảng) và dữ liệu mẫu
├── public/       # Front Controller, CSS và ảnh sản phẩm
├── storage/      # Thư mục logs và rate-limit
└── .env.example  # Mẫu cấu hình kết nối PostgreSQL & Google OAuth 2.0
```
