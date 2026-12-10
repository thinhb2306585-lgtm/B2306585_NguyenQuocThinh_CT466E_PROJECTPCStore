<?php
$purchaseTs = strtotime((string) ($order['created_at'] ?? '')) ?: time();
$backPhoneParam = !empty($_GET['phone']) ? '&phone=' . urlencode((string) $_GET['phone']) : '';
?>
<div class="max-w-4xl mx-auto px-4 sm:px-6 py-8 space-y-5">
    <!-- Thanh điều khiển in (tự ẩn khi in / xuất PDF) -->
    <div class="flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="/?page=orders&order_code=<?= urlencode($order['order_code']) ?><?= $backPhoneParam ?>" class="text-xs font-semibold text-gray-600 hover:text-brand">
            ← Quay lại chi tiết đơn hàng
        </a>
        <button type="button" onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2 bg-brand hover:bg-brand-dark text-white text-xs font-bold rounded-lg transition-colors">
            <span class="material-symbols-outlined text-[16px]">print</span>
            <span>In hóa đơn / Lưu PDF (A4)</span>
        </button>
    </div>

    <!-- Khung Hóa đơn chuẩn A4 -->
    <article class="bg-white border border-gray-200 rounded-xl p-6 sm:p-8 space-y-6 print:border-0 print:rounded-none print:p-0">
        <!-- Đầu trang hóa đơn -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 pb-5 border-b border-gray-200">
            <div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-brand text-white font-extrabold text-sm">PC</span>
                    <span class="text-xl font-extrabold text-gray-900">PCStore<span class="text-brand">.vn</span></span>
                </div>
                <p class="text-xs text-gray-500 mt-1.5">Linh kiện máy tính chính hãng & Xây dựng cấu hình PC</p>
            </div>

            <div class="sm:text-right">
                <h1 class="text-lg font-extrabold text-gray-900 uppercase tracking-tight">Hóa đơn & Phiếu bảo hành</h1>
                <div class="text-xs text-gray-600 mt-1 space-y-0.5">
                    <div>Mã đơn hàng: <strong class="font-mono text-gray-900">#<?= e($order['order_code']) ?></strong></div>
                    <div>Ngày lập: <strong><?= date('d/m/Y H:i', $purchaseTs) ?></strong></div>
                    <div>Trạng thái: <strong class="text-brand"><?= e(order_status_label((string) $order['order_status'])) ?></strong></div>
                </div>
            </div>
        </div>

        <!-- Thông tin khách hàng & thanh toán -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs bg-slate-50 border border-gray-200/80 rounded-lg p-4">
            <div class="space-y-1">
                <div class="text-[11px] font-bold uppercase text-gray-400">Thông tin khách hàng</div>
                <div class="font-bold text-gray-900 text-sm"><?= e($order['recipient_name']) ?></div>
                <div class="text-gray-700">SĐT: <strong><?= e($order['phone']) ?></strong><?= !empty($order['email']) ? ' • ' . e($order['email']) : '' ?></div>
                <div class="text-gray-600">Địa chỉ: <?= e($order['shipping_address']) ?></div>
            </div>
            <div class="space-y-1 sm:text-right">
                <div class="text-[11px] font-bold uppercase text-gray-400">Thông tin thanh toán</div>
                <div class="font-semibold text-gray-900"><?= e(payment_method_label((string) $order['payment_method'])) ?></div>
                <div class="text-gray-700">Tình trạng: <strong><?= e(payment_status_label((string) $order['payment_status'])) ?></strong></div>
                <?php if (!empty($order['payment_txn_ref'])): ?>
                    <div class="text-gray-600">Mã giao dịch: <strong class="font-mono"><?= e($order['payment_txn_ref']) ?></strong></div>
                <?php endif; ?>
                <?php if (!empty($order['is_full_pc_build'])): ?>
                    <div class="text-brand font-semibold">✓ Kèm lắp ráp trọn bộ PC miễn phí</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Bảng chi tiết linh kiện & thời hạn bảo hành -->
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-y border-gray-300 bg-gray-50 text-[11px] text-gray-600 uppercase">
                        <th class="py-2.5 px-2 text-center w-8">#</th>
                        <th class="py-2.5 px-2">Linh kiện & SKU</th>
                        <th class="py-2.5 px-2">Mã Serial (S/N)</th>
                        <th class="py-2.5 px-2 text-center">Bảo hành đến</th>
                        <th class="py-2.5 px-2 text-center">SL</th>
                        <th class="py-2.5 px-2 text-right">Đơn giá</th>
                        <th class="py-2.5 px-2 text-right">Thành tiền</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($order['items'] ?? [] as $idx => $it): ?>
                        <?php
                        $wMonths = (int) ($it['warranty_months'] ?? 0);
                        $expiryText = $wMonths > 0 ? date('d/m/Y', strtotime('+' . $wMonths . ' months', $purchaseTs)) : 'Không áp dụng';
                        $lineSum = (float) $it['unit_price'] * (int) $it['quantity'];
                        ?>
                        <tr>
                            <td class="py-2.5 px-2 text-center text-gray-500"><?= $idx + 1 ?></td>
                            <td class="py-2.5 px-2">
                                <div class="font-semibold text-gray-900"><?= e($it['product_name']) ?></div>
                                <div class="text-[10px] text-gray-400 font-mono">SKU: <?= e($it['product_sku']) ?></div>
                            </td>
                            <td class="py-2.5 px-2 font-mono font-semibold text-gray-800"><?= e($it['serial_number']) ?></td>
                            <td class="py-2.5 px-2 text-center">
                                <div class="font-semibold text-gray-800"><?= $wMonths ?> tháng</div>
                                <div class="text-[10px] text-gray-400"><?= e($expiryText) ?></div>
                            </td>
                            <td class="py-2.5 px-2 text-center font-semibold"><?= (int) $it['quantity'] ?></td>
                            <td class="py-2.5 px-2 text-right tabular-nums"><?= format_vnd($it['unit_price']) ?></td>
                            <td class="py-2.5 px-2 text-right font-bold text-gray-900 tabular-nums"><?= format_vnd($lineSum) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tổng kết tiền -->
        <div class="flex flex-col sm:flex-row justify-between gap-6 pt-3 border-t border-gray-200">
            <div class="text-[11px] text-gray-500 max-w-sm space-y-1">
                <div class="font-bold text-gray-700">Lưu ý bảo hành điện tử:</div>
                <p>• Bảo hành áp dụng theo mã Serial Number (S/N) in trên hóa đơn và tem nhà phân phối chính hãng.</p>
                <p>• Tra cứu và gửi yêu cầu bảo hành trực tuyến bất cứ lúc nào tại mục <strong>Đơn hàng</strong> trên PCStore.vn.</p>
                <?php if (!empty($order['note'])): ?>
                    <p class="pt-1 text-gray-700"><strong>Ghi chú đơn:</strong> <?= e($order['note']) ?></p>
                <?php endif; ?>
            </div>

            <div class="w-full sm:w-64 space-y-1.5 text-xs">
                <div class="flex justify-between text-gray-600">
                    <span>Tạm tính:</span>
                    <span class="font-semibold tabular-nums"><?= format_vnd($order['subtotal']) ?></span>
                </div>
                <?php if ((float) ($order['discount_amount'] ?? 0) > 0): ?>
                    <div class="flex justify-between text-emerald-700">
                        <span>Giảm giá<?= !empty($order['coupon_code']) ? ' (' . e($order['coupon_code']) . ')' : '' ?>:</span>
                        <span class="font-semibold tabular-nums">-<?= format_vnd($order['discount_amount']) ?></span>
                    </div>
                <?php endif; ?>
                <div class="flex justify-between items-baseline pt-2 border-t border-gray-300 text-sm">
                    <span class="font-bold text-gray-900">Tổng thanh toán:</span>
                    <span class="text-lg font-extrabold text-brand tabular-nums"><?= format_vnd($order['total_amount']) ?></span>
                </div>
            </div>
        </div>

        <!-- Chữ ký -->
        <div class="grid grid-cols-2 gap-8 pt-6 text-center text-xs text-gray-500">
            <div>
                <div class="font-bold text-gray-800">Đại diện PCStore.vn</div>
                <div class="text-[11px] mt-0.5">(Ký, ghi rõ họ tên)</div>
                <div class="h-14"></div>
            </div>
            <div>
                <div class="font-bold text-gray-800">Khách hàng xác nhận</div>
                <div class="text-[11px] mt-0.5">(Đã kiểm tra đủ linh kiện & Serial)</div>
                <div class="h-14"></div>
            </div>
        </div>
    </article>
</div>
