<?php

function format_vnd(float|int|string|null $amount): string
{
    $num = (float) ($amount ?? 0);
    return number_format($num, 0, ',', '.') . '₫';
}

function e(?string $str): string
{
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '"/>';
}

function verify_csrf(?string $token): bool
{
    if (empty($token) || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function slugify(string $text): string
{
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y','đ'=>'d',
        'À'=>'a','Á'=>'a','Ạ'=>'a','Ả'=>'a','Ã'=>'a','Â'=>'a','Ầ'=>'a','Ấ'=>'a','Ậ'=>'a','Ẩ'=>'a','Ẫ'=>'a','Ă'=>'a','Ằ'=>'a','Ắ'=>'a','Ặ'=>'a','Ẳ'=>'a','Ẵ'=>'a',
        'È'=>'e','É'=>'e','Ẹ'=>'e','Ẻ'=>'e','Ẽ'=>'e','Ê'=>'e','Ề'=>'e','Ế'=>'e','Ệ'=>'e','Ể'=>'e','Ễ'=>'e',
        'Ì'=>'i','Í'=>'i','Ị'=>'i','Ỉ'=>'i','Ĩ'=>'i',
        'Ò'=>'o','Ó'=>'o','Ọ'=>'o','Ỏ'=>'o','Õ'=>'o','Ô'=>'o','Ồ'=>'o','Ố'=>'o','Ộ'=>'o','Ổ'=>'o','Ỗ'=>'o','Ơ'=>'o','Ờ'=>'o','Ớ'=>'o','Ợ'=>'o','Ở'=>'o','Ỡ'=>'o',
        'Ù'=>'u','Ú'=>'u','Ụ'=>'u','Ủ'=>'u','Ũ'=>'u','Ư'=>'u','Ừ'=>'u','Ứ'=>'u','Ự'=>'u','Ử'=>'u','Ữ'=>'u',
        'Ỳ'=>'y','Ý'=>'y','Ỵ'=>'y','Ỷ'=>'y','Ỹ'=>'y','Đ'=>'d',
    ];
    $ascii = strtr($text, $map);
    $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $ascii), '-'));
    return $slug !== '' ? $slug : 'san-pham';
}

function mask_phone(string $phone): string
{
    $digits = preg_replace('/\s+/', '', $phone);
    $len = strlen($digits);
    if ($len <= 4) {
        return str_repeat('*', $len);
    }
    return substr($digits, 0, 3) . str_repeat('*', max(2, $len - 6)) . substr($digits, -3);
}

function mask_text(string $text): string
{
    $len = mb_strlen($text);
    if ($len <= 8) {
        return '***';
    }
    return mb_substr($text, 0, 6) . ' •••••• ' . mb_substr($text, -6);
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return isset($_SESSION['user']) && in_array($_SESSION['user']['role'], ['admin', 'staff'], true);
}

function is_super_admin(): bool
{
    return isset($_SESSION['user']) && ($_SESSION['user']['role'] ?? '') === 'admin';
}

function cart_count(): int
{
    $cart = $_SESSION['cart'] ?? [];
    $total = 0;
    foreach ($cart as $qty) {
        $total += (int) $qty;
    }
    return $total;
}

function builder_selected_count(): int
{
    return count($_SESSION['pc_build'] ?? []);
}

function compare_count(): int
{
    return count($_SESSION['compare_ids'] ?? []);
}

