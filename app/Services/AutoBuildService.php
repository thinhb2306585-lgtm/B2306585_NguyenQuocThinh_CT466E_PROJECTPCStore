<?php

namespace App\Services;

use App\Models\ProductModel;

class AutoBuildService
{
    private ProductModel $productModel;
    private CompatibilityService $compatibilityService;

    public function __construct(ProductModel $productModel, CompatibilityService $compatibilityService)
    {
        $this->productModel = $productModel;
        $this->compatibilityService = $compatibilityService;
    }

    /**
     * Tự động gợi ý bộ cấu hình PC tương thích 100% theo Ngân sách, Nhu cầu & Nền tảng (Intel/AMD),
     * kèm vòng lặp cân bằng ngân sách (re-balancing) để bám sát số tiền người dùng nhập nhất.
     */
    public function generateAutoBuild(float $budget, string $purpose = 'gaming', string $platform = 'all'): array
    {
        $purpose = in_array($purpose, ['gaming', 'workstation', 'office'], true) ? $purpose : 'gaming';
        $platform = in_array($platform, ['all', 'Intel', 'AMD'], true) ? $platform : 'all';

        // Lấy toàn bộ sản phẩm còn hàng theo từng nhóm linh kiện (đã sắp theo giá tăng dần)
        $grouped = $this->productModel->getAllActiveGroupedByComponent();

        $weights = match ($purpose) {
            'office' => [
                'cpu'       => 0.34,
                'mainboard' => 0.24,
                'ram'       => 0.12,
                'vga'       => 0.00,
                'storage'   => 0.12,
                'psu'       => 0.09,
                'case'      => 0.09,
                'cooler'    => 0.00,
            ],
            'workstation' => [
                'cpu'       => 0.25,
                'mainboard' => 0.15,
                'ram'       => 0.12,
                'vga'       => 0.26,
                'storage'   => 0.08,
                'psu'       => 0.06,
                'case'      => 0.04,
                'cooler'    => 0.04,
            ],
            default => [ // gaming
                'cpu'       => 0.20,
                'mainboard' => 0.14,
                'ram'       => 0.09,
                'vga'       => 0.36,
                'storage'   => 0.07,
                'psu'       => 0.06,
                'case'      => 0.05,
                'cooler'    => 0.03,
            ],
        };

        $build = [];

        // 1. Chọn CPU
        $cpus = $grouped['cpu'] ?? [];
        $filteredCpus = array_values(array_filter($cpus, function ($cpu) use ($platform, $purpose, $budget) {
            $specs = $cpu['specs_arr'] ?? [];
            if ($platform !== 'all' && strcasecmp((string) ($specs['platform'] ?? ''), $platform) !== 0) {
                return false;
            }
            if (($purpose === 'office' || $budget < 12000000) && empty($specs['igpu'])) {
                return false;
            }
            return true;
        }));
        if (empty($filteredCpus)) {
            $filteredCpus = array_values(array_filter($cpus, fn($c) => $platform === 'all' || strcasecmp((string) ($c['specs_arr']['platform'] ?? ''), $platform) === 0));
        }
        if (empty($filteredCpus)) {
            $filteredCpus = $cpus;
        }
        $selectedCpu = $this->pickClosestToTarget($filteredCpus, $budget * $weights['cpu']);
        if ($selectedCpu) {
            $build['cpu'] = ['product' => $selectedCpu, 'quantity' => 1];
        }

        // 2. Chọn Mainboard khớp Socket CPU
        $cpuSocket = $selectedCpu['specs_arr']['socket'] ?? '';
        $compatibleMbs = array_values(array_filter($grouped['mainboard'] ?? [], fn($mb) => !$cpuSocket || ($mb['specs_arr']['socket'] ?? '') === $cpuSocket));
        $preferredMbs = array_values(array_filter($compatibleMbs, function ($mb) use ($budget, $cpuSocket) {
            if ($budget < 20000000 && $cpuSocket === 'LGA1700' && ($mb['specs_arr']['ram_type'] ?? '') === 'DDR5') {
                return false;
            }
            return true;
        }));
        $selectedMb = $this->pickClosestToTarget(!empty($preferredMbs) ? $preferredMbs : $compatibleMbs, $budget * $weights['mainboard']);
        if ($selectedMb) {
            $build['mainboard'] = ['product' => $selectedMb, 'quantity' => 1];
        }

        // 3. Chọn RAM khớp chuẩn DDR4/DDR5 & số khe của Mainboard
        $requiredRamType = $selectedMb['specs_arr']['ram_type'] ?? 'DDR4';
        $mbSlots = (int) ($selectedMb['specs_arr']['ram_slots'] ?? 4);
        $compatibleRams = array_values(array_filter($grouped['ram'] ?? [], function ($r) use ($requiredRamType, $mbSlots) {
            return ($r['specs_arr']['ram_type'] ?? '') === $requiredRamType
                && ((int) ($r['specs_arr']['modules'] ?? 1)) <= $mbSlots;
        }));
        $selectedRam = $this->pickClosestToTarget($compatibleRams, $budget * $weights['ram']);
        if ($selectedRam) {
            $build['ram'] = ['product' => $selectedRam, 'quantity' => 1];
        }

        // 4. Chọn VGA (khi không phải văn phòng, hoặc khi CPU không có iGPU)
        $cpuHasIgpu = (bool) ($selectedCpu['specs_arr']['igpu'] ?? false);
        if (($purpose !== 'office' && $budget >= 12000000) || !$cpuHasIgpu) {
            $targetVgaBudget = max($budget * $weights['vga'], !$cpuHasIgpu ? 4500000 : 0);
            $selectedVga = $this->pickClosestToTarget($grouped['vga'] ?? [], $targetVgaBudget);
            if ($selectedVga) {
                $build['vga'] = ['product' => $selectedVga, 'quantity' => 1];
            }
        }

        // 5. Chọn Ổ cứng SSD
        $selectedStorage = $this->pickClosestToTarget($grouped['storage'] ?? [], $budget * $weights['storage']);
        if ($selectedStorage) {
            $build['storage'] = ['product' => $selectedStorage, 'quantity' => 1];
        }

        // 6. Chọn Vỏ Case tương thích Form Factor Mainboard & chiều dài VGA
        $compatibleCases = $this->filterCompatibleCases($grouped['case'] ?? [], $build);
        $selectedCase = $this->pickClosestToTarget($compatibleCases, $budget * $weights['case']);
        if ($selectedCase) {
            $build['case'] = ['product' => $selectedCase, 'quantity' => 1];
        }

        // 7. Chọn Tản nhiệt CPU tương thích Socket & Case
        if ($weights['cooler'] > 0 && $budget >= 13500000) {
            $compatibleCoolers = $this->filterCompatibleCoolers($grouped['cooler'] ?? [], $build);
            $selectedCooler = $this->pickClosestToTarget($compatibleCoolers, $budget * $weights['cooler']);
            if ($selectedCooler) {
                $build['cooler'] = ['product' => $selectedCooler, 'quantity' => 1];
            }
        }

        // 8. Chọn Nguồn (PSU) đạt công suất khuyến nghị
        $this->assignBestPsu($build, $grouped['psu'] ?? [], $budget * $weights['psu']);

        // 9. Vòng lặp cân bằng ngân sách (Budget Re-balancing)
        $build = $this->rebalanceToBudget($build, $grouped, $budget, $purpose, $platform);

        // Đảm bảo PSU cuối cùng luôn đạt chuẩn sau khi re-balance
        $this->assignBestPsu($build, $grouped['psu'] ?? [], $budget * $weights['psu']);

        $finalEval = $this->compatibilityService->evaluateBuild($build);

        $budgetNote = '';
        if ($finalEval['total_price'] > $budget * 1.08) {
            $budgetNote = ' (Lưu ý: Ngân sách nhập thấp hơn cấu hình tối thiểu có sẵn trong kho nên hệ thống chọn phương án tiết kiệm nhất)';
        } elseif ($finalEval['total_price'] < $budget * 0.78) {
            $budgetNote = ' (Lưu ý: Đã chọn cấu hình cao cấp nhất hiện còn hàng trong kho cho nền tảng này)';
        }

        return [
            'build'      => $build,
            'evaluation' => $finalEval,
            'summary'    => sprintf(
                'Đã tự động tối ưu cấu hình %s (%s) theo ngân sách %s: Tổng %s | Công suất nguồn khuyến nghị %dW%s.',
                strtoupper($purpose),
                $platform === 'all' ? 'Tự động Intel/AMD' : $platform,
                format_vnd($budget),
                format_vnd($finalEval['total_price']),
                $finalEval['recommended_psu'],
                $budgetNote
            ),
        ];
    }

