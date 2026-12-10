<div class="max-w-3xl mx-auto px-4 sm:px-6 py-8">
    <div class="bg-white border border-gray-200 rounded-xl shadow-sm overflow-hidden">
        <!-- Thanh tiêu đề cổng thanh toán mô phỏng -->
        <div class="bg-[#005BAA] text-white px-6 py-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <span class="px-2.5 py-1 bg-white keep-light text-[#005BAA] font-extrabold text-sm rounded tracking-tight">VNPAY</span>
                <div>
                    <div class="font-bold text-sm">Cổng thanh toán VNPay Sandbox</div>
                    <div class="text-[11px] text-white/80">Môi trường kiểm thử thanh toán trực tuyến (không trừ tiền thật)</div>
                </div>
            </div>
            <span class="px-2.5 py-1 bg-white/15 rounded text-xs font-semibold">Đơn #<?= e($order['order_code']) ?></span>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-12 gap-6">
            <!-- Thông tin đơn hàng -->
            <div class="md:col-span-5 bg-gray-50 border border-gray-200 rounded-lg p-4 space-y-3 text-xs h-fit">
                <div class="text-sm font-bold text-gray-900 border-b border-gray-200 pb-2">Thông tin giao dịch</div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500">Đơn vị thụ hưởng:</span>
                    <strong class="text-gray-900">PCStore.vn</strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500">Mã đơn hàng:</span>
                    <strong class="font-mono text-gray-900"><?= e($order['order_code']) ?></strong>
                </div>
                <div class="flex justify-between gap-2">
                    <span class="text-gray-500">Số sản phẩm:</span>
                    <strong class="text-gray-900"><?= count($order['items'] ?? []) ?> món</strong>
                </div>
                <div class="flex justify-between items-baseline pt-2 border-t border-gray-200">
                    <span class="text-gray-600 font-semibold">Số tiền thanh toán:</span>
                    <span class="text-lg font-extrabold text-[#005BAA] tabular-nums"><?= format_vnd($order['total_amount']) ?></span>
                </div>

                <!-- Hộp thông tin thẻ test NCB -->
                <div class="mt-3 p-3 bg-blue-50 border border-blue-200 rounded-md space-y-1.5 text-[11px] text-blue-900">
                    <div class="font-bold">Thẻ test chuẩn VNPay Sandbox (NCB):</div>
                    <div>• Số thẻ: <code class="font-mono font-bold">9704198526191432198</code></div>
                    <div>• Chủ thẻ: <code class="font-mono font-bold">NGUYEN VAN A</code></div>
                    <div>• Ngày phát hành: <code class="font-mono font-bold">07/15</code> • OTP: <code class="font-mono font-bold">123456</code></div>
                    <button type="button" id="fillVnpayTestBtn"
                            class="mt-1.5 w-full py-1.5 bg-[#005BAA] hover:bg-[#004687] text-white font-bold rounded text-xs transition-colors">
                        Điền nhanh thẻ test NCB
                    </button>
                </div>
            </div>

            <!-- Form nhập thẻ ATM nội địa mô phỏng -->
            <div class="md:col-span-7">
                <h1 class="text-base font-extrabold text-gray-900 mb-1">Thanh toán qua Thẻ nội địa (ATM / Ngân hàng NCB)</h1>
                <p class="text-xs text-gray-500 mb-4">Nhập thông tin thẻ kiểm thử và mã OTP để xác nhận thanh toán tự động cho đơn hàng.</p>

                <form action="/?page=vnpay&action=confirm&order_code=<?= urlencode($order['order_code']) ?>" method="POST" class="space-y-3.5 text-sm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="order_code" value="<?= e($order['order_code']) ?>"/>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Số thẻ ngân hàng *</label>
                        <input type="text" name="card_number" id="vnpCardNum" required placeholder="9704 1985 2619 1432 198"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md font-mono text-sm focus:outline-none focus:border-[#005BAA]"/>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Tên chủ thẻ (không dấu) *</label>
                        <input type="text" name="card_holder" id="vnpCardHolder" required placeholder="NGUYEN VAN A"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md uppercase text-sm focus:outline-none focus:border-[#005BAA]"/>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Ngày phát hành (MM/YY) *</label>
                            <input type="text" name="issue_date" id="vnpIssueDate" required placeholder="07/15"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md font-mono text-sm focus:outline-none focus:border-[#005BAA]"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Mã xác thực OTP *</label>
                            <input type="text" name="otp" id="vnpOtp" required placeholder="123456"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md font-mono text-sm focus:outline-none focus:border-[#005BAA]"/>
                        </div>
                    </div>

                    <div class="pt-2 flex flex-wrap items-center gap-2.5">
                        <button type="submit" class="flex-1 py-2.5 px-5 bg-brand hover:bg-brand-dark text-white font-bold rounded-md text-sm transition-colors">
                            Xác nhận thanh toán <?= format_vnd($order['total_amount']) ?>
                        </button>
                        <a href="/?page=orders&order_code=<?= urlencode($order['order_code']) ?>"
                           class="py-2.5 px-4 bg-gray-100 hover:bg-gray-200 text-gray-700 font-semibold rounded-md text-xs">
                            Thanh toán sau
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('fillVnpayTestBtn')?.addEventListener('click', function () {
    document.getElementById('vnpCardNum').value = '9704198526191432198';
    document.getElementById('vnpCardHolder').value = 'NGUYEN VAN A';
    document.getElementById('vnpIssueDate').value = '07/15';
    document.getElementById('vnpOtp').value = '123456';
});
</script>
