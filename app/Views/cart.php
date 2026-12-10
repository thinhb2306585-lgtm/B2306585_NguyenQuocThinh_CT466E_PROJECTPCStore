<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="hero-tech-banner rounded-xl px-5 py-4 shadow-sm flex flex-wrap items-center justify-between gap-3 text-white">
        <div>
            <h1 class="text-xl font-extrabold text-white">Giỏ hàng & Thanh toán</h1>
            <p class="text-xs text-slate-300 mt-0.5">Kiểm tra linh kiện, áp dụng mã khuyến mãi và chọn phương thức thanh toán</p>
        </div>
        <a href="/?page=catalog" class="px-3.5 py-2 bg-white/15 hover:bg-white/25 border border-white/20 text-white text-xs font-bold rounded-lg transition-colors">← Tiếp tục mua sắm</a>
    </div>

    <?php if (empty($cartItems)): ?>
        <div class="bg-white border border-brand-border/80 rounded-xl p-12 text-center shadow-sm">
            <p class="text-base font-bold text-brand-deep">Giỏ hàng của bạn đang trống</p>
            <p class="text-sm text-gray-500 mt-1">Chọn thêm linh kiện hoặc sử dụng công cụ Xây dựng PC để thêm trọn bộ máy tính.</p>
            <div class="mt-5 flex justify-center gap-3">
                <a href="/?page=builder" class="px-5 py-2.5 bg-brand hover:bg-brand-dark text-white text-sm font-bold rounded-lg shadow-sm">Xây dựng cấu hình PC</a>
                <a href="/?page=catalog" class="px-5 py-2.5 bg-brand-soft hover:bg-brand-light border border-brand-border text-brand-deep text-sm font-bold rounded-lg">Xem linh kiện</a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Danh sách sản phẩm trong giỏ -->
            <div class="lg:col-span-8 space-y-4">
                <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                        <span class="text-sm font-bold text-brand-deep">Sản phẩm trong giỏ (<?= count($cartItems) ?>)</span>
                        <form action="/?page=cart&action=clear" method="POST" onsubmit="return confirm('Xóa toàn bộ giỏ hàng?');">
                            <?= csrf_field() ?>
                            <button type="submit" class="text-xs text-red-600 hover:underline font-semibold">Xóa tất cả</button>
                        </form>
                    </div>

                    <div class="divide-y divide-gray-200">
                        <?php foreach ($cartItems as $item): ?>
                            <?php $p = $item['product']; ?>
                            <div class="p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    <img src="<?= e(product_image_url($p)) ?>" alt="<?= e($p['name']) ?>" class="w-14 h-14 object-contain rounded border border-gray-200 p-1 flex-shrink-0"/>
                                    <div class="min-w-0">
                                        <a href="/?page=product&id=<?= (int) $p['id'] ?>" class="text-sm font-semibold text-gray-900 hover:text-brand block truncate">
                                            <?= e($p['name']) ?>
                                        </a>
                                        <div class="text-xs text-gray-500 mt-0.5">
                                            SKU: <?= e($p['sku']) ?> • Đơn giá: <?= format_vnd($p['final_price']) ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-4">
                                    <form action="/?page=cart&action=update" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                        <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= (int) $p['stock_qty'] ?>"
                                               onchange="this.form.submit()"
                                               class="w-16 px-2 py-1 border border-gray-300 rounded text-center text-sm font-semibold"/>
                                    </form>
                                    <div class="text-sm font-extrabold text-brand tabular-nums w-28 text-right">
                                        <?= format_vnd($item['line_total']) ?>
                                    </div>
                                    <form action="/?page=cart&action=remove" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>"/>
                                        <button type="submit" class="p-1 text-gray-400 hover:text-brand" title="Xóa">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Mã giảm giá -->
                <div class="bg-white border border-gray-200 rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
                    <div class="text-xs text-gray-600 flex flex-wrap items-center gap-1.5">
                        <strong class="text-gray-900">Mã khuyến mãi:</strong>
                        <?php if (!empty($activeCoupons)): ?>
                            <?php foreach (array_slice($activeCoupons, 0, 4) as $cp): ?>
                                <button type="button"
                                        onclick="const el=document.getElementById('cartCouponInput'); if(el){ el.value='<?= e($cp['code']) ?>'; el.focus(); }"
                                        title="Nhấn để điền mã <?= e($cp['code']) ?> (đơn tối thiểu <?= format_vnd($cp['min_order_amount']) ?>)"
                                        class="px-2 py-0.5 bg-brand-soft hover:bg-brand-light border border-brand-border/70 text-brand-deep font-semibold rounded cursor-pointer transition-colors">
                                    <?= e($cp['code']) ?>
                                </button>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span class="text-gray-400">Hiện chưa có mã khả dụng</span>
                        <?php endif; ?>
                    </div>
                    <form action="/?page=cart&action=coupon" method="POST" class="flex items-center gap-2">
                        <?= csrf_field() ?>
                        <input type="text" name="coupon_code" id="cartCouponInput" value="<?= e($_SESSION['coupon_code'] ?? '') ?>" placeholder="Nhập mã giảm giá"
                               class="px-3 py-1.5 border border-gray-300 rounded-md text-xs uppercase w-44"/>
                        <button type="submit" class="px-3.5 py-1.5 bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold rounded-md">
                            Áp dụng
                        </button>
                    </form>
                </div>
            </div>

            <!-- Form Thanh toán -->
            <div class="lg:col-span-4">
                <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-5 py-3 hero-tech-banner text-white flex items-center justify-between">
                        <span class="text-sm font-bold">Thông tin giao hàng</span>
                        <a href="/?page=profile&tab=account" class="text-xs text-sky-300 hover:text-white underline font-semibold">Sổ địa chỉ</a>
                    </div>

                    <form action="/?page=cart&action=checkout" method="POST" class="p-5 space-y-3.5 text-sm">
                        <?= csrf_field() ?>
                        <?php $u = current_user(); ?>

                        <?php if (!empty($savedAddresses)): ?>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Chọn địa chỉ đã lưu</label>
                                <select id="savedAddrSelect" class="w-full px-3 py-2 bg-gray-50 border border-gray-300 rounded-md text-xs">
                                    <?php foreach ($savedAddresses as $addr): ?>
                                        <?php $fullAddr = implode(', ', array_filter([$addr['street_address'], $addr['ward'], $addr['district'], $addr['province']])); ?>
                                        <option value="<?= e($fullAddr) ?>" data-name="<?= e($addr['recipient_name']) ?>" data-phone="<?= e($addr['phone']) ?>">
                                            <?= $addr['is_default'] ? '[Mặc định] ' : '' ?><?= e($addr['recipient_name']) ?> — <?= e($fullAddr) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Họ tên người nhận *</label>
                            <input type="text" name="recipient_name" id="chkRecipient" required value="<?= e($defaultRecipient) ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Số điện thoại *</label>
                            <input type="text" name="phone" id="chkPhone" required value="<?= e($defaultPhone) ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Email nhận hóa đơn</label>
                            <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Địa chỉ nhận hàng *</label>
                            <textarea name="shipping_address" id="chkAddress" rows="2" required placeholder="Số nhà, đường, phường/xã, quận/huyện, tỉnh/TP..."
                                      class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"><?= e($defaultAddressText) ?></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Thanh toán</label>
                            <select name="payment_method" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="cod">Thanh toán khi nhận hàng (COD)</option>
                                <option value="bank_transfer">Chuyển khoản ngân hàng (VietQR)</option>
                                <option value="vnpay">Cổng thanh toán VNPay</option>
                            </select>
                        </div>

                        <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                            <input type="checkbox" name="is_full_pc_build" value="1" <?= count($cartItems) >= 4 ? 'checked' : '' ?> class="w-4 h-4 accent-[#2563EB]"/>
                            <span>Lắp ráp trọn bộ PC & đi dây gọn miễn phí</span>
                        </label>

                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Ghi chú</label>
                            <input type="text" name="note" placeholder="VD: Giao giờ hành chính..."
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>

                        <div class="pt-3 border-t border-gray-200 space-y-1.5 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Tạm tính:</span>
                                <span class="font-semibold tabular-nums"><?= format_vnd($subtotal) ?></span>
                            </div>
                            <div class="flex justify-between text-emerald-700">
                                <span>Giảm giá <?= !empty($appliedCoupon) ? '(' . e($appliedCoupon['code']) . ')' : '' ?>:</span>
                                <span class="font-semibold tabular-nums">-<?= format_vnd($discount) ?></span>
                            </div>
                            <div class="flex justify-between items-baseline pt-2 border-t border-gray-200">
                                <span class="font-bold text-gray-900">Tổng thanh toán:</span>
                                <span class="text-xl font-extrabold text-brand tabular-nums"><?= format_vnd($total) ?></span>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-2.5 bg-brand hover:bg-brand-dark text-white rounded-md font-bold text-sm transition-colors">
                            Đặt hàng ngay
                        </button>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const sel = document.getElementById('savedAddrSelect');
    if (sel) {
        sel.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            document.getElementById('chkAddress').value = opt.value;
            document.getElementById('chkRecipient').value = opt.getAttribute('data-name') || '';
            document.getElementById('chkPhone').value = opt.getAttribute('data-phone') || '';
        });
    }
});
</script>
