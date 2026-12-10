<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Tiêu đề -->
    <div class="hero-tech-banner rounded-xl px-5 py-4 shadow-sm flex flex-wrap items-center justify-between gap-3 text-white">
        <div>
            <h1 class="text-xl font-extrabold text-white">So sánh thông số linh kiện</h1>
            <p class="text-xs text-slate-300 mt-0.5">
                Đặt tối đa 3 linh kiện cùng nhóm cạnh nhau để đối chiếu giá bán, bảo hành và toàn bộ thông số kỹ thuật.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <?php if (!empty($products)): ?>
                <form action="/?page=compare&action=clear" method="POST">
                    <?= csrf_field() ?>
                    <button type="submit" class="px-3 py-2 bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-semibold rounded-lg transition-colors">
                        Xóa danh sách
                    </button>
                </form>
            <?php endif; ?>
            <a href="/?page=catalog" class="px-3.5 py-2 bg-white hover:bg-brand-light text-brand-deep text-xs font-bold rounded-lg transition-colors">
                + Chọn thêm linh kiện
            </a>
        </div>
    </div>

    <?php if (empty($products)): ?>
        <div class="bg-white border border-gray-200 rounded-lg p-12 text-center space-y-4">
            <div class="w-12 h-12 rounded-full bg-brand-light text-brand mx-auto flex items-center justify-center">
                <span class="material-symbols-outlined text-[26px]">compare_arrows</span>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900">Chưa có linh kiện nào trong bảng so sánh</h2>
                <p class="text-xs text-gray-500 mt-1">Bấm nút <strong>+ So sánh</strong> ở trang Danh mục hoặc Chi tiết sản phẩm (tối đa 3 linh kiện cùng loại).</p>
            </div>
            <div class="flex flex-wrap justify-center gap-2 pt-1">
                <a href="/?page=catalog&category_id=1" class="px-3.5 py-2 rounded-md bg-brand-light text-brand hover:bg-brand hover:text-white text-xs font-bold transition-colors">So sánh CPU</a>
                <a href="/?page=catalog&category_id=4" class="px-3.5 py-2 rounded-md bg-brand-light text-brand hover:bg-brand hover:text-white text-xs font-bold transition-colors">So sánh Card màn hình</a>
                <a href="/?page=catalog&category_id=2" class="px-3.5 py-2 rounded-md bg-brand-light text-brand hover:bg-brand hover:text-white text-xs font-bold transition-colors">So sánh Mainboard</a>
                <a href="/?page=catalog&category_id=3" class="px-3.5 py-2 rounded-md bg-brand-light text-brand hover:bg-brand hover:text-white text-xs font-bold transition-colors">So sánh RAM</a>
            </div>
        </div>
    <?php else: ?>
        <!-- Bảng so sánh chi tiết -->
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm min-w-[680px]">
                    <thead>
                        <tr class="border-b border-gray-200 align-top">
                            <th class="p-4 w-52 bg-gray-50 text-xs font-bold uppercase text-gray-600">
                                Tiêu chí đối chiếu
                                <div class="font-normal normal-case text-[11px] text-gray-400 mt-1">
                                    Nhóm: <strong class="text-gray-700"><?= e($products[0]['category_name']) ?></strong>
                                </div>
                            </th>
                            <?php foreach ($products as $p): ?>
                                <th class="p-4 border-l border-gray-200 min-w-[210px]">
                                    <div class="flex justify-end mb-2">
                                        <form action="/?page=compare&action=remove" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                            <input type="hidden" name="return_to" value="/?page=compare"/>
                                            <button type="submit" class="text-[11px] text-gray-400 hover:text-red-600 font-semibold">✕ Bỏ</button>
                                        </form>
                                    </div>
                                    <a href="/?page=product&id=<?= (int) $p['id'] ?>" class="block h-32 bg-gray-50 rounded-md p-2.5 mb-3 flex items-center justify-center">
                                        <img src="<?= e(product_image_url($p)) ?>" alt="<?= e($p['name']) ?>" class="max-h-full object-contain"/>
                                    </a>
                                    <div class="text-[11px] text-gray-500 font-medium"><?= e($p['brand_name']) ?> • <?= e($p['sku']) ?></div>
                                    <a href="/?page=product&id=<?= (int) $p['id'] ?>" class="block text-sm font-bold text-gray-900 hover:text-brand mt-0.5 line-clamp-2 min-h-[40px]">
                                        <?= e($p['name']) ?>
                                    </a>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <!-- Giá bán -->
                        <tr>
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 text-xs">Giá bán</td>
                            <?php foreach ($products as $p): ?>
                                <?php $isBestPrice = count($products) > 1 && (float) $p['final_price'] === (float) $minPrice; ?>
                                <td class="px-4 py-3 border-l border-gray-200">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="text-base font-extrabold text-brand tabular-nums"><?= format_vnd($p['final_price']) ?></span>
                                        <?php if ($isBestPrice): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-brand-light text-brand text-[10px] font-bold">Giá tốt nhất</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($p['sale_price']) && $p['sale_price'] < $p['price']): ?>
                                        <div class="text-xs text-gray-400 line-through tabular-nums"><?= format_vnd($p['price']) ?></div>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Tồn kho -->
                        <tr>
                            <td class="px-4 py-2.5 bg-gray-50 font-semibold text-gray-700 text-xs">Tình trạng kho</td>
                            <?php foreach ($products as $p): ?>
                                <td class="px-4 py-2.5 border-l border-gray-200 text-xs font-semibold <?= (int) $p['stock_qty'] > 0 ? 'text-emerald-700' : 'text-red-600' ?>">
                                    <?= (int) $p['stock_qty'] > 0 ? 'Còn ' . (int) $p['stock_qty'] . ' sản phẩm' : 'Tạm hết hàng' ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Bảo hành -->
                        <tr>
                            <td class="px-4 py-2.5 bg-gray-50 font-semibold text-gray-700 text-xs">Bảo hành chính hãng</td>
                            <?php foreach ($products as $p): ?>
                                <?php $isBestW = count($products) > 1 && (int) $p['warranty_months'] === (int) $maxWarranty; ?>
                                <td class="px-4 py-2.5 border-l border-gray-200 text-xs font-semibold text-gray-900">
                                    <?= (int) $p['warranty_months'] ?> tháng
                                    <?php if ($isBestW): ?>
                                        <span class="ml-1 px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold">Lâu nhất</span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- TDP -->
                        <tr>
                            <td class="px-4 py-2.5 bg-gray-50 font-semibold text-gray-700 text-xs">Công suất tiêu thụ (TDP)</td>
                            <?php foreach ($products as $p): ?>
                                <td class="px-4 py-2.5 border-l border-gray-200 text-xs font-semibold text-gray-900 tabular-nums">
                                    <?= (int) $p['tdp_watts'] ?>W
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Đánh giá -->
                        <tr>
                            <td class="px-4 py-2.5 bg-gray-50 font-semibold text-gray-700 text-xs">Đánh giá người dùng</td>
                            <?php foreach ($products as $p): ?>
                                <td class="px-4 py-2.5 border-l border-gray-200 text-xs">
                                    <span class="font-bold text-amber-600">★ <?= e((string) $p['avg_rating']) ?>/5</span>
                                    <span class="text-gray-400">(<?= (int) $p['review_count'] ?> lượt)</span>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Các thông số JSONB động -->
                        <?php foreach ($specKeys as $sKey): ?>
                            <?php
                            if ($sKey === 'tier') continue;
                            $values = [];
                            foreach ($products as $p) {
                                $values[] = array_key_exists($sKey, $p['specs_arr'] ?? [])
                                    ? format_spec_value($p['specs_arr'][$sKey])
                                    : '—';
                            }
                            $hasDiff = count(array_unique($values)) > 1;
                            ?>
                            <tr class="<?= $hasDiff ? 'bg-brand-light/35' : '' ?>">
                                <td class="px-4 py-2.5 bg-gray-50 font-semibold text-gray-700 text-xs">
                                    <?= e(spec_label((string) $sKey)) ?>
                                    <?php if ($hasDiff): ?>
                                        <span class="ml-1 text-[10px] text-brand font-bold">• Khác biệt</span>
                                    <?php endif; ?>
                                </td>
                                <?php foreach ($values as $valText): ?>
                                    <td class="px-4 py-2.5 border-l border-gray-200 text-xs font-semibold text-gray-900">
                                        <?= e($valText) ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>

                        <!-- Thao tác -->
                        <tr class="bg-gray-50/70">
                            <td class="px-4 py-3 bg-gray-50 font-semibold text-gray-700 text-xs">Chọn mua</td>
                            <?php foreach ($products as $p): ?>
                                <td class="px-4 py-3 border-l border-gray-200">
                                    <div class="flex flex-col gap-1.5">
                                        <form action="/?page=cart&action=add" method="POST">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                            <button type="submit" <?= (int) $p['stock_qty'] <= 0 ? 'disabled' : '' ?>
                                                    class="w-full py-1.5 px-3 bg-brand hover:bg-brand-dark disabled:opacity-50 text-white text-xs font-bold rounded transition-colors">
                                                Thêm vào giỏ
                                            </button>
                                        </form>
                                        <?php if (array_key_exists($p['component_type'], pc_component_slots())): ?>
                                            <form action="/?page=builder&action=select" method="POST">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="slot" value="<?= e($p['component_type']) ?>"/>
                                                <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                                <button type="submit" <?= (int) $p['stock_qty'] <= 0 ? 'disabled' : '' ?>
                                                        class="w-full py-1.5 px-3 bg-gray-900 hover:bg-gray-800 disabled:opacity-50 text-white text-xs font-semibold rounded transition-colors">
                                                    + Đưa vào Build PC
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Gợi ý thêm sản phẩm cùng nhóm -->
        <?php if (!empty($suggestions)): ?>
            <div class="bg-white border border-gray-200 rounded-lg p-5">
                <h2 class="text-sm font-bold text-gray-900 mb-3">Thêm sản phẩm cùng loại để so sánh (<?= count($products) ?>/3)</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                    <?php foreach ($suggestions as $sug): ?>
                        <div class="border border-gray-200 rounded-md p-3 flex flex-col justify-between gap-2">
                            <div class="flex items-center gap-2.5">
                                <img src="<?= e(product_image_url($sug)) ?>" alt="<?= e($sug['name']) ?>" class="w-12 h-12 object-contain bg-gray-50 rounded p-1 shrink-0"/>
                                <div class="min-w-0">
                                    <a href="/?page=product&id=<?= (int) $sug['id'] ?>" class="text-xs font-semibold text-gray-900 hover:text-brand line-clamp-2"><?= e($sug['name']) ?></a>
                                    <div class="text-xs font-bold text-brand tabular-nums mt-0.5"><?= format_vnd($sug['final_price']) ?></div>
                                </div>
                            </div>
                            <form action="/?page=compare&action=add" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="product_id" value="<?= (int) $sug['id'] ?>"/>
                                <input type="hidden" name="return_to" value="/?page=compare"/>
                                <button type="submit" class="w-full py-1.5 bg-brand-light hover:bg-brand text-brand hover:text-white text-xs font-bold rounded transition-colors">
                                    + Thêm vào so sánh
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
