<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-5">
    <div class="hero-tech-banner rounded-xl p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4 text-white">
        <div>
            <h1 class="text-xl font-extrabold text-white">Tra cứu đơn hàng & Bảo hành Serial</h1>
            <p class="text-xs text-slate-300 mt-0.5">Theo dõi trạng thái đơn hàng, xuất hóa đơn A4 và kiểm tra thời hạn bảo hành từng linh kiện</p>
        </div>

        <form action="/" method="GET" class="flex flex-wrap items-center gap-2">
            <input type="hidden" name="page" value="orders"/>
            <input type="text" name="order_code" value="<?= e($orderCode ?? '') ?>" placeholder="Mã đơn (VD: ORD-20261117-001)"
                   class="px-3 py-2 bg-white/95 border border-white/30 rounded-lg text-xs text-gray-900 placeholder-gray-500 w-52 focus:outline-none focus:bg-white"/>
            <input type="text" name="phone" value="<?= e($lookupPhone ?? '') ?>" placeholder="SĐT đặt hàng (tùy chọn)"
                   class="px-3 py-2 bg-white/95 border border-white/30 rounded-lg text-xs text-gray-900 placeholder-gray-500 w-48 focus:outline-none focus:bg-white"/>
            <button type="submit" class="px-4 py-2 bg-brand hover:bg-brand-dark border border-white/25 text-white text-xs font-bold rounded-lg transition-colors">
                Tra cứu
            </button>
        </form>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white border border-brand-border/80 rounded-xl p-10 text-center shadow-sm">
            <p class="text-sm font-bold text-brand-deep">Chưa có đơn hàng nào để hiển thị</p>
            <p class="text-xs text-gray-500 mt-1">
                Đăng nhập tài khoản để xem lịch sử đơn hàng, hoặc tra cứu nhanh mã mẫu:
                <a href="/?page=orders&order_code=ORD-20261117-001" class="text-brand font-bold hover:underline">ORD-20261117-001</a>
            </p>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $ord): ?>
            <?php $masked = !empty($ord['privacy_masked']); ?>
            <div class="bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-3 text-sm">
                        <strong class="text-gray-900">#<?= e($ord['order_code']) ?></strong>
                        <span class="text-xs text-gray-500"><?= e($ord['created_at']) ?></span>
                        <?php if ($ord['is_full_pc_build']): ?>
                            <span class="px-2 py-0.5 bg-gray-200 text-gray-800 text-[11px] font-semibold rounded">Lắp ráp trọn bộ</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center gap-2 text-xs flex-wrap">
                        <span class="px-2.5 py-1 bg-white border border-gray-200 rounded text-gray-700 font-medium">
                            <?= e(payment_method_label((string) $ord['payment_method'])) ?> • <?= e(payment_status_label((string) $ord['payment_status'])) ?>
                        </span>
                        <span class="px-2.5 py-1 rounded font-bold <?= $ord['order_status'] === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-brand-light text-brand' ?>">
                            <?= e(order_status_label((string) $ord['order_status'])) ?>
                        </span>
                        <?php if (!$masked): ?>
                            <a href="/?page=orders&action=invoice&order_code=<?= urlencode($ord['order_code']) ?><?= !empty($lookupPhone) ? '&phone=' . urlencode($lookupPhone) : '' ?>"
                               class="inline-flex items-center gap-1 px-2.5 py-1 bg-white hover:bg-gray-100 border border-gray-200 text-gray-700 rounded font-semibold transition-colors">
                                <span class="material-symbols-outlined text-[14px]">print</span>
                                <span>In hóa đơn</span>
                            </a>
                        <?php endif; ?>
                        <?php if (current_user() && (int) ($ord['user_id'] ?? 0) === (int) current_user()['id'] && $ord['order_status'] === 'pending'): ?>
                            <form action="/?page=profile&action=cancel_order" method="POST" class="inline" onsubmit="return confirm('Xác nhận hủy đơn hàng <?= e($ord['order_code']) ?>? Tồn kho sản phẩm sẽ tự động hoàn lại.');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>"/>
                                <input type="hidden" name="return_to" value="/?page=orders&order_code=<?= urlencode($ord['order_code']) ?>"/>
                                <button type="submit" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 border border-red-200 text-red-700 rounded font-bold">
                                    Hủy đơn
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <?php if ($masked): ?>
                        <div class="px-3.5 py-2.5 bg-amber-50 border border-amber-200 rounded text-xs text-amber-900">
                            Thông tin người nhận đang được ẩn. Nhập đúng <strong>SĐT đặt hàng</strong> vào ô tra cứu (hoặc đăng nhập chủ đơn) để xem đầy đủ.
                        </div>
                    <?php endif; ?>

                    <?php if (!$masked && $ord['payment_method'] === 'bank_transfer' && $ord['payment_status'] === 'unpaid' && $ord['order_status'] !== 'cancelled'): ?>
                        <?php
                        $qrAmount = (int) round((float) $ord['total_amount']);
                        $qrInfo = urlencode($ord['order_code']);
                        $vietQrUrl = "https://img.vietqr.io/image/MB-0901234567-compact2.png?amount={$qrAmount}&addInfo={$qrInfo}&accountName=PCSTORE%20VN";
                        ?>
                        <div class="bg-brand-light/70 border border-brand/25 rounded-lg p-4 flex flex-col sm:flex-row items-center gap-4">
                            <div class="w-40 h-40 bg-white keep-light border border-gray-200 rounded-md p-2 flex items-center justify-center shrink-0">
                                <img src="<?= e($vietQrUrl) ?>" alt="Mã VietQR thanh toán <?= e($ord['order_code']) ?>"
                                     class="max-w-full max-h-full object-contain"
                                     onerror="this.replaceWith(Object.assign(document.createElement('div'),{className:'text-[11px] text-center text-gray-500 p-2',textContent:'Không tải được ảnh VietQR khi offline. Vui lòng chuyển khoản theo thông tin bên cạnh.'}))"/>
                            </div>
                            <div class="flex-1 text-xs space-y-1.5 text-gray-700">
                                <div class="text-sm font-extrabold text-brand">Quét mã VietQR để thanh toán đơn #<?= e($ord['order_code']) ?></div>
                                <p class="text-gray-600">Mở ứng dụng ngân hàng bất kỳ, quét mã QR bên trái hoặc chuyển khoản theo thông tin bên dưới (số tiền và nội dung sẽ tự động điền sẵn):</p>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-1.5 pt-1 bg-white/80 border border-brand/20 rounded p-2.5">
                                    <div>Ngân hàng: <strong>MB Bank (Quân Đội)</strong></div>
                                    <div>Số tài khoản: <strong class="font-mono">0901234567</strong></div>
                                    <div>Chủ tài khoản: <strong>PCSTORE VN</strong></div>
                                    <div>Số tiền: <strong class="text-brand tabular-nums"><?= format_vnd($ord['total_amount']) ?></strong></div>
                                    <div class="sm:col-span-2 flex items-center gap-2">
                                        <span>Nội dung CK:</span>
                                        <code class="px-2 py-0.5 bg-brand-light text-brand font-bold rounded"><?= e($ord['order_code']) ?></code>
                                        <button type="button" onclick="(async (btn) => { try { await navigator.clipboard.writeText('<?= e($ord['order_code']) ?>'); btn.textContent='✓ Đã copy'; setTimeout(() => btn.textContent='Copy', 1800); } catch (e) { prompt('Nội dung chuyển khoản:', '<?= e($ord['order_code']) ?>'); } })(this)"
                                                class="px-2 py-0.5 bg-white border border-gray-300 hover:border-brand rounded text-[11px] font-semibold">
                                            Copy
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!$masked && $ord['payment_method'] === 'vnpay' && $ord['payment_status'] === 'unpaid' && $ord['order_status'] !== 'cancelled' && current_user() && (int) ($ord['user_id'] ?? 0) === (int) current_user()['id']): ?>
                        <div class="bg-blue-50 border border-blue-200 rounded-lg p-4 flex flex-wrap items-center justify-between gap-3">
                            <div class="text-xs text-blue-900">
                                <div class="font-bold text-sm">Đơn hàng đang chờ thanh toán qua VNPay Sandbox</div>
                                <p class="mt-0.5 text-blue-800">Hoàn tất thanh toán để đơn hàng tự động xác nhận và chuyển sang bước lắp ráp/giao hàng.</p>
                            </div>
                            <a href="/?page=vnpay&order_code=<?= urlencode($ord['order_code']) ?>"
                               class="px-4 py-2 bg-[#005BAA] hover:bg-[#004687] text-white rounded-md text-xs font-bold whitespace-nowrap transition-colors">
                                Thanh toán VNPay ngay →
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if (!$masked && !empty($ord['payment_txn_ref'])): ?>
                        <div class="px-3.5 py-2 bg-emerald-50 border border-emerald-200 rounded text-xs text-emerald-900 flex flex-wrap items-center justify-between gap-2">
                            <span>✓ Đã xác nhận thanh toán trực tuyến — Mã giao dịch: <strong class="font-mono"><?= e($ord['payment_txn_ref']) ?></strong></span>
                            <?php if (!empty($ord['paid_at'])): ?>
                                <span class="text-emerald-700"><?= e($ord['paid_at']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm bg-gray-50 border border-gray-100 rounded-md p-3.5">
                        <div>
                            <div><strong>Người nhận:</strong> <?= $masked ? e(mask_text($ord['recipient_name'])) : e($ord['recipient_name']) ?> — <?= $masked ? e(mask_phone($ord['phone'])) : e($ord['phone']) ?></div>
                            <div class="text-gray-600 mt-0.5"><strong>Địa chỉ:</strong> <?= $masked ? e(mask_text($ord['shipping_address'])) : e($ord['shipping_address']) ?></div>
                        </div>
                        <div class="md:text-right">
                            <?php if (!empty($ord['coupon_code'])): ?>
                                <div class="text-xs text-emerald-700">Mã <strong><?= e($ord['coupon_code']) ?></strong> (-<?= format_vnd($ord['discount_amount']) ?>)</div>
                            <?php endif; ?>
                            <div class="mt-0.5">
                                <span class="text-gray-600">Tổng tiền:</span>
                                <span class="text-lg font-extrabold text-brand tabular-nums ml-1"><?= format_vnd($ord['total_amount']) ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <?php
                        $isOwner = current_user() && (int) ($ord['user_id'] ?? 0) === (int) current_user()['id'];
                        $canWarranty = $isOwner && $ord['order_status'] === 'completed';
                        $claimsMap = $claimsByItem ?? [];
                        ?>
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                    <th class="py-2 pr-3">SKU</th>
                                    <th class="py-2 px-3">Sản phẩm</th>
                                    <th class="py-2 px-3">Mã Serial (S/N)</th>
                                    <th class="py-2 px-3 text-center">Bảo hành</th>
                                    <th class="py-2 px-3 text-center">SL</th>
                                    <th class="py-2 px-3 text-right">Đơn giá</th>
                                    <?php if ($canWarranty): ?>
                                        <th class="py-2 pl-3 text-right">Hỗ trợ RMA</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                <?php foreach ($ord['items'] as $it): ?>
                                    <?php $claim = $claimsMap[(int) $it['id']] ?? null; ?>
                                    <tr>
                                        <td class="py-2.5 pr-3 text-xs font-semibold text-gray-600"><?= e($it['product_sku']) ?></td>
                                        <td class="py-2.5 px-3 font-medium text-gray-900"><?= e($it['product_name']) ?></td>
                                        <td class="py-2.5 px-3">
                                            <span class="px-2 py-0.5 bg-gray-100 border border-gray-200 rounded text-xs font-medium text-gray-800">
                                                <?= e($it['serial_number']) ?>
                                            </span>
                                        </td>
                                        <td class="py-2.5 px-3 text-center text-xs text-gray-600"><?= (int) $it['warranty_months'] ?> tháng</td>
                                        <td class="py-2.5 px-3 text-center text-xs"><?= (int) $it['quantity'] ?></td>
                                        <td class="py-2.5 px-3 text-right font-semibold tabular-nums"><?= format_vnd($it['unit_price']) ?></td>
                                        <?php if ($canWarranty): ?>
                                            <td class="py-2.5 pl-3 text-right whitespace-nowrap">
                                                <?php if ($claim && in_array($claim['status'], ['received', 'inspecting', 'repairing'], true)): ?>
                                                    <span class="inline-block px-2 py-0.5 rounded bg-amber-50 border border-amber-200 text-amber-800 text-[11px] font-bold" title="<?= e($claim['admin_note'] ?? '') ?>">
                                                        <?= e($claim['claim_code']) ?>: <?= e(warranty_status_label($claim['status'])) ?>
                                                    </span>
                                                <?php else: ?>
                                                    <button type="button"
                                                            data-order-id="<?= (int) $ord['id'] ?>"
                                                            data-item-id="<?= (int) $it['id'] ?>"
                                                            data-product="<?= e($it['product_name']) ?>"
                                                            data-serial="<?= e($it['serial_number']) ?>"
                                                            data-order-code="<?= e($ord['order_code']) ?>"
                                                            onclick="openWarrantyModal(this)"
                                                            class="px-2.5 py-1 bg-brand-light hover:bg-brand text-brand hover:text-white rounded text-xs font-bold transition-colors">
                                                        Yêu cầu bảo hành
                                                    </button>
                                                    <?php if ($claim): ?>
                                                        <div class="text-[10px] text-gray-400 mt-0.5"><?= e($claim['claim_code']) ?>: <?= e(warranty_status_label($claim['status'])) ?></div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal thông báo Đặt hàng / Thanh toán thành công -->
<?php if (!empty($orderSuccessModal) && is_array($orderSuccessModal)): ?>
    <?php
    $osmCode   = (string) ($orderSuccessModal['order_code'] ?? '');
    $osmTitle  = (string) ($orderSuccessModal['title'] ?? 'Đặt hàng thành công!');
    $osmSub    = (string) ($orderSuccessModal['subtitle'] ?? 'Đơn hàng của bạn đã được ghi nhận thành công.');
    $osmTotal  = (float) ($orderSuccessModal['total_amount'] ?? 0);
    $osmMethod = (string) ($orderSuccessModal['payment_method'] ?? 'cod');
    $osmStatus = (string) ($orderSuccessModal['payment_status'] ?? 'unpaid');
    $osmTxn    = (string) ($orderSuccessModal['txn_ref'] ?? '');
    ?>
    <div id="orderSuccessModal" class="fixed inset-0 z-50 bg-black/55 backdrop-blur-[1px] flex items-center justify-center p-4 no-print" role="dialog" aria-modal="true" aria-labelledby="osmHeading">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-gray-200 overflow-hidden">
            <div class="px-6 pt-6 pb-4 text-center">
                <div class="w-14 h-14 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                    <span class="material-symbols-outlined text-[34px]">check_circle</span>
                </div>
                <h3 id="osmHeading" class="text-lg font-extrabold text-gray-900"><?= e($osmTitle) ?></h3>
                <p class="text-xs text-gray-500 mt-1 leading-relaxed"><?= e($osmSub) ?></p>
            </div>

            <div class="px-6 pb-5 space-y-4">
                <div class="bg-gray-50 border border-gray-200 rounded-xl p-3.5 text-xs space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">Mã đơn hàng</span>
                        <strong class="font-mono text-gray-900 text-sm">#<?= e($osmCode) ?></strong>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">Phương thức</span>
                        <strong class="text-gray-900"><?= e(payment_method_label($osmMethod)) ?></strong>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-gray-500">Trạng thái thanh toán</span>
                        <span class="px-2 py-0.5 rounded font-bold <?= $osmStatus === 'paid' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800' ?>">
                            <?= e(payment_status_label($osmStatus)) ?>
                        </span>
                    </div>
                    <?php if ($osmTxn !== ''): ?>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-500">Mã giao dịch</span>
                            <strong class="font-mono text-emerald-700"><?= e($osmTxn) ?></strong>
                        </div>
                    <?php endif; ?>
                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-gray-200">
                        <span class="text-gray-600 font-semibold">Tổng thanh toán</span>
                        <strong class="text-base font-extrabold text-brand tabular-nums"><?= format_vnd($osmTotal) ?></strong>
                    </div>
                </div>

                <?php if ($osmStatus !== 'paid'): ?>
                    <p class="text-[11px] text-gray-500 text-center">
                        Trạng thái thanh toán và tiến độ giao hàng sẽ được quản trị viên xác nhận & cập nhật trực tiếp trên đơn hàng.
                    </p>
                <?php endif; ?>

                <div class="flex flex-col gap-2">
                    <button type="button" onclick="closeOrderSuccessModal()"
                            class="w-full py-2.5 px-4 bg-brand hover:bg-brand-dark text-white font-bold rounded-lg text-sm transition-colors">
                        Xem chi tiết đơn hàng
                    </button>
                    <div class="grid <?= ($osmMethod === 'vnpay' && $osmStatus !== 'paid') ? 'grid-cols-2' : 'grid-cols-1' ?> gap-2">
                        <a href="/?page=orders&action=invoice&order_code=<?= urlencode($osmCode) ?>"
                           class="py-2 px-3 bg-gray-100 hover:bg-gray-200 text-gray-800 font-semibold rounded-lg text-xs text-center transition-colors">
                            In hóa đơn A4
                        </a>
                        <?php if ($osmMethod === 'vnpay' && $osmStatus !== 'paid'): ?>
                            <a href="/?page=vnpay&order_code=<?= urlencode($osmCode) ?>"
                               class="py-2 px-3 bg-blue-50 hover:bg-blue-100 border border-blue-200 text-[#005BAA] font-bold rounded-lg text-xs text-center transition-colors">
                                Mở VNPay Sandbox
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal gửi yêu cầu bảo hành (RMA) theo Serial -->
<div id="warrantyModal" class="fixed inset-0 z-50 bg-black/50 hidden items-center justify-center p-4 no-print">
    <div class="bg-white w-full max-w-md rounded-lg shadow-xl overflow-hidden">
        <div class="px-5 py-3.5 bg-brand text-white flex items-center justify-between">
            <h3 class="text-sm font-bold">Gửi yêu cầu bảo hành linh kiện (RMA)</h3>
            <button type="button" onclick="closeWarrantyModal()" class="text-white/80 hover:text-white font-bold">✕</button>
        </div>
        <form action="/?page=orders&action=claim_warranty" method="POST" class="p-5 space-y-3.5 text-sm">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" id="rmaOrderId" value=""/>
            <input type="hidden" name="order_item_id" id="rmaItemId" value=""/>
            <input type="hidden" name="return_to" id="rmaReturnTo" value="/?page=orders"/>

            <div class="p-3 bg-gray-50 border border-gray-200 rounded-md text-xs space-y-1">
                <div>Sản phẩm: <strong id="rmaProductName" class="text-gray-900"></strong></div>
                <div>Mã Serial (S/N): <code id="rmaSerial" class="px-1.5 py-0.5 bg-white border border-gray-200 rounded font-bold text-brand"></code></div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-gray-700 mb-1">Mô tả tình trạng lỗi *</label>
                <textarea name="issue_description" required minlength="10" rows="3"
                          placeholder="VD: Quạt VGA phát tiếng kêu lớn khi chơi game, màn hình bị sọc hoặc không xuất hình..."
                          class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-brand"></textarea>
            </div>

            <div class="flex justify-end gap-2 pt-1">
                <button type="button" onclick="closeWarrantyModal()" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 rounded-md text-xs font-semibold">Hủy</button>
                <button type="submit" class="px-4 py-2 bg-brand hover:bg-brand-dark text-white rounded-md text-xs font-bold">Gửi phiếu bảo hành</button>
            </div>
        </form>
    </div>
</div>

<script>
function openWarrantyModal(btn) {
    document.getElementById('rmaOrderId').value = btn.getAttribute('data-order-id') || '';
    document.getElementById('rmaItemId').value = btn.getAttribute('data-item-id') || '';
    document.getElementById('rmaProductName').textContent = btn.getAttribute('data-product') || '';
    document.getElementById('rmaSerial').textContent = btn.getAttribute('data-serial') || '';
    document.getElementById('rmaReturnTo').value = '/?page=orders&order_code=' + encodeURIComponent(btn.getAttribute('data-order-code') || '');
    const m = document.getElementById('warrantyModal');
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeWarrantyModal() {
    const m = document.getElementById('warrantyModal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
function closeOrderSuccessModal() {
    const m = document.getElementById('orderSuccessModal');
    if (!m) return;
    m.classList.add('hidden');
    m.classList.remove('flex');
}
document.getElementById('orderSuccessModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeOrderSuccessModal();
});
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        closeOrderSuccessModal();
        closeWarrantyModal();
    }
});
document.getElementById('warrantyModal')?.addEventListener('click', function (e) {
    if (e.target === this) closeWarrantyModal();
});
</script>
