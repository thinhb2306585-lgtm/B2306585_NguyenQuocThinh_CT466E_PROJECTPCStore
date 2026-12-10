-- PCStore.vn - Sample Seed Data (PostgreSQL)

SET client_encoding = 'UTF8';

-- 1. TÀI KHOẢN MẪU (Mật khẩu '123456' mã hóa bcrypt chuẩn PHP password_hash)
INSERT INTO users (full_name, email, password_hash, phone, role) VALUES
('Quản Trị Viên Hệ Thống', 'admin@pcstore.vn', '$2y$12$1d5GsBn2lPXw2Ek/OrmWa.OyaczBY97HMA1zd5wkYRLrUF.8Mixp.', '0901234567', 'admin'),
('Nguyễn Văn Khách', 'khachhang@pcstore.vn', '$2y$12$1d5GsBn2lPXw2Ek/OrmWa.OyaczBY97HMA1zd5wkYRLrUF.8Mixp.', '0987654321', 'customer');

INSERT INTO user_addresses (user_id, recipient_name, phone, province, district, ward, street_address, is_default) VALUES
(2, 'Nguyễn Văn Khách', '0987654321', 'TP. Cần Thơ', 'Quận Ninh Kiều', 'Phường Xuân Khánh', 'Đường 3/2, Khu II Đại học Cần Thơ', TRUE);

-- 2. DANH MỤC 8 NHÓM LINH KIỆN CỐT LÕI CHO PC BUILDER
INSERT INTO categories (id, name, slug, component_type, icon_class, sort_order, spec_schema, description) VALUES
(1, 'Vi xử lý (CPU)', 'cpu-vi-xu-ly', 'cpu', 'bi-cpu', 1, '{"socket": "Socket", "cores": "Số nhân", "threads": "Số luồng", "base_clock": "Xung cơ bản", "boost_clock": "Xung Boost", "igpu": "Đồ họa tích hợp", "platform": "Nền tảng"}', 'Bộ vi xử lý Intel Core & AMD Ryzen chính hãng'),
(2, 'Bo mạch chủ (Mainboard)', 'mainboard-bo-mach-chu', 'mainboard', 'bi-motherboard', 2, '{"socket": "Socket", "chipset": "Chipset", "form_factor": "Kích thước", "ram_type": "Chuẩn RAM", "ram_slots": "Số khe RAM", "max_ram_gb": "RAM tối đa (GB)", "m2_slots": "Khe M.2"}', 'Bo mạch chủ ASUS, MSI, GIGABYTE, ASRock'),
(3, 'Bộ nhớ trong (RAM)', 'ram-bo-nho-trong', 'ram', 'bi-memory', 3, '{"ram_type": "Chuẩn RAM", "capacity_gb": "Dung lượng (GB)", "modules": "Số thanh", "bus_mhz": "Bus (MHz)", "rgb": "Đèn RGB"}', 'RAM PC DDR4, DDR5 hiệu năng cao'),
(4, 'Card màn hình (VGA)', 'vga-card-man-hinh', 'vga', 'bi-gpu-card', 4, '{"gpu_brand": "Chip đồ họa", "vram_gb": "VRAM (GB)", "length_mm": "Chiều dài (mm)", "recommended_psu": "Nguồn khuyến nghị (W)"}', 'Card đồ họa NVIDIA GeForce RTX & AMD Radeon RX'),
(5, 'Ổ cứng (SSD / HDD)', 'ssd-hdd-o-cung', 'storage', 'bi-nvme', 5, '{"storage_type": "Loại ổ cứng", "interface": "Chuẩn giao tiếp", "capacity_gb": "Dung lượng (GB)", "read_speed": "Tốc độ đọc"}', 'Ổ cứng SSD NVMe PCIe Gen 4, SATA III & HDD'),
(6, 'Nguồn máy tính (PSU)', 'psu-nguon-may-tinh', 'psu', 'bi-lightning-charge', 6, '{"wattage": "Công suất thực (W)", "efficiency": "Chuẩn 80 Plus", "modular": "Kiểu dây", "pcie_5_ready": "Chuẩn ATX 3.0 / PCIe 5.0"}', 'Nguồn máy tính công suất thực chuẩn 80 Plus'),
(7, 'Vỏ máy tính (Case)', 'case-vo-may-tinh', 'case', 'bi-pc', 7, '{"supported_mainboard": "Mainboard hỗ trợ", "max_gpu_length_mm": "Chiều dài VGA tối đa (mm)", "max_cooler_height_mm": "Chiều cao tản tối đa (mm)", "supported_radiators": "Radiator AIO hỗ trợ (mm)", "color": "Màu sắc"}', 'Vỏ thùng máy tính Gaming Mid-Tower, Mini-Tower'),
(8, 'Tản nhiệt CPU (Cooler)', 'tan-nhiet-cpu', 'cooler', 'bi-fan', 8, '{"cooler_type": "Loại tản nhiệt", "height_mm": "Chiều cao (mm)", "radiator_size": "Kích thước Rad", "supported_sockets": "Socket hỗ trợ"}', 'Tản nhiệt khí & Tản nhiệt nước AIO');

