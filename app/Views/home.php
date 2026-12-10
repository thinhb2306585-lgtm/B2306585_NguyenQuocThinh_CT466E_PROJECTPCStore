<?php
$catMaterialIcons = [
    'cpu'       => 'memory',
    'mainboard' => 'developer_board',
    'ram'       => 'straighten',
    'vga'       => 'speed',
    'storage'   => 'save',
    'psu'       => 'power',
    'case'      => 'computer',
    'cooler'    => 'mode_fan',
    'monitor'   => 'monitor',
    'accessory' => 'keyboard',
];
$catShortLabels = [
    'cpu'       => 'CPU',
    'mainboard' => 'Mainboard',
    'ram'       => 'RAM',
    'vga'       => 'Card VGA',
    'storage'   => 'Ổ cứng SSD',
    'psu'       => 'Nguồn PSU',
    'case'      => 'Vỏ Case',
    'cooler'    => 'Tản nhiệt',
];
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-10">

    <!-- 1. HERO: TỰ ĐỘNG XÂY DỰNG CẤU HÌNH PC -->
    <section class="hero-tech-banner rounded-2xl p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center shadow-lg border border-blue-500/20">
        <div class="lg:col-span-5 space-y-4 text-white">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-500/15 border border-sky-400/30 text-sky-300 text-xs font-bold">
                <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                <span>Smart PC Builder • Tự Động Phối Cấu Hình</span>
            </span>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-white leading-tight tracking-tight">
                Lên cấu hình PC chuẩn tương thích theo ngân sách
            </h1>
            <p class="text-sm text-slate-300 leading-relaxed">
                Chọn mức giá và nhu cầu, hệ thống tự phối linh kiện còn hàng và kiểm tra toàn bộ Socket, RAM, Case, VGA và công suất nguồn.
            </p>
            <div class="pt-1 flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-400 font-medium">Gợi ý nhanh:</span>
                <a href="/?page=builder&action=autobuild&budget=9000000&purpose=office&platform=Intel" class="px-3 py-1 rounded-full bg-white/10 hover:bg-blue-600 border border-white/15 text-white font-semibold transition-colors">Văn phòng 9tr</a>
                <a href="/?page=builder&action=autobuild&budget=15000000&purpose=gaming&platform=Intel" class="px-3 py-1 rounded-full bg-white/10 hover:bg-blue-600 border border-white/15 text-white font-semibold transition-colors">Gaming 15tr</a>
                <a href="/?page=builder&action=autobuild&budget=38000000&purpose=workstation&platform=all" class="px-3 py-1 rounded-full bg-white/10 hover:bg-blue-600 border border-white/15 text-white font-semibold transition-colors">Đồ họa 38tr</a>
            </div>
            <div class="pt-2 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-slate-300/90 border-t border-white/10">
                <span class="inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span> Kiểm tra 8 nhóm luật</span>
                <span class="inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span> Ước tính nguồn PSU</span>
                <span class="inline-flex items-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-indigo-400"></span> Lắp ráp miễn phí</span>
            </div>
        </div>

        <form action="/" method="GET" id="heroAutoBuildForm" class="lg:col-span-7 bg-white text-gray-900 border border-slate-200/80 rounded-xl p-5 sm:p-6 space-y-5 shadow-xl">
            <input type="hidden" name="page" value="builder"/>
            <input type="hidden" name="action" value="autobuild"/>
            <input type="hidden" name="budget" id="heroBudgetInput" value="20000000"/>
            <input type="hidden" name="purpose" id="heroPurposeInput" value="gaming"/>
            <input type="hidden" name="platform" id="heroPlatformInput" value="all"/>

            <!-- Ngân sách -->
            <div class="p-4 bg-brand-soft border border-brand-border rounded-xl">
                <div class="flex items-baseline justify-between mb-2.5">
                    <label for="budgetSlider" class="text-xs font-bold uppercase tracking-wide text-gray-600">Ngân sách dự kiến</label>
                    <span class="text-2xl font-extrabold text-brand tabular-nums"><span id="budgetDisplay">20.000.000</span>₫</span>
                </div>
                <input class="w-full pc-range cursor-pointer" id="budgetSlider" max="50" min="9" step="1" type="range" value="20"/>
                <div class="flex justify-between text-[11px] text-gray-500 mt-1.5 tabular-nums font-medium">
                    <span>9tr</span>
                    <span>20tr</span>
                    <span>35tr</span>
                    <span>50tr</span>
                </div>
            </div>

            <!-- Mục đích & Nền tảng -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="text-xs font-bold uppercase tracking-wide text-gray-500 block mb-1.5">Mục đích</label>
                    <div class="grid grid-cols-3 bg-brand-soft p-1 rounded-lg border border-brand-border/80 gap-1" id="usageSelector">
                        <button type="button" data-purpose="gaming" class="usage-btn py-1.5 rounded-md text-xs font-semibold transition-all bg-brand text-white shadow-sm">Chơi game</button>
                        <button type="button" data-purpose="workstation" class="usage-btn py-1.5 rounded-md text-xs font-semibold transition-all text-gray-700 hover:bg-white">Đồ họa</button>
                        <button type="button" data-purpose="office" class="usage-btn py-1.5 rounded-md text-xs font-semibold transition-all text-gray-700 hover:bg-white">Văn phòng</button>
                    </div>
                </div>

                <div>
                    <label class="text-xs font-bold uppercase tracking-wide text-gray-500 block mb-1.5">Nền tảng CPU</label>
                    <div class="grid grid-cols-3 bg-brand-soft p-1 rounded-lg border border-brand-border/80 gap-1" id="platformSelector">
                        <button type="button" data-platform="all" class="plat-btn py-1.5 rounded-md text-xs font-semibold transition-all bg-brand text-white shadow-sm">Tự động</button>
                        <button type="button" data-platform="Intel" class="plat-btn py-1.5 rounded-md text-xs font-semibold transition-all text-gray-700 hover:bg-white">Intel</button>
                        <button type="button" data-platform="AMD" class="plat-btn py-1.5 rounded-md text-xs font-semibold transition-all text-gray-700 hover:bg-white">AMD</button>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <a href="/?page=builder" class="text-xs font-semibold text-gray-600 hover:text-brand transition-colors">
                    Hoặc tự chọn từng linh kiện →
                </a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white text-sm font-bold rounded-lg transition-all inline-flex items-center gap-1.5 shadow-md shadow-blue-600/25">
                    <span class="material-symbols-outlined text-[18px]">build</span>
                    <span>Gợi ý cấu hình ngay</span>
                </button>
            </div>
        </form>
    </section>

    <!-- 2. DẢI DANH MỤC NGANG GỌN NHẸ -->
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-extrabold uppercase tracking-wide text-brand-deep">Nhóm linh kiện chính</h2>
            <a href="/?page=catalog" class="text-xs font-semibold text-brand hover:underline">Tất cả danh mục →</a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            <?php foreach (array_slice($categories, 0, 8) as $cat): ?>
                <?php
                $mIcon = $catMaterialIcons[$cat['component_type']] ?? 'memory';
                $shortName = $catShortLabels[$cat['component_type']] ?? $cat['name'];
                ?>
                <a href="/?page=catalog&category_id=<?= (int) $cat['id'] ?>"
                   class="group pc-card bg-white border border-brand-border/90 hover:border-brand rounded-xl py-3.5 px-2 flex flex-col items-center justify-center gap-2 text-center shadow-sm">
                    <span class="w-10 h-10 rounded-xl bg-brand-light text-brand group-hover:bg-brand group-hover:text-white flex items-center justify-center transition-colors">
                        <span class="material-symbols-outlined text-[20px]"><?= e($mIcon) ?></span>
                    </span>
                    <span class="text-xs font-bold text-gray-800 group-hover:text-brand truncate max-w-full"><?= e($shortName) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- 3. LINH KIỆN NỔI BẬT -->
    <section class="space-y-4">
        <div class="flex items-end justify-between gap-4 pb-2.5 border-b border-brand-border">
            <div>
                <h2 class="text-xl font-extrabold text-brand-deep">Linh kiện nổi bật</h2>
                <p class="text-xs text-gray-600 mt-0.5">Sản phẩm chính hãng đang được quan tâm nhiều nhất</p>
            </div>
            <a href="/?page=catalog" class="px-3.5 py-1.5 rounded-lg bg-white border border-brand-border hover:bg-brand hover:text-white hover:border-brand text-xs font-bold text-brand-deep whitespace-nowrap transition-colors shadow-sm">
                Xem tất cả →
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($featuredProducts as $p): ?>
                <?php
                $isFav = in_array((int) $p['id'], $wishlistIds ?? [], true);
                $outOfStock = (int) $p['stock_qty'] <= 0;
                $isBuilderSlot = array_key_exists($p['component_type'], pc_component_slots());
                ?>
                <div class="group pc-card bg-white border border-brand-border/90 hover:border-brand/70 rounded-xl p-4 shadow-sm flex flex-col justify-between relative">
                    <form action="/?page=product&action=wishlist_toggle" method="POST" class="absolute top-3.5 right-3.5 z-10">
                        <?= csrf_field() ?>
                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                        <input type="hidden" name="return_to" value="/?page=home"/>
                        <button type="submit" title="<?= $isFav ? 'Bỏ yêu thích' : 'Lưu yêu thích' ?>"
                                class="w-7 h-7 rounded-full bg-white/95 border border-brand-border/70 shadow-sm flex items-center justify-center transition-colors <?= $isFav ? 'text-rose-500' : 'text-gray-400 hover:text-rose-500' ?>">
                            <span class="text-base leading-none"><?= $isFav ? '♥' : '♡' ?></span>
                        </button>
                    </form>

                    <div>
                        <a href="/?page=product&id=<?= (int) $p['id'] ?>" class="relative block h-44 bg-brand-soft border border-brand-border/60 rounded-lg p-4 mb-3.5 flex items-center justify-center overflow-hidden">
                            <img src="<?= e(product_image_url($p)) ?>" alt="<?= e($p['name']) ?>" loading="lazy" class="max-h-full object-contain group-hover:scale-[1.05] transition-transform duration-200"/>
                            <?php if ((int) $p['discount_percent'] > 0): ?>
                                <span class="absolute top-2.5 left-2.5 px-2 py-0.5 bg-accent text-white text-[10px] font-bold rounded-md shadow-sm">
                                    -<?= (int) $p['discount_percent'] ?>%
                                </span>
                            <?php endif; ?>
                        </a>

                        <div class="flex items-center justify-between text-[11px] mb-1">
                            <span class="text-brand font-bold"><?= e($p['brand_name']) ?></span>
                            <span class="<?= $outOfStock ? 'text-red-500 font-medium' : 'text-emerald-700 font-medium' ?>">
                                <?= $outOfStock ? 'Hết hàng' : 'Còn hàng' ?>
                            </span>
                        </div>

                        <a href="/?page=product&id=<?= (int) $p['id'] ?>"
                           class="block text-sm font-semibold text-gray-900 hover:text-brand line-clamp-2 min-h-[40px] leading-snug">
                            <?= e($p['name']) ?>
                        </a>
                    </div>

                    <div class="pt-3.5 mt-3.5 border-t border-brand-border/60 space-y-3">
                        <div class="flex items-baseline gap-2">
                            <span class="text-base font-extrabold text-brand tabular-nums"><?= format_vnd($p['final_price']) ?></span>
                            <?php if (!empty($p['sale_price']) && $p['sale_price'] < $p['price']): ?>
                                <span class="text-xs text-gray-400 line-through tabular-nums"><?= format_vnd($p['price']) ?></span>
                            <?php endif; ?>
                        </div>

                        <div class="flex items-center gap-2">
                            <form action="/?page=cart&action=add" method="POST" class="flex-1">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                <button type="submit" <?= $outOfStock ? 'disabled' : '' ?>
                                        class="w-full py-2 px-3 bg-brand-light hover:bg-brand disabled:opacity-50 text-brand hover:text-white text-xs font-bold rounded-lg transition-colors">
                                    <?= $outOfStock ? 'Hết hàng' : 'Thêm vào giỏ' ?>
                                </button>
                            </form>
                            <?php if ($isBuilderSlot): ?>
                                <form action="/?page=builder&action=select" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="slot" value="<?= e($p['component_type']) ?>"/>
                                    <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                    <button type="submit" <?= $outOfStock ? 'disabled' : '' ?> title="Đưa vào Bộ cấu hình PC"
                                            class="p-2 bg-brand-soft hover:bg-brand-deep hover:text-white disabled:opacity-50 text-brand-deep rounded-lg transition-colors flex items-center justify-center border border-brand-border/80">
                                        <span class="material-symbols-outlined text-[16px]">build</span>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Dải điểm mạnh cửa hàng (3 thẻ sắc nét theo mã màu ngữ nghĩa) -->
    <section class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
        <div class="bg-white border border-brand-border/90 rounded-xl px-4 py-4 shadow-sm flex items-center gap-3.5">
            <span class="w-10 h-10 rounded-xl bg-brand-light text-brand flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">verified</span>
            </span>
            <div>
                <div class="font-bold text-brand-deep text-sm">Tương thích phần cứng 100%</div>
                <div class="text-gray-600 mt-0.5">Tự động đối chiếu Socket, RAM, Case, Tản nhiệt & PSU</div>
            </div>
        </div>
        <div class="bg-white border border-brand-border/90 rounded-xl px-4 py-4 shadow-sm flex items-center gap-3.5">
            <span class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">qr_code_2</span>
            </span>
            <div>
                <div class="font-bold text-brand-deep text-sm">Bảo hành điện tử theo S/N</div>
                <div class="text-gray-600 mt-0.5">Xuất hóa đơn A4 & gửi phiếu RMA trực tuyến dễ dàng</div>
            </div>
        </div>
        <div class="bg-white border border-brand-border/90 rounded-xl px-4 py-4 shadow-sm flex items-center gap-3.5">
            <span class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-700 flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[22px]">construction</span>
            </span>
            <div>
                <div class="font-bold text-brand-deep text-sm">Lắp ráp trọn bộ miễn phí</div>
                <div class="text-gray-600 mt-0.5">Đi dây gọn gàng, test ổn định trước khi bàn giao</div>
            </div>
        </div>
    </section>

    <!-- 4. LINH KIỆN VỪA XEM (Chỉ hiện khi đã xem sản phẩm) -->
    <?php if (!empty($recentlyViewed)): ?>
        <section class="space-y-3">
            <h2 class="text-base font-extrabold text-brand-deep">Vừa xem gần đây</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($recentlyViewed as $rv): ?>
                    <a href="/?page=product&id=<?= (int) $rv['id'] ?>" class="bg-white border border-brand-border/80 hover:border-brand rounded-xl p-3 transition-all shadow-sm flex items-center gap-3">
                        <img src="<?= e(product_image_url($rv)) ?>" alt="<?= e($rv['name']) ?>" loading="lazy" class="w-12 h-12 object-contain bg-brand-soft rounded-lg p-1 shrink-0"/>
                        <div class="min-w-0">
                            <div class="text-xs font-semibold text-gray-900 line-clamp-1"><?= e($rv['name']) ?></div>
                            <div class="text-xs font-extrabold text-brand tabular-nums mt-0.5"><?= format_vnd($rv['final_price']) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <script>
        (function () {
            const slider = document.getElementById('budgetSlider');
            const display = document.getElementById('budgetDisplay');
            const budgetInput = document.getElementById('heroBudgetInput');
            const purposeInput = document.getElementById('heroPurposeInput');
            const platformInput = document.getElementById('heroPlatformInput');
            const usageBtns = document.querySelectorAll('.usage-btn');
            const platBtns = document.querySelectorAll('.plat-btn');

            if (slider) {
                const syncRangeTrack = () => {
                    const min = Number(slider.min || 9);
                    const max = Number(slider.max || 50);
                    const val = Number(slider.value || 20);
                    const pct = Math.max(0, Math.min(100, ((val - min) / (max - min)) * 100));
                    const isDark = document.documentElement.classList.contains('dark');
                    const fill = isDark ? '#3b82f6' : '#2563eb';
                    const rest = isDark ? '#1e293b' : '#dbeafe';
                    slider.style.background = `linear-gradient(to right, ${fill} 0%, ${fill} ${pct}%, ${rest} ${pct}%, ${rest} 100%)`;
                };
                syncRangeTrack();
                slider.addEventListener('input', function (e) {
                    const vnd = parseInt(e.target.value, 10) * 1000000;
                    display.textContent = vnd.toLocaleString('vi-VN');
                    budgetInput.value = vnd;
                    syncRangeTrack();
                });
                window.addEventListener('pcstore:themechange', syncRangeTrack);
            }
            usageBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    purposeInput.value = this.getAttribute('data-purpose') || 'gaming';
                    usageBtns.forEach(b => b.className = 'usage-btn py-1.5 rounded-md text-xs font-semibold transition-all text-gray-700 hover:bg-white');
                    this.className = 'usage-btn py-1.5 rounded-md text-xs font-semibold transition-all bg-brand text-white shadow-sm';
                });
            });
            platBtns.forEach(btn => {
                btn.addEventListener('click', function () {
                    platformInput.value = this.getAttribute('data-platform') || 'all';
                    platBtns.forEach(b => b.className = 'plat-btn py-1.5 rounded-md text-xs font-semibold transition-all text-gray-700 hover:bg-white');
                    this.className = 'plat-btn py-1.5 rounded-md text-xs font-semibold transition-all bg-brand text-white shadow-sm';
                });
            });
        })();
    </script>
</div>