function spec_label(string $key): string
{
    return match ($key) {
        'socket'               => 'Socket',
        'platform'             => 'Nền tảng',
        'cores'                => 'Số nhân (Cores)',
        'threads'              => 'Số luồng (Threads)',
        'base_clock'           => 'Xung nhịp cơ bản',
        'boost_clock'          => 'Xung nhịp tối đa',
        'igpu'                 => 'Đồ họa tích hợp (iGPU)',
        'ram_support'          => 'Hỗ trợ chuẩn RAM',
        'chipset'              => 'Chipset',
        'form_factor'          => 'Kích thước Mainboard',
        'ram_type'             => 'Chuẩn RAM',
        'ram_slots'            => 'Số khe RAM',
        'max_ram_gb'           => 'RAM tối đa (GB)',
        'm2_slots'             => 'Số khe M.2 NVMe',
        'wifi'                 => 'Wi-Fi tích hợp',
        'capacity_gb'          => 'Dung lượng (GB)',
        'modules'              => 'Số thanh',
        'bus_mhz'              => 'Bus RAM (MHz)',
        'speed_mhz'            => 'Bus RAM (MHz)',
        'rgb'                  => 'Đèn LED RGB',
        'cas_latency'          => 'Độ trễ (CL)',
        'gpu_brand'            => 'Hãng chip đồ họa',
        'vram_gb'              => 'Bộ nhớ VRAM (GB)',
        'memory_type'          => 'Loại bộ nhớ',
        'length_mm'            => 'Chiều dài (mm)',
        'recommended_psu'      => 'Nguồn đề xuất (W)',
        'power_connector'      => 'Cổng cấp nguồn',
        'storage_type'         => 'Loại ổ cứng',
        'interface'            => 'Chuẩn giao tiếp',
        'read_speed'           => 'Tốc độ đọc',
        'read_mb_s'            => 'Tốc độ đọc (MB/s)',
        'write_mb_s'           => 'Tốc độ ghi (MB/s)',
        'wattage'              => 'Công suất thực (W)',
        'efficiency'           => 'Chuẩn hiệu suất',
        'modular'              => 'Thiết kế dây nguồn',
        'pcie_5_ready'         => 'Hỗ trợ PCIe 5.0 / ATX 3.0',
        'supported_mainboard'  => 'Hỗ trợ cỡ Mainboard',
        'max_gpu_length_mm'    => 'Độ dài VGA tối đa (mm)',
        'max_cooler_height_mm' => 'Chiều cao tản khí tối đa (mm)',
        'supported_radiators'  => 'Hỗ trợ Radiator AIO (mm)',
        'color'                => 'Màu sắc',
        'fans_included'        => 'Số quạt đi kèm',
        'cooler_type'          => 'Loại tản nhiệt',
        'height_mm'            => 'Chiều cao (mm)',
        'radiator_size'        => 'Kích thước Radiator (mm)',
        'supported_sockets'    => 'Hỗ trợ Socket',
        'case_type'            => 'Kiểu dáng Case',
        'psu_form_factor'      => 'Chuẩn kích thước nguồn',
        'size_inch'            => 'Kích thước màn hình',
        'resolution'           => 'Độ phân giải',
        'refresh_rate'         => 'Tần số quét',
        'panel'                => 'Tấm nền',
        'screen_type'          => 'Kiểu màn hình',
        'accessory_type'       => 'Loại phụ kiện',
        'connection'           => 'Chuẩn kết nối',
        'tier'                 => 'Phân khúc',
        default                => ucwords(str_replace('_', ' ', $key)),
    };
}

/**
 * Phân nhóm tản nhiệt về 'liquid' (AIO / Custom Water) hoặc 'air' (Tản khí / Thụ động)
 * để kiểm tra kích thước tương thích với vỏ Case chính xác cho mọi phân loại mở rộng.
 */
function cooler_category(array $specs): string
{
    $type = mb_strtolower(trim((string) ($specs['cooler_type'] ?? '')), 'UTF-8');
    $rad = (int) ($specs['radiator_size'] ?? 0);
    if (
        $rad > 0
        || str_contains($type, 'aio')
        || str_contains($type, 'water')
        || str_contains($type, 'liquid')
        || str_contains($type, 'nước')
    ) {
        return 'liquid';
    }
    return 'air';
}

function format_spec_value(mixed $val): string
{
    if (is_bool($val)) {
        return $val ? 'Có' : 'Không';
    }
    if (is_array($val)) {
        return implode(', ', array_map('strval', $val));
    }
    return (string) $val;
}

function order_status_label(string $status): string
{
    return match ($status) {
        'pending'    => 'Chờ xác nhận',
        'confirmed'  => 'Đã xác nhận',
        'assembling' => 'Đang lắp ráp',
        'shipping'   => 'Đang giao hàng',
        'completed'  => 'Hoàn thành',
        'cancelled'  => 'Đã hủy',
        default      => strtoupper($status),
    };
}

function payment_status_label(string $status): string
{
    return match ($status) {
        'unpaid'   => 'Chưa thanh toán',
        'paid'     => 'Đã thanh toán',
        'refunded' => 'Đã hoàn tiền',
        default    => strtoupper($status),
    };
}

function payment_method_label(string $method): string
{
    return match ($method) {
        'cod'           => 'Thanh toán COD',
        'bank_transfer' => 'Chuyển khoản VietQR',
        'vnpay'         => 'VNPay',
        default         => strtoupper($method),
    };
}