SELECT setval('categories_id_seq', 8, true);

-- 3. THƯƠNG HIỆU SẢN XUẤT
INSERT INTO brands (id, name, slug, country) VALUES
(1, 'Intel', 'intel', 'USA'),
(2, 'AMD', 'amd', 'USA'),
(3, 'ASUS', 'asus', 'Taiwan'),
(4, 'MSI', 'msi', 'Taiwan'),
(5, 'GIGABYTE', 'gigabyte', 'Taiwan'),
(6, 'Corsair', 'corsair', 'USA'),
(7, 'Kingston', 'kingston', 'USA'),
(8, 'Samsung', 'samsung', 'Korea'),
(9, 'DeepCool', 'deepcool', 'China'),
(10, 'Cooler Master', 'cooler-master', 'Taiwan'),
(11, 'NZXT', 'nzxt', 'USA');

SELECT setval('brands_id_seq', 11, true);

-- 4. SẢN PHẨM LINH KIỆN THỰC TẾ (Đầy đủ thông số JSONB để lọc & kiểm tra tương thích)

-- ==================== NHÓM 1: CPU (category_id = 1) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(1, 1, 'CPU-INT-12400F', 'CPU Intel Core i5-12400F (6 Nhân 12 Luồng, Up to 4.4GHz, LGA1700)', 'cpu-intel-core-i5-12400f', 3190000, 2790000, 25, 36, 65,
 '{"socket": "LGA1700", "platform": "Intel", "cores": 6, "threads": 12, "base_clock": "2.5 GHz", "boost_clock": "4.4 GHz", "igpu": false, "tier": "mid"}',
 'CPU quốc dân cho cấu hình Gaming tầm trung, yêu cầu VGA rời.', '/uploads/products/CPU-INT-12400F.jpg', TRUE),

(1, 1, 'CPU-INT-12100', 'CPU Intel Core i3-12100 (4 Nhân 8 Luồng, Có UHD Graphics 730, LGA1700)', 'cpu-intel-core-i3-12100', 2990000, 2690000, 20, 36, 60,
 '{"socket": "LGA1700", "platform": "Intel", "cores": 4, "threads": 8, "base_clock": "3.3 GHz", "boost_clock": "4.3 GHz", "igpu": true, "tier": "entry"}',
 'Lựa chọn tối ưu cho PC Văn phòng, học tập không cần card rời.', '/uploads/products/CPU-INT-12100.jpg', FALSE),

(1, 1, 'CPU-INT-13400F', 'CPU Intel Core i5-13400F (10 Nhân 16 Luồng, Up to 4.6GHz, LGA1700)', 'cpu-intel-core-i5-13400f', 4890000, 4390000, 18, 36, 65,
 '{"socket": "LGA1700", "platform": "Intel", "cores": 10, "threads": 16, "base_clock": "2.5 GHz", "boost_clock": "4.6 GHz", "igpu": false, "tier": "mid-high"}',
 'Hiệu năng đa nhiệm vượt trội cho cả Gaming lẫn Đồ họa.', '/uploads/products/CPU-INT-13400F.jpg', TRUE),

