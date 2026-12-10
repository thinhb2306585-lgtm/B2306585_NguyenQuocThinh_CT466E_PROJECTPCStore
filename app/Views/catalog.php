<?php
$compareIds = $compareIds ?? [];
$currentPage = max(1, (int) ($currentPage ?? ($_GET['p'] ?? 1)));
$totalPages = max(1, (int) ($totalPages ?? 1));
$totalProducts = (int) ($totalProducts ?? count($products));

// Tạo URL giữ nguyên bộ lọc hiện tại (dùng cho phân trang, sắp xếp & return_to)
$baseParams = array_filter([
    'page'        => 'catalog',
    'q'           => $filters['keyword'] ?? '',
    'category_id' => $filters['category_id'] ?? '',
    'brand_id'    => $filters['brand_id'] ?? '',
    'socket'      => $filters['socket'] ?? '',
    'ram_type'    => $filters['ram_type'] ?? '',
    'min_price'   => $filters['min_price'] ?? '',
    'max_price'   => $filters['max_price'] ?? '',
    'sort'        => ($filters['sort'] ?? 'default') !== 'default' ? $filters['sort'] : '',
], fn($v) => $v !== null && $v !== '');

$currentCatalogUrl = '/?' . http_build_query(array_merge($baseParams, $currentPage > 1 ? ['p' => $currentPage] : []));
$pageUrl = static function (int $p) use ($baseParams): string {
    return '/?' . http_build_query(array_merge($baseParams, ['p' => $p]));
};
$pricePresetUrl = static function (string $min, string $max) use ($baseParams): string {
    $params = $baseParams;
    unset($params['min_price'], $params['max_price']);
    if ($min !== '') $params['min_price'] = $min;
    if ($max !== '') $params['max_price'] = $max;
    return '/?' . http_build_query($params);
};
$hasActiveFilter = count($baseParams) > 1;
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-7 items-start">
        <!-- Bộ lọc bên trái tông Midnight Cobalt -->
        <aside class="lg:col-span-3">
            <div class="bg-white border border-brand-border/90 rounded-xl overflow-hidden sticky top-24 shadow-sm">
                <div class="px-4 py-3 hero-tech-banner text-white flex items-center justify-between">
                    <span class="font-bold text-sm flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[17px] text-sky-400">tune</span>
                        <span>Bộ lọc linh kiện</span>
                    </span>
                    <?php if ($hasActiveFilter): ?>
                        <a href="/?page=catalog" class="text-xs font-semibold text-sky-300 hover:text-white underline">Đặt lại</a>
                    <?php endif; ?>
                </div>
                <form action="/" method="GET" class="p-4 space-y-3.5 text-sm">
                    <input type="hidden" name="page" value="catalog"/>
                    <?php if (($filters['sort'] ?? 'default') !== 'default'): ?>
                        <input type="hidden" name="sort" value="<?= e($filters['sort']) ?>"/>
                    <?php endif; ?>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Từ khóa</label>
                        <input type="text" name="q" value="<?= e($filters['keyword'] ?? '') ?>" placeholder="RTX 4060, 13400F..."
                               class="w-full px-3 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand"/>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Danh mục</label>
                        <select name="category_id" class="w-full px-2.5 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand">
                            <option value="">Tất cả danh mục</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" <?= ((int) ($filters['category_id'] ?? 0) === (int) $c['id']) ? 'selected' : '' ?>>
                                    <?= e($c['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Thương hiệu</label>
                        <select name="brand_id" class="w-full px-2.5 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand">
                            <option value="">Tất cả hãng</option>
                            <?php foreach ($brands as $b): ?>
                                <option value="<?= (int) $b['id'] ?>" <?= ((int) ($filters['brand_id'] ?? 0) === (int) $b['id']) ? 'selected' : '' ?>>
                                    <?= e($b['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Socket</label>
                            <select name="socket" class="w-full px-2 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs">
                                <option value="">Tất cả</option>
                                <?php foreach (['LGA1700', 'LGA1851', 'LGA1200', 'AM5', 'AM4'] as $sk): ?>
                                    <option value="<?= $sk ?>" <?= (($filters['socket'] ?? '') === $sk) ? 'selected' : '' ?>><?= $sk ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">RAM</label>
                            <select name="ram_type" class="w-full px-2 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs">
                                <option value="">Tất cả</option>
                                <option value="DDR4" <?= (($filters['ram_type'] ?? '') === 'DDR4') ? 'selected' : '' ?>>DDR4</option>
                                <option value="DDR5" <?= (($filters['ram_type'] ?? '') === 'DDR5') ? 'selected' : '' ?>>DDR5</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wide text-brand-deep mb-1">Khoảng giá (VNĐ)</label>
                        <div class="grid grid-cols-2 gap-2">
                            <input type="number" name="min_price" min="0" step="100000" value="<?= e((string) ($filters['min_price'] ?? '')) ?>" placeholder="Từ..."
                                   class="w-full px-2.5 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand"/>
                            <input type="number" name="max_price" min="0" step="100000" value="<?= e((string) ($filters['max_price'] ?? '')) ?>" placeholder="Đến..."
                                   class="w-full px-2.5 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand"/>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mt-2">
                            <a href="<?= e($pricePresetUrl('', '2000000')) ?>" class="px-2 py-0.5 rounded-full bg-brand-soft border border-brand-border/70 hover:bg-brand hover:text-white hover:border-brand text-brand-deep text-[11px] font-semibold transition-colors">&lt; 2tr</a>
                            <a href="<?= e($pricePresetUrl('2000000', '5000000')) ?>" class="px-2 py-0.5 rounded-full bg-brand-soft border border-brand-border/70 hover:bg-brand hover:text-white hover:border-brand text-brand-deep text-[11px] font-semibold transition-colors">2–5tr</a>
                            <a href="<?= e($pricePresetUrl('5000000', '10000000')) ?>" class="px-2 py-0.5 rounded-full bg-brand-soft border border-brand-border/70 hover:bg-brand hover:text-white hover:border-brand text-brand-deep text-[11px] font-semibold transition-colors">5–10tr</a>
                            <a href="<?= e($pricePresetUrl('10000000', '')) ?>" class="px-2 py-0.5 rounded-full bg-brand-soft border border-brand-border/70 hover:bg-brand hover:text-white hover:border-brand text-brand-deep text-[11px] font-semibold transition-colors">&gt; 10tr</a>
                        </div>
                    </div>

                    <button type="submit" class="w-full py-2 bg-brand hover:bg-brand-dark text-white text-xs font-bold rounded-lg transition-colors shadow-sm">
                        Áp dụng lọc
                    </button>
                </form>
            </div>
        </aside>

        <!-- Danh sách sản phẩm -->
        <div class="lg:col-span-9 space-y-5">
            <!-- Thanh tiêu đề + Sắp xếp gọn gàng -->
            <div class="bg-white border border-brand-border/80 rounded-xl px-5 py-3.5 shadow-sm flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-extrabold text-brand-deep">Danh mục linh kiện</h1>
                    <p class="text-xs text-gray-500 mt-0.5">
                        <strong class="text-brand"><?= $totalProducts ?></strong> sản phẩm<?= $totalPages > 1 ? " • Trang {$currentPage}/{$totalPages}" : '' ?>
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    <?php if (count($compareIds) > 0): ?>
                        <a href="/?page=compare" class="inline-flex items-center gap-1 px-3 py-1.5 bg-brand-light hover:bg-brand text-brand-deep hover:text-white text-xs font-bold rounded-lg transition-colors">
                            <span class="material-symbols-outlined text-[15px]">compare_arrows</span>
                            <span>So sánh (<?= count($compareIds) ?>/3)</span>
                        </a>
                    <?php endif; ?>

                    <form action="/" method="GET" class="flex items-center gap-1.5">
                        <?php foreach ($baseParams as $k => $v): ?>
                            <?php if ($k === 'sort') continue; ?>
                            <input type="hidden" name="<?= e((string) $k) ?>" value="<?= e((string) $v) ?>"/>
                        <?php endforeach; ?>
                        <select name="sort" onchange="this.form.submit()" aria-label="Sắp xếp sản phẩm"
                                class="px-3 py-1.5 bg-brand-soft border border-brand-border/80 rounded-lg text-xs font-semibold text-brand-deep focus:outline-none focus:border-brand">
                            <option value="default" <?= (($filters['sort'] ?? '') === 'default') ? 'selected' : '' ?>>Nổi bật nhất</option>
                            <option value="price_asc" <?= (($filters['sort'] ?? '') === 'price_asc') ? 'selected' : '' ?>>Giá thấp đến cao</option>
                            <option value="price_desc" <?= (($filters['sort'] ?? '') === 'price_desc') ? 'selected' : '' ?>>Giá cao xuống thấp</option>
                        </select>
                    </form>
                </div>
            </div>

            <?php if (empty($products)): ?>
                <div class="bg-white border border-brand-border/80 rounded-xl p-12 text-center shadow-sm">
                    <p class="text-sm font-semibold text-gray-800">Không tìm thấy linh kiện phù hợp.</p>
                    <p class="text-xs text-gray-500 mt-1">Thử bỏ bớt điều kiện lọc hoặc nhập từ khóa khác.</p>
                    <a href="/?page=catalog" class="inline-block mt-4 px-4 py-2 bg-brand text-white text-xs font-bold rounded-lg">Xem tất cả linh kiện</a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    <?php foreach ($products as $p): ?>
                        <?php
                        $specList = [];
                        foreach ($p['specs_arr'] as $k => $v) {
                            if ($k !== 'tier' && !is_bool($v) && !is_array($v) && count($specList) < 2) {
                                $specList[] = (string) $v;
                            }
                        }
                        $inCompare = in_array((int) $p['id'], $compareIds, true);
                        $isFav = in_array((int) $p['id'], $wishlistIds ?? [], true);
                        $outOfStock = (int) $p['stock_qty'] <= 0;
                        $isBuilderSlot = array_key_exists($p['component_type'], pc_component_slots());
                        ?>
                        <div class="group pc-card bg-white border border-brand-border/90 hover:border-brand/70 rounded-xl p-4 shadow-sm flex flex-col justify-between relative">
                            <form action="/?page=product&action=wishlist_toggle" method="POST" class="absolute top-3.5 right-3.5 z-10">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                <input type="hidden" name="return_to" value="<?= e($currentCatalogUrl) ?>"/>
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

                                <a href="/?page=product&id=<?= (int) $p['id'] ?>" class="block text-sm font-semibold text-gray-900 hover:text-brand line-clamp-2 min-h-[40px] leading-snug mb-1">
                                    <?= e($p['name']) ?>
                                </a>

                                <p class="text-xs text-gray-500 truncate"><?= e(implode(' • ', $specList)) ?></p>
                            </div>

                            <div class="pt-3.5 mt-3.5 border-t border-brand-border/60 space-y-3">
                                <div class="flex items-baseline gap-2">
                                    <span class="text-base font-extrabold text-brand tabular-nums"><?= format_vnd($p['final_price']) ?></span>
                                    <?php if (!empty($p['sale_price']) && $p['sale_price'] < $p['price']): ?>
                                        <span class="text-xs text-gray-400 line-through tabular-nums"><?= format_vnd($p['price']) ?></span>
                                    <?php endif; ?>
                                </div>

                                <div class="flex items-center gap-1.5">
                                    <form action="/?page=cart&action=add" method="POST" class="flex-1">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                        <button type="submit" <?= $outOfStock ? 'disabled' : '' ?>
                                                class="w-full py-2 px-3 bg-brand-light hover:bg-brand disabled:opacity-50 text-brand hover:text-white text-xs font-bold rounded-lg transition-colors">
                                            <?= $outOfStock ? 'Hết hàng' : 'Thêm vào giỏ' ?>
                                        </button>
                                    </form>

                                    <form action="/?page=compare&action=<?= $inCompare ? 'remove' : 'add' ?>" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                        <input type="hidden" name="return_to" value="<?= e($currentCatalogUrl) ?>"/>
                                        <button type="submit" title="<?= $inCompare ? 'Đang so sánh (bấm để bỏ)' : 'Thêm vào bảng so sánh' ?>"
                                                class="p-2 rounded-lg transition-colors flex items-center justify-center border <?= $inCompare ? 'bg-brand border-brand text-white' : 'bg-brand-soft border-brand-border/70 hover:bg-brand-light text-brand-deep' ?>">
                                            <span class="material-symbols-outlined text-[16px]">compare_arrows</span>
                                        </button>
                                    </form>

                                    <?php if ($isBuilderSlot): ?>
                                        <form action="/?page=builder&action=select" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="slot" value="<?= e($p['component_type']) ?>"/>
                                            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                            <button type="submit" <?= $outOfStock ? 'disabled' : '' ?> title="Đưa vào Bộ cấu hình PC"
                                                    class="p-2 bg-brand-soft border border-brand-border/70 hover:bg-brand-deep hover:text-white disabled:opacity-50 text-brand-deep rounded-lg transition-colors flex items-center justify-center">
                                                <span class="material-symbols-outlined text-[16px]">build</span>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Phân trang -->
                <?php if ($totalPages > 1): ?>
                    <nav class="pt-2 flex flex-wrap items-center justify-between gap-3 text-xs" aria-label="Phân trang danh mục">
                        <span class="text-gray-600">Trang <strong class="text-brand-deep"><?= $currentPage ?></strong> / <?= $totalPages ?></span>
                        <div class="flex items-center gap-1">
                            <?php if ($currentPage > 1): ?>
                                <a href="<?= e($pageUrl($currentPage - 1)) ?>" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold">← Trước</a>
                            <?php endif; ?>

                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="<?= e($pageUrl($i)) ?>"
                                   class="px-3 py-1.5 rounded-lg font-bold <?= $i === $currentPage ? 'bg-brand text-white' : 'border border-gray-200 bg-white hover:bg-gray-50 text-gray-700' ?>">
                                    <?= $i ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($currentPage < $totalPages): ?>
                                <a href="<?= e($pageUrl($currentPage + 1)) ?>" class="px-3 py-1.5 rounded-lg border border-gray-200 bg-white hover:bg-gray-50 text-gray-700 font-semibold">Sau →</a>
                            <?php endif; ?>
                        </div>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
