<?php
$pTab = $_GET['tab'] ?? 'orders';
if (!in_array($pTab, ['orders', 'saved', 'account'], true)) {
    $pTab = 'orders';
}
$ordersTotal = count($myOrders ?? []);
$claimsTotal = count($warrantyClaims ?? []);
$wishTotal = count($wishlistProducts ?? []);
$buildsTotal = count($savedBuilds ?? []);
$addrTotal = count($addresses ?? []);
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <!-- Thông tin tài khoản -->
    <div class="hero-tech-banner rounded-xl p-5 shadow-sm flex flex-wrap items-center justify-between gap-4 text-white">
        <div class="flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-full bg-blue-500/20 border border-sky-400/35 text-sky-300 flex items-center justify-center text-lg font-extrabold">
                <?= e(mb_substr($user['full_name'], 0, 1)) ?>
            </div>
            <div>
                <h1 class="text-lg font-extrabold text-white"><?= e($user['full_name']) ?></h1>
                <div class="text-xs text-slate-300">
                    <?= e($user['email']) ?> • SĐT: <?= e(!empty($user['phone']) ? $user['phone'] : 'Chưa cập nhật') ?> • Vai trò: <strong class="uppercase text-white"><?= e($user['role']) ?></strong>
                </div>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <a href="/?page=orders" class="px-3.5 py-2 bg-white/15 hover:bg-white/25 border border-white/20 text-white rounded-lg text-xs font-semibold transition-colors">Tra cứu đơn & Serial</a>
            <a href="/?page=cart" class="px-3.5 py-2 bg-white hover:bg-brand-light text-brand-deep rounded-lg text-xs font-bold transition-colors">Đi tới giỏ hàng</a>
        </div>
    </div>

    <!-- Thanh chuyển 3 Tab gọn gàng -->
    <div class="flex flex-wrap gap-2 border-b border-brand-border pb-3">
        <button type="button" data-ptab="orders" onclick="switchProfileTab('orders')"
                class="profile-tab-btn px-4 py-2 rounded-lg text-xs font-bold transition-colors <?= $pTab === 'orders' ? 'bg-brand-deep text-white shadow-sm' : 'bg-white border border-brand-border/80 text-brand-deep hover:bg-brand-soft' ?>">
            Đơn hàng & Bảo hành (<?= $ordersTotal + $claimsTotal ?>)
        </button>
        <button type="button" data-ptab="saved" onclick="switchProfileTab('saved')"
                class="profile-tab-btn px-4 py-2 rounded-lg text-xs font-bold transition-colors <?= $pTab === 'saved' ? 'bg-brand-deep text-white shadow-sm' : 'bg-white border border-brand-border/80 text-brand-deep hover:bg-brand-soft' ?>">
            Yêu thích & Cấu hình PC (<?= $wishTotal + $buildsTotal ?>)
        </button>
        <button type="button" data-ptab="account" onclick="switchProfileTab('account')"
                class="profile-tab-btn px-4 py-2 rounded-lg text-xs font-bold transition-colors <?= $pTab === 'account' ? 'bg-brand-deep text-white shadow-sm' : 'bg-white border border-brand-border/80 text-brand-deep hover:bg-brand-soft' ?>">
            Sổ địa chỉ & Mật khẩu (<?= $addrTotal ?>)
        </button>
    </div>

    <!-- TAB 1: ĐƠN HÀNG & BẢO HÀNH -->
    <div id="profile-panel-orders" class="space-y-6 <?= $pTab === 'orders' ? '' : 'hidden' ?>">
        <!-- Đơn hàng gần đây của tôi -->
        <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Đơn hàng gần đây (<?= $ordersTotal ?>)</span>
                <a href="/?page=orders" class="text-xs font-bold text-brand hover:underline">Xem chi tiết & Serial bảo hành →</a>
            </div>
            <?php if (empty($myOrders)): ?>
                <div class="p-8 text-center text-xs text-gray-500">Bạn chưa có đơn hàng nào.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Mã đơn</th>
                                <th class="py-2.5 px-4">Ngày đặt</th>
                                <th class="py-2.5 px-4 text-right">Tổng tiền</th>
                                <th class="py-2.5 px-4">Trạng thái</th>
                                <th class="py-2.5 px-4 text-right">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($myOrders as $ord): ?>
                                <tr>
                                    <td class="py-3 px-4 font-bold text-gray-900">
                                        <a href="/?page=orders&order_code=<?= urlencode($ord['order_code']) ?>" class="hover:text-brand"><?= e($ord['order_code']) ?></a>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-gray-500"><?= e($ord['created_at']) ?></td>
                                    <td class="py-3 px-4 text-right font-bold text-brand tabular-nums"><?= format_vnd($ord['total_amount']) ?></td>
                                    <td class="py-3 px-4 text-xs">
                                        <span class="px-2 py-0.5 rounded font-bold <?= $ord['order_status'] === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-brand-light text-brand' ?>">
                                            <?= e(order_status_label((string) $ord['order_status'])) ?>
                                        </span>
                                        <span class="ml-1 text-gray-500"><?= e(payment_status_label((string) $ord['payment_status'])) ?></span>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap space-x-1.5">
                                        <a href="/?page=orders&order_code=<?= urlencode($ord['order_code']) ?>" class="px-2.5 py-1 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded text-xs font-semibold">
                                            Chi tiết
                                        </a>
                                        <a href="/?page=orders&action=invoice&order_code=<?= urlencode($ord['order_code']) ?>" class="px-2.5 py-1 bg-brand-soft hover:bg-brand-light text-brand-deep rounded text-xs font-semibold">
                                            In A4
                                        </a>
                                        <?php if ($ord['order_status'] === 'pending'): ?>
                                            <form action="/?page=profile&action=cancel_order" method="POST" class="inline" onsubmit="return confirm('Xác nhận hủy đơn hàng <?= e($ord['order_code']) ?>? Tồn kho sẽ được hoàn lại tự động.');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>"/>
                                                <input type="hidden" name="return_to" value="/?page=profile&tab=orders"/>
                                                <button type="submit" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 rounded text-xs font-semibold">
                                                    Hủy đơn
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Phiếu yêu cầu bảo hành (RMA) -->
        <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Phiếu yêu cầu bảo hành (<?= $claimsTotal ?>)</span>
                <a href="/?page=orders" class="text-xs font-bold text-brand hover:underline">Gửi yêu cầu từ đơn hàng →</a>
            </div>
            <?php if (empty($warrantyClaims)): ?>
                <div class="p-6 text-center text-xs text-gray-500">Bạn chưa gửi phiếu bảo hành nào.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Mã phiếu & Đơn</th>
                                <th class="py-2.5 px-4">Linh kiện & Serial</th>
                                <th class="py-2.5 px-4">Mô tả lỗi / Phản hồi KTV</th>
                                <th class="py-2.5 px-4 text-right">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php foreach ($warrantyClaims as $wc): ?>
                                <tr>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-bold text-brand"><?= e($wc['claim_code']) ?></div>
                                        <div class="text-gray-500">Đơn #<?= e($wc['order_code']) ?></div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-gray-900"><?= e($wc['product_name']) ?></div>
                                        <code class="text-[11px] text-gray-500">S/N: <?= e($wc['serial_number']) ?></code>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="text-gray-700"><?= e($wc['issue_description']) ?></div>
                                        <?php if (!empty($wc['admin_note'])): ?>
                                            <div class="mt-1 px-2 py-1 bg-brand-light rounded text-brand font-medium">KTV phản hồi: <?= e($wc['admin_note']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded font-bold <?= $wc['status'] === 'rejected' ? 'bg-red-100 text-red-700' : ($wc['status'] === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800') ?>">
                                            <?= e(warranty_status_label($wc['status'])) ?>
                                        </span>
                                        <div class="text-[10px] text-gray-400 mt-0.5"><?= e($wc['created_at']) ?></div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 2: YÊU THÍCH & CẤU HÌNH PC ĐÃ LƯU -->
    <div id="profile-panel-saved" class="space-y-6 <?= $pTab === 'saved' ? '' : 'hidden' ?>">
        <!-- Sản phẩm yêu thích (Wishlist) -->
        <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Sản phẩm yêu thích (<?= $wishTotal ?>)</span>
                <a href="/?page=catalog" class="text-xs font-bold text-brand hover:underline">Khám phá thêm →</a>
            </div>
            <?php if (empty($wishlistProducts)): ?>
                <div class="p-8 text-center text-xs text-gray-500">Bạn chưa lưu sản phẩm yêu thích nào. Bấm biểu tượng ♡ trên linh kiện để lưu lại.</div>
            <?php else: ?>
                <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
                    <?php foreach ($wishlistProducts as $wp): ?>
                        <div class="border border-brand-border/80 rounded-xl p-3 flex flex-col justify-between gap-2.5">
                            <div class="flex items-start gap-2.5">
                                <a href="/?page=product&id=<?= (int) $wp['id'] ?>" class="w-14 h-14 bg-brand-soft rounded-lg p-1 flex items-center justify-center shrink-0">
                                    <img src="<?= e(product_image_url($wp)) ?>" alt="<?= e($wp['name']) ?>" loading="lazy" class="max-h-full object-contain"/>
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="/?page=product&id=<?= (int) $wp['id'] ?>" class="text-xs font-bold text-gray-900 hover:text-brand line-clamp-2"><?= e($wp['name']) ?></a>
                                    <div class="text-xs font-extrabold text-brand tabular-nums mt-1"><?= format_vnd($wp['final_price']) ?></div>
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 pt-2 border-t border-gray-100">
                                <form action="/?page=cart&action=add" method="POST" class="flex-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $wp['id'] ?>"/>
                                    <button type="submit" <?= (int) $wp['stock_qty'] <= 0 ? 'disabled' : '' ?>
                                            class="w-full py-1.5 bg-brand hover:bg-brand-dark disabled:opacity-50 text-white rounded-lg text-xs font-bold">
                                        <?= (int) $wp['stock_qty'] > 0 ? 'Thêm giỏ' : 'Hết hàng' ?>
                                    </button>
                                </form>
                                <form action="/?page=product&action=wishlist_toggle" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $wp['id'] ?>"/>
                                    <input type="hidden" name="return_to" value="/?page=profile&tab=saved"/>
                                    <button type="submit" class="px-2.5 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-xs font-bold" title="Bỏ yêu thích">✕</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Cấu hình PC đã lưu -->
        <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
            <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Cấu hình PC đã lưu (<?= $buildsTotal ?>)</span>
                <a href="/?page=builder" class="text-xs font-bold text-brand hover:underline">+ Tạo cấu hình mới</a>
            </div>
            <?php if (empty($savedBuilds)): ?>
                <div class="p-8 text-center text-xs text-gray-500">Bạn chưa lưu cấu hình PC nào.</div>
            <?php else: ?>
                <div class="divide-y divide-gray-100">
                    <?php foreach ($savedBuilds as $sb): ?>
                        <div class="p-4 flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-bold text-gray-900"><?= e($sb['title']) ?></span>
                                    <code class="px-2 py-0.5 bg-brand-light text-brand rounded text-xs font-bold"><?= e($sb['share_code']) ?></code>
                                </div>
                                <div class="text-xs text-gray-500 mt-0.5">
                                    <?= (int) $sb['item_count'] ?> linh kiện • TDP ~<?= (int) $sb['estimated_wattage'] ?>W • Tổng: <strong class="text-brand"><?= format_vnd($sb['total_price']) ?></strong>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button" onclick="copySavedBuildLink('<?= e($sb['share_code']) ?>', this)"
                                        class="px-3 py-1.5 bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold">
                                    Copy Link
                                </button>
                                <a href="/?page=builder&action=load_code&code=<?= urlencode($sb['share_code']) ?>"
                                   class="px-3 py-1.5 bg-brand hover:bg-brand-dark text-white rounded-lg text-xs font-bold">
                                    Mở trong Builder
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- TAB 3: SỔ ĐỊA CHỈ & MẬT KHẨU -->
    <div id="profile-panel-account" class="<?= $pTab === 'account' ? '' : 'hidden' ?>">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Danh sách địa chỉ -->
            <div class="lg:col-span-7 bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-900">Sổ địa chỉ giao hàng</span>
                    <span class="text-xs text-gray-500"><?= $addrTotal ?> địa chỉ</span>
                </div>

                <?php if (empty($addresses)): ?>
                    <div class="p-8 text-center text-sm text-gray-500">
                        Bạn chưa lưu địa chỉ giao hàng nào.
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-gray-200">
                        <?php foreach ($addresses as $addr): ?>
                            <div class="p-4 flex items-start justify-between gap-4">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-sm font-bold text-gray-900"><?= e($addr['recipient_name']) ?></span>
                                        <span class="text-xs text-gray-500"><?= e($addr['phone']) ?></span>
                                        <?php if ($addr['is_default']): ?>
                                            <span class="px-1.5 py-0.5 bg-emerald-100 text-emerald-800 rounded text-[10px] font-bold">Mặc định</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-sm text-gray-600 mt-1">
                                        <?= e($addr['street_address']) ?>, <?= e($addr['ward']) ?>, <?= e($addr['district']) ?>, <?= e($addr['province']) ?>
                                    </div>
                                </div>
                                <form action="/?page=profile&action=delete_address" method="POST" onsubmit="return confirm('Xóa địa chỉ này?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="address_id" value="<?= (int) $addr['id'] ?>"/>
                                    <button type="submit" class="p-1 text-gray-400 hover:text-red-600" title="Xóa">
                                        <span class="material-symbols-outlined text-[18px]">delete</span>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Form thêm địa chỉ mới + Đổi mật khẩu -->
            <div class="lg:col-span-5 space-y-5">
                <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 font-bold text-sm text-gray-900">
                        Thêm địa chỉ mới
                    </div>
                    <form action="/?page=profile&action=add_address" method="POST" class="p-5 space-y-3.5 text-sm">
                        <?= csrf_field() ?>
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Người nhận *</label>
                                <input type="text" name="recipient_name" required value="<?= e($user['full_name']) ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Số điện thoại *</label>
                                <input type="text" name="phone" required value="<?= e($user['phone'] ?? '') ?>"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Tỉnh / TP *</label>
                                <input type="text" name="province" required placeholder="TP. Cần Thơ"
                                       class="w-full px-2.5 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Quận / Huyện *</label>
                                <input type="text" name="district" required placeholder="Q. Ninh Kiều"
                                       class="w-full px-2.5 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Phường / Xã *</label>
                                <input type="text" name="ward" required placeholder="P. Xuân Khánh"
                                       class="w-full px-2.5 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Số nhà, Tên đường *</label>
                            <input type="text" name="street_address" required placeholder="Số 123, Đường 3/2..."
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"/>
                        </div>
                        <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                            <input type="checkbox" name="is_default" value="1" checked class="w-4 h-4 accent-[#2563EB]"/>
                            <span>Đặt làm địa chỉ mặc định</span>
                        </label>
                        <button type="submit" class="w-full py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-lg text-sm font-bold">
                            Lưu địa chỉ
                        </button>
                    </form>
                </div>

                <!-- Đổi mật khẩu -->
                <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                    <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 font-bold text-sm text-gray-900">
                        Đổi mật khẩu tài khoản
                    </div>
                    <form action="/?page=profile&action=change_password" method="POST" class="p-5 space-y-3 text-sm">
                        <?= csrf_field() ?>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Mật khẩu hiện tại *</label>
                            <input type="password" name="current_password" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"/>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Mật khẩu mới (từ 6 ký tự) *</label>
                                <input type="password" name="new_password" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Xác nhận mật khẩu *</label>
                                <input type="password" name="confirm_password" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm"/>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 bg-brand hover:bg-brand-dark text-white rounded-lg text-xs font-bold transition-colors">
                            Cập nhật mật khẩu
                        </button>
                        <p class="text-[11px] text-gray-500">Lưu ý: Tài khoản đăng nhập qua Google sử dụng xác thực trực tiếp từ Google nên không cần đổi mật khẩu cục bộ.</p>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function switchProfileTab(tab) {
    ['orders', 'saved', 'account'].forEach(function (key) {
        const panel = document.getElementById('profile-panel-' + key);
        if (panel) panel.classList.toggle('hidden', key !== tab);
    });
    document.querySelectorAll('.profile-tab-btn').forEach(function (btn) {
        const active = btn.getAttribute('data-ptab') === tab;
        btn.className = active
            ? 'profile-tab-btn px-4 py-2 rounded-lg text-xs font-bold transition-colors bg-brand-deep text-white shadow-sm'
            : 'profile-tab-btn px-4 py-2 rounded-lg text-xs font-bold transition-colors bg-white border border-brand-border/80 text-brand-deep hover:bg-brand-soft';
    });
    try {
        const url = new URL(window.location.href);
        url.searchParams.set('tab', tab);
        window.history.replaceState({}, '', url);
    } catch (e) {}
}

async function copySavedBuildLink(code, btn) {
    const url = window.location.origin + '/?page=builder&action=load_code&code=' + encodeURIComponent(code);
    try {
        await navigator.clipboard.writeText(url);
        const old = btn.textContent;
        btn.textContent = '✓ Đã copy';
        setTimeout(function () { btn.textContent = old; }, 1800);
    } catch (e) {
        prompt('Sao chép link cấu hình:', url);
    }
}
</script>