(1, 1, 'CPU-INT-14600K', 'CPU Intel Core i5-14600K (14 Nhân 20 Luồng, Up to 5.3GHz, LGA1700)', 'cpu-intel-core-i5-14600k', 8290000, 7690000, 10, 36, 125,
 '{"socket": "LGA1700", "platform": "Intel", "cores": 14, "threads": 20, "base_clock": "3.5 GHz", "boost_clock": "5.3 GHz", "igpu": true, "tier": "high"}',
 'Vi xử lý hiệu năng cao cho Gaming AAA 2K và Render chuyên nghiệp.', '/uploads/products/CPU-INT-14600K.jpg', TRUE),

(1, 2, 'CPU-AMD-5600', 'CPU AMD Ryzen 5 5600 (6 Nhân 12 Luồng, Up to 4.4GHz, Socket AM4)', 'cpu-amd-ryzen-5-5600', 3390000, 2890000, 22, 36, 65,
 '{"socket": "AM4", "platform": "AMD", "cores": 6, "threads": 12, "base_clock": "3.5 GHz", "boost_clock": "4.4 GHz", "igpu": false, "tier": "mid"}',
 'Hiệu năng/giá thành cực tốt cho game thủ Esport trên nền tảng AM4.', '/uploads/products/CPU-AMD-5600.jpg', FALSE),

(1, 2, 'CPU-AMD-5600G', 'CPU AMD Ryzen 5 5600G (6 Nhân 12 Luồng, Tích hợp Radeon Vega 7, AM4)', 'cpu-amd-ryzen-5-5600g', 3590000, 3150000, 15, 36, 65,
 '{"socket": "AM4", "platform": "AMD", "cores": 6, "threads": 12, "base_clock": "3.9 GHz", "boost_clock": "4.4 GHz", "igpu": true, "tier": "entry"}',
 'APU tích hợp iGPU mạnh mẽ cho văn phòng & game nhẹ không cần VGA rời.', '/uploads/products/CPU-AMD-5600G.jpg', FALSE),

(1, 2, 'CPU-AMD-7600', 'CPU AMD Ryzen 5 7600 (6 Nhân 12 Luồng, Up to 5.1GHz, Socket AM5)', 'cpu-amd-ryzen-5-7600', 5490000, 4990000, 14, 36, 65,
 '{"socket": "AM5", "platform": "AMD", "cores": 6, "threads": 12, "base_clock": "3.8 GHz", "boost_clock": "5.1 GHz", "igpu": true, "tier": "mid-high"}',
 'Thế hệ Ryzen 7000 kiến trúc Zen 4 chuẩn RAM DDR5 mới nhất.', '/uploads/products/CPU-AMD-7600.jpg', TRUE),

(1, 2, 'CPU-AMD-7800X3D', 'CPU AMD Ryzen 7 7800X3D (8 Nhân 16 Luồng, 3D V-Cache, Socket AM5)', 'cpu-amd-ryzen-7-7800x3d', 11490000, 10690000, 8, 36, 120,
 '{"socket": "AM5", "platform": "AMD", "cores": 8, "threads": 16, "base_clock": "4.2 GHz", "boost_clock": "5.0 GHz", "igpu": true, "tier": "high"}',
 'Vua CPU Gaming hiện nay với bộ nhớ đệm 3D V-Cache 96MB.', '/uploads/products/CPU-AMD-7800X3D.jpg', TRUE);

-- ==================== NHÓM 2: MAINBOARD (category_id = 2) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(2, 3, 'MB-ASU-H610M-K-D4', 'Mainboard ASUS PRIME H610M-K D4 (LGA1700, mATX, 2 khe DDR4)', 'mainboard-asus-prime-h610m-k-d4', 2090000, 1850000, 30, 36, 30,
 '{"socket": "LGA1700", "chipset": "H610", "form_factor": "Micro-ATX", "ram_type": "DDR4", "ram_slots": 2, "max_ram_gb": 64, "m2_slots": 1, "tier": "entry"}',
 'Bo mạch chủ tiết kiệm chi phí cho Core i3/i5 Gen 12-13 dùng RAM DDR4.', '/uploads/products/MB-ASU-H610M-K-D4.jpg', FALSE),

(2, 4, 'MB-MSI-B760M-BOMBER-D4', 'Mainboard MSI B760M BOMBER DDR4 (LGA1700, mATX, 2 khe DDR4)', 'mainboard-msi-b760m-bomber-ddr4', 2890000, 2590000, 20, 36, 35,
 '{"socket": "LGA1700", "chipset": "B760", "form_factor": "Micro-ATX", "ram_type": "DDR4", "ram_slots": 2, "max_ram_gb": 64, "m2_slots": 2, "tier": "mid"}',
 'Bo mạch chủ B760 tầm trung ổn định, tản nhiệt VRM tốt.', '/uploads/products/MB-MSI-B760M-BOMBER-D4.jpg', TRUE),

