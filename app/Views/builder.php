<?php
$slots = pc_component_slots();
$currentBudget = (int) ($buildMeta['budget'] ?? ($evaluation['total_price'] > 0 ? $evaluation['total_price'] : 20000000));
$currentPurpose = $buildMeta['purpose'] ?? 'gaming';
$currentPlatform = $buildMeta['platform'] ?? 'all';
$psuMax = max((int) $evaluation['selected_psu_wattage'], (int) $evaluation['recommended_psu'], 550);
$wattPercent = $evaluation['total_tdp'] > 0 ? min(100, max(6, (int) round(($evaluation['total_tdp'] / $psuMax) * 100))) : 0;
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
    <!-- Tiêu đề khi in báo giá -->
    <div class="hidden print:block pb-4 border-b border-gray-300">
        <h1 class="text-xl font-bold">BẢNG BÁO GIÁ CẤU HÌNH MÁY TÍNH — PCSTORE.VN</h1>
        <p class="text-xs text-gray-600 mt-1">Ngày lập: <?= date('d/m/Y H:i') ?></p>
    </div>

    <!-- 1. Thanh đầu gọn: Banner Silicon Cobalt + Tải mã + Form Auto-Build 1 hàng -->
    <div class="bg-white border border-brand-border/90 rounded-xl overflow-hidden shadow-sm no-print">
        <div class="hero-tech-banner px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-white">
            <div>
                <h1 class="text-xl font-extrabold text-white">Xây dựng cấu hình PC</h1>
                <p class="text-xs text-slate-300 mt-0.5">Gợi ý tự động theo ngân sách hoặc tự chọn từng linh kiện bên dưới.</p>
            </div>

            <form action="/" method="GET" class="flex items-center gap-1.5">
                <input type="hidden" name="page" value="builder"/>
                <input type="hidden" name="action" value="load_code"/>
                <input type="text" name="code" value="<?= e($_GET['code'] ?? '') ?>" placeholder="Nhập mã chia sẻ (PC-...)"
                       class="px-3 py-1.5 bg-white/95 border border-white/30 rounded-lg text-xs text-gray-900 placeholder-gray-500 w-44 focus:outline-none focus:bg-white"/>
                <button type="submit" class="px-3 py-1.5 bg-brand hover:bg-brand-dark border border-white/25 text-white text-xs font-bold rounded-lg transition-colors">
                    Tải mã
                </button>
            </form>
        </div>

        <form action="/" method="GET" id="builderAutoForm" class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end bg-white">
            <input type="hidden" name="page" value="builder"/>
            <input type="hidden" name="action" value="autobuild"/>
            <input type="hidden" name="budget" id="builderBudgetInput" value="<?= $currentBudget ?>"/>
            <input type="hidden" name="platform" id="builderPlatformInput" value="<?= e($currentPlatform) ?>"/>

            <div class="lg:col-span-4">
                <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Ngân sách</label>
                <div class="flex items-center border border-brand-border rounded-lg bg-brand-soft overflow-hidden">
                    <button type="button" onclick="adjustBuilderBudget(-1000000)" class="px-3 py-1.5 hover:bg-brand-light text-brand-deep font-bold border-r border-brand-border">−</button>
                    <div id="budgetValueDisplay" class="flex-1 text-center text-sm font-extrabold text-brand-deep tabular-nums py-1.5 bg-white">
                        <?= number_format($currentBudget, 0, ',', '.') ?>₫
                    </div>
                    <button type="button" onclick="adjustBuilderBudget(1000000)" class="px-3 py-1.5 hover:bg-brand-light text-brand-deep font-bold border-l border-brand-border">+</button>
                </div>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Mục đích</label>
                <select name="purpose" class="w-full px-3 py-2 bg-brand-soft border border-brand-border rounded-lg text-xs font-semibold text-gray-800 focus:outline-none focus:bg-white focus:border-brand">
                    <option value="gaming" <?= $currentPurpose === 'gaming' ? 'selected' : '' ?>>Chơi game (Gaming)</option>
                    <option value="workstation" <?= $currentPurpose === 'workstation' ? 'selected' : '' ?>>Đồ họa / Render 3D</option>
                    <option value="office" <?= $currentPurpose === 'office' ? 'selected' : '' ?>>Văn phòng / Học tập</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Hãng CPU</label>
                <div class="grid grid-cols-3 bg-brand-soft p-0.5 border border-brand-border rounded-lg gap-0.5">
                    <?php foreach (['all' => 'Tất cả', 'Intel' => 'Intel', 'AMD' => 'AMD'] as $platKey => $platLabel): ?>
                        <button type="button" data-plat="<?= $platKey ?>" onclick="selectBuilderPlat('<?= $platKey ?>')"
                                class="builder-plat-btn py-1.5 rounded-md text-xs font-semibold transition-colors <?= $currentPlatform === $platKey ? 'bg-brand text-white' : 'text-gray-700 hover:bg-white' ?>">
                            <?= $platLabel ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="lg:col-span-2">
                <button type="submit" class="w-full py-2 px-4 bg-brand hover:bg-brand-dark text-white text-xs font-bold rounded-lg transition-colors shadow-sm">
                    Tự động chọn
                </button>
            </div>
        </form>
    </div>

    <!-- 2. BỐ CỤC CHÍNH 2 CỘT: TRÁI = 8 LINH KIỆN | PHẢI = TỔNG KẾT & PHÂN TÍCH (STICKY) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- CỘT TRÁI (8/12): DANH SÁCH 8 KHE LINH KIỆN -->
        <div class="lg:col-span-8 bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3.5 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                <h2 class="text-sm font-bold text-brand-deep">Danh sách linh kiện (<?= (int) $evaluation['part_count'] ?>/8)</h2>
                <?php if ($evaluation['part_count'] > 0): ?>
                    <form action="/?page=builder&action=clear" method="POST" class="inline no-print" onsubmit="return confirm('Xóa toàn bộ linh kiện đã chọn?');">
                        <?= csrf_field() ?>
                        <button type="submit" class="text-xs font-semibold text-gray-500 hover:text-red-600 transition-colors">
                            Làm mới toàn bộ
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <div class="divide-y divide-gray-100">
                <?php foreach ($slots as $slotKey => $slotMeta): ?>
                    <?php $selectedItem = $currentBuild[$slotKey] ?? null; ?>
                    <?php $p = $selectedItem['product'] ?? null; ?>
                    <?php $qty = max(1, (int) ($selectedItem['quantity'] ?? 1)); ?>
                    <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-slate-50 transition-colors">
                        <!-- Tên khe -->
                        <div class="sm:w-36 flex-shrink-0 flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0 <?= $p ? 'bg-brand-light text-brand' : 'bg-gray-100 text-gray-400' ?>">
                                <span class="material-symbols-outlined text-[18px]"><?= e($slotMeta['material_icon']) ?></span>
                            </span>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-gray-900"><?= e($slotMeta['short_code']) ?></div>
                                <div class="text-[11px] text-gray-400 truncate"><?= $slotMeta['required'] ? 'Bắt buộc' : 'Tùy chọn' ?></div>
                            </div>
                        </div>

                        <!-- Sản phẩm đã chọn -->
                        <div class="flex-1 min-w-0 flex items-center gap-3">
                            <?php if ($p): ?>
                                <img src="<?= e(product_image_url($p)) ?>" alt="<?= e($p['name']) ?>" class="w-11 h-11 object-contain rounded-lg border border-gray-100 bg-slate-50 p-1 flex-shrink-0"/>
                                <div class="min-w-0">
                                    <a href="/?page=product&id=<?= (int) $p['id'] ?>" class="text-sm font-semibold text-gray-900 hover:text-brand block truncate">
                                        <?= e($p['name']) ?>
                                    </a>
                                    <div class="text-[11px] text-gray-400 mt-0.5">
                                        BH <?= (int) $p['warranty_months'] ?>T<?= (int) $p['tdp_watts'] > 0 ? ' • ' . (int) $p['tdp_watts'] . 'W' : '' ?>
                                    </div>
                                </div>
                            <?php else: ?>
                                <span class="text-xs text-gray-400">Chưa chọn <?= e($slotMeta['label']) ?></span>
                            <?php endif; ?>
                        </div>

                        <!-- Số lượng (RAM/SSD), Giá & Nút chọn -->
                        <div class="flex items-center justify-between sm:justify-end gap-2.5 flex-shrink-0">
                            <?php if ($p && in_array($slotKey, ['ram', 'storage'], true)): ?>
                                <div class="inline-flex items-center border border-gray-200 rounded-lg bg-white overflow-hidden no-print" title="Chỉnh số lượng">
                                    <form action="/?page=builder&action=update_qty" method="POST" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="slot" value="<?= e($slotKey) ?>"/>
                                        <input type="hidden" name="delta" value="-1"/>
                                        <button type="submit" <?= $qty <= 1 ? 'disabled' : '' ?> class="px-2 py-1 text-xs font-bold text-gray-600 hover:bg-gray-100 disabled:opacity-30">−</button>
                                    </form>
                                    <span class="px-1.5 py-1 text-xs font-bold text-gray-900 tabular-nums border-x border-gray-100">x<?= $qty ?></span>
                                    <form action="/?page=builder&action=update_qty" method="POST" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="slot" value="<?= e($slotKey) ?>"/>
                                        <input type="hidden" name="delta" value="1"/>
                                        <button type="submit" <?= $qty >= min(4, (int) $p['stock_qty']) ? 'disabled' : '' ?> class="px-2 py-1 text-xs font-bold text-gray-600 hover:bg-gray-100 disabled:opacity-30">+</button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <?php if ($p): ?>
                                <div class="text-right min-w-[92px]">
                                    <div class="text-sm font-extrabold text-brand tabular-nums"><?= format_vnd((float) $p['final_price'] * $qty) ?></div>
                                </div>
                            <?php endif; ?>

                            <div class="flex items-center gap-1 no-print">
                                <button type="button" onclick="openPickerModal('<?= e($slotKey) ?>')"
                                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors <?= $p ? 'bg-gray-100 hover:bg-gray-200 text-gray-700' : 'bg-brand-light hover:bg-brand text-brand hover:text-white' ?>">
                                    <?= $p ? 'Đổi' : '+ Chọn' ?>
                                </button>
                                <?php if ($p): ?>
                                    <form action="/?page=builder&action=remove" method="POST" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="slot" value="<?= e($slotKey) ?>"/>
                                        <button type="submit" class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition-colors" title="Bỏ chọn">
                                            <span class="material-symbols-outlined text-[16px]">close</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- CỘT PHẢI (4/12): TỔNG KẾT, TƯƠNG THÍCH & CÂN BẰNG (STICKY) -->
        <aside class="lg:col-span-4 space-y-4 lg:sticky lg:top-24">
            <!-- Tổng tiền & Thao tác chính -->
            <div class="bg-white border border-brand-border/80 border-t-4 border-t-brand rounded-xl p-5 space-y-4 shadow-sm">
                <div class="p-3.5 bg-brand-soft border border-brand-border/70 rounded-lg flex items-baseline justify-between">
                    <span class="text-xs font-bold text-brand-deep">Chi phí dự kiến</span>
                    <span class="text-2xl font-extrabold text-brand tabular-nums"><?= format_vnd($evaluation['total_price']) ?></span>
                </div>

                <!-- Công suất nguồn -->
                <div>
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="text-gray-500">Công suất ước tính</span>
                        <span class="tabular-nums font-bold text-gray-800"><?= (int) $evaluation['total_tdp'] ?>W <span class="text-gray-400 font-normal">/ PSU ≥ <?= (int) $evaluation['recommended_psu'] ?>W</span></span>
                    </div>
                    <div class="w-full bg-gray-100 rounded-full h-1.5 overflow-hidden">
                        <div class="bg-brand h-full rounded-full transition-all" style="width: <?= $wattPercent ?>%;"></div>
                    </div>
                </div>

                <!-- Trạng thái tương thích gọn gàng -->
                <?php if (!empty($evaluation['errors'])): ?>
                    <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-xs text-red-800 space-y-1">
                        <div class="font-bold flex items-center gap-1 text-red-700">
                            <span class="material-symbols-outlined text-[16px]">error</span>
                            <span><?= count($evaluation['errors']) ?> lỗi không tương thích</span>
                        </div>
                        <ul class="list-disc list-inside space-y-0.5">
                            <?php foreach ($evaluation['errors'] as $err): ?>
                                <li><?= e($err) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php elseif ($evaluation['part_count'] > 0): ?>
                    <div class="p-3 rounded-lg bg-brand-light text-brand text-xs font-semibold flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">check_circle</span>
                        <span>Tất cả linh kiện đã chọn tương thích 100%</span>
                    </div>
                <?php endif; ?>

                <?php if (!empty($evaluation['warnings'])): ?>
                    <div class="p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-1">
                        <div class="font-bold">Lưu ý tối ưu:</div>
                        <ul class="list-disc list-inside space-y-0.5">
                            <?php foreach ($evaluation['warnings'] as $w): ?>
                                <li><?= e($w) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Nút hành động -->
                <?php if ($evaluation['part_count'] > 0): ?>
                    <div class="space-y-2 pt-1 no-print">
                        <form action="/?page=builder&action=add_all_to_cart" method="POST">
                            <?= csrf_field() ?>
                            <button type="submit" <?= !$evaluation['is_compatible'] ? 'disabled' : '' ?>
                                    class="w-full py-2.5 px-4 <?= $evaluation['is_compatible'] ? 'bg-brand hover:bg-brand-dark' : 'bg-gray-300 cursor-not-allowed' ?> text-white text-sm font-bold rounded-lg transition-colors">
                                <?= $evaluation['is_compatible'] ? 'Thêm tất cả vào giỏ hàng' : 'Cần sửa lỗi tương thích' ?>
                            </button>
                        </form>

                        <form action="/?page=builder&action=save_share" method="POST" class="flex gap-1.5">
                            <?= csrf_field() ?>
                            <input type="text" name="build_title" maxlength="80" placeholder="Đặt tên cấu hình..."
                                   class="flex-1 min-w-0 px-2.5 py-1.5 bg-gray-50 border border-gray-200 rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand"/>
                            <button type="submit" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-semibold rounded-lg whitespace-nowrap">
                                Lưu & Chia sẻ
                            </button>
                        </form>

                        <button type="button" onclick="window.print()" class="w-full py-1.5 bg-white hover:bg-gray-50 border border-gray-200 text-gray-600 text-xs font-semibold rounded-lg">
                            In báo giá cấu hình
                        </button>
                    </div>
                <?php endif; ?>

                <!-- Link chia sẻ nếu vừa lưu / vừa nạp -->
                <?php if (!empty($lastShareCode)): ?>
                    <div class="p-3 bg-brand-light/70 border border-brand/20 rounded-lg text-xs space-y-2 no-print">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-brand">Mã: <?= e($lastShareCode) ?></span>
                            <button type="button" id="copy-share-link-btn"
                                    class="px-2.5 py-1 bg-brand hover:bg-brand-dark text-white font-bold rounded text-[11px] transition-colors">
                                Copy Link
                            </button>
                        </div>
                        <code id="share-build-url" data-code="<?= e($lastShareCode) ?>" class="block truncate px-2 py-1 bg-white rounded text-[11px] text-gray-600 font-mono">
                            /?page=builder&amp;action=load_code&amp;code=<?= e($lastShareCode) ?>
                        </code>
                    </div>
                    <script>
                    (function () {
                        const urlEl = document.getElementById('share-build-url');
                        const copyBtn = document.getElementById('copy-share-link-btn');
                        if (!urlEl || !copyBtn) return;
                        const fullUrl = window.location.origin + '/?page=builder&action=load_code&code=' + encodeURIComponent(urlEl.dataset.code || '');
                        urlEl.textContent = fullUrl;
                        copyBtn.addEventListener('click', async function () {
                            try {
                                await navigator.clipboard.writeText(fullUrl);
                                copyBtn.textContent = '✓ Đã copy';
                                setTimeout(() => { copyBtn.textContent = 'Copy Link'; }, 1800);
                            } catch (e) {
                                prompt('Sao chép link chia sẻ cấu hình:', fullUrl);
                            }
                        });
                    })();
                    </script>
                <?php endif; ?>
            </div>

            <!-- Khối đánh giá cân bằng CPU - VGA gọn gàng -->
            <?php if (!empty($evaluation['performance'])): ?>
                <?php
                $perf = $evaluation['performance'];
                $perfBadge = match ($perf['tone']) {
                    'good'    => 'bg-brand-light text-brand',
                    'warning' => 'bg-amber-50 text-amber-800',
                    default   => 'bg-gray-100 text-gray-700',
                };
                ?>
                <div class="bg-white border border-gray-200/80 rounded-xl p-5 space-y-3 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-gray-900">Hiệu năng & Cân bằng</span>
                        <span class="px-2 py-0.5 rounded-full font-bold text-[11px] <?= $perfBadge ?>"><?= e($perf['status']) ?></span>
                    </div>

                    <div class="space-y-2">
                        <div>
                            <div class="flex justify-between text-[11px] mb-1">
                                <span class="text-gray-500">CPU</span>
                                <span class="font-bold text-gray-800 tabular-nums"><?= (int) $perf['cpu_score'] ?>/100</span>
                            </div>
                            <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-brand rounded-full" style="width: <?= (int) $perf['cpu_score'] ?>%;"></div>
                            </div>
                        </div>
                        <div>
                            <div class="flex justify-between text-[11px] mb-1">
                                <span class="text-gray-500">Đồ họa (VGA)</span>
                                <span class="font-bold text-gray-800 tabular-nums"><?= (int) $perf['vga_score'] ?>/100</span>
                            </div>
                            <div class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden">
                                <div class="h-full bg-gray-700 rounded-full" style="width: <?= (int) $perf['vga_score'] ?>%;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-gray-100 space-y-1 text-[11px]">
                        <div class="flex justify-between"><span class="text-gray-500">Độ phân giải:</span><strong class="text-gray-900 text-right"><?= e($perf['target_resolution']) ?></strong></div>
                        <div class="flex justify-between"><span class="text-gray-500">Esports (Val/CS2):</span><strong class="text-brand"><?= e($perf['fps_esports']) ?></strong></div>
                        <div class="flex justify-between"><span class="text-gray-500">Game AAA:</span><strong class="text-gray-900"><?= e($perf['fps_aaa']) ?></strong></div>
                    </div>
                    <p class="text-[11px] text-gray-500 leading-relaxed"><?= e($perf['advice']) ?></p>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <!-- Modal chọn linh kiện cho từng khe -->
    <?php foreach ($slots as $slotKey => $slotMeta): ?>
        <?php $candidates = $slotCandidates[$slotKey] ?? []; ?>
        <div class="fixed inset-0 z-50 bg-black/50 hidden items-center justify-center p-4 no-print" id="pickerModal-<?= e($slotKey) ?>">
            <div class="bg-white w-full max-w-3xl rounded-xl shadow-xl overflow-hidden flex flex-col max-h-[85vh]">
                <div class="px-5 py-3.5 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <h3 class="text-base font-bold text-gray-900">Chọn <?= e($slotMeta['label']) ?></h3>
                    <button type="button" onclick="closePickerModal('<?= e($slotKey) ?>')" class="p-1 text-gray-500 hover:text-gray-900">
                        <span class="material-symbols-outlined text-[20px]">close</span>
                    </button>
                </div>

                <div class="px-5 py-2.5 bg-white border-b border-gray-200 flex flex-wrap items-center justify-between gap-2.5 text-xs">
                    <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                        <input type="text"
                               id="modalSearch-<?= e($slotKey) ?>"
                               data-slot="<?= e($slotKey) ?>"
                               placeholder="Tìm nhanh theo tên, hãng, SKU..."
                               class="modal-search-input flex-1 px-3 py-1.5 bg-gray-50 border border-gray-300 rounded-lg text-xs text-gray-800 focus:outline-none focus:bg-white focus:border-brand"/>
                        <span class="text-gray-500 whitespace-nowrap"><strong><?= count($candidates) ?></strong> SP</span>
                    </div>
                    <label class="flex items-center gap-2 cursor-pointer font-semibold text-gray-800">
                        <input type="checkbox" checked class="compat-filter-toggle w-4 h-4 accent-[#2563EB]" data-slot="<?= e($slotKey) ?>"/>
                        <span>Chỉ hiện linh kiện tương thích</span>
                    </label>
                </div>

                <div class="p-4 overflow-y-auto divide-y divide-gray-100 flex-1">
                    <div id="emptyCompat-<?= e($slotKey) ?>" class="hidden p-6 text-center bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-900">
                        Không có linh kiện phù hợp với bộ lọc hiện tại. Thử xóa từ khóa tìm kiếm hoặc bỏ chọn <strong>"Chỉ hiện linh kiện tương thích"</strong> phía trên.
                    </div>

                    <?php foreach ($candidates as $cand): ?>
                        <?php $compat = $cand['compat_check']; ?>
                        <div class="py-3 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center justify-between gap-3 modal-cand-<?= e($slotKey) ?>"
                             data-compatible="<?= $compat['compatible'] ? '1' : '0' ?>"
                             data-search="<?= e(mb_strtolower($cand['name'] . ' ' . $cand['brand_name'] . ' ' . $cand['sku'], 'UTF-8')) ?>">
                            <div class="flex items-start gap-3">
                                <img src="<?= e(product_image_url($cand)) ?>" alt="<?= e($cand['name']) ?>" class="w-14 h-14 object-contain rounded-lg border border-gray-100 bg-slate-50 p-1 flex-shrink-0"/>
                                <div>
                                    <div class="text-sm font-semibold text-gray-900"><?= e($cand['name']) ?></div>
                                    <div class="text-xs text-gray-500 mt-0.5">
                                        <?= e($cand['brand_name']) ?> • Kho: <?= (int) $cand['stock_qty'] ?> • BH <?= (int) $cand['warranty_months'] ?>T
                                    </div>
                                    <?php if ($compat['compatible']): ?>
                                        <div class="text-xs text-brand font-medium mt-1">✓ Tương thích với cấu hình hiện tại</div>
                                    <?php else: ?>
                                        <div class="text-xs text-red-600 font-medium mt-1">✕ <?= e(implode(' | ', $compat['reasons'])) ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex items-center justify-between sm:justify-end gap-3 flex-shrink-0">
                                <span class="text-sm font-extrabold text-brand tabular-nums"><?= format_vnd($cand['final_price']) ?></span>
                                <form action="/?page=builder&action=select" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="slot" value="<?= e($slotKey) ?>"/>
                                    <input type="hidden" name="product_id" value="<?= (int) $cand['id'] ?>"/>
                                    <button type="submit" class="px-3.5 py-1.5 rounded-lg text-xs font-bold <?= $compat['compatible'] ? 'bg-brand hover:bg-brand-dark text-white' : 'bg-gray-200 hover:bg-gray-300 text-gray-800' ?>">
                                        Chọn
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <script>
        let builderBudget = <?= (int) $currentBudget ?>;

        function adjustBuilderBudget(delta) {
            builderBudget = Math.min(120000000, Math.max(7000000, builderBudget + delta));
            document.getElementById('builderBudgetInput').value = builderBudget;
            document.getElementById('budgetValueDisplay').textContent =
                new Intl.NumberFormat('vi-VN').format(builderBudget) + '₫';
        }

        function selectBuilderPlat(plat) {
            document.getElementById('builderPlatformInput').value = plat;
            document.querySelectorAll('.builder-plat-btn').forEach(btn => {
                const active = btn.getAttribute('data-plat') === plat;
                btn.className = active
                    ? 'builder-plat-btn py-1.5 rounded-md text-xs font-semibold transition-colors bg-brand text-white'
                    : 'builder-plat-btn py-1.5 rounded-md text-xs font-semibold transition-colors text-gray-600 hover:bg-white';
            });
        }

        function openPickerModal(slotKey) {
            const modal = document.getElementById('pickerModal-' + slotKey);
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
                const searchEl = document.getElementById('modalSearch-' + slotKey);
                if (searchEl) {
                    setTimeout(() => searchEl.focus(), 50);
                }
            }
        }

        function closePickerModal(slotKey) {
            const modal = document.getElementById('pickerModal-' + slotKey);
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function applyModalFilter(slot) {
            const toggle = document.querySelector('.compat-filter-toggle[data-slot="' + slot + '"]');
            const searchEl = document.getElementById('modalSearch-' + slot);
            const onlyCompat = toggle ? toggle.checked : false;
            const query = searchEl ? searchEl.value.trim().toLowerCase() : '';
            let visibleCount = 0;

            document.querySelectorAll('.modal-cand-' + slot).forEach(item => {
                const isCompat = item.getAttribute('data-compatible') === '1';
                const hay = item.getAttribute('data-search') || '';
                const hide = (onlyCompat && !isCompat) || (query !== '' && !hay.includes(query));
                item.style.display = hide ? 'none' : '';
                if (!hide) visibleCount++;
            });

            const emptyBox = document.getElementById('emptyCompat-' + slot);
            if (emptyBox) {
                emptyBox.classList.toggle('hidden', visibleCount > 0);
            }
        }

        document.querySelectorAll('.compat-filter-toggle').forEach(toggle => {
            const slot = toggle.getAttribute('data-slot');
            applyModalFilter(slot);
            toggle.addEventListener('change', () => applyModalFilter(slot));
        });

        document.querySelectorAll('.modal-search-input').forEach(inp => {
            const slot = inp.getAttribute('data-slot');
            inp.addEventListener('input', () => applyModalFilter(slot));
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.querySelectorAll('[id^="pickerModal-"]').forEach(m => {
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                });
            }
        });
        document.querySelectorAll('[id^="pickerModal-"]').forEach(m => {
            m.addEventListener('click', function (e) {
                if (e.target === m) {
                    m.classList.add('hidden');
                    m.classList.remove('flex');
                }
            });
        });
    </script>
</div>