    private function rebalanceToBudget(array $build, array $grouped, float $budget, string $purpose, string $platform): array
    {
        // A. Nếu tổng giá vượt quá ngân sách > 4% -> hạ dần các linh kiện không làm mất tương thích
        $downgradeOrder = ['cooler', 'case', 'storage', 'ram', 'vga', 'mainboard', 'cpu'];
        for ($iter = 0; $iter < 6; $iter++) {
            $eval = $this->compatibilityService->evaluateBuild($build);
            if ($eval['total_price'] <= $budget * 1.04) {
                break;
            }
            $changed = false;
            foreach ($downgradeOrder as $slot) {
                if (empty($build[$slot]['product'])) {
                    continue;
                }
                // Nếu ngân sách căng và có tản rời cho CPU TDP thấp (<=65W), có thể bỏ tản rời dùng tản stock
                if ($slot === 'cooler' && ((int) ($build['cpu']['product']['tdp_watts'] ?? 65)) <= 65) {
                    unset($build['cooler']);
                    $changed = true;
                    break;
                }

                $currentPrice = (float) $build[$slot]['product']['final_price'];
                $candidates = $this->getCompatibleCandidates($slot, $grouped[$slot] ?? [], $build, $platform, $purpose);
                // Tìm linh kiện rẻ hơn gần nhất
                $cheaper = null;
                foreach ($candidates as $cand) {
                    $cPrice = (float) $cand['final_price'];
                    if ($cPrice < $currentPrice) {
                        $cheaper = $cand; // Vì danh sách đã sort giá tăng dần -> lấy cái rẻ hơn gần nhất
                    }
                }
                if ($cheaper) {
                    $build[$slot]['product'] = $cheaper;
                    $changed = true;
                    break;
                }
            }
            if (!$changed) {
                break;
            }
        }

        // B. Nếu tổng giá còn dư nhiều (< 88% ngân sách) -> nâng cấp theo ưu tiên mục đích sử dụng
        $upgradeOrder = match ($purpose) {
            'workstation' => ['cpu', 'vga', 'ram', 'storage', 'cooler', 'case', 'mainboard'],
            'office'      => ['cpu', 'ram', 'storage', 'mainboard', 'case'],
            default       => ['vga', 'cpu', 'ram', 'storage', 'cooler', 'case', 'mainboard'],
        };

        for ($iter = 0; $iter < 6; $iter++) {
            $eval = $this->compatibilityService->evaluateBuild($build);
            $remaining = ($budget * 1.03) - $eval['total_price'];
            if ($remaining <= 400000) {
                break;
            }
            $changed = false;
            foreach ($upgradeOrder as $slot) {
                if ($slot === 'vga' && $purpose === 'office') {
                    continue;
                }
                $currentPrice = (float) ($build[$slot]['product']['final_price'] ?? 0);
                $candidates = $this->getCompatibleCandidates($slot, $grouped[$slot] ?? [], $build, $platform, $purpose);

                $bestUpgrade = null;
                foreach ($candidates as $cand) {
                    $cPrice = (float) $cand['final_price'];
                    if ($cPrice > $currentPrice && ($cPrice - $currentPrice) <= $remaining) {
                        $bestUpgrade = $cand;
                    }
                }
                if ($bestUpgrade) {
                    $build[$slot] = ['product' => $bestUpgrade, 'quantity' => 1];
                    $this->assignBestPsu($build, $grouped['psu'] ?? [], $budget * 0.08);
                    $changed = true;
                    break;
                }
            }
            if (!$changed) {
                break;
            }
        }

        return $build;
    }