(2, 4, 'MB-MSI-B760M-MORTAR-D5', 'Mainboard MSI MAG B760M MORTAR WIFI II (LGA1700, mATX, 4 khe DDR5)', 'mainboard-msi-mag-b760m-mortar-wifi-ddr5', 4990000, 4590000, 15, 36, 40,
 '{"socket": "LGA1700", "chipset": "B760", "form_factor": "Micro-ATX", "ram_type": "DDR5", "ram_slots": 4, "max_ram_gb": 192, "m2_slots": 3, "tier": "mid-high"}',
 'Dòng Mortar danh tiếng hỗ trợ RAM DDR5 tốc độ cao, tích hợp Wi-Fi 6E.', '/uploads/products/MB-MSI-B760M-MORTAR-D5.jpg', TRUE),

(2, 3, 'MB-ASU-Z790-P-D5', 'Mainboard ASUS PRIME Z790-P WIFI (LGA1700, ATX, 4 khe DDR5)', 'mainboard-asus-prime-z790-p-wifi-ddr5', 6490000, 5890000, 10, 36, 50,
 '{"socket": "LGA1700", "chipset": "Z790", "form_factor": "ATX", "ram_type": "DDR5", "ram_slots": 4, "max_ram_gb": 192, "m2_slots": 3, "tier": "high"}',
 'Bo mạch chủ Z790 kích thước ATX tiêu chuẩn cho CPU Intel dòng K.', '/uploads/products/MB-ASU-Z790-P-D5.jpg', FALSE),

(2, 5, 'MB-GIG-B550M-DS3H', 'Mainboard GIGABYTE B550M DS3H (Socket AM4, mATX, 4 khe DDR4)', 'mainboard-gigabyte-b550m-ds3h-am4', 2390000, 2150000, 25, 36, 35,
 '{"socket": "AM4", "chipset": "B550", "form_factor": "Micro-ATX", "ram_type": "DDR4", "ram_slots": 4, "max_ram_gb": 128, "m2_slots": 2, "tier": "mid"}',
 'Bo mạch chủ quốc dân cho AMD Ryzen 5000 series.', '/uploads/products/MB-GIG-B550M-DS3H.jpg', FALSE),

(2, 4, 'MB-MSI-B650M-GAMING-WIFI', 'Mainboard MSI B650M GAMING WIFI (Socket AM5, mATX, 2 khe DDR5)', 'mainboard-msi-b650m-gaming-wifi-am5', 3790000, 3490000, 16, 36, 40,
 '{"socket": "AM5", "chipset": "B650", "form_factor": "Micro-ATX", "ram_type": "DDR5", "ram_slots": 2, "max_ram_gb": 96, "m2_slots": 2, "tier": "mid-high"}',
 'Nền tảng AM5 hiện đại hỗ trợ Ryzen 7000/9000 series và RAM DDR5.', '/uploads/products/MB-MSI-B650M-GAMING-WIFI.jpg', TRUE),

(2, 3, 'MB-ASU-TUF-B650-PLUS', 'Mainboard ASUS TUF GAMING B650-PLUS WIFI (Socket AM5, ATX, 4 khe DDR5)', 'mainboard-asus-tuf-gaming-b650-plus-wifi', 5690000, 5190000, 12, 36, 45,
 '{"socket": "AM5", "chipset": "B650", "form_factor": "ATX", "ram_type": "DDR5", "ram_slots": 4, "max_ram_gb": 192, "m2_slots": 3, "tier": "high"}',
 'Chuẩn quân đội TUF Gaming bền bỉ, cấp điện mạnh mẽ cho Ryzen 7 7800X3D.', '/uploads/products/MB-ASU-TUF-B650-PLUS.jpg', FALSE);