function warranty_status_label(string $status): string
{
    return match ($status) {
        'received'   => 'Đã tiếp nhận',
        'inspecting' => 'Đang kiểm tra kỹ thuật',
        'repairing'  => 'Đang sửa chữa / Đổi mới',
        'resolved'   => 'Đã hoàn tất bảo hành',
        'rejected'   => 'Từ chối bảo hành',
        default      => strtoupper($status),
    };
}

function pc_component_slots(): array
{
    return [
        'cpu' => [
            'label'         => 'Vi xử lý (CPU)',
            'short_code'    => 'CPU',
            'material_icon' => 'memory',
            'required'      => true,
        ],
        'mainboard' => [
            'label'         => 'Bo mạch chủ (Mainboard)',
            'short_code'    => 'MAIN',
            'material_icon' => 'developer_board',
            'required'      => true,
        ],
        'ram' => [
            'label'         => 'Bộ nhớ trong (RAM)',
            'short_code'    => 'RAM',
            'material_icon' => 'storage',
            'required'      => true,
        ],
        'vga' => [
            'label'         => 'Card màn hình (VGA)',
            'short_code'    => 'VGA',
            'material_icon' => 'speed',
            'required'      => false,
        ],
        'storage' => [
            'label'         => 'Ổ cứng (SSD / HDD)',
            'short_code'    => 'SSD',
            'material_icon' => 'save',
            'required'      => true,
        ],
        'psu' => [
            'label'         => 'Nguồn máy tính (PSU)',
            'short_code'    => 'PSU',
            'material_icon' => 'power',
            'required'      => true,
        ],
        'case' => [
            'label'         => 'Vỏ máy tính (Case)',
            'short_code'    => 'CASE',
            'material_icon' => 'desktop_windows',
            'required'      => true,
        ],
        'cooler' => [
            'label'         => 'Tản nhiệt CPU (Cooler)',
            'short_code'    => 'COOLER',
            'material_icon' => 'mode_fan',
            'required'      => false,
        ],
    ];
}