    private function getCompatibleCandidates(string $slot, array $pool, array $build, string $platform, string $purpose): array
    {
        $valid = [];
        foreach ($pool as $cand) {
            if ($slot === 'cpu') {
                if ($platform !== 'all' && strcasecmp((string) ($cand['specs_arr']['platform'] ?? ''), $platform) !== 0) {
                    continue;
                }
                if (($purpose === 'office' || empty($build['vga'])) && empty($cand['specs_arr']['igpu'])) {
                    continue;
                }
            }
            $check = $this->compatibilityService->checkCandidateForSlot($slot, $cand, $build);
            if ($check['compatible']) {
                $valid[] = $cand;
            }
        }
        return $valid;
    }

    private function filterCompatibleCases(array $cases, array $build): array
    {
        $mbForm = $build['mainboard']['product']['specs_arr']['form_factor'] ?? 'Micro-ATX';
        $vgaLen = (int) ($build['vga']['product']['specs_arr']['length_mm'] ?? 0);
        $filtered = array_values(array_filter($cases, function ($c) use ($mbForm, $vgaLen) {
            $forms = $c['specs_arr']['supported_mainboard'] ?? [];
            $maxGpu = (int) ($c['specs_arr']['max_gpu_length_mm'] ?? 999);
            return (empty($forms) || in_array($mbForm, $forms, true)) && $maxGpu >= $vgaLen;
        }));
        return !empty($filtered) ? $filtered : $cases;
    }