-- ==================== NHÓM 3: RAM (category_id = 3) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(3, 7, 'RAM-KST-8G-D4-3200', 'RAM Kingston Fury Beast 8GB (1x8GB) DDR4 3200MHz', 'ram-kingston-fury-beast-8gb-ddr4-3200', 590000, 490000, 50, 36, 5,
 '{"ram_type": "DDR4", "capacity_gb": 8, "modules": 1, "bus_mhz": 3200, "rgb": false, "tier": "entry"}',
 'RAM DDR4 bền bỉ, tương thích mọi cấu hình văn phòng & gaming phổ thông.', '/uploads/products/RAM-KST-8G-D4-3200.jpg', FALSE),

(3, 6, 'RAM-COR-16G-D4-3200', 'RAM Corsair Vengeance LPX 16GB (2x8GB) DDR4 3200MHz', 'ram-corsair-vengeance-lpx-16gb-ddr4-3200', 1190000, 990000, 40, 36, 8,
 '{"ram_type": "DDR4", "capacity_gb": 16, "modules": 2, "bus_mhz": 3200, "rgb": false, "tier": "mid"}',
 'Kit 2 thanh chạy Dual-Channel tối ưu băng thông cho Gaming.', '/uploads/products/RAM-COR-16G-D4-3200.jpg', TRUE),

(3, 7, 'RAM-KST-16G-D5-5600', 'RAM Kingston Fury Beast 16GB (2x8GB) DDR5 5600MHz', 'ram-kingston-fury-beast-16gb-ddr5-5600', 1890000, 1650000, 30, 36, 10,
 '{"ram_type": "DDR5", "capacity_gb": 16, "modules": 2, "bus_mhz": 5600, "rgb": false, "tier": "mid-high"}',
 'Bộ nhớ chuẩn DDR5 thế hệ mới hỗ trợ Intel XMP 3.0 & AMD EXPO.', '/uploads/products/RAM-KST-16G-D5-5600.jpg', FALSE),

(3, 6, 'RAM-COR-32G-D5-6000-RGB', 'RAM Corsair Vengeance RGB 32GB (2x16GB) DDR5 6000MHz', 'ram-corsair-vengeance-rgb-32gb-ddr5-6000', 3490000, 3150000, 20, 36, 12,
 '{"ram_type": "DDR5", "capacity_gb": 32, "modules": 2, "bus_mhz": 6000, "rgb": true, "tier": "high"}',
 'Dung lượng 32GB bus 6000MHz lý tưởng cho Gaming AAA, Stream và Đồ họa 3D.', '/uploads/products/RAM-COR-32G-D5-6000-RGB.jpg', TRUE);

-- ==================== NHÓM 4: CARD ĐỒ HỌA - VGA (category_id = 4) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(4, 3, 'VGA-ASU-RX6600-8G', 'Card màn hình ASUS Dual Radeon RX 6600 8GB GDDR6', 'vga-asus-dual-radeon-rx-6600-8gb', 5490000, 4990000, 18, 36, 132,
 '{"gpu_brand": "AMD", "vram_gb": 8, "length_mm": 243, "recommended_psu": 500, "tier": "entry"}',
 'Ông vua hiệu năng/giá thành ở độ phân giải Full HD 1080p.', '/uploads/products/VGA-ASU-RX6600-8G.jpg', TRUE),

(4, 4, 'VGA-MSI-RTX3060-12G', 'Card màn hình MSI GeForce RTX 3060 VENTUS 2X 12GB OC', 'vga-msi-rtx-3060-ventus-2x-12gb', 7690000, 7190000, 22, 36, 170,
 '{"gpu_brand": "NVIDIA", "vram_gb": 12, "length_mm": 235, "recommended_psu": 550, "tier": "mid"}',
 'Dung lượng VRAM 12GB lớn, cực tốt cho cả Gaming lẫn Render Video/AI.', '/uploads/products/VGA-MSI-RTX3060-12G.jpg', TRUE),

(4, 5, 'VGA-GIG-RTX4060-8G', 'Card màn hình GIGABYTE GeForce RTX 4060 WINDFORCE OC 8GB', 'vga-gigabyte-rtx-4060-windforce-oc-8gb', 8490000, 7890000, 20, 36, 115,
 '{"gpu_brand": "NVIDIA", "vram_gb": 8, "length_mm": 192, "recommended_psu": 550, "tier": "mid-high"}',
 'Kiến trúc Ada Lovelace hỗ trợ DLSS 3 Frame Generation siêu tiết kiệm điện.', '/uploads/products/VGA-GIG-RTX4060-8G.jpg', TRUE),

