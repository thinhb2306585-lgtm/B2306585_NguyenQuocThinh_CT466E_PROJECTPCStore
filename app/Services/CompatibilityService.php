<?php

namespace App\Services;

class CompatibilityService
{
    /**
     * Phân tích toàn bộ bộ cấu hình hiện tại và trả về:
     * - is_compatible (bool)
     * - errors (Lỗi xung đột phần cứng nghiêm trọng)
     * - warnings (Cảnh báo tối ưu hiệu năng / công suất nguồn / iGPU)
     * - total_price, total_tdp, recommended_psu, selected_psu_wattage, part_count
     */
    public function evaluateBuild(array $buildItems): array
    {
        $errors = [];
        $warnings = [];
        $totalPrice = 0.0;
        $componentTdp = 0;

        $parts = [];
        $quantities = [];

        foreach ($buildItems as $slot => $item) {
            if (!$item || empty($item['product'])) {
                continue;
            }
            $product = $item['product'];
            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $product['specs_arr'] = is_string($product['specs'] ?? null)
                ? (json_decode($product['specs'], true) ?: [])
                : ($product['specs_arr'] ?? $product['specs'] ?? []);

            $unitPrice = (float) ($product['final_price'] ?? $product['sale_price'] ?? $product['price'] ?? 0);
            $totalPrice += $unitPrice * $qty;
            $componentTdp += ((int) ($product['tdp_watts'] ?? 0)) * $qty;

            $parts[$slot] = $product;
            $quantities[$slot] = $qty;
        }

        $partCount = count($parts);
        if ($partCount === 0) {
            return [
                'is_compatible'        => true,
                'errors'               => [],
                'warnings'             => [],
                'total_price'          => 0.0,
                'total_tdp'            => 0,
                'recommended_psu'      => 0,
                'selected_psu_wattage' => 0,
                'part_count'           => 0,
                'performance'          => null,
            ];
        }

        // Điện năng tiêu thụ cơ bản cho quạt hệ thống, thiết bị ngoại vi, LED RGB
        $totalTdp = 45 + $componentTdp;

        $cpu       = $parts['cpu'] ?? null;
        $mainboard = $parts['mainboard'] ?? null;
        $ram       = $parts['ram'] ?? null;
        $vga       = $parts['vga'] ?? null;
        $storage   = $parts['storage'] ?? null;
        $psu       = $parts['psu'] ?? null;
        $case      = $parts['case'] ?? null;
        $cooler    = $parts['cooler'] ?? null;

        // 1. Kiểm tra CPU <-> Mainboard (Socket & Chipset VRM)
        if ($cpu && $mainboard) {
            $cpuSocket = $cpu['specs_arr']['socket'] ?? '';
            $mbSocket  = $mainboard['specs_arr']['socket'] ?? '';
            if ($cpuSocket && $mbSocket && $cpuSocket !== $mbSocket) {
                $errors[] = sprintf(
                    'Xung đột Socket: CPU (%s) sử dụng socket %s nhưng Mainboard (%s) dùng socket %s.',
                    $cpu['name'],
                    $cpuSocket,
                    $mainboard['name'],
                    $mbSocket
                );
            }

            $chipset = strtoupper((string) ($mainboard['specs_arr']['chipset'] ?? ''));
            if ($chipset === 'H610' && ((int) ($cpu['tdp_watts'] ?? 0) >= 120 || str_contains(strtoupper($cpu['sku'] ?? ''), 'K'))) {
                $warnings[] = sprintf(
                    'Cảnh báo VRM: CPU hiệu năng cao (%s, TDP %dW) ghép với Mainboard chipset %s có thể bị bóp xung khi tải nặng. Khuyên dùng Mainboard B760 hoặc Z790.',
                    $cpu['name'],
                    (int) $cpu['tdp_watts'],
                    $chipset
                );
            }
        }

        // 2. Kiểm tra Mainboard <-> RAM (Chuẩn DDR4/DDR5, số khe cắm, dung lượng tối đa)
        if ($mainboard && $ram) {
            $mbRamType = $mainboard['specs_arr']['ram_type'] ?? '';
            $ramType   = $ram['specs_arr']['ram_type'] ?? '';
            if ($mbRamType && $ramType && $mbRamType !== $ramType) {
                $errors[] = sprintf(
                    'Xung đột chuẩn RAM: Mainboard hỗ trợ %s nhưng RAM đã chọn là chuẩn %s.',
                    $mbRamType,
                    $ramType
                );
            }

            $ramQty        = $quantities['ram'] ?? 1;
            $mbSlots       = (int) ($mainboard['specs_arr']['ram_slots'] ?? 4);
            $ramModules    = ((int) ($ram['specs_arr']['modules'] ?? 1)) * $ramQty;
            $mbMaxRamGb    = (int) ($mainboard['specs_arr']['max_ram_gb'] ?? 256);
            $ramCapacityGb = ((int) ($ram['specs_arr']['capacity_gb'] ?? 0)) * $ramQty;

            if ($ramModules > $mbSlots) {
                $errors[] = sprintf(
                    'Không đủ khe cắm RAM: Tổng số thanh RAM là %d thanh nhưng Mainboard chỉ có %d khe RAM.',
                    $ramModules,
                    $mbSlots
                );
            }

            if ($ramCapacityGb > 0 && $ramCapacityGb > $mbMaxRamGb) {
                $errors[] = sprintf(
                    'Vượt dung lượng RAM tối đa: Tổng dung lượng RAM (%dGB) vượt quá giới hạn Mainboard hỗ trợ (%dGB).',
                    $ramCapacityGb,
                    $mbMaxRamGb
                );
            }
        }

        // 3. Kiểm tra Mainboard <-> Case (Kích thước ATX / Micro-ATX / Mini-ITX)
        if ($mainboard && $case) {
            $mbForm = $mainboard['specs_arr']['form_factor'] ?? '';
            $supportedForms = $case['specs_arr']['supported_mainboard'] ?? [];
            if ($mbForm && is_array($supportedForms) && !empty($supportedForms) && !in_array($mbForm, $supportedForms, true)) {
                $errors[] = sprintf(
                    'Không vừa vỏ Case: Mainboard chuẩn %s không lắp vừa Case %s (chỉ hỗ trợ: %s).',
                    $mbForm,
                    $case['name'],
                    implode(', ', $supportedForms)
                );
            }
        }

        // 4. Kiểm tra chiều dài VGA <-> Case
        if ($vga && $case) {
            $vgaLength = (int) ($vga['specs_arr']['length_mm'] ?? 0);
            $maxGpuLen = (int) ($case['specs_arr']['max_gpu_length_mm'] ?? 999);
            if ($vgaLength > 0 && $vgaLength > $maxGpuLen) {
                $errors[] = sprintf(
                    'Cấn kích thước VGA: Card màn hình dài %dmm vượt quá chiều dài tối đa của Case (%dmm).',
                    $vgaLength,
                    $maxGpuLen
                );
            }
        }

        // 5. Kiểm tra Ổ cứng M.2 NVMe <-> Khe M.2 của Mainboard
        if ($storage && $mainboard) {
            $storageInterface = strtoupper((string) ($storage['specs_arr']['interface'] ?? ''));
            $m2Slots = (int) ($mainboard['specs_arr']['m2_slots'] ?? 1);
            $storageQty = $quantities['storage'] ?? 1;
            if (str_contains($storageInterface, 'M.2') && $storageQty > $m2Slots) {
                $errors[] = sprintf(
                    'Không đủ khe M.2: Cần %d khe M.2 nhưng Mainboard %s chỉ có %d khe M.2.',
                    $storageQty,
                    $mainboard['name'],
                    $m2Slots
                );
            }
        }

        // 6. Kiểm tra Tản nhiệt CPU <-> Socket CPU & Case (Cả tản khí Air lẫn tản nước AIO)
        if ($cooler && $cpu) {
            $cpuSocket = $cpu['specs_arr']['socket'] ?? '';
            $supportedSockets = $cooler['specs_arr']['supported_sockets'] ?? [];
            if ($cpuSocket && is_array($supportedSockets) && !empty($supportedSockets) && !in_array($cpuSocket, $supportedSockets, true)) {
                $errors[] = sprintf(
                    'Tản nhiệt không hỗ trợ Socket %s của CPU.',
                    $cpuSocket
                );
            }
        }

        if ($cooler && $case) {
            $coolerCat = cooler_category($cooler['specs_arr']);
            if ($coolerCat === 'air') {
                $coolerHeight = (int) ($cooler['specs_arr']['height_mm'] ?? 0);
                $maxCoolerHeight = (int) ($case['specs_arr']['max_cooler_height_mm'] ?? 999);
                if ($coolerHeight > $maxCoolerHeight) {
                    $errors[] = sprintf(
                        'Tản nhiệt khí cao %dmm vượt quá giới hạn nắp hông của Case (%dmm).',
                        $coolerHeight,
                        $maxCoolerHeight
                    );
                }
            } else {
                $radSize = (int) ($cooler['specs_arr']['radiator_size'] ?? 0);
                $supportedRads = $case['specs_arr']['supported_radiators'] ?? [];
                if ($radSize > 0 && is_array($supportedRads) && !empty($supportedRads) && !in_array($radSize, $supportedRads, false)) {
                    $errors[] = sprintf(
                        'Case không hỗ trợ Radiator tản nước %dmm (Case chỉ hỗ trợ: %smm).',
                        $radSize,
                        implode('/', $supportedRads)
                    );
                }
            }
        }

        // 7. Kiểm tra CPU không có iGPU khi chưa chọn VGA rời
        if ($cpu && !$vga) {
            $hasIgpu = (bool) ($cpu['specs_arr']['igpu'] ?? true);
            if (!$hasIgpu) {
                $warnings[] = sprintf(
                    'Lưu ý xuất hình: %s không tích hợp đồ họa (iGPU). Bạn bắt buộc phải chọn thêm Card màn hình rời (VGA) để máy xuất hình.',
                    $cpu['name']
                );
            }
        }

        // 8. Tính công suất nguồn khuyến nghị & kiểm tra PSU + chuẩn PCIe 5.0
        $vgaRecPsu = (int) ($vga['specs_arr']['recommended_psu'] ?? 0);
        $calculatedPsu = (int) (ceil(($totalTdp * 1.3 + 80) / 50) * 50);
        $recommendedPsu = max(400, $vgaRecPsu, $calculatedPsu);
        $selectedPsuWattage = (int) ($psu['specs_arr']['wattage'] ?? 0);

        if ($psu && $selectedPsuWattage > 0) {
            if ($selectedPsuWattage < $totalTdp + 50) {
                $errors[] = sprintf(
                    'Thiếu công suất nguồn nghiêm trọng: Bộ nguồn %dW không đủ cấp điện cho hệ thống (Tổng TDP ước tính %dW, khuyến nghị từ %dW).',
                    $selectedPsuWattage,
                    $totalTdp,
                    $recommendedPsu
                );
            } elseif ($selectedPsuWattage < $recommendedPsu) {
                $warnings[] = sprintf(
                    'Cảnh báo công suất nguồn: Nguồn đang chọn (%dW) thấp hơn mức khuyến nghị an toàn (%dW) cho cấu hình này.',
                    $selectedPsuWattage,
                    $recommendedPsu
                );
            }

            if ($vga && (int) ($vga['tdp_watts'] ?? 0) >= 200 && empty($psu['specs_arr']['pcie_5_ready'])) {
                $warnings[] = 'Gợi ý dây nguồn: Card đồ họa cao cấp (>= 200W) nên ưu tiên bộ nguồn chuẩn ATX 3.0 / PCIe 5.0 (cáp 12VHPWR) để ổn định điện áp hơn.';
            }
        }

        return [
            'is_compatible'        => empty($errors),
            'errors'               => $errors,
            'warnings'             => $warnings,
            'total_price'          => $totalPrice,
            'total_tdp'            => $totalTdp,
            'recommended_psu'      => $recommendedPsu,
            'selected_psu_wattage' => $selectedPsuWattage,
            'part_count'           => $partCount,
            'performance'          => $this->evaluatePerformanceBalance($cpu, $vga),
        ];
    }