    private function filterCompatibleCoolers(array $coolers, array $build): array
    {
        $cpuSocket = $build['cpu']['product']['specs_arr']['socket'] ?? '';
        $maxCoolerH = (int) ($build['case']['product']['specs_arr']['max_cooler_height_mm'] ?? 165);
        $supportedRads = $build['case']['product']['specs_arr']['supported_radiators'] ?? [];

        return array_values(array_filter($coolers, function ($cl) use ($cpuSocket, $maxCoolerH, $supportedRads) {
            $sockets = $cl['specs_arr']['supported_sockets'] ?? [];
            if ($cpuSocket && !empty($sockets) && !in_array($cpuSocket, $sockets, true)) {
                return false;
            }
            $coolerCat = cooler_category($cl['specs_arr']);
            if ($coolerCat === 'air') {
                return ((int) ($cl['specs_arr']['height_mm'] ?? 0)) <= $maxCoolerH;
            }
            if ($coolerCat === 'liquid' && !empty($supportedRads)) {
                $radSize = (int) ($cl['specs_arr']['radiator_size'] ?? 0);
                return $radSize <= 0 || in_array($radSize, $supportedRads, false);
            }
            return true;
        }));
    }

    private function assignBestPsu(array &$build, array $allPsus, float $targetBudget): void
    {
        $tempBuild = $build;
        unset($tempBuild['psu']);
        $eval = $this->compatibilityService->evaluateBuild($tempBuild);
        $recWattage = max(450, (int) $eval['recommended_psu']);

        $validPsus = array_values(array_filter($allPsus, fn($p) => ((int) ($p['specs_arr']['wattage'] ?? 0)) >= $recWattage));
        if (empty($validPsus)) {
            $validPsus = $allPsus;
        }
        $selectedPsu = $this->pickClosestToTarget($validPsus, $targetBudget);
        if ($selectedPsu) {
            $build['psu'] = ['product' => $selectedPsu, 'quantity' => 1];
        }
    }

    private function pickClosestToTarget(array $products, float $targetPrice): ?array
    {
        if (empty($products)) {
            return null;
        }

        $best = null;
        $bestScore = PHP_FLOAT_MAX;

        foreach ($products as $p) {
            $price = (float) ($p['final_price'] ?? $p['sale_price'] ?? $p['price'] ?? 0);
            $diff = abs($price - $targetPrice);
            if ($price > $targetPrice * 1.15) {
                $diff *= 2.2;
            }
            if ($diff < $bestScore) {
                $bestScore = $diff;
                $best = $p;
            }
        }

        return $best;
    }
}