(4, 3, 'VGA-ASU-RTX4070S-12G', 'Card màn hình ASUS TUF Gaming GeForce RTX 4070 SUPER 12GB GDDR6X', 'vga-asus-tuf-rtx-4070-super-12gb', 18490000, 17290000, 8, 36, 220,
 '{"gpu_brand": "NVIDIA", "vram_gb": 12, "length_mm": 301, "recommended_psu": 650, "tier": "high"}',
 'Chiến mượt mọi tựa game AAA ở độ phân giải 2K/4K Max Settings.', '/uploads/products/VGA-ASU-RTX4070S-12G.jpg', TRUE);

-- ==================== NHÓM 5: Ổ CỨNG SSD/HDD (category_id = 5) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(5, 7, 'SSD-KST-NV2-500G', 'SSD Kingston NV2 500GB M.2 PCIe Gen4 x4 NVMe', 'ssd-kingston-nv2-500gb-nvme', 1090000, 950000, 45, 36, 5,
 '{"storage_type": "SSD NVMe", "interface": "M.2 PCIe 4.0", "capacity_gb": 500, "read_speed": "3500 MB/s", "tier": "entry"}',
 'SSD NVMe tốc độ cao giá mềm cho cấu hình phổ thông.', '/uploads/products/SSD-KST-NV2-500G.jpg', FALSE),

(5, 7, 'SSD-KST-NV2-1TB', 'SSD Kingston NV2 1TB M.2 PCIe Gen4 x4 NVMe', 'ssd-kingston-nv2-1tb-nvme', 1690000, 1490000, 35, 36, 6,
 '{"storage_type": "SSD NVMe", "interface": "M.2 PCIe 4.0", "capacity_gb": 1000, "read_speed": "3500 MB/s", "tier": "mid"}',
 'Dung lượng 1TB thoải mái lưu trữ Windows, phần mềm và nhiều tựa game nặng.', '/uploads/products/SSD-KST-NV2-1TB.jpg', TRUE),

(5, 8, 'SSD-SAM-990PRO-1TB', 'SSD Samsung 990 PRO 1TB M.2 PCIe Gen4 NVMe (Đọc 7450MB/s)', 'ssd-samsung-990-pro-1tb-nvme', 2990000, 2690000, 18, 60, 8,
 '{"storage_type": "SSD NVMe", "interface": "M.2 PCIe 4.0", "capacity_gb": 1000, "read_speed": "7450 MB/s", "tier": "high"}',
 'Đỉnh cao tốc độ PCIe 4.0 dành cho Workstation, dựng phim 4K và Gaming cao cấp.', '/uploads/products/SSD-SAM-990PRO-1TB.jpg', TRUE);

-- ==================== NHÓM 6: NGUỒN MÁY TÍNH - PSU (category_id = 6) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(6, 9, 'PSU-DPC-PF550', 'Nguồn DeepCool PF550 550W (80 Plus Standard)', 'nguon-deepcool-pf550-550w', 950000, 850000, 30, 36, 0,
 '{"wattage": 550, "efficiency": "80 Plus White", "modular": "Non-Modular", "pcie_5_ready": false, "tier": "entry"}',
 'Nguồn công suất thực 550W ổn định cho PC văn phòng và Gaming phổ thông.', '/uploads/products/PSU-DPC-PF550.jpg', FALSE),

(6, 10, 'PSU-CM-MWE650-V2', 'Nguồn Cooler Master MWE 650 Bronze V2 650W (80 Plus Bronze)', 'nguon-cooler-master-mwe-650-bronze-v2', 1590000, 1390000, 25, 60, 0,
 '{"wattage": 650, "efficiency": "80 Plus Bronze", "modular": "Non-Modular", "pcie_5_ready": false, "tier": "mid"}',
 'Nguồn 650W mạch DC-to-DC cân tốt RTX 3060 / RTX 4060.', '/uploads/products/PSU-CM-MWE650-V2.jpg', TRUE),