function product_image_url(array $product): string
{
    if (!empty($product['thumbnail'])) {
        return $product['thumbnail'];
    }

    // Tự động nhận diện ảnh nội bộ theo mã SKU tại public/uploads/products/<SKU>.(jpg|jpeg|png|webp)
    $sku = trim((string) ($product['sku'] ?? ''));
    if ($sku !== '' && preg_match('/^[A-Za-z0-9\-_]+$/', $sku)) {
        $publicRoot = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public';
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {
            $rel = '/uploads/products/' . $sku . '.' . $ext;
            if (is_file($publicRoot . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                return $rel;
            }
        }
    }

    $type = $product['component_type'] ?? 'cpu';
    $brand = strtolower($product['brand_name'] ?? '');

    return match ($type) {
        'cpu' => str_contains($brand, 'amd')
            ? 'https://lh3.googleusercontent.com/aida-public/AB6AXuCOuN6U3a2JLfROGXfja6K4a__k_Yh__pQ7Jo3v8HvD3otnpbg2pVEiUf_ggrx1AZpgoesOpMxleGYZqehtA-KA5yNHmV9ythyu9mHA0UHIdlHViGNJU27MngIW4QtvDUcS0l3ZgfEsD7edewdrfyIIyYdDTF86BtO9ILAZH3rKO55c4ol_5qxy1qsSmK-YCAsbzwkTRWIMtrJY83H1uSp8MbasTps0q6ccJAyc5w'
            : 'https://lh3.googleusercontent.com/aida-public/AB6AXuAqrAkZnu1yFa3TwWqCcD1ycKVVXhfvpwkGBGtWnq0V4Djpnq77hJkHYsETOOALgQSZ9tFl4xf5VWRTbEadf1AXHQmceOaYV0c5yWAcQ0sZxYNQRQt4rNHymD-V2bPofVsy9hdAods7L2_FRD8s_e2XAKAF_FLt1toE2Qk2oOJ0KKCP0pSs9XsxaABERYyiPsY7EWDr2atHWz9E40MS7cw_5u41Xjq4_2vJraXiww',
        'mainboard' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuA0pKXj8tipPSQ4ijmDTBiB3Q4-AnZ39CUQ8NhSZTd-msZlxulUtB4dfRfFTnDdP580XrWHJCuJe_OSktQStC2DbFSNQsL-1OZrjshIm8deNnq3yMLmeMp1HMleLTh93pIwVoftkz-JR2NAcyZ1Tif7oyPrBqFmZVEX9QLnPmVgZ2CPEoDWBb-h5v4BipI96yEUwl47anDJa07KsO9t-JUaUCqn-uvXZp-dijjI-A',
        'ram' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuBy2fD14bmeTrL86y6Q83qaMzXLVDkorCx-eIrZ1dm4RikIGVIylyKJJHwI0oI2i3o_kvsjYhHIt6_HIrm0uZNTW4eT6eHUepOkCeS_1fnGco_tcdPSKV_-415x_pvTpsApD7s24MIxDwnCUivmDpxvIIWyjxznnBkBxkSID_ysg9f37QMbm7vz4w15G18tsp2prBfcFX8JtchCt56814Y3DC8bXqZcrYxuNhaqow',
        'vga' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuBvxWlAu-rHFoR4qQ9t6tWJMzvpkobDmWYJP1fAWsuGyF1zlhKwo9hSgd1gyPNJKNw-5l4G0HoXeLwrvYUlLb8wcsxN5FPWKlKkxIxD0v4rq-zxkyFKbm1m1nKN9HPCeOkRnsX_RsdX_f2SICVVpHyRbPNoKMWEd8Y-3YIWmsEHWHgPvu0-mv1UCHv6Bjl6l99h7hjoxccu4C1nuEUywkxXpT1bMVhasIZ_cV5MHw',
        'storage' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuAVqUMNeM6rPuDg3ICZ_0wqMBmT2J_YPbllOZUqQkkK7CeDpiDhmd9zptu3TEE_WRwVDCUasFL1SKyediCI7d1KoH3lIMeC_9f5IepvbrvI7NgXf7bo--fx76EW9z7_M0-AfkcuO3ShmoGr3akbhQjqjAjhiRCWFepLY8_FOXqZuI7xktEmJK6iFEngccgCMlLODar0zD1wzEbkChiiZPIk6rPFzELwgEea-OK-nQ',
        'psu' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCcMi-FsVAE3t-62g21rj3I0xADQLWI1uu7Unrs7dNR_Tivb_M4lzwC2570H2cmfVQyssFep8ABQfirG81txXCB8mWMbCRxSYa3PJmq8UvQhO_GKRn-CUwbXm17ARe0_YaT1Q8Dd52ljM4H98KcL8_CGf96jSerH8aaiIHm__J_yWWZXcV46y8uOr_k2Vql_0n65HNQfvM3Ox7Bpb-vcTKnrbp6K-9GWrQ5ZnqufA',
        'case' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuCRlxmhc3KhzPEjNQsP6KOa0nqn3wxo5xltHKqRXXp9n9V1yFcTwNeCcSXfJC-OvDJ9qsJMxC3C6QL2h99isptrgyqY4qegLI8PpEd_Z7qLtk7CmCKWx9WPVZKcnV_NDjpuUGNrKEzuyX4uM_Rh6SSW6KqLwb5hAPqsJTd6yrT2Y1rvk0svoLH5GSvLAcyzXeaGXZShUqMITdNzpxFivIuPTALPbDmiHGY-eE8eRQ',
        'cooler' => 'https://lh3.googleusercontent.com/aida-public/AB6AXuAkidP5q42paEGjrJQcllYSKAEOgEDq20eqFyfN2eOJbywmWhZ5FhTJFhtu0TNjywfegnSH4aOkt4VI9jryx9M0srKNIJ1VjPDkbadEiFUw4bjmMbCYnxzWNTcHDW1vVkG6_PrJ7wFx06QM3GnC_MGRxOGOMWbthPePo83AOIqUvknjRrrHleQUOFjcZR6-rt9mYnvI0GeYVAXdyyF0OaOZeaOfk9Keun9_IBbrDg',
        default => 'https://lh3.googleusercontent.com/aida-public/AB6AXuAqrAkZnu1yFa3TwWqCcD1ycKVVXhfvpwkGBGtWnq0V4Djpnq77hJkHYsETOOALgQSZ9tFl4xf5VWRTbEadf1AXHQmceOaYV0c5yWAcQ0sZxYNQRQt4rNHymD-V2bPofVsy9hdAods7L2_FRD8s_e2XAKAF_FLt1toE2Qk2oOJ0KKCP0pSs9XsxaABERYyiPsY7EWDr2atHWz9E40MS7cw_5u41Xjq4_2vJraXiww',
    };
}
