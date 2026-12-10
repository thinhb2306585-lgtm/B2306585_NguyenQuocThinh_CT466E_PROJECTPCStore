<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Breadcrumb -->
    <nav class="text-xs text-gray-500 flex items-center gap-1.5">
        <a href="/?page=home" class="hover:text-brand">Trang chủ</a>
        <span>/</span>
        <a href="/?page=catalog&category_id=<?= (int) $product['category_id'] ?>" class="hover:text-brand"><?= e($product['category_name']) ?></a>
        <span>/</span>
        <span class="text-gray-800 font-medium truncate"><?= e($product['name']) ?></span>
    </nav>

    <!-- Khối sản phẩm chính -->
    <div class="bg-white border border-brand-border/80 rounded-xl p-6 shadow-sm grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Hình ảnh -->
        <div class="lg:col-span-5">
            <div class="h-80 bg-brand-soft border border-brand-border/60 rounded-xl flex items-center justify-center p-6">
                <img src="<?= e(product_image_url($product)) ?>" alt="<?= e($product['name']) ?>" class="max-h-full object-contain"/>
            </div>
            <div class="grid grid-cols-3 gap-2 mt-3 text-center text-xs">
                <div class="p-2.5 bg-brand-soft border border-brand-border/70 rounded-lg">
                    <div class="text-gray-500">Mã SKU</div>
                    <div class="font-bold text-brand-deep mt-0.5"><?= e($product['sku']) ?></div>
                </div>
                <div class="p-2.5 bg-brand-soft border border-brand-border/70 rounded-lg">
                    <div class="text-gray-500">Bảo hành</div>
                    <div class="font-bold text-brand mt-0.5"><?= (int) $product['warranty_months'] ?> tháng</div>
                </div>
                <div class="p-2.5 bg-brand-soft border border-brand-border/70 rounded-lg">
                    <div class="text-gray-500">Công suất TDP</div>
                    <div class="font-bold text-brand-deep mt-0.5"><?= (int) $product['tdp_watts'] ?>W</div>
                </div>
            </div>
        </div>

        <!-- Thông tin & Mua hàng (Giá -> Nút mua ngay không bị đẩy xuống dưới) -->
        <div class="lg:col-span-7 flex flex-col justify-between gap-5">
            <div class="space-y-4">
                <div>
                    <div class="text-xs text-gray-500 mb-1">
                        Thương hiệu: <strong class="text-brand-deep"><?= e($product['brand_name']) ?></strong> •
                        Tình trạng: <strong class="<?= (int) $product['stock_qty'] > 0 ? 'text-emerald-700' : 'text-red-600' ?>"><?= (int) $product['stock_qty'] > 0 ? 'Còn hàng (' . (int) $product['stock_qty'] . ')' : 'Hết hàng' ?></strong> •
                        Đánh giá: <strong class="text-amber-500">★ <?= e((string) $product['avg_rating']) ?>/5</strong> (<?= (int) $product['review_count'] ?>)
                    </div>
                    <h1 class="text-2xl font-extrabold text-brand-deep leading-snug"><?= e($product['name']) ?></h1>
                    <p class="text-sm text-gray-600 mt-1.5 leading-relaxed"><?= e($product['short_desc']) ?></p>
                </div>

                <!-- Khung giá nổi bật -->
                <div class="p-4 bg-brand-soft border border-brand-border rounded-xl flex flex-wrap items-baseline gap-3">
                    <span class="text-3xl font-extrabold text-brand tabular-nums"><?= format_vnd($product['final_price']) ?></span>
                    <?php if (!empty($product['sale_price']) && $product['sale_price'] < $product['price']): ?>
                        <span class="text-base text-gray-400 line-through tabular-nums"><?= format_vnd($product['price']) ?></span>
                        <span class="px-2 py-0.5 bg-accent text-white text-xs font-bold rounded-md">-<?= (int) $product['discount_percent'] ?>%</span>
                    <?php endif; ?>
                </div>

                <!-- Tóm tắt nhanh 4 thông số chính -->
                <?php
                $quickSpecs = [];
                foreach ($product['specs_arr'] as $qk => $qv) {
                    if ($qk === 'tier') continue;
                    $quickSpecs[$qk] = format_spec_value($qv);
                    if (count($quickSpecs) >= 4) break;
                }
                ?>
                <?php if (!empty($quickSpecs)): ?>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <?php foreach ($quickSpecs as $qk => $qv): ?>
                            <div class="px-3 py-2 rounded-lg bg-brand-soft border border-brand-border/60 flex items-center justify-between gap-2">
                                <span class="text-gray-500 truncate"><?= e(spec_label((string) $qk)) ?></span>
                                <strong class="text-gray-900 truncate"><?= e($qv) ?></strong>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Cụm nút mua hàng đặt ngay tầm mắt -->
                <div class="space-y-2.5 pt-1">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <form action="/?page=cart&action=add" method="POST" class="flex items-center gap-2 flex-1 min-w-[220px]">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"/>
                            <input type="number" name="quantity" value="1" min="1" max="<?= max(1, (int) $product['stock_qty']) ?>"
                                   class="w-20 px-3 py-2.5 border border-gray-300 rounded-lg text-center font-bold text-sm"/>
                            <button type="submit" <?= (int) $product['stock_qty'] <= 0 ? 'disabled' : '' ?>
                                    class="flex-1 py-2.5 px-5 bg-brand hover:bg-brand-dark disabled:opacity-50 text-white rounded-lg text-sm font-bold transition-colors shadow-sm">
                                <?= (int) $product['stock_qty'] > 0 ? 'Thêm vào giỏ hàng' : 'Tạm hết hàng' ?>
                            </button>
                        </form>

                        <?php if (array_key_exists($product['component_type'], pc_component_slots())): ?>
                            <form action="/?page=builder&action=select" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="slot" value="<?= e($product['component_type']) ?>"/>
                                <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"/>
                                <button type="submit" <?= (int) $product['stock_qty'] <= 0 ? 'disabled' : '' ?>
                                        class="py-2.5 px-5 bg-gray-900 hover:bg-gray-800 disabled:opacity-50 text-white rounded-lg text-sm font-bold transition-colors">
                                    + Đưa vào Build PC
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <?php $inCompare = in_array((int) $product['id'], $compareIds ?? [], true); ?>
                        <form action="/?page=compare&action=<?= $inCompare ? 'remove' : 'add' ?>" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"/>
                            <input type="hidden" name="return_to" value="/?page=product&id=<?= (int) $product['id'] ?>"/>
                            <button type="submit"
                                    class="py-2 px-3.5 border rounded-lg text-xs font-semibold transition-colors <?= $inCompare ? 'bg-brand-light border-brand/40 text-brand' : 'bg-white border-gray-300 hover:border-brand text-gray-700 hover:text-brand' ?>">
                                <?= $inCompare ? '✓ Đang so sánh' : '+ So sánh thông số' ?>
                            </button>
                        </form>

                        <?php $isFav = !empty($isWishlisted); ?>
                        <form action="/?page=product&action=wishlist_toggle" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>"/>
                            <input type="hidden" name="return_to" value="/?page=product&id=<?= (int) $product['id'] ?>"/>
                            <button type="submit"
                                    class="py-2 px-3.5 border rounded-lg text-xs font-semibold transition-colors <?= $isFav ? 'bg-red-50 border-red-200 text-red-600' : 'bg-white border-gray-300 hover:border-red-300 text-gray-700 hover:text-red-600' ?>">
                                <?= $isFav ? '♥ Đã lưu yêu thích' : '♡ Lưu yêu thích' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Cam kết bán hàng gọn gàng -->
            <div class="pt-4 border-t border-brand-border/70 grid grid-cols-1 sm:grid-cols-3 gap-2 text-[11px] text-gray-600">
                <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-brand">verified</span><span>Chính hãng 100%</span></div>
                <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-brand">qr_code_2</span><span>Bảo hành điện tử S/N</span></div>
                <div class="flex items-center gap-1.5"><span class="material-symbols-outlined text-[16px] text-brand">build</span><span>Miễn phí lắp ráp PC</span></div>
            </div>
        </div>
    </div>

    <!-- Hàng 2: Thông số kỹ thuật chi tiết (5/12) song song với Đánh giá sản phẩm (7/12) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-5 bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm lg:sticky lg:top-24">
            <div class="px-5 py-3 bg-slate-900 text-white text-xs font-bold uppercase tracking-wide flex items-center justify-between">
                <span>Thông số kỹ thuật chi tiết</span>
                <span class="text-[11px] font-normal text-slate-300"><?= e($product['sku']) ?></span>
            </div>
            <table class="w-full text-sm">
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($product['specs_arr'] as $key => $val): ?>
                        <?php if ($key === 'tier') continue; ?>
                        <tr>
                            <td class="px-4 py-2.5 text-gray-500 w-5/12 text-xs"><?= e(spec_label((string) $key)) ?></td>
                            <td class="px-4 py-2.5 font-semibold text-gray-900 text-xs">
                                <?= e(format_spec_value($val)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td class="px-4 py-2.5 text-gray-500 text-xs">Thời hạn bảo hành</td>
                        <td class="px-4 py-2.5 font-semibold text-brand text-xs"><?= (int) $product['warranty_months'] ?> tháng chính hãng</td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2.5 text-gray-500 text-xs">Công suất tiêu thụ (TDP)</td>
                        <td class="px-4 py-2.5 font-semibold text-gray-900 text-xs"><?= (int) $product['tdp_watts'] ?>W</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="lg:col-span-7 bg-white border border-brand-border/80 rounded-xl p-6 shadow-sm">
            <h2 class="text-base font-bold text-gray-900 mb-4">Đánh giá sản phẩm (<?= count($reviews) ?>)</h2>

            <?php if (current_user()): ?>
                <form action="/?page=product&id=<?= (int) $product['id'] ?>&action=review" method="POST"
                      class="mb-5 p-4 bg-brand-soft border border-brand-border/70 rounded-xl flex flex-col sm:flex-row gap-3 items-end">
                    <?= csrf_field() ?>
                    <div class="w-full sm:w-40">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Số sao</label>
                        <select name="rating" class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs">
                            <option value="5">5 sao - Rất tốt</option>
                            <option value="4">4 sao - Tốt</option>
                            <option value="3">3 sao - Bình thường</option>
                            <option value="2">2 sao - Kém</option>
                            <option value="1">1 sao - Rất kém</option>
                        </select>
                    </div>
                    <div class="flex-1 w-full">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Nhận xét của bạn</label>
                        <input type="text" name="comment" required placeholder="Nhập đánh giá thực tế về sản phẩm..."
                               class="w-full px-3 py-2 bg-white border border-gray-300 rounded-lg text-xs"/>
                    </div>
                    <button type="submit" class="px-4 py-2 bg-brand hover:bg-brand-dark text-white rounded-lg text-xs font-bold whitespace-nowrap">
                        Gửi đánh giá
                    </button>
                </form>
            <?php else: ?>
                <p class="text-xs text-gray-500 mb-4">Vui lòng <a href="/?page=auth" class="text-brand font-semibold hover:underline">đăng nhập</a> để viết đánh giá.</p>
            <?php endif; ?>

            <?php if (empty($reviews)): ?>
                <p class="text-xs text-gray-500 py-6 text-center">Chưa có đánh giá nào cho linh kiện này. Hãy là người đầu tiên nhận xét!</p>
            <?php else: ?>
                <div class="divide-y divide-gray-100">
                    <?php foreach ($reviews as $rv): ?>
                        <div class="py-3">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-gray-900"><?= e($rv['full_name']) ?></span>
                                    <?php if (!empty($rv['is_verified_purchase']) && $rv['is_verified_purchase'] !== 'f'): ?>
                                        <span class="inline-flex items-center gap-0.5 px-2 py-0.5 rounded-full bg-brand-light text-brand text-[10px] font-bold">
                                            ✓ Đã mua tại PCStore.vn
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <span class="text-amber-500 text-xs"><?= str_repeat('★', (int) $rv['rating']) ?></span>
                            </div>
                            <p class="text-sm text-gray-700 mt-1"><?= e($rv['comment']) ?></p>
                            <span class="text-[11px] text-gray-400"><?= e($rv['created_at']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Gợi ý linh kiện tương thích (tận dụng JSONB GIN index) -->
    <?php if (!empty($compatibleGroup['products'])): ?>
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div>
                    <h2 class="text-base font-bold text-gray-900"><?= e($compatibleGroup['title']) ?></h2>
                    <p class="text-xs text-gray-500 mt-0.5">Tự động lọc theo thông số tương thích phần cứng trực tiếp từ kho hàng.</p>
                </div>
                <a href="/?page=builder" class="text-xs font-bold text-brand hover:underline">Mở PC Builder →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($compatibleGroup['products'] as $cp): ?>
                    <div class="border border-gray-200 rounded-lg p-3.5 hover:border-brand/50 transition-colors flex flex-col justify-between gap-2.5">
                        <div>
                            <a href="/?page=product&id=<?= (int) $cp['id'] ?>" class="block h-32 bg-gray-50 rounded p-2.5 mb-2.5 flex items-center justify-center">
                                <img src="<?= e(product_image_url($cp)) ?>" alt="<?= e($cp['name']) ?>" loading="lazy" class="max-h-full object-contain"/>
                            </a>
                            <div class="text-[11px] text-gray-500"><?= e($cp['brand_name']) ?> • <?= e($cp['category_name']) ?></div>
                            <a href="/?page=product&id=<?= (int) $cp['id'] ?>" class="block text-xs font-bold text-gray-900 hover:text-brand line-clamp-2 mt-0.5 min-h-[32px]">
                                <?= e($cp['name']) ?>
                            </a>
                        </div>
                        <div class="pt-2 border-t border-gray-100 flex items-center justify-between gap-2">
                            <span class="text-sm font-extrabold text-brand tabular-nums"><?= format_vnd($cp['final_price']) ?></span>
                            <?php if (array_key_exists($cp['component_type'], pc_component_slots()) && (int) $cp['stock_qty'] > 0): ?>
                                <form action="/?page=builder&action=select" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="slot" value="<?= e($cp['component_type']) ?>"/>
                                    <input type="hidden" name="product_id" value="<?= (int) $cp['id'] ?>"/>
                                    <button type="submit" class="px-2.5 py-1 bg-brand-light hover:bg-brand text-brand hover:text-white text-[11px] font-bold rounded transition-colors">
                                        + Build
                                    </button>
                                </form>
                            <?php else: ?>
                                <a href="/?page=product&id=<?= (int) $cp['id'] ?>" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-700 text-[11px] font-semibold rounded transition-colors">
                                    Xem
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Sản phẩm cùng danh mục -->
    <?php if (!empty($relatedProducts)): ?>
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h2 class="text-base font-bold text-gray-900">Sản phẩm cùng danh mục <?= e($product['category_name']) ?></h2>
                <a href="/?page=catalog&category_id=<?= (int) $product['category_id'] ?>" class="text-xs font-bold text-brand hover:underline">Xem thêm →</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($relatedProducts as $rp): ?>
                    <a href="/?page=product&id=<?= (int) $rp['id'] ?>" class="border border-gray-200 rounded-lg p-3.5 hover:border-brand/50 transition-colors flex flex-col justify-between gap-2">
                        <div>
                            <div class="h-28 bg-gray-50 rounded p-2 mb-2 flex items-center justify-center">
                                <img src="<?= e(product_image_url($rp)) ?>" alt="<?= e($rp['name']) ?>" loading="lazy" class="max-h-full object-contain"/>
                            </div>
                            <div class="text-[11px] text-gray-500"><?= e($rp['brand_name']) ?></div>
                            <div class="text-xs font-bold text-gray-900 line-clamp-2 mt-0.5 min-h-[32px]"><?= e($rp['name']) ?></div>
                        </div>
                        <div class="text-sm font-extrabold text-brand tabular-nums pt-1 border-t border-gray-100"><?= format_vnd($rp['final_price']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Linh kiện bạn vừa xem -->
    <?php if (!empty($recentlyViewed)): ?>
        <div class="bg-white border border-gray-200 rounded-lg p-6">
            <h2 class="text-base font-bold text-gray-900 mb-4">Linh kiện bạn vừa xem gần đây</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($recentlyViewed as $rv): ?>
                    <a href="/?page=product&id=<?= (int) $rv['id'] ?>" class="border border-gray-200 rounded-lg p-3 hover:border-brand/50 transition-colors flex items-center gap-3">
                        <img src="<?= e(product_image_url($rv)) ?>" alt="<?= e($rv['name']) ?>" loading="lazy" class="w-14 h-14 object-contain bg-gray-50 rounded p-1 shrink-0"/>
                        <div class="min-w-0">
                            <div class="text-[11px] text-gray-400"><?= e($rv['brand_name']) ?></div>
                            <div class="text-xs font-semibold text-gray-900 line-clamp-2"><?= e($rv['name']) ?></div>
                            <div class="text-xs font-extrabold text-brand tabular-nums mt-0.5"><?= format_vnd($rv['final_price']) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