(6, 6, 'PSU-COR-RM750E-ATX3', 'Nguồn Corsair RM750e 750W 80 Plus Gold (Full Modular, ATX 3.0 PCIe 5.0)', 'nguon-corsair-rm750e-750w-80-plus-gold', 2890000, 2590000, 15, 84, 0,
 '{"wattage": 750, "efficiency": "80 Plus Gold", "modular": "Full Modular", "pcie_5_ready": true, "tier": "high"}',
 'Chuẩn ATX 3.0 đi kèm cáp 12VHPWR sẵn sàng cho RTX 4070 Super / RTX 4080.', '/uploads/products/PSU-COR-RM750E-ATX3.jpg', TRUE);

-- ==================== NHÓM 7: VỎ MÁY TÍNH - CASE (category_id = 7) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(7, 9, 'CASE-DPC-MACUBE110', 'Vỏ Case DeepCool MACUBE 110 Đen (Hỗ trợ mATX/ITX, Kính cường lực)', 'vo-case-deepcool-macube-110-den', 990000, 850000, 20, 12, 0,
 '{"supported_mainboard": ["Micro-ATX", "Mini-ITX"], "max_gpu_length_mm": 320, "max_cooler_height_mm": 160, "supported_radiators": [120, 240], "color": "Đen", "tier": "entry"}',
 'Thiết kế tối giản tinh tế cho các bộ máy Micro-ATX gọn gàng.', '/uploads/products/CASE-DPC-MACUBE110.jpg', FALSE),

(7, 4, 'CASE-MSI-FORGE-112R', 'Vỏ Case MSI MAG FORGE 112R (Mid Tower, Hỗ trợ ATX/mATX, Kèm 4 Fan ARGB)', 'vo-case-msi-mag-forge-112r', 1490000, 1290000, 25, 12, 0,
 '{"supported_mainboard": ["ATX", "Micro-ATX", "Mini-ITX"], "max_gpu_length_mm": 330, "max_cooler_height_mm": 160, "supported_radiators": [120, 240, 280], "color": "Đen", "tier": "mid"}',
 'Mặt lưới thoáng khí kèm sẵn 4 quạt ARGB đồng bộ ánh sáng.', '/uploads/products/CASE-MSI-FORGE-112R.jpg', TRUE),

(7, 11, 'CASE-NZXT-H6-FLOW', 'Vỏ Case NZXT H6 Flow Dual-Chamber (Hỗ trợ ATX/mATX, Kính Panorama)', 'vo-case-nzxt-h6-flow', 2890000, 2590000, 12, 24, 0,
 '{"supported_mainboard": ["ATX", "Micro-ATX", "Mini-ITX"], "max_gpu_length_mm": 365, "max_cooler_height_mm": 163, "supported_radiators": [120, 240, 280, 360], "color": "Trắng/Đen", "tier": "high"}',
 'Case bể cá 2 buồng cao cấp khoe trọn linh kiện bên trong.', '/uploads/products/CASE-NZXT-H6-FLOW.jpg', TRUE);

-- ==================== NHÓM 8: TẢN NHIỆT CPU - COOLER (category_id = 8) ====================
INSERT INTO products (category_id, brand_id, sku, name, slug, price, sale_price, stock_qty, warranty_months, tdp_watts, specs, short_desc, thumbnail, is_featured) VALUES
(8, 9, 'COOL-DPC-AG400', 'Tản nhiệt khí DeepCool AG400 LED (4 ống đồng, Cao 150mm)', 'tan-nhiet-khi-deepcool-ag400', 550000, 450000, 40, 12, 10,
 '{"cooler_type": "Air", "height_mm": 150, "radiator_size": 0, "supported_sockets": ["LGA1700", "AM4", "AM5"], "tier": "entry"}',
 'Tản nhiệt khí quốc dân mát mẻ cho Core i5 và Ryzen 5.', '/uploads/products/COOL-DPC-AG400.jpg', TRUE),

(8, 9, 'COOL-DPC-AK620', 'Tản nhiệt khí DeepCool AK620 Dual Tower (6 ống đồng, Cao 160mm)', 'tan-nhiet-khi-deepcool-ak620', 1490000, 1290000, 18, 24, 15,
 '{"cooler_type": "Air", "height_mm": 160, "radiator_size": 0, "supported_sockets": ["LGA1700", "AM4", "AM5"], "tier": "mid-high"}',
 'Tản khí 2 tháp hiệu năng cao giải nhiệt tới 260W TDP.', '/uploads/products/COOL-DPC-AK620.jpg', FALSE),