    /**
     * Đánh giá mức độ cân bằng CPU - VGA (Bottleneck) & độ phân giải phù hợp
     */
    public function evaluatePerformanceBalance(?array $cpu, ?array $vga): ?array
    {
        if (!$cpu) {
            return null;
        }

        $cpuScore = $this->scoreCpu($cpu);

        if (!$vga) {
            $hasIgpu = (bool) ($cpu['specs_arr']['igpu'] ?? true);
            return [
                'cpu_score'         => $cpuScore,
                'vga_score'         => $hasIgpu ? 15 : 0,
                'bottleneck_pct'    => 0,
                'status'            => $hasIgpu ? 'Cấu hình Văn phòng / Học tập (iGPU)' : 'Cần bổ sung Card màn hình rời (VGA)',
                'tone'              => $hasIgpu ? 'info' : 'warning',
                'target_resolution' => $hasIgpu ? '1080p Văn phòng / Media / Game nhẹ' : 'Chưa thể xuất hình',
                'advice'            => $hasIgpu
                    ? 'Đồ họa tích hợp đủ mượt cho tác vụ văn phòng, học tập, lập trình cơ bản và xem phim 4K.'
                    : 'CPU này không có nhân đồ họa tích hợp, bạn cần chọn thêm VGA rời.',
                'fps_esports'       => $hasIgpu ? '60 - 110 FPS (Low)' : 'N/A',
                'fps_aaa'           => $hasIgpu ? '< 30 FPS' : 'N/A',
            ];
        }

        $vgaScore = $this->scoreVga($vga);
        $diff = $vgaScore - $cpuScore; // >0: VGA mạnh hơn CPU (CPU bottleneck); <0: CPU mạnh hơn VGA
        $bottleneckPct = (int) min(45, max(0, round(abs($diff) * 0.48)));

        if (abs($diff) <= 14) {
            $status = 'Cân bằng tốt';
            $tone   = 'good';
            $advice = 'CPU và VGA phối hợp đồng đều, khai thác tốt hiệu năng ở cả game lẫn tác vụ đa nhiệm.';
        } elseif ($diff > 14) {
            $status = 'CPU hơi yếu so với VGA (~' . $bottleneckPct . '% nghẽn ở 1080p)';
            $tone   = $bottleneckPct >= 18 ? 'warning' : 'info';
            $advice = 'Nên nâng cấp CPU hoặc chơi ở độ phân giải 2K (1440p) để dồn tải sang VGA.';
        } else {
            $status = 'CPU dư tải tốt (dễ nâng cấp VGA sau này)';
            $tone   = 'good';
            $advice = 'CPU rất khỏe cho đồ họa/đa nhiệm/lập trình; bạn có thể thoải mái nâng cấp VGA mạnh hơn sau này.';
        }

        $effectiveTier = (int) round(min($cpuScore * 1.15, $vgaScore));
        if ($effectiveTier >= 82) {
            $targetRes  = '2K Ultra / 4K Gaming & Render 3D';
            $fpsEsports = '300+ FPS';
            $fpsAaa     = '90 - 135 FPS (2K High/Ultra)';
        } elseif ($effectiveTier >= 66) {
            $targetRes  = '2K (1440p) High / 1080p Ultra';
            $fpsEsports = '240 - 360 FPS';
            $fpsAaa     = '75 - 105 FPS (1440p High)';
        } elseif ($effectiveTier >= 50) {
            $targetRes  = 'Full HD (1080p) High - Ultra';
            $fpsEsports = '180 - 280 FPS';
            $fpsAaa     = '60 - 85 FPS (1080p High)';
        } else {
            $targetRes  = 'Full HD (1080p) Medium - Esports';
            $fpsEsports = '120 - 200 FPS';
            $fpsAaa     = '45 - 65 FPS (1080p Medium)';
        }

        return [
            'cpu_score'         => $cpuScore,
            'vga_score'         => $vgaScore,
            'bottleneck_pct'    => $bottleneckPct,
            'status'            => $status,
            'tone'              => $tone,
            'target_resolution' => $targetRes,
            'advice'            => $advice,
            'fps_esports'       => $fpsEsports,
            'fps_aaa'           => $fpsAaa,
        ];
    }

