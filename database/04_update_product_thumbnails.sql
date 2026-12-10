-- PCStore.vn - Update product thumbnail paths

SET client_encoding = 'UTF8';

BEGIN;

UPDATE products SET thumbnail = '/uploads/products/CPU-INT-12400F.jpg' WHERE sku = 'CPU-INT-12400F';
UPDATE products SET thumbnail = '/uploads/products/CPU-INT-12100.jpg' WHERE sku = 'CPU-INT-12100';
UPDATE products SET thumbnail = '/uploads/products/CPU-INT-13400F.jpg' WHERE sku = 'CPU-INT-13400F';
UPDATE products SET thumbnail = '/uploads/products/CPU-INT-14600K.jpg' WHERE sku = 'CPU-INT-14600K';
UPDATE products SET thumbnail = '/uploads/products/CPU-AMD-5600.jpg' WHERE sku = 'CPU-AMD-5600';
UPDATE products SET thumbnail = '/uploads/products/CPU-AMD-5600G.jpg' WHERE sku = 'CPU-AMD-5600G';
UPDATE products SET thumbnail = '/uploads/products/CPU-AMD-7600.jpg' WHERE sku = 'CPU-AMD-7600';
UPDATE products SET thumbnail = '/uploads/products/CPU-AMD-7800X3D.jpg' WHERE sku = 'CPU-AMD-7800X3D';
UPDATE products SET thumbnail = '/uploads/products/MB-ASU-H610M-K-D4.jpg' WHERE sku = 'MB-ASU-H610M-K-D4';
UPDATE products SET thumbnail = '/uploads/products/MB-MSI-B760M-BOMBER-D4.jpg' WHERE sku = 'MB-MSI-B760M-BOMBER-D4';
UPDATE products SET thumbnail = '/uploads/products/MB-MSI-B760M-MORTAR-D5.jpg' WHERE sku = 'MB-MSI-B760M-MORTAR-D5';
UPDATE products SET thumbnail = '/uploads/products/MB-ASU-Z790-P-D5.jpg' WHERE sku = 'MB-ASU-Z790-P-D5';
UPDATE products SET thumbnail = '/uploads/products/MB-GIG-B550M-DS3H.jpg' WHERE sku = 'MB-GIG-B550M-DS3H';
UPDATE products SET thumbnail = '/uploads/products/MB-MSI-B650M-GAMING-WIFI.jpg' WHERE sku = 'MB-MSI-B650M-GAMING-WIFI';
UPDATE products SET thumbnail = '/uploads/products/MB-ASU-TUF-B650-PLUS.jpg' WHERE sku = 'MB-ASU-TUF-B650-PLUS';
UPDATE products SET thumbnail = '/uploads/products/RAM-KST-8G-D4-3200.jpg' WHERE sku = 'RAM-KST-8G-D4-3200';
UPDATE products SET thumbnail = '/uploads/products/RAM-COR-16G-D4-3200.jpg' WHERE sku = 'RAM-COR-16G-D4-3200';
UPDATE products SET thumbnail = '/uploads/products/RAM-KST-16G-D5-5600.jpg' WHERE sku = 'RAM-KST-16G-D5-5600';
UPDATE products SET thumbnail = '/uploads/products/RAM-COR-32G-D5-6000-RGB.jpg' WHERE sku = 'RAM-COR-32G-D5-6000-RGB';
UPDATE products SET thumbnail = '/uploads/products/VGA-ASU-RX6600-8G.jpg' WHERE sku = 'VGA-ASU-RX6600-8G';
UPDATE products SET thumbnail = '/uploads/products/VGA-MSI-RTX3060-12G.jpg' WHERE sku = 'VGA-MSI-RTX3060-12G';
UPDATE products SET thumbnail = '/uploads/products/VGA-GIG-RTX4060-8G.jpg' WHERE sku = 'VGA-GIG-RTX4060-8G';
UPDATE products SET thumbnail = '/uploads/products/VGA-ASU-RTX4070S-12G.jpg' WHERE sku = 'VGA-ASU-RTX4070S-12G';
UPDATE products SET thumbnail = '/uploads/products/SSD-KST-NV2-500G.jpg' WHERE sku = 'SSD-KST-NV2-500G';
UPDATE products SET thumbnail = '/uploads/products/SSD-KST-NV2-1TB.jpg' WHERE sku = 'SSD-KST-NV2-1TB';
UPDATE products SET thumbnail = '/uploads/products/SSD-SAM-990PRO-1TB.jpg' WHERE sku = 'SSD-SAM-990PRO-1TB';
UPDATE products SET thumbnail = '/uploads/products/PSU-DPC-PF550.jpg' WHERE sku = 'PSU-DPC-PF550';
UPDATE products SET thumbnail = '/uploads/products/PSU-CM-MWE650-V2.jpg' WHERE sku = 'PSU-CM-MWE650-V2';
UPDATE products SET thumbnail = '/uploads/products/PSU-COR-RM750E-ATX3.jpg' WHERE sku = 'PSU-COR-RM750E-ATX3';
UPDATE products SET thumbnail = '/uploads/products/CASE-DPC-MACUBE110.jpg' WHERE sku = 'CASE-DPC-MACUBE110';
UPDATE products SET thumbnail = '/uploads/products/CASE-MSI-FORGE-112R.jpg' WHERE sku = 'CASE-MSI-FORGE-112R';
UPDATE products SET thumbnail = '/uploads/products/CASE-NZXT-H6-FLOW.jpg' WHERE sku = 'CASE-NZXT-H6-FLOW';
UPDATE products SET thumbnail = '/uploads/products/COOL-DPC-AG400.jpg' WHERE sku = 'COOL-DPC-AG400';
UPDATE products SET thumbnail = '/uploads/products/COOL-DPC-AK620.jpg' WHERE sku = 'COOL-DPC-AK620';
UPDATE products SET thumbnail = '/uploads/products/COOL-CM-ML240L-ARGB.jpg' WHERE sku = 'COOL-CM-ML240L-ARGB';

COMMIT;

-- Kiểm tra kết quả:
SELECT id, sku, thumbnail FROM products ORDER BY id;