(8, 10, 'COOL-CM-ML240L-ARGB', 'Tản nhiệt nước AIO Cooler Master MasterLiquid 240L Core ARGB', 'tan-nhiet-nuoc-cooler-master-240l-core-argb', 1990000, 1750000, 15, 24, 25,
 '{"cooler_type": "AIO", "height_mm": 55, "radiator_size": 240, "supported_sockets": ["LGA1700", "AM4", "AM5"], "tier": "high"}',
 'Tản nhiệt nước AIO 240mm bơm thế hệ mới, làm mát tối ưu cho Core i5-K / Ryzen 7.', '/uploads/products/COOL-CM-ML240L-ARGB.jpg', TRUE);

-- 5. MÃ GIẢM GIÁ (COUPONS)
INSERT INTO coupons (code, description, discount_type, discount_value, min_order_amount, max_discount_amount, max_uses, used_count, expires_at) VALUES
('WELCOME200K', 'Giảm ngay 200.000đ cho đơn hàng từ 5 triệu', 'fixed', 200000, 5000000, 200000, 100, 0, '2027-12-31 23:59:59'),
('BUILDPC5', 'Giảm 5% (tối đa 1.000.000đ) khi Build trọn bộ PC từ 15 triệu', 'percent', 5, 15000000, 1000000, 50, 1, '2027-12-31 23:59:59');

-- 6. ĐÁNH GIÁ SẢN PHẨM MẪU (ID 1 = i5-12400F, ID 22 = GIGABYTE RTX 4060 8GB)
INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
(1, 2, 5, 'CPU i5-12400F chạy rất mát, ghép với RTX 4060 chơi mượt mọi game hiện tại.'),
(22, 2, 5, 'Card RTX 4060 GIGABYTE 3 fan cực êm, ăn ít điện, đóng gói giao hàng cẩn thận.');

-- 7. ĐƠN HÀNG MẪU ĐỂ HIỂN THỊ THỐNG KÊ TRÊN ADMIN DASHBOARD
-- Tổng 7 món = 2.790k + 2.590k + 990k + 7.890k + 950k + 1.390k + 850k = 17.450.000đ
-- Giảm 5% (BUILDPC5) = 872.500đ -> Thanh toán = 16.577.500đ
INSERT INTO orders (order_code, user_id, recipient_name, phone, email, shipping_address, subtotal, discount_amount, coupon_code, total_amount, payment_method, payment_status, order_status, is_full_pc_build, note) VALUES
('ORD-20261117-001', 2, 'Nguyễn Văn Khách', '0987654321', 'khachhang@pcstore.vn', 'Đường 3/2, Phường Xuân Khánh, Quận Ninh Kiều, TP. Cần Thơ', 17450000, 872500, 'BUILDPC5', 16577500, 'bank_transfer', 'paid', 'completed', TRUE, 'Nhờ shop lắp sẵn và đi dây gọn giúp mình.');

INSERT INTO order_items (order_id, product_id, product_sku, product_name, unit_price, quantity, warranty_months, serial_number) VALUES
(1, 1, 'CPU-INT-12400F', 'CPU Intel Core i5-12400F', 2790000, 1, 36, 'SN-INT-882910'),
(1, 10, 'MB-MSI-B760M-BOMBER-D4', 'Mainboard MSI B760M BOMBER DDR4', 2590000, 1, 36, 'SN-MSI-774123'),
(1, 17, 'RAM-COR-16G-D4-3200', 'RAM Corsair Vengeance LPX 16GB DDR4', 990000, 1, 36, 'SN-COR-112098'),
(1, 22, 'VGA-GIG-RTX4060-8G', 'Card màn hình GIGABYTE GeForce RTX 4060 8GB', 7890000, 1, 36, 'SN-GIG-994021'),
(1, 24, 'SSD-KST-NV2-500G', 'SSD Kingston NV2 500GB NVMe', 950000, 1, 36, 'SN-KST-332190'),
(1, 28, 'PSU-CM-MWE650-V2', 'Nguồn Cooler Master MWE 650W', 1390000, 1, 60, 'SN-CM-554012'),
(1, 30, 'CASE-DPC-MACUBE110', 'Vỏ Case DeepCool MACUBE 110', 850000, 1, 12, 'SN-DPC-662011');