    private function scoreCpu(array $cpu): int
    {
        $name = strtoupper((string) ($cpu['name'] ?? '') . ' ' . ($cpu['sku'] ?? ''));
        $cores = (int) ($cpu['specs_arr']['cores'] ?? 6);
        $price = (float) ($cpu['final_price'] ?? $cpu['price'] ?? 3000000);

        if (preg_match('/(14900|13900|7950|9950|7800X3D|9800X3D)/', $name)) {
            return 95;
        }
        if (preg_match('/(14700|13700|7900|7700|9700)/', $name)) {
            return 88;
        }
        if (preg_match('/(14600|13600|7600|9600|5800X3D)/', $name)) {
            return 80;
        }
        if (preg_match('/(13400|14400|5700X|5800X|7500F)/', $name)) {
            return 70;
        }
        if (preg_match('/(12400|5600)/', $name)) {
            return 60;
        }
        if (preg_match('/(12100|13100|14100|5500|4100|3200)/', $name)) {
            return 45;
        }
        return (int) max(35, min(92, 32 + $cores * 4 + ($price / 1000000) * 2.2));
    }

    private function scoreVga(array $vga): int
    {
        $name = strtoupper((string) ($vga['name'] ?? '') . ' ' . ($vga['sku'] ?? ''));
        $vram = (int) ($vga['specs_arr']['vram_gb'] ?? 8);
        $price = (float) ($vga['final_price'] ?? $vga['price'] ?? 6000000);

        if (preg_match('/(4090|5090)/', $name)) {
            return 98;
        }
        if (preg_match('/(4080|5080|7900\s*XTX)/', $name)) {
            return 92;
        }
        if (preg_match('/(4070\s*TI|4070\s*SUPER|7900\s*XT|7800\s*XT)/', $name)) {
            return 84;
        }
        if (preg_match('/(4070|7700\s*XT|3080)/', $name)) {
            return 76;
        }
        if (preg_match('/(4060\s*TI|6750|6700\s*XT|3070)/', $name)) {
            return 66;
        }
        if (preg_match('/(4060|3060\s*TI|7600)/', $name)) {
            return 58;
        }
        if (preg_match('/(3060|6650|6600)/', $name)) {
            return 50;
        }
        if (preg_match('/(3050|1660|1650|6500)/', $name)) {
            return 38;
        }
        return (int) max(30, min(95, 28 + $vram * 3 + ($price / 1000000) * 2.5));
    }

    /**
     * Kiểm tra nhanh 1 sản phẩm ứng viên khi người dùng mở Modal chọn linh kiện
     */
    public function checkCandidateForSlot(string $slot, array $candidate, array $currentBuildItems): array
    {
        $simulated = $currentBuildItems;
        $simulated[$slot] = [
            'product'  => $candidate,
            'quantity' => 1,
        ];
        $result = $this->evaluateBuild($simulated);
        return [
            'compatible' => $result['is_compatible'],
            'reasons'    => $result['errors'],
            'warnings'   => $result['warnings'],
        ];
    }
}
