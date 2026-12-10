<?php
$tab = $activeTab ?? 'orders';
$editing = !empty($editProduct);
$canAdmin = !empty($isSuperAdmin);
?>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
    <!-- Thanh tiêu đề Quản trị -->
    <div class="hero-tech-banner rounded-xl p-5 shadow-sm flex flex-wrap items-center justify-between gap-4 text-white">
        <div>
            <div class="flex items-center gap-2">
                <h1 class="text-xl font-extrabold text-white">Quản trị hệ thống</h1>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase <?= $canAdmin ? 'bg-blue-500/20 text-sky-300 border border-sky-400/30' : 'bg-amber-400/25 text-amber-100 border border-amber-300/30' ?>">
                    <?= $canAdmin ? 'Admin (Toàn quyền)' : 'Staff (Nhân viên)' ?>
                </span>
            </div>
            <p class="text-xs text-slate-300 mt-0.5">Cơ sở dữ liệu PostgreSQL: <strong class="text-white"><?= e(DB_NAME) ?></strong></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="/?page=builder" class="px-3 py-1.5 bg-white/15 hover:bg-white/25 border border-white/20 text-white rounded-lg text-xs font-semibold transition-colors">PC Builder</a>
            <a href="/?page=catalog" class="px-3 py-1.5 bg-white hover:bg-brand-light text-brand-deep rounded-lg text-xs font-bold transition-colors">Xem cửa hàng →</a>
        </div>
    </div>

    <!-- 4 Thẻ thống kê -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-brand-border/80 border-t-4 border-t-brand rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-semibold">Tổng doanh thu thực tế</div>
            <div class="text-2xl font-extrabold text-brand tabular-nums mt-1"><?= format_vnd($stats['total_revenue']) ?></div>
        </div>
        <div class="bg-white border border-brand-border/80 border-t-4 border-t-brand-deep rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-semibold">Tổng số đơn hàng</div>
            <div class="text-2xl font-extrabold text-brand-deep mt-1"><?= (int) $stats['total_orders'] ?> đơn</div>
        </div>
        <div class="bg-white border border-brand-border/80 border-t-4 border-t-emerald-600 rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-semibold">Linh kiện đang bán</div>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1"><?= (int) $stats['total_products'] ?> mã SKU</div>
        </div>
        <div class="bg-white border border-brand-border/80 border-t-4 border-t-accent rounded-xl p-4 shadow-sm">
            <div class="text-xs text-gray-500 font-semibold">Tồn kho thấp (&le;10)</div>
            <div class="text-2xl font-extrabold text-accent mt-1"><?= (int) $stats['low_stock_count'] ?> sản phẩm</div>
        </div>
    </div>

    <!-- Tab quản trị -->
    <div class="flex flex-wrap gap-2 border-b border-brand-border pb-3">
        <?php
        $tc = $tabCounts ?? [];
        $tabs = [
            'orders'   => ['label' => 'Đơn hàng & Biểu đồ', 'count' => (int) ($tc['orders'] ?? count($allOrders))],
            'products' => ['label' => 'Kho linh kiện',      'count' => (int) ($tc['products'] ?? count($allProducts))],
            'taxonomy' => ['label' => 'Danh mục & Hãng',    'count' => (int) ($tc['taxonomy'] ?? (count($categoriesWithCounts ?? []) + count($brandsWithCounts ?? [])))],
            'warranty' => ['label' => 'Bảo hành (RMA)',     'count' => (int) ($tc['warranty'] ?? count($allWarrantyClaims ?? []))],
            'coupons'  => ['label' => 'Mã giảm giá',        'count' => (int) ($tc['coupons'] ?? count($allCoupons))],
            'reviews'  => ['label' => 'Đánh giá',           'count' => (int) ($tc['reviews'] ?? count($allReviews ?? []))],
        ];
        if ($canAdmin) {
            $tabs['users'] = ['label' => 'Tài khoản', 'count' => (int) ($tc['users'] ?? count($allUsers))];
            $tabs['audit'] = ['label' => 'Nhật ký quản trị', 'count' => (int) ($tc['audit'] ?? count($auditLogs ?? []))];
        }
        ?>
        <?php foreach ($tabs as $tKey => $tMeta): ?>
            <a href="/?page=admin&tab=<?= $tKey ?>"
               class="px-4 py-2 rounded-lg text-xs font-bold transition-colors <?= $tab === $tKey ? 'bg-brand-deep text-white shadow-sm' : 'bg-white border border-brand-border/80 text-brand-deep hover:bg-brand-soft' ?>">
                <?= $tMeta['label'] ?> (<?= (int) $tMeta['count'] ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <!-- TAB 1: ĐƠN HÀNG & BIỂU ĐỒ THỐNG KÊ -->
    <?php if ($tab === 'orders'): ?>
        <!-- Biểu đồ Chart.js trực quan -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-gray-900">Biểu đồ doanh thu theo tháng</h2>
                    <span class="text-[11px] text-gray-400">Đơn vị: VNĐ (không tính đơn hủy)</span>
                </div>
                <?php if (empty($stats['monthly_revenue'])): ?>
                    <div class="h-60 flex items-center justify-center text-xs text-gray-400">Chưa có dữ liệu doanh thu theo tháng.</div>
                <?php else: ?>
                    <div class="h-60">
                        <canvas id="adminMonthlyChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
            <div class="lg:col-span-5 bg-white border border-gray-200 rounded-lg p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-sm font-bold text-gray-900">Tỷ trọng doanh thu theo nhóm linh kiện</h2>
                    <span class="text-[11px] text-gray-400">Phân bổ bán hàng</span>
                </div>
                <?php if (empty($stats['category_revenue'])): ?>
                    <div class="h-60 flex items-center justify-center text-xs text-gray-400">Chưa có dữ liệu phân bổ danh mục.</div>
                <?php else: ?>
                    <div class="h-60 flex items-center justify-center">
                        <canvas id="adminCategoryChart"></canvas>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
        <script>
        (function () {
            if (typeof Chart === 'undefined') return;
            const monthlyData = <?= json_encode(array_reverse($stats['monthly_revenue'] ?? []), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            const catData = <?= json_encode($stats['category_revenue'] ?? [], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
            let monthlyChart = null;
            let categoryChart = null;

            function chartPalette() {
                const dark = document.documentElement.classList.contains('dark');
                return {
                    tick: dark ? '#CBD5E1' : '#475569',
                    grid: dark ? 'rgba(148, 163, 184, 0.14)' : 'rgba(15, 23, 42, 0.06)',
                    bar: dark ? '#3B82F6' : '#2563EB',
                    sliceBorder: dark ? '#111827' : '#FFFFFF',
                };
            }

            const p0 = chartPalette();
            const mCanvas = document.getElementById('adminMonthlyChart');
            if (mCanvas && monthlyData.length > 0) {
                monthlyChart = new Chart(mCanvas, {
                    type: 'bar',
                    data: {
                        labels: monthlyData.map(r => r.revenue_month),
                        datasets: [{
                            label: 'Doanh thu (VNĐ)',
                            data: monthlyData.map(r => Number(r.net_revenue || 0)),
                            backgroundColor: p0.bar,
                            borderRadius: 6,
                            maxBarThickness: 44
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            x: {
                                ticks: { color: p0.tick },
                                grid: { display: false }
                            },
                            y: {
                                beginAtZero: true,
                                grid: { color: p0.grid },
                                ticks: {
                                    color: p0.tick,
                                    callback: v => (v >= 1000000 ? (v / 1000000).toFixed(1) + 'tr' : v.toLocaleString('vi-VN'))
                                }
                            }
                        }
                    }
                });
            }

            const cCanvas = document.getElementById('adminCategoryChart');
            if (cCanvas && catData.length > 0) {
                categoryChart = new Chart(cCanvas, {
                    type: 'doughnut',
                    data: {
                        labels: catData.map(r => r.category_name),
                        datasets: [{
                            data: catData.map(r => Number(r.revenue || 0)),
                            backgroundColor: ['#2563EB', '#0EA5E9', '#6366F1', '#10B981', '#F59E0B', '#E11D48', '#64748B', '#94A3B8'],
                            borderWidth: 2,
                            borderColor: p0.sliceBorder
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'right', labels: { color: p0.tick, boxWidth: 12, font: { size: 11 } } }
                        }
                    }
                });
            }

            window.addEventListener('pcstore:themechange', function () {
                const p = chartPalette();
                if (monthlyChart) {
                    monthlyChart.data.datasets[0].backgroundColor = p.bar;
                    monthlyChart.options.scales.x.ticks.color = p.tick;
                    monthlyChart.options.scales.y.ticks.color = p.tick;
                    monthlyChart.options.scales.y.grid.color = p.grid;
                    monthlyChart.update();
                }
                if (categoryChart) {
                    categoryChart.data.datasets[0].borderColor = p.sliceBorder;
                    categoryChart.options.plugins.legend.labels.color = p.tick;
                    categoryChart.update();
                }
            });
        })();
        </script>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-8 bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-gray-900">Danh sách đơn hàng (hủy đơn tự động hoàn tồn kho)</span>
                    <?php if ($canAdmin): ?>
                        <a href="/?page=admin&action=export_orders_csv"
                           class="inline-flex items-center gap-1 px-3 py-1.5 bg-brand hover:bg-brand-dark text-white rounded-md text-xs font-bold transition-colors">
                            <span class="material-symbols-outlined text-[15px]">download</span>
                            <span>Xuất báo cáo CSV</span>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Mã đơn</th>
                                <th class="py-2.5 px-4">Khách hàng</th>
                                <th class="py-2.5 px-4 text-right">Tổng tiền</th>
                                <th class="py-2.5 px-4">Trạng thái</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($allOrders as $ord): ?>
                                <?php $isCancelled = $ord['order_status'] === 'cancelled'; ?>
                                <tr class="<?= $isCancelled ? 'bg-red-50/40' : '' ?>">
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-2">
                                            <a href="/?page=orders&order_code=<?= urlencode($ord['order_code']) ?>" class="font-bold text-gray-900 hover:text-brand">
                                                <?= e($ord['order_code']) ?>
                                            </a>
                                            <a href="/?page=orders&action=invoice&order_code=<?= urlencode($ord['order_code']) ?>" title="In hóa đơn A4" class="text-gray-400 hover:text-brand inline-flex items-center">
                                                <span class="material-symbols-outlined text-[15px]">print</span>
                                            </a>
                                        </div>
                                        <div class="text-[11px] text-gray-400"><?= e($ord['created_at']) ?></div>
                                        <?php if (!empty($ord['payment_txn_ref'])): ?>
                                            <div class="text-[10px] font-mono text-emerald-700 font-semibold">GD: <?= e($ord['payment_txn_ref']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-gray-900"><?= e($ord['recipient_name']) ?></div>
                                        <div class="text-xs text-gray-500"><?= e($ord['phone']) ?> • <?= count($ord['items']) ?> SP</div>
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-brand tabular-nums">
                                        <?= format_vnd($ord['total_amount']) ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <?php if ($isCancelled): ?>
                                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs font-bold">ĐÃ HỦY (ĐÃ HOÀN KHO)</span>
                                        <?php else: ?>
                                            <form action="/?page=admin&action=update_order" method="POST" class="flex items-center gap-1.5">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="order_id" value="<?= (int) $ord['id'] ?>"/>
                                                <select name="order_status" class="px-2 py-1 border border-gray-300 rounded text-xs">
                                                    <?php foreach (['pending', 'confirmed', 'assembling', 'shipping', 'completed', 'cancelled'] as $st): ?>
                                                        <option value="<?= $st ?>" <?= $ord['order_status'] === $st ? 'selected' : '' ?>><?= e(order_status_label($st)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <select name="payment_status" class="px-2 py-1 border border-gray-300 rounded text-xs">
                                                    <?php foreach (['unpaid', 'paid', 'refunded'] as $pst): ?>
                                                        <option value="<?= $pst ?>" <?= $ord['payment_status'] === $pst ? 'selected' : '' ?>><?= e(payment_status_label($pst)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 bg-gray-900 hover:bg-gray-800 text-white rounded text-xs font-semibold">Lưu</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Doanh thu theo tháng & Top sản phẩm bán chạy -->
            <div class="lg:col-span-4 space-y-6">
                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">
                        Doanh thu theo tháng
                    </div>
                    <div class="p-4">
                        <?php if (empty($stats['monthly_revenue'])): ?>
                            <p class="text-xs text-gray-500">Chưa có dữ liệu doanh thu.</p>
                        <?php else: ?>
                            <table class="w-full text-left border-collapse text-sm">
                                <thead>
                                    <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                        <th class="py-2">Tháng</th>
                                        <th class="py-2 text-center">Đơn</th>
                                        <th class="py-2 text-right">Doanh thu</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <?php foreach ($stats['monthly_revenue'] as $mr): ?>
                                        <tr>
                                            <td class="py-2 font-semibold text-gray-900"><?= e($mr['revenue_month']) ?></td>
                                            <td class="py-2 text-center text-xs text-gray-600"><?= (int) $mr['total_orders'] ?></td>
                                            <td class="py-2 text-right font-bold text-brand tabular-nums"><?= format_vnd($mr['net_revenue']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">
                        Top linh kiện bán chạy
                    </div>
                    <div class="p-4">
                        <?php if (empty($stats['top_products'])): ?>
                            <p class="text-xs text-gray-500">Chưa có dữ liệu sản phẩm bán chạy.</p>
                        <?php else: ?>
                            <div class="divide-y divide-gray-100 text-xs">
                                <?php foreach ($stats['top_products'] as $tp): ?>
                                    <div class="py-2 flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <div class="font-semibold text-gray-900 truncate"><?= e($tp['product_name']) ?></div>
                                            <div class="text-[11px] text-gray-400"><?= e($tp['product_sku']) ?> • Đã bán <?= (int) $tp['total_qty'] ?></div>
                                        </div>
                                        <div class="font-bold text-brand tabular-nums shrink-0"><?= format_vnd($tp['total_revenue']) ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

    <!-- TAB 2: KHO LINH KIỆN (CRUD) -->
    <?php elseif ($tab === 'products'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 bg-white border border-brand-border/80 rounded-xl overflow-hidden shadow-sm">
                <div class="px-5 py-3 bg-brand-soft border-b border-brand-border/70 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-sm font-bold text-gray-900">
                        Danh sách linh kiện (<span id="admin-prod-count"><?= count($allProducts) ?></span>/<?= count($allProducts) ?>)
                    </span>
                    <?php if ($editing): ?>
                        <a href="/?page=admin&tab=products" class="text-xs text-brand font-semibold hover:underline">+ Thêm sản phẩm mới</a>
                    <?php endif; ?>
                </div>
                <!-- Thanh tìm nhanh trực tiếp trong kho -->
                <div class="px-4 py-2.5 bg-white border-b border-gray-200 flex flex-wrap items-center gap-2 text-xs">
                    <input type="text" id="admin-prod-search" placeholder="Tìm nhanh theo tên, SKU, thương hiệu..."
                           class="flex-1 min-w-[180px] px-3 py-1.5 bg-brand-soft border border-brand-border rounded-lg text-xs focus:outline-none focus:bg-white focus:border-brand"/>
                    <select id="admin-prod-cat" class="px-2.5 py-1.5 bg-brand-soft border border-brand-border rounded-lg text-xs focus:outline-none focus:border-brand">
                        <option value="">Tất cả danh mục</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="overflow-x-auto max-h-[680px] overflow-y-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead class="sticky top-0 bg-white border-b border-gray-200 text-xs text-gray-500 uppercase z-10">
                            <tr>
                                <th class="py-2.5 px-3">Sản phẩm</th>
                                <th class="py-2.5 px-3 text-right">Giá bán</th>
                                <th class="py-2.5 px-3 text-center">Kho</th>
                                <th class="py-2.5 px-3 text-center">Trạng thái</th>
                                <th class="py-2.5 px-3 text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($allProducts as $pr): ?>
                                <tr class="admin-prod-row <?= !$pr['is_active'] ? 'opacity-50 bg-gray-50' : '' ?>"
                                    data-cat-id="<?= (int) $pr['category_id'] ?>"
                                    data-search="<?= e(mb_strtolower($pr['name'] . ' ' . $pr['sku'] . ' ' . $pr['category_name'] . ' ' . ($pr['brand_name'] ?? ''), 'UTF-8')) ?>">
                                    <td class="py-2.5 px-3">
                                        <div class="flex items-center gap-2.5">
                                            <img src="<?= e(product_image_url($pr)) ?>" alt="<?= e($pr['name']) ?>" loading="lazy" class="w-9 h-9 object-contain bg-brand-soft border border-gray-200 rounded p-0.5 shrink-0"/>
                                            <div class="min-w-0">
                                                <div class="font-medium text-gray-900 line-clamp-1"><?= e($pr['name']) ?></div>
                                                <div class="text-[11px] text-gray-500"><?= e($pr['sku']) ?> • <?= e($pr['category_name']) ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-2.5 px-3 text-right font-bold text-brand tabular-nums whitespace-nowrap"><?= format_vnd($pr['final_price']) ?></td>
                                    <td class="py-2.5 px-3 text-center text-xs font-bold <?= (int) $pr['stock_qty'] <= 10 ? 'text-amber-600' : 'text-gray-800' ?>"><?= (int) $pr['stock_qty'] ?></td>
                                    <td class="py-2.5 px-3 text-center">
                                        <form action="/?page=admin&action=toggle_product" method="POST" class="inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="product_id" value="<?= (int) $pr['id'] ?>"/>
                                            <button type="submit" class="px-2 py-0.5 rounded text-[11px] font-semibold <?= $pr['is_active'] ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                                <?= $pr['is_active'] ? 'Đang bán' : 'Đang ẩn' ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-2.5 px-3 text-center whitespace-nowrap">
                                        <a href="/?page=admin&tab=products&edit_product_id=<?= (int) $pr['id'] ?>" class="px-2 py-1 bg-gray-100 hover:bg-gray-200 text-gray-800 rounded text-xs font-semibold mr-1">Sửa</a>
                                        <?php if ($canAdmin): ?>
                                            <form action="/?page=admin&action=delete_product" method="POST" class="inline" onsubmit="return confirm('Xóa sản phẩm này?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="product_id" value="<?= (int) $pr['id'] ?>"/>
                                                <button type="submit" class="px-2 py-1 bg-red-50 hover:bg-red-100 text-red-700 rounded text-xs font-semibold">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="admin-prod-empty" class="hidden">
                                <td colspan="5" class="py-8 text-center text-xs text-gray-500">Không tìm thấy linh kiện nào khớp điều kiện lọc.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <script>
                (function () {
                    const searchEl = document.getElementById('admin-prod-search');
                    const catEl = document.getElementById('admin-prod-cat');
                    const countEl = document.getElementById('admin-prod-count');
                    const emptyRow = document.getElementById('admin-prod-empty');
                    const rows = document.querySelectorAll('.admin-prod-row');
                    if (!searchEl || !catEl) return;

                    function filterAdminProducts() {
                        const q = searchEl.value.trim().toLowerCase();
                        const catId = catEl.value;
                        let visible = 0;
                        rows.forEach(function (tr) {
                            const hay = tr.getAttribute('data-search') || '';
                            const rowCat = tr.getAttribute('data-cat-id') || '';
                            const ok = (q === '' || hay.includes(q)) && (catId === '' || rowCat === catId);
                            tr.style.display = ok ? '' : 'none';
                            if (ok) visible++;
                        });
                        if (countEl) countEl.textContent = String(visible);
                        if (emptyRow) emptyRow.classList.toggle('hidden', visible > 0);
                    }

                    searchEl.addEventListener('input', filterAdminProducts);
                    catEl.addEventListener('change', filterAdminProducts);
                })();
                </script>
            </div>

            <!-- Form Thêm / Sửa sản phẩm -->
            <div class="lg:col-span-5 bg-white border border-gray-200 rounded-lg overflow-hidden h-fit">
                <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                    <span class="text-sm font-bold text-gray-900"><?= $editing ? 'Sửa linh kiện #' . (int) $editProduct['id'] : 'Thêm linh kiện mới' ?></span>
                    <?php if ($editing): ?>
                        <a href="/?page=admin&tab=products" class="text-xs text-gray-500 hover:text-gray-900">Hủy sửa</a>
                    <?php endif; ?>
                </div>
                <?php
                $initPrice = $editing ? (string) (int) round((float) $editProduct['price']) : '';
                $initSale = ($editing && $editProduct['sale_price'] !== null && $editProduct['sale_price'] !== '')
                    ? (string) (int) round((float) $editProduct['sale_price'])
                    : '';
                $initPct = '';
                if ($editing && (float) $editProduct['price'] > 0 && $initSale !== '' && (float) $initSale < (float) $editProduct['price']) {
                    $pctVal = round((1 - ((float) $initSale / (float) $editProduct['price'])) * 100, 1);
                    $initPct = rtrim(rtrim(number_format($pctVal, 1, '.', ''), '0'), '.');
                }
                ?>
                <form id="admin-product-form" action="/?page=admin&action=<?= $editing ? 'update_product' : 'create_product' ?>" method="POST" enctype="multipart/form-data" class="p-5 space-y-3 text-sm">
                    <?= csrf_field() ?>
                    <?php if ($editing): ?>
                        <input type="hidden" name="product_id" value="<?= (int) $editProduct['id'] ?>"/>
                    <?php endif; ?>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Danh mục *</label>
                            <select name="category_id" id="prod-category-select" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <?php foreach ($categories as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" data-type="<?= e($c['component_type'] ?? 'accessory') ?>" <?= ($editing && (int) $editProduct['category_id'] === (int) $c['id']) ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Thương hiệu *</label>
                            <select name="brand_id" required class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <?php foreach ($brands as $b): ?>
                                    <option value="<?= (int) $b['id'] ?>" <?= ($editing && (int) $editProduct['brand_id'] === (int) $b['id']) ? 'selected' : '' ?>><?= e($b['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">SKU *</label>
                            <input type="text" name="sku" required value="<?= e($editing ? $editProduct['sku'] : '') ?>" placeholder="CPU-INT-14900K"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-xs"/>
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tên linh kiện *</label>
                            <input type="text" name="name" required value="<?= e($editing ? $editProduct['name'] : '') ?>" placeholder="CPU Intel Core i9-14900K..."
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                    </div>

                    <!-- Giá gốc + % Giảm giá + Giá sau giảm tự động -->
                    <div class="p-3 bg-gray-50 border border-gray-200 rounded-md space-y-2">
                        <div class="grid grid-cols-12 gap-2.5">
                            <div class="col-span-5">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Giá gốc (VNĐ) *</label>
                                <input type="number" id="prod-price" name="price" required min="0" step="1000" value="<?= e($initPrice) ?>" placeholder="VD: 1490000"
                                       class="w-full px-2.5 py-2 bg-white border border-gray-300 rounded-md text-sm tabular-nums"/>
                            </div>
                            <div class="col-span-3">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Giảm (%)</label>
                                <div class="relative">
                                    <input type="number" id="prod-discount-pct" name="discount_percent" min="0" max="99" step="0.5" value="<?= e($initPct) ?>" placeholder="0"
                                           class="w-full pl-2.5 pr-6 py-2 bg-white border border-gray-300 rounded-md text-sm tabular-nums"/>
                                    <span class="absolute right-2 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400 pointer-events-none">%</span>
                                </div>
                            </div>
                            <div class="col-span-4">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Giá sau giảm</label>
                                <input type="number" id="prod-sale-price" name="sale_price" min="0" value="<?= e($initSale) ?>" placeholder="Tự tính"
                                       class="w-full px-2.5 py-2 bg-white border border-gray-300 rounded-md text-sm font-semibold text-brand tabular-nums"/>
                            </div>
                        </div>
                        <div id="prod-price-preview" class="text-[11px] text-gray-500"></div>
                    </div>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Tồn kho *</label>
                            <input type="number" name="stock_qty" required min="0" value="<?= e($editing ? (string) $editProduct['stock_qty'] : '20') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Bảo hành (T)</label>
                            <input type="number" name="warranty_months" required min="0" max="120" value="<?= e($editing ? (string) $editProduct['warranty_months'] : '36') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">TDP (W)</label>
                            <input type="number" name="tdp_watts" required min="0" value="<?= e($editing ? (string) $editProduct['tdp_watts'] : '65') ?>"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                    </div>

                    <!-- Nhập tay thông số kỹ thuật trực quan (tự đồng bộ sang JSONB) -->
                    <div class="p-3 bg-gray-50 border border-gray-200 rounded-md space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-gray-700">Thông số kỹ thuật *</label>
                            <button type="button" id="toggle-raw-json-btn" class="text-[11px] font-semibold text-gray-500 hover:text-brand underline">
                                Xem JSON gốc
                            </button>
                        </div>

                        <div id="spec-visual-wrap" class="space-y-2.5">
                            <div id="spec-fields-grid" class="grid grid-cols-2 gap-2.5"></div>

                            <div class="pt-2 border-t border-gray-200/80 space-y-1.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-[11px] font-semibold text-gray-500">Thông số bổ sung (tùy chọn)</span>
                                    <button type="button" id="add-custom-spec-btn" class="text-[11px] font-bold text-brand hover:underline">
                                        + Thêm thông số
                                    </button>
                                </div>
                                <div id="spec-custom-rows" class="space-y-1.5"></div>
                            </div>
                        </div>

                        <div id="spec-raw-wrap" class="hidden space-y-1">
                            <textarea id="prod-specs-json" name="specs_json" rows="4"
                                      class="w-full px-2.5 py-2 bg-white border border-gray-300 rounded-md font-mono text-xs"><?= e($editing ? $editProduct['specs'] : '{}') ?></textarea>
                            <div id="spec-json-error" class="hidden text-[11px] text-red-600 font-semibold"></div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Mô tả ngắn</label>
                        <input type="text" name="short_desc" value="<?= e($editing ? ($editProduct['short_desc'] ?? '') : '') ?>"
                               class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                    </div>

                    <div class="p-3 bg-gray-50 border border-gray-200 rounded-md space-y-2.5">
                        <label class="block text-xs font-semibold text-gray-700">Ảnh sản phẩm (JPG / PNG / WEBP ≤ 3MB)</label>
                        <?php if ($editing): ?>
                            <div class="flex items-center gap-3">
                                <img src="<?= e(product_image_url($editProduct)) ?>" alt="Ảnh hiện tại" class="w-12 h-12 object-contain bg-white border border-gray-200 rounded p-1"/>
                                <div class="text-[11px] text-gray-500">
                                    <?= !empty($editProduct['thumbnail']) ? 'Đang dùng ảnh riêng: <code>' . e($editProduct['thumbnail']) . '</code>' : 'Đang dùng ảnh mặc định theo danh mục' ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"
                               class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded file:border-0 file:text-xs file:font-semibold file:bg-brand-light file:text-brand hover:file:bg-brand hover:file:text-white"/>
                        <input type="text" name="thumbnail" value="<?= e($editing ? ($editProduct['thumbnail'] ?? '') : '') ?>" placeholder="Hoặc dán URL ảnh trực tiếp (https://...)"
                               class="w-full px-3 py-1.5 bg-white border border-gray-300 rounded-md text-xs"/>
                        <?php if ($editing && !empty($editProduct['thumbnail'])): ?>
                            <label class="flex items-center gap-1.5 text-[11px] text-gray-600 cursor-pointer">
                                <input type="checkbox" name="clear_thumbnail" value="1" class="w-3.5 h-3.5 accent-[#2563EB]"/>
                                <span>Xóa ảnh riêng (quay về ảnh mặc định)</span>
                            </label>
                        <?php endif; ?>
                    </div>

                    <label class="flex items-center gap-2 text-xs text-gray-700 cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1" <?= ($editing && !empty($editProduct['is_featured'])) ? 'checked' : '' ?> class="w-4 h-4 accent-[#2563EB]"/>
                        <span>Hiển thị tại mục Linh kiện nổi bật</span>
                    </label>

                    <button type="submit" class="w-full py-2.5 bg-brand hover:bg-brand-dark text-white rounded-md text-sm font-bold">
                        <?= $editing ? 'Cập nhật sản phẩm' : 'Lưu sản phẩm mới' ?>
                    </button>
                </form>

                <script>
                (function () {
                    const form = document.getElementById('admin-product-form');
                    if (!form) return;

                    // 1. ĐỒNG BỘ GIÁ GỐC + % GIẢM GIÁ + GIÁ SAU GIẢM
                    const priceInput = document.getElementById('prod-price');
                    const pctInput = document.getElementById('prod-discount-pct');
                    const saleInput = document.getElementById('prod-sale-price');
                    const previewEl = document.getElementById('prod-price-preview');

                    function formatVndJs(n) {
                        return Math.round(n).toLocaleString('vi-VN') + '₫';
                    }

                    function formatPctVal(v) {
                        const rounded = Math.round(v * 10) / 10;
                        return Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(1);
                    }

                    function updatePricePreview() {
                        if (!previewEl || !priceInput || !saleInput) return;
                        const price = parseFloat(priceInput.value);
                        const sale = parseFloat(saleInput.value);

                        if (isNaN(price) || price <= 0) {
                            previewEl.className = 'text-[11px] text-gray-500';
                            previewEl.textContent = 'Nhập giá gốc và % giảm giá (nếu có khuyến mãi).';
                            return;
                        }
                        if (saleInput.value === '' || isNaN(sale)) {
                            previewEl.className = 'text-[11px] text-gray-500';
                            previewEl.textContent = 'Không khuyến mãi • Giá bán: ' + formatVndJs(price);
                            return;
                        }
                        if (sale > price) {
                            previewEl.className = 'text-[11px] text-red-600 font-semibold';
                            previewEl.textContent = 'Cảnh báo: Giá sau giảm không thể cao hơn giá gốc.';
                            return;
                        }
                        if (sale === price) {
                            previewEl.className = 'text-[11px] text-gray-500';
                            previewEl.textContent = 'Giảm 0% • Bán theo giá gốc: ' + formatVndJs(price);
                            return;
                        }
                        const saved = price - sale;
                        const pct = ((saved / price) * 100);
                        previewEl.className = 'text-[11px] text-brand font-semibold';
                        previewEl.textContent = 'Giá bán: ' + formatVndJs(sale) + ' • Tiết kiệm ' + formatVndJs(saved) + ' (-' + formatPctVal(pct) + '%)';
                    }

                    function recalcSaleFromPct() {
                        const price = parseFloat(priceInput.value);
                        const rawPct = pctInput.value.trim();
                        if (rawPct === '') {
                            saleInput.value = '';
                            updatePricePreview();
                            return;
                        }
                        let pct = parseFloat(rawPct);
                        if (isNaN(pct) || pct <= 0) {
                            saleInput.value = '';
                            updatePricePreview();
                            return;
                        }
                        if (pct >= 100) {
                            pct = 99;
                            pctInput.value = '99';
                        }
                        if (!isNaN(price) && price > 0) {
                            saleInput.value = String(Math.round(price * (100 - pct) / 100));
                        }
                        updatePricePreview();
                    }

                    function recalcPctFromSale() {
                        const price = parseFloat(priceInput.value);
                        const rawSale = saleInput.value.trim();
                        if (rawSale === '') {
                            pctInput.value = '';
                            updatePricePreview();
                            return;
                        }
                        const sale = parseFloat(rawSale);
                        if (!isNaN(price) && price > 0 && !isNaN(sale)) {
                            if (sale < price && sale >= 0) {
                                pctInput.value = formatPctVal((1 - sale / price) * 100);
                            } else {
                                pctInput.value = '0';
                            }
                        }
                        updatePricePreview();
                    }

                    if (priceInput && pctInput && saleInput) {
                        priceInput.addEventListener('input', function () {
                            if (pctInput.value.trim() !== '' && parseFloat(pctInput.value) > 0) {
                                recalcSaleFromPct();
                            } else if (saleInput.value.trim() !== '') {
                                recalcPctFromSale();
                            } else {
                                updatePricePreview();
                            }
                        });
                        pctInput.addEventListener('input', recalcSaleFromPct);
                        saleInput.addEventListener('input', recalcPctFromSale);
                        updatePricePreview();
                    }

                    // 2. BỘ NHẬP TAY THÔNG SỐ KỸ THUẬT THEO LOẠI LINH KIỆN (TỰ SINH JSONB)
                    const catSelect = document.getElementById('prod-category-select');
                    const fieldsGrid = document.getElementById('spec-fields-grid');
                    const customRowsWrap = document.getElementById('spec-custom-rows');
                    const addCustomBtn = document.getElementById('add-custom-spec-btn');
                    const toggleJsonBtn = document.getElementById('toggle-raw-json-btn');
                    const visualWrap = document.getElementById('spec-visual-wrap');
                    const rawWrap = document.getElementById('spec-raw-wrap');
                    const jsonTextarea = document.getElementById('prod-specs-json');
                    const jsonErrorEl = document.getElementById('spec-json-error');
                    if (!catSelect || !fieldsGrid || !customRowsWrap || !jsonTextarea) return;

                    const TIER_OPTIONS = [
                        { value: '', label: '-- Chọn phân khúc --' },
                        { value: 'entry', label: 'Phổ thông (entry)' },
                        { value: 'mid', label: 'Tầm trung (mid)' },
                        { value: 'mid-high', label: 'Cận cao cấp (mid-high)' },
                        { value: 'high', label: 'Cao cấp (high)' }
                    ];

                    const SOCKET_OPTIONS = [
                        { value: '', label: '-- Chọn Socket --' },
                        { value: 'LGA1700', label: 'Intel LGA1700 (Gen 12 / 13 / 14)' },
                        { value: 'LGA1851', label: 'Intel LGA1851 (Core Ultra 200)' },
                        { value: 'LGA1200', label: 'Intel LGA1200 (Gen 10 / 11)' },
                        { value: 'LGA1151', label: 'Intel LGA1151' },
                        { value: 'AM5', label: 'AMD AM5 (Ryzen 7000 / 9000)' },
                        { value: 'AM4', label: 'AMD AM4 (Ryzen 3000 / 5000)' },
                        { value: 'sTR5', label: 'AMD sTR5 (Threadripper)' }
                    ];

                    const SPEC_SCHEMAS = {
                        cpu: [
                            { key: 'socket', label: 'Socket', type: 'select_or_custom', options: SOCKET_OPTIONS, customPlaceholder: 'Nhập Socket khác...' },
                            { key: 'platform', label: 'Nền tảng', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn nền tảng --' },
                                { value: 'Intel', label: 'Intel' },
                                { value: 'AMD', label: 'AMD' },
                                { value: 'ARM / Qualcomm', label: 'ARM / Qualcomm' }
                            ], customPlaceholder: 'Nhập nền tảng khác...' },
                            { key: 'cores', label: 'Số nhân', type: 'number', placeholder: 'VD: 6' },
                            { key: 'threads', label: 'Số luồng', type: 'number', placeholder: 'VD: 12' },
                            { key: 'base_clock', label: 'Xung cơ bản', type: 'text', placeholder: 'VD: 2.5 GHz' },
                            { key: 'boost_clock', label: 'Xung Boost', type: 'text', placeholder: 'VD: 4.4 GHz' },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS },
                            { key: 'igpu', label: 'Có đồ họa tích hợp (iGPU)', type: 'boolean', full: true }
                        ],
                        mainboard: [
                            { key: 'socket', label: 'Socket', type: 'select_or_custom', options: SOCKET_OPTIONS, customPlaceholder: 'Nhập Socket khác...' },
                            { key: 'chipset', label: 'Chipset', type: 'text', placeholder: 'VD: B760, H610, B650', suggestions: ['H610', 'B660', 'B760', 'H770', 'Z690', 'Z790', 'B860', 'Z890', 'A520', 'B550', 'X570', 'A620', 'B650', 'B650E', 'B850', 'X670', 'X670E', 'X870', 'X870E'] },
                            { key: 'form_factor', label: 'Kích thước Main', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn kích thước --' },
                                { value: 'ATX', label: 'ATX (Tiêu chuẩn)' },
                                { value: 'Micro-ATX', label: 'Micro-ATX (mATX)' },
                                { value: 'Mini-ITX', label: 'Mini-ITX (Siêu gọn)' },
                                { value: 'E-ATX', label: 'E-ATX (Cỡ lớn)' },
                                { value: 'Mini-DTX', label: 'Mini-DTX' },
                                { value: 'SSI-EEB', label: 'SSI-EEB (Workstation)' }
                            ], customPlaceholder: 'Nhập cỡ Main khác...' },
                            { key: 'ram_type', label: 'Chuẩn RAM', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn chuẩn RAM --' },
                                { value: 'DDR4', label: 'DDR4' },
                                { value: 'DDR5', label: 'DDR5' },
                                { value: 'DDR3', label: 'DDR3' }
                            ], customPlaceholder: 'Nhập chuẩn RAM khác...' },
                            { key: 'ram_slots', label: 'Số khe RAM', type: 'number', placeholder: 'VD: 2 hoặc 4' },
                            { key: 'max_ram_gb', label: 'RAM tối đa (GB)', type: 'number', placeholder: 'VD: 128' },
                            { key: 'm2_slots', label: 'Số khe M.2', type: 'number', placeholder: 'VD: 2' },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS }
                        ],
                        ram: [
                            { key: 'ram_type', label: 'Chuẩn RAM', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn chuẩn RAM --' },
                                { value: 'DDR4', label: 'DDR4 (PC Desktop)' },
                                { value: 'DDR5', label: 'DDR5 (PC Desktop)' },
                                { value: 'DDR3', label: 'DDR3 (PC Desktop)' },
                                { value: 'SO-DIMM DDR4', label: 'SO-DIMM DDR4 (Laptop / Mini PC)' },
                                { value: 'SO-DIMM DDR5', label: 'SO-DIMM DDR5 (Laptop / Mini PC)' },
                                { value: 'ECC DDR4', label: 'ECC DDR4 (Server / Workstation)' },
                                { value: 'ECC DDR5', label: 'ECC DDR5 (Server / Workstation)' }
                            ], customPlaceholder: 'Nhập chuẩn RAM khác...' },
                            { key: 'capacity_gb', label: 'Tổng dung lượng (GB)', type: 'number', placeholder: 'VD: 16' },
                            { key: 'modules', label: 'Số thanh (Kit)', type: 'number', placeholder: 'VD: 2' },
                            { key: 'bus_mhz', label: 'Bus (MHz)', type: 'number', placeholder: 'VD: 3200' },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS },
                            { key: 'rgb', label: 'Có đèn LED RGB', type: 'boolean', full: true }
                        ],
                        vga: [
                            { key: 'gpu_brand', label: 'Hãng chip đồ họa', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn hãng GPU --' },
                                { value: 'NVIDIA', label: 'NVIDIA GeForce / RTX' },
                                { value: 'AMD', label: 'AMD Radeon / RX' },
                                { value: 'Intel Arc', label: 'Intel Arc' }
                            ], customPlaceholder: 'Nhập hãng GPU khác...' },
                            { key: 'memory_type', label: 'Chuẩn bộ nhớ VRAM', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn chuẩn VRAM --' },
                                { value: 'GDDR6', label: 'GDDR6' },
                                { value: 'GDDR6X', label: 'GDDR6X' },
                                { value: 'GDDR7', label: 'GDDR7' },
                                { value: 'GDDR5', label: 'GDDR5' },
                                { value: 'HBM2 / HBM3', label: 'HBM2 / HBM3' }
                            ], customPlaceholder: 'Nhập chuẩn VRAM khác...' },
                            { key: 'vram_gb', label: 'Dung lượng VRAM (GB)', type: 'number', placeholder: 'VD: 8' },
                            { key: 'length_mm', label: 'Chiều dài (mm)', type: 'number', placeholder: 'VD: 240' },
                            { key: 'recommended_psu', label: 'Nguồn khuyên dùng (W)', type: 'number', placeholder: 'VD: 550' },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS }
                        ],
                        storage: [
                            { key: 'storage_type', label: 'Loại ổ cứng', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn loại ổ cứng --' },
                                { value: 'SSD NVMe', label: 'SSD NVMe M.2' },
                                { value: 'SSD SATA', label: 'SSD SATA 2.5"' },
                                { value: 'SSD M.2 SATA', label: 'SSD M.2 SATA' },
                                { value: 'HDD 3.5"', label: 'HDD 3.5" (PC)' },
                                { value: 'HDD 2.5"', label: 'HDD 2.5"' },
                                { value: 'SSD Di động', label: 'SSD Di động (External)' },
                                { value: 'HDD Di động', label: 'HDD Di động (External)' }
                            ], customPlaceholder: 'Nhập loại ổ cứng khác...' },
                            { key: 'interface', label: 'Chuẩn giao tiếp', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn chuẩn kết nối --' },
                                { value: 'M.2 PCIe 5.0', label: 'M.2 NVMe PCIe Gen 5 x4' },
                                { value: 'M.2 PCIe 4.0', label: 'M.2 NVMe PCIe Gen 4 x4' },
                                { value: 'M.2 PCIe 3.0', label: 'M.2 NVMe PCIe Gen 3 x4' },
                                { value: 'SATA III', label: 'SATA III (6Gb/s)' },
                                { value: 'SAS', label: 'SAS (Server / Workstation)' },
                                { value: 'USB-C / USB 3.2', label: 'USB-C / USB 3.2' }
                            ], customPlaceholder: 'Nhập chuẩn giao tiếp khác...' },
                            { key: 'capacity_gb', label: 'Dung lượng (GB)', type: 'number', placeholder: 'VD: 1000' },
                            { key: 'read_speed', label: 'Tốc độ đọc', type: 'text', placeholder: 'VD: 3500 MB/s' },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS }
                        ],
                        psu: [
                            { key: 'wattage', label: 'Công suất thực (W)', type: 'number', placeholder: 'VD: 650' },
                            { key: 'efficiency', label: 'Chuẩn hiệu suất', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn chuẩn 80 Plus --' },
                                { value: 'Standard', label: 'Tiêu chuẩn (Không 80 Plus)' },
                                { value: '80 Plus White', label: '80 Plus White (Standard)' },
                                { value: '80 Plus Bronze', label: '80 Plus Bronze' },
                                { value: '80 Plus Silver', label: '80 Plus Silver' },
                                { value: '80 Plus Gold', label: '80 Plus Gold' },
                                { value: '80 Plus Platinum', label: '80 Plus Platinum' },
                                { value: '80 Plus Titanium', label: '80 Plus Titanium' }
                            ], customPlaceholder: 'Nhập chuẩn hiệu suất khác...' },
                            { key: 'modular', label: 'Kiểu dây nguồn', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn kiểu dây --' },
                                { value: 'Non-Modular', label: 'Dây liền (Non-Modular)' },
                                { value: 'Semi-Modular', label: 'Bán rời (Semi-Modular)' },
                                { value: 'Full Modular', label: 'Dây rời hoàn toàn (Full Modular)' }
                            ], customPlaceholder: 'Nhập kiểu dây khác...' },
                            { key: 'psu_form_factor', label: 'Chuẩn cỡ nguồn', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn chuẩn cỡ --' },
                                { value: 'ATX', label: 'ATX (Phổ thông)' },
                                { value: 'SFX', label: 'SFX (Case nhỏ ITX)' },
                                { value: 'SFX-L', label: 'SFX-L' },
                                { value: 'TFX', label: 'TFX (Case siêu mỏng)' }
                            ], customPlaceholder: 'Nhập cỡ nguồn khác...' },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS },
                            { key: 'pcie_5_ready', label: 'Chuẩn ATX 3.0 / PCIe 5.0', type: 'boolean', full: true }
                        ],
                        case: [
                            { key: 'case_type', label: 'Kiểu dáng / Cỡ Case', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn kiểu Case --' },
                                { value: 'Mid Tower', label: 'Mid Tower (Phổ thông)' },
                                { value: 'Full Tower', label: 'Full Tower (Cỡ lớn)' },
                                { value: 'Mini Tower', label: 'Mini Tower (Gọn mATX)' },
                                { value: 'Small Form Factor (ITX)', label: 'SFF / Mini-ITX siêu gọn' },
                                { value: 'Dual-Chamber (Bể cá)', label: 'Bể cá 2 buồng Panorama' },
                                { value: 'Open Frame / Test Bench', label: 'Khung mở / Benchtable' }
                            ], customPlaceholder: 'Nhập kiểu Case khác...' },
                            { key: 'color', label: 'Màu sắc', type: 'text', placeholder: 'VD: Đen / Trắng', suggestions: ['Đen', 'Trắng', 'Đen/Trắng', 'Bạc', 'Hồng'] },
                            { key: 'max_gpu_length_mm', label: 'Chiều dài VGA tối đa (mm)', type: 'number', placeholder: 'VD: 330' },
                            { key: 'max_cooler_height_mm', label: 'Chiều cao tản tối đa (mm)', type: 'number', placeholder: 'VD: 160' },
                            { key: 'supported_mainboard', label: 'Mainboard hỗ trợ (cách nhau dấu phẩy)', type: 'array_str', placeholder: 'VD: ATX, Micro-ATX, Mini-ITX', chips: ['E-ATX', 'ATX', 'Micro-ATX', 'Mini-ITX', 'Mini-DTX'], full: true },
                            { key: 'supported_radiators', label: 'Radiator AIO hỗ trợ (mm)', type: 'array_num', placeholder: 'VD: 120, 240, 360', chips: ['120', '140', '240', '280', '360', '420'], full: true },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS }
                        ],
                        cooler: [
                            { key: 'cooler_type', label: 'Loại tản nhiệt', type: 'select_or_custom', full: true, options: [
                                { value: '', label: '-- Chọn loại tản nhiệt --' },
                                { value: 'Air', label: 'Tản nhiệt khí (Tiêu chuẩn)' },
                                { value: 'Air - Single Tower', label: 'Tản nhiệt khí tháp đơn (Single Tower)' },
                                { value: 'Air - Dual Tower', label: 'Tản nhiệt khí tháp đôi (Dual Tower)' },
                                { value: 'Air - Low Profile', label: 'Tản nhiệt khí mỏng (Low-Profile / ITX)' },
                                { value: 'Air - Stock', label: 'Tản nhiệt khí mặc định (Stock / Top-Down)' },
                                { value: 'AIO', label: 'Tản nhiệt nước AIO (All-in-One)' },
                                { value: 'AIO - LCD', label: 'Tản nhiệt nước AIO có màn hình LCD' },
                                { value: 'Custom Water', label: 'Tản nhiệt nước Custom Loop' },
                                { value: 'Passive', label: 'Tản nhiệt thụ động không quạt (Fanless)' }
                            ], customPlaceholder: 'Nhập loại tản nhiệt khác...' },
                            { key: 'height_mm', label: 'Chiều cao (mm)', type: 'number', placeholder: 'VD: 160' },
                            { key: 'radiator_size', label: 'Kích thước két Rad (mm)', type: 'number', placeholder: '0 (tản khí) hoặc 240/360', suggestions: ['0', '120', '140', '240', '280', '360', '420'] },
                            { key: 'tier', label: 'Phân khúc', type: 'select', options: TIER_OPTIONS },
                            { key: 'supported_sockets', label: 'Socket hỗ trợ (cách nhau dấu phẩy)', type: 'array_str', placeholder: 'VD: LGA1700, AM4, AM5', chips: ['LGA1700', 'LGA1851', 'LGA1200', 'LGA1151', 'AM4', 'AM5', 'sTR5'], full: true }
                        ],
                        monitor: [
                            { key: 'screen_type', label: 'Kiểu màn hình', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn kiểu màn hình --' },
                                { value: 'Màn hình phẳng', label: 'Màn hình phẳng' },
                                { value: 'Màn hình cong', label: 'Màn hình cong (Curved)' },
                                { value: 'Màn hình di động', label: 'Màn hình di động (Portable)' },
                                { value: 'Màn hình cảm ứng', label: 'Màn hình cảm ứng' }
                            ], customPlaceholder: 'Nhập kiểu màn hình khác...' },
                            { key: 'size_inch', label: 'Kích thước', type: 'text', placeholder: 'VD: 27 inch', suggestions: ['22 inch', '24 inch', '25 inch', '27 inch', '32 inch', '34 inch', '49 inch'] },
                            { key: 'panel', label: 'Tấm nền', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn tấm nền --' },
                                { value: 'IPS', label: 'IPS' },
                                { value: 'Fast IPS', label: 'Fast IPS' },
                                { value: 'Nano IPS', label: 'Nano IPS' },
                                { value: 'VA', label: 'VA' },
                                { value: 'Fast VA', label: 'Fast VA' },
                                { value: 'TN', label: 'TN' },
                                { value: 'OLED', label: 'OLED' },
                                { value: 'QD-OLED', label: 'QD-OLED' },
                                { value: 'WOLED', label: 'WOLED' },
                                { value: 'Mini-LED', label: 'Mini-LED' }
                            ], customPlaceholder: 'Nhập loại tấm nền khác...' },
                            { key: 'resolution', label: 'Độ phân giải', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn độ phân giải --' },
                                { value: 'HD 1366x768', label: 'HD (1366x768)' },
                                { value: 'Full HD 1920x1080', label: 'Full HD (1920x1080)' },
                                { value: '2K QHD 2560x1440', label: '2K QHD (2560x1440)' },
                                { value: 'UltraWide WFHD 2560x1080', label: 'UltraWide WFHD (2560x1080)' },
                                { value: 'UltraWide WQHD 3440x1440', label: 'UltraWide WQHD (3440x1440)' },
                                { value: '4K UHD 3840x2160', label: '4K UHD (3840x2160)' },
                                { value: '5K 5120x2880', label: '5K (5120x2880)' }
                            ], customPlaceholder: 'Nhập độ phân giải khác...' },
                            { key: 'refresh_rate', label: 'Tần số quét', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn tần số quét --' },
                                { value: '60Hz', label: '60Hz' },
                                { value: '75Hz', label: '75Hz' },
                                { value: '100Hz', label: '100Hz' },
                                { value: '120Hz', label: '120Hz' },
                                { value: '144Hz', label: '144Hz' },
                                { value: '165Hz', label: '165Hz' },
                                { value: '180Hz', label: '180Hz' },
                                { value: '200Hz', label: '200Hz' },
                                { value: '240Hz', label: '240Hz' },
                                { value: '360Hz', label: '360Hz' },
                                { value: '480Hz', label: '480Hz' }
                            ], customPlaceholder: 'Nhập tần số quét khác...' }
                        ],
                        accessory: [
                            { key: 'accessory_type', label: 'Loại phụ kiện', type: 'select_or_custom', full: true, options: [
                                { value: '', label: '-- Chọn loại phụ kiện --' },
                                { value: 'Bàn phím cơ / Gaming', label: 'Bàn phím cơ / Gaming' },
                                { value: 'Chuột máy tính', label: 'Chuột máy tính' },
                                { value: 'Tai nghe Gaming', label: 'Tai nghe Gaming' },
                                { value: 'Loa máy tính', label: 'Loa máy tính' },
                                { value: 'Webcam', label: 'Webcam' },
                                { value: 'Micro thu âm', label: 'Micro thu âm' },
                                { value: 'Quạt tản nhiệt Case (Fan)', label: 'Quạt tản nhiệt Case (Fan)' },
                                { value: 'Keo tản nhiệt', label: 'Keo tản nhiệt' },
                                { value: 'Lót chuột (Mousepad)', label: 'Lót chuột (Mousepad)' },
                                { value: 'Dây nối dài / Cáp nguồn', label: 'Dây nối dài / Cáp nguồn' },
                                { value: 'Hub USB / Bộ chuyển đổi', label: 'Hub USB / Bộ chuyển đổi' },
                                { value: 'Ghế / Bàn Gaming', label: 'Ghế / Bàn Gaming' }
                            ], customPlaceholder: 'Nhập loại phụ kiện khác...' },
                            { key: 'connection', label: 'Chuẩn kết nối', type: 'select_or_custom', options: [
                                { value: '', label: '-- Chọn kết nối --' },
                                { value: 'Có dây (USB)', label: 'Có dây (USB)' },
                                { value: 'Không dây 2.4GHz', label: 'Không dây 2.4GHz' },
                                { value: 'Bluetooth', label: 'Bluetooth' },
                                { value: '3 Mode (Dây / 2.4GHz / Bluetooth)', label: '3 Mode (Dây / 2.4GHz / Bluetooth)' },
                                { value: 'Jack 3.5mm', label: 'Jack 3.5mm' },
                                { value: 'Không dùng kết nối', label: 'Không dùng kết nối' }
                            ], customPlaceholder: 'Nhập chuẩn kết nối khác...' },
                            { key: 'color', label: 'Màu sắc', type: 'text', placeholder: 'VD: Đen / Trắng', suggestions: ['Đen', 'Trắng', 'Xám', 'Bạc', 'Hồng'] }
                        ]
                    };

                    let rawMode = false;

                    function getCurrentType() {
                        const opt = catSelect.options[catSelect.selectedIndex];
                        return (opt && opt.getAttribute('data-type')) || 'accessory';
                    }

                    function safeParseJson(str) {
                        try {
                            const parsed = JSON.parse(str || '{}');
                            if (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) {
                                return parsed;
                            }
                        } catch (e) {}
                        return {};
                    }

                    function addCustomRow(keyVal, valVal) {
                        const row = document.createElement('div');
                        row.className = 'flex items-center gap-1.5 spec-custom-row';

                        const kIn = document.createElement('input');
                        kIn.type = 'text';
                        kIn.placeholder = 'Tên thông số (VD: Màu sắc)';
                        kIn.value = keyVal || '';
                        kIn.className = 'w-5/12 px-2 py-1.5 bg-white border border-gray-300 rounded text-xs spec-custom-key';

                        const vIn = document.createElement('input');
                        vIn.type = 'text';
                        vIn.placeholder = 'Giá trị';
                        vIn.value = Array.isArray(valVal) ? valVal.join(', ') : (valVal !== undefined && valVal !== null ? String(valVal) : '');
                        vIn.className = 'flex-1 px-2 py-1.5 bg-white border border-gray-300 rounded text-xs spec-custom-val';

                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.title = 'Xóa dòng này';
                        delBtn.textContent = '✕';
                        delBtn.className = 'px-2 py-1.5 text-xs text-gray-400 hover:text-red-600 font-bold';
                        delBtn.addEventListener('click', function () {
                            row.remove();
                            syncFieldsToJson();
                        });

                        kIn.addEventListener('input', syncFieldsToJson);
                        vIn.addEventListener('input', syncFieldsToJson);

                        row.appendChild(kIn);
                        row.appendChild(vIn);
                        row.appendChild(delBtn);
                        customRowsWrap.appendChild(row);
                    }

                    function collectCustomRows() {
                        const extra = [];
                        customRowsWrap.querySelectorAll('.spec-custom-row').forEach(function (row) {
                            const k = (row.querySelector('.spec-custom-key')?.value || '').trim();
                            const v = (row.querySelector('.spec-custom-val')?.value || '').trim();
                            if (k !== '' || v !== '') {
                                extra.push({ key: k, val: v });
                            }
                        });
                        return extra;
                    }

                    function renderSpecFields(specsObj, explicitCustomRows) {
                        const type = getCurrentType();
                        const schema = SPEC_SCHEMAS[type] || [];
                        const knownKeys = {};
                        fieldsGrid.innerHTML = '';
                        customRowsWrap.innerHTML = '';

                        schema.forEach(function (field, idx) {
                            knownKeys[field.key] = true;
                            const cell = document.createElement('div');
                            cell.className = field.full ? 'col-span-2' : 'col-span-1';

                            if (field.type === 'boolean') {
                                const lbl = document.createElement('label');
                                lbl.className = 'flex items-center gap-2 text-xs text-gray-700 cursor-pointer pt-1';
                                const cb = document.createElement('input');
                                cb.type = 'checkbox';
                                cb.className = 'w-4 h-4 accent-[#2563EB] spec-std-input';
                                cb.dataset.specKey = field.key;
                                cb.dataset.specType = 'boolean';
                                cb.checked = Boolean(specsObj[field.key]);
                                cb.addEventListener('change', syncFieldsToJson);
                                const sp = document.createElement('span');
                                sp.textContent = field.label;
                                lbl.appendChild(cb);
                                lbl.appendChild(sp);
                                cell.appendChild(lbl);
                                fieldsGrid.appendChild(cell);
                                return;
                            }

                            const lbl = document.createElement('label');
                            lbl.className = 'block text-[11px] font-semibold text-gray-600 mb-1';
                            lbl.textContent = field.label;
                            cell.appendChild(lbl);

                            if (field.type === 'select' || field.type === 'select_or_custom') {
                                const allowCustom = field.type === 'select_or_custom';
                                const sel = document.createElement('select');
                                sel.className = 'w-full px-2 py-1.5 bg-white border border-gray-300 rounded text-xs spec-std-input';
                                sel.dataset.specKey = field.key;
                                sel.dataset.specType = allowCustom ? 'select_or_custom' : 'text';
                                const curVal = specsObj[field.key] !== undefined && specsObj[field.key] !== null ? String(specsObj[field.key]) : '';
                                let hasMatch = false;
                                (field.options || []).forEach(function (optCfg) {
                                    const o = document.createElement('option');
                                    o.value = optCfg.value;
                                    o.textContent = optCfg.label;
                                    if (optCfg.value === curVal) {
                                        o.selected = true;
                                        hasMatch = true;
                                    }
                                    sel.appendChild(o);
                                });

                                if (allowCustom) {
                                    const customOpt = document.createElement('option');
                                    customOpt.value = '__custom__';
                                    customOpt.textContent = 'Khác (tự nhập...)';
                                    if (curVal !== '' && !hasMatch) {
                                        customOpt.selected = true;
                                    }
                                    sel.appendChild(customOpt);

                                    const customIn = document.createElement('input');
                                    customIn.type = 'text';
                                    customIn.placeholder = field.customPlaceholder || 'Nhập giá trị khác...';
                                    customIn.value = (curVal !== '' && !hasMatch) ? curVal : '';
                                    customIn.className = ((curVal !== '' && !hasMatch) ? '' : 'hidden ') + 'mt-1.5 w-full px-2 py-1.5 bg-white border border-brand/50 rounded text-xs spec-custom-other';
                                    customIn.addEventListener('input', syncFieldsToJson);

                                    sel.addEventListener('change', function () {
                                        if (sel.value === '__custom__') {
                                            customIn.classList.remove('hidden');
                                            customIn.focus();
                                        } else {
                                            customIn.classList.add('hidden');
                                        }
                                        syncFieldsToJson();
                                    });

                                    cell.appendChild(sel);
                                    cell.appendChild(customIn);
                                    fieldsGrid.appendChild(cell);
                                    return;
                                }

                                if (curVal !== '' && !hasMatch) {
                                    const extraOpt = document.createElement('option');
                                    extraOpt.value = curVal;
                                    extraOpt.textContent = curVal;
                                    extraOpt.selected = true;
                                    sel.appendChild(extraOpt);
                                }
                                sel.addEventListener('change', syncFieldsToJson);
                                cell.appendChild(sel);
                                fieldsGrid.appendChild(cell);
                                return;
                            }

                            const inp = document.createElement('input');
                            inp.type = field.type === 'number' ? 'number' : 'text';
                            inp.placeholder = field.placeholder || '';
                            inp.className = 'w-full px-2 py-1.5 bg-white border border-gray-300 rounded text-xs spec-std-input';
                            inp.dataset.specKey = field.key;
                            inp.dataset.specType = field.type;

                            if (field.type === 'array_str' || field.type === 'array_num') {
                                const existingArr = Array.isArray(specsObj[field.key]) ? specsObj[field.key] : [];
                                inp.value = existingArr.join(', ');
                            } else if (specsObj[field.key] !== undefined && specsObj[field.key] !== null) {
                                inp.value = String(specsObj[field.key]);
                            }

                            if (field.suggestions && field.suggestions.length > 0) {
                                const dlId = 'spec-dl-' + type + '-' + idx;
                                const dl = document.createElement('datalist');
                                dl.id = dlId;
                                field.suggestions.forEach(function (s) {
                                    const opt = document.createElement('option');
                                    opt.value = s;
                                    dl.appendChild(opt);
                                });
                                inp.setAttribute('list', dlId);
                                cell.appendChild(dl);
                            }

                            inp.addEventListener('input', function () {
                                syncFieldsToJson();
                                if (field.chips) refreshChips();
                            });
                            cell.appendChild(inp);

                            let refreshChips = function () {};
                            if (field.chips && field.chips.length > 0) {
                                const chipRow = document.createElement('div');
                                chipRow.className = 'flex flex-wrap gap-1 mt-1.5';
                                const chipBtns = [];

                                field.chips.forEach(function (chipVal) {
                                    const btn = document.createElement('button');
                                    btn.type = 'button';
                                    btn.textContent = chipVal;
                                    btn.dataset.chipVal = chipVal;
                                    btn.className = 'px-2 py-0.5 rounded text-[10px] font-semibold border transition-colors';
                                    btn.addEventListener('click', function () {
                                        const parts = inp.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                                        const pos = parts.indexOf(chipVal);
                                        if (pos >= 0) {
                                            parts.splice(pos, 1);
                                        } else {
                                            parts.push(chipVal);
                                        }
                                        inp.value = parts.join(', ');
                                        refreshChips();
                                        syncFieldsToJson();
                                    });
                                    chipBtns.push(btn);
                                    chipRow.appendChild(btn);
                                });

                                refreshChips = function () {
                                    const parts = inp.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                                    chipBtns.forEach(function (b) {
                                        const active = parts.indexOf(b.dataset.chipVal) >= 0;
                                        b.className = active
                                            ? 'px-2 py-0.5 rounded text-[10px] font-semibold border bg-brand border-brand text-white transition-colors'
                                            : 'px-2 py-0.5 rounded text-[10px] font-semibold border bg-white border-gray-300 text-gray-600 hover:border-brand hover:text-brand transition-colors';
                                    });
                                };
                                refreshChips();
                                cell.appendChild(chipRow);
                            }

                            fieldsGrid.appendChild(cell);
                        });

                        // Nạp các thông số ngoài mẫu chuẩn (để không bao giờ mất dữ liệu cũ)
                        if (Array.isArray(explicitCustomRows)) {
                            explicitCustomRows.forEach(function (item) {
                                if (!knownKeys[item.key]) {
                                    addCustomRow(item.key, item.val);
                                }
                            });
                        } else {
                            Object.keys(specsObj).forEach(function (k) {
                                if (!knownKeys[k]) {
                                    addCustomRow(k, specsObj[k]);
                                }
                            });
                        }
                    }

                    function collectSpecsObject() {
                        const out = {};
                        fieldsGrid.querySelectorAll('.spec-std-input').forEach(function (el) {
                            const key = el.dataset.specKey;
                            const stype = el.dataset.specType;
                            if (!key) return;

                            if (stype === 'boolean') {
                                out[key] = Boolean(el.checked);
                            } else if (stype === 'select_or_custom') {
                                let v = el.value.trim();
                                if (v === '__custom__') {
                                    const otherIn = el.parentElement ? el.parentElement.querySelector('.spec-custom-other') : null;
                                    v = otherIn ? otherIn.value.trim() : '';
                                }
                                if (v !== '') out[key] = v;
                            } else if (stype === 'number') {
                                const v = el.value.trim();
                                if (v !== '' && !isNaN(Number(v))) {
                                    out[key] = Number(v);
                                }
                            } else if (stype === 'array_str') {
                                const arr = el.value.split(',').map(function (s) { return s.trim(); }).filter(Boolean);
                                if (arr.length > 0) out[key] = arr;
                            } else if (stype === 'array_num') {
                                const arr = el.value.split(',').map(function (s) { return Number(s.trim()); }).filter(function (n) { return !isNaN(n) && n > 0; });
                                if (arr.length > 0) out[key] = arr;
                            } else {
                                const v = el.value.trim();
                                if (v !== '') out[key] = v;
                            }
                        });

                        customRowsWrap.querySelectorAll('.spec-custom-row').forEach(function (row) {
                            const k = (row.querySelector('.spec-custom-key')?.value || '').trim();
                            const v = (row.querySelector('.spec-custom-val')?.value || '').trim();
                            if (k !== '' && v !== '') {
                                out[k] = v;
                            }
                        });
                        return out;
                    }

                    function syncFieldsToJson() {
                        const obj = collectSpecsObject();
                        jsonTextarea.value = JSON.stringify(obj, null, 2);
                        if (jsonErrorEl) {
                            jsonErrorEl.classList.add('hidden');
                            jsonErrorEl.textContent = '';
                        }
                    }

                    catSelect.addEventListener('change', function () {
                        if (rawMode) {
                            const currentObj = safeParseJson(jsonTextarea.value);
                            renderSpecFields(currentObj);
                        } else {
                            const currentObj = collectSpecsObject();
                            const currentCustom = collectCustomRows();
                            renderSpecFields(currentObj, currentCustom);
                        }
                        syncFieldsToJson();
                    });

                    if (addCustomBtn) {
                        addCustomBtn.addEventListener('click', function () {
                            addCustomRow('', '');
                            const lastKey = customRowsWrap.querySelector('.spec-custom-row:last-child .spec-custom-key');
                            if (lastKey) lastKey.focus();
                        });
                    }

                    if (toggleJsonBtn && visualWrap && rawWrap) {
                        toggleJsonBtn.addEventListener('click', function () {
                            if (!rawMode) {
                                syncFieldsToJson();
                                rawMode = true;
                                visualWrap.classList.add('hidden');
                                rawWrap.classList.remove('hidden');
                                toggleJsonBtn.textContent = 'Về ô nhập trực quan';
                            } else {
                                try {
                                    const parsed = JSON.parse(jsonTextarea.value || '{}');
                                    if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                                        throw new Error('Phải là đối tượng JSON {...}');
                                    }
                                    rawMode = false;
                                    renderSpecFields(parsed);
                                    rawWrap.classList.add('hidden');
                                    visualWrap.classList.remove('hidden');
                                    toggleJsonBtn.textContent = 'Xem JSON gốc';
                                    if (jsonErrorEl) jsonErrorEl.classList.add('hidden');
                                } catch (err) {
                                    if (jsonErrorEl) {
                                        jsonErrorEl.textContent = 'JSON chưa hợp lệ, vui lòng sửa lại trước khi chuyển: ' + err.message;
                                        jsonErrorEl.classList.remove('hidden');
                                    }
                                }
                            }
                        });
                    }

                    form.addEventListener('submit', function (e) {
                        if (!rawMode) {
                            syncFieldsToJson();
                        } else {
                            try {
                                const parsed = JSON.parse(jsonTextarea.value || '{}');
                                if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                                    throw new Error('JSON phải có dạng {...}');
                                }
                            } catch (err) {
                                e.preventDefault();
                                if (jsonErrorEl) {
                                    jsonErrorEl.textContent = 'Chuỗi JSON không hợp lệ: ' + err.message;
                                    jsonErrorEl.classList.remove('hidden');
                                }
                            }
                        }
                    });

                    // Khởi tạo giao diện nhập thông số từ JSON hiện có
                    renderSpecFields(safeParseJson(jsonTextarea.value));
                    syncFieldsToJson();
                })();
                </script>
            </div>
        </div>

    <!-- TAB 3: MÃ GIẢM GIÁ -->
    <?php elseif ($tab === 'coupons'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-gray-200 rounded-lg overflow-hidden">
                <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">Danh sách mã giảm giá</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Mã</th>
                                <th class="py-2.5 px-4">Mức giảm</th>
                                <th class="py-2.5 px-4">Tối thiểu</th>
                                <th class="py-2.5 px-4 text-center">Đã dùng</th>
                                <th class="py-2.5 px-4 text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($allCoupons as $cp): ?>
                                <tr>
                                    <td class="py-2.5 px-4">
                                        <div class="font-bold text-gray-900"><?= e($cp['code']) ?></div>
                                        <div class="text-xs text-gray-500"><?= e($cp['description']) ?></div>
                                    </td>
                                    <td class="py-2.5 px-4 font-bold text-emerald-700">
                                        <?= $cp['discount_type'] === 'percent' ? e((string) $cp['discount_value']) . '%' : format_vnd($cp['discount_value']) ?>
                                    </td>
                                    <td class="py-2.5 px-4 text-xs tabular-nums"><?= format_vnd($cp['min_order_amount']) ?></td>
                                    <td class="py-2.5 px-4 text-center text-xs"><?= (int) $cp['used_count'] ?> / <?= (int) $cp['max_uses'] ?></td>
                                    <td class="py-2.5 px-4 text-center whitespace-nowrap">
                                        <form action="/?page=admin&action=toggle_coupon" method="POST" class="inline mr-1">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="coupon_id" value="<?= (int) $cp['id'] ?>"/>
                                            <button type="submit" class="px-2 py-0.5 rounded text-xs font-semibold <?= $cp['is_active'] ? 'bg-emerald-100 text-emerald-800' : 'bg-gray-200 text-gray-700' ?>">
                                                <?= $cp['is_active'] ? 'Bật' : 'Tắt' ?>
                                            </button>
                                        </form>
                                        <?php if ($canAdmin): ?>
                                            <form action="/?page=admin&action=delete_coupon" method="POST" class="inline" onsubmit="return confirm('Xóa mã này?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="coupon_id" value="<?= (int) $cp['id'] ?>"/>
                                                <button type="submit" class="px-2 py-0.5 bg-red-50 text-red-700 rounded text-xs font-semibold">Xóa</button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white border border-gray-200 rounded-lg overflow-hidden h-fit">
                <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">Tạo mã giảm giá mới</div>
                <form action="/?page=admin&action=create_coupon" method="POST" class="p-5 space-y-3 text-sm">
                    <?= csrf_field() ?>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Mã Code *</label>
                            <input type="text" name="code" required placeholder="SALE500K" class="w-full px-3 py-2 border border-gray-300 rounded-md text-xs uppercase"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Loại *</label>
                            <select name="discount_type" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                <option value="fixed">Số tiền (VNĐ)</option>
                                <option value="percent">Phần trăm (%)</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Giá trị *</label>
                            <input type="number" name="discount_value" required min="1" value="300000" class="w-full px-2.5 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Đơn tối thiểu</label>
                            <input type="number" name="min_order_amount" min="0" value="5000000" class="w-full px-2.5 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Giảm tối đa</label>
                            <input type="number" name="max_discount_amount" min="0" value="1000000" class="w-full px-2.5 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Số lượt</label>
                            <input type="number" name="max_uses" min="1" value="100" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 mb-1">Hết hạn</label>
                            <input type="date" name="expires_at" value="2027-12-31" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Mô tả</label>
                        <input type="text" name="description" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                    </div>
                    <button type="submit" class="w-full py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-md text-sm font-bold">Tạo mã giảm giá</button>
                </form>
            </div>
        </div>

    <!-- TAB 4: TÀI KHOẢN -->
    <?php elseif ($tab === 'users'): ?>
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">Danh sách tài khoản</div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                            <th class="py-2.5 px-4">ID</th>
                            <th class="py-2.5 px-4">Họ tên & Email</th>
                            <th class="py-2.5 px-4">SĐT</th>
                            <th class="py-2.5 px-4">Phân quyền</th>
                            <th class="py-2.5 px-4 text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($allUsers as $usr): ?>
                            <tr>
                                <td class="py-2.5 px-4 text-xs text-gray-500">#<?= (int) $usr['id'] ?></td>
                                <td class="py-2.5 px-4">
                                    <div class="font-semibold text-gray-900"><?= e($usr['full_name']) ?></div>
                                    <div class="text-xs text-gray-500"><?= e($usr['email']) ?></div>
                                </td>
                                <td class="py-2.5 px-4 text-xs"><?= e($usr['phone'] ?? '—') ?></td>
                                <td class="py-2.5 px-4">
                                    <form action="/?page=admin&action=update_user_role" method="POST" class="flex items-center gap-1.5">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $usr['id'] ?>"/>
                                        <select name="role" class="px-2 py-1 border border-gray-300 rounded text-xs">
                                            <?php foreach (['customer', 'staff', 'admin'] as $rl): ?>
                                                <option value="<?= $rl ?>" <?= $usr['role'] === $rl ? 'selected' : '' ?>><?= strtoupper($rl) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="px-2.5 py-1 bg-gray-900 text-white rounded text-xs font-semibold">Đổi</button>
                                    </form>
                                </td>
                                <td class="py-2.5 px-4 text-center">
                                    <form action="/?page=admin&action=toggle_user" method="POST" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="user_id" value="<?= (int) $usr['id'] ?>"/>
                                        <button type="submit" class="px-2.5 py-1 rounded text-xs font-semibold <?= $usr['is_active'] ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-700' ?>">
                                            <?= $usr['is_active'] ? 'Hoạt động' : 'Đang khóa' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- TAB 5: DUYỆT / XÓA ĐÁNH GIÁ SẢN PHẨM -->
    <?php elseif ($tab === 'reviews'): ?>
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Quản lý đánh giá khách hàng (<?= count($allReviews ?? []) ?>)</span>
                <span class="text-xs text-gray-500">Xác thực tự động người đã mua hàng</span>
            </div>
            <?php if (empty($allReviews)): ?>
                <div class="p-8 text-center text-xs text-gray-500">Chưa có đánh giá sản phẩm nào.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Sản phẩm</th>
                                <th class="py-2.5 px-4">Khách hàng</th>
                                <th class="py-2.5 px-4 text-center">Sao</th>
                                <th class="py-2.5 px-4">Nội dung đánh giá</th>
                                <th class="py-2.5 px-4 text-center">Thao tác</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($allReviews as $rv): ?>
                                <tr>
                                    <td class="py-3 px-4">
                                        <a href="/?page=product&id=<?= (int) $rv['product_id'] ?>" class="font-semibold text-gray-900 hover:text-brand line-clamp-1">
                                            <?= e($rv['product_name']) ?>
                                        </a>
                                        <div class="text-[11px] text-gray-400"><?= e($rv['product_sku']) ?></div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <span class="font-semibold text-gray-900 text-xs"><?= e($rv['full_name']) ?></span>
                                            <?php if (!empty($rv['is_verified_purchase']) && $rv['is_verified_purchase'] !== 'f'): ?>
                                                <span class="px-1.5 py-0.5 rounded bg-brand-light text-brand text-[10px] font-bold">✓ Đã mua</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="text-[11px] text-gray-400"><?= e($rv['email']) ?></div>
                                    </td>
                                    <td class="py-3 px-4 text-center text-amber-500 text-xs whitespace-nowrap">
                                        <?= str_repeat('★', (int) $rv['rating']) ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="text-xs text-gray-800"><?= e($rv['comment']) ?></div>
                                        <div class="text-[11px] text-gray-400 mt-0.5"><?= e($rv['created_at']) ?></div>
                                    </td>
                                    <td class="py-3 px-4 text-center">
                                        <?php if ($canAdmin): ?>
                                            <form action="/?page=admin&action=delete_review" method="POST" class="inline" onsubmit="return confirm('Xóa đánh giá này?');">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="review_id" value="<?= (int) $rv['id'] ?>"/>
                                                <button type="submit" class="px-2.5 py-1 bg-red-50 hover:bg-red-100 text-red-700 rounded text-xs font-semibold">Xóa</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-[11px] text-gray-400">Chỉ Admin</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- TAB 6: QUẢN LÝ DANH MỤC & THƯƠNG HIỆU -->
    <?php elseif ($tab === 'taxonomy'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Cột trái: Danh mục linh kiện -->
            <div class="space-y-4">
                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">
                        Danh mục linh kiện (<?= count($categoriesWithCounts ?? []) ?>)
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                    <th class="py-2.5 px-4">Tên danh mục</th>
                                    <th class="py-2.5 px-4">Nhóm khe</th>
                                    <th class="py-2.5 px-4 text-center">Số SP</th>
                                    <th class="py-2.5 px-4 text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                <?php foreach ($categoriesWithCounts ?? [] as $cat): ?>
                                    <tr>
                                        <td class="py-2.5 px-4 font-semibold text-gray-900"><?= e($cat['name']) ?></td>
                                        <td class="py-2.5 px-4 font-mono text-gray-600 uppercase"><?= e($cat['component_type']) ?></td>
                                        <td class="py-2.5 px-4 text-center font-bold"><?= (int) $cat['product_count'] ?></td>
                                        <td class="py-2.5 px-4 text-right">
                                            <?php if ($canAdmin && (int) $cat['product_count'] === 0): ?>
                                                <form action="/?page=admin&action=delete_category" method="POST" class="inline" onsubmit="return confirm('Xóa danh mục này?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="category_id" value="<?= (int) $cat['id'] ?>"/>
                                                    <button type="submit" class="px-2 py-0.5 bg-red-50 hover:bg-red-100 text-red-700 rounded font-semibold">Xóa</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-[11px] text-gray-400"><?= (int) $cat['product_count'] > 0 ? 'Đang dùng' : 'Chỉ Admin' ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">Thêm danh mục mới</div>
                    <form action="/?page=admin&action=create_category" method="POST" class="p-4 space-y-3 text-sm">
                        <?= csrf_field() ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Tên danh mục *</label>
                                <input type="text" name="name" required placeholder="VD: Màn hình Gaming" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Loại nhóm *</label>
                                <select name="component_type" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm">
                                    <?php foreach (['monitor' => 'Màn hình (monitor)', 'accessory' => 'Phụ kiện / Gaming Gear (accessory)', 'cpu' => 'CPU', 'mainboard' => 'Mainboard', 'ram' => 'RAM', 'vga' => 'VGA', 'storage' => 'Ổ cứng', 'psu' => 'Nguồn PSU', 'case' => 'Vỏ Case', 'cooler' => 'Tản nhiệt'] as $tk => $tl): ?>
                                        <option value="<?= $tk ?>"><?= $tl ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-3 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Thứ tự</label>
                                <input type="number" name="sort_order" value="9" class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                            </div>
                            <div class="col-span-2">
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Mô tả ngắn</label>
                                <input type="text" name="description" placeholder="Mô tả danh mục..." class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 bg-brand hover:bg-brand-dark text-white rounded-md text-xs font-bold">Thêm danh mục</button>
                    </form>
                </div>
            </div>

            <!-- Cột phải: Thương hiệu -->
            <div class="space-y-4">
                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">
                        Thương hiệu / Hãng sản xuất (<?= count($brandsWithCounts ?? []) ?>)
                    </div>
                    <div class="overflow-x-auto max-h-[420px] overflow-y-auto">
                        <table class="w-full text-left border-collapse text-sm">
                            <thead class="sticky top-0 bg-white">
                                <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                    <th class="py-2.5 px-4">Thương hiệu</th>
                                    <th class="py-2.5 px-4">Quốc gia</th>
                                    <th class="py-2.5 px-4 text-center">Số SP</th>
                                    <th class="py-2.5 px-4 text-right">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                <?php foreach ($brandsWithCounts ?? [] as $br): ?>
                                    <tr>
                                        <td class="py-2.5 px-4 font-semibold text-gray-900"><?= e($br['name']) ?></td>
                                        <td class="py-2.5 px-4 text-gray-600"><?= e($br['country'] ?? '—') ?></td>
                                        <td class="py-2.5 px-4 text-center font-bold"><?= (int) $br['product_count'] ?></td>
                                        <td class="py-2.5 px-4 text-right">
                                            <?php if ($canAdmin && (int) $br['product_count'] === 0): ?>
                                                <form action="/?page=admin&action=delete_brand" method="POST" class="inline" onsubmit="return confirm('Xóa thương hiệu này?');">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="brand_id" value="<?= (int) $br['id'] ?>"/>
                                                    <button type="submit" class="px-2 py-0.5 bg-red-50 hover:bg-red-100 text-red-700 rounded font-semibold">Xóa</button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-[11px] text-gray-400"><?= (int) $br['product_count'] > 0 ? 'Đang dùng' : 'Chỉ Admin' ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
                    <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 text-sm font-bold text-gray-900">Thêm thương hiệu mới</div>
                    <form action="/?page=admin&action=create_brand" method="POST" class="p-4 space-y-3 text-sm">
                        <?= csrf_field() ?>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Tên thương hiệu *</label>
                                <input type="text" name="name" required placeholder="VD: ASRock, Lian Li, WD..." class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 mb-1">Quốc gia</label>
                                <input type="text" name="country" placeholder="VD: Taiwan, USA..." class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm"/>
                            </div>
                        </div>
                        <button type="submit" class="w-full py-2 bg-gray-900 hover:bg-gray-800 text-white rounded-md text-xs font-bold">Thêm thương hiệu</button>
                    </form>
                </div>
            </div>
        </div>

    <!-- TAB 7: QUẢN LÝ PHIẾU BẢO HÀNH (RMA) -->
    <?php elseif ($tab === 'warranty'): ?>
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Danh sách phiếu bảo hành RMA (<?= count($allWarrantyClaims ?? []) ?>)</span>
                <span class="text-xs text-gray-500">Tiếp nhận theo mã Serial (S/N) từ đơn đã hoàn thành</span>
            </div>
            <?php if (empty($allWarrantyClaims)): ?>
                <div class="p-8 text-center text-xs text-gray-500">Chưa có phiếu yêu cầu bảo hành nào.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Mã phiếu & Đơn</th>
                                <th class="py-2.5 px-4">Khách hàng</th>
                                <th class="py-2.5 px-4">Linh kiện & Lỗi báo</th>
                                <th class="py-2.5 px-4">Xử lý kỹ thuật</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php foreach ($allWarrantyClaims as $wc): ?>
                                <tr>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-bold text-brand"><?= e($wc['claim_code']) ?></div>
                                        <div class="text-gray-500">#<?= e($wc['order_code']) ?></div>
                                        <div class="text-[10px] text-gray-400 mt-0.5"><?= e($wc['created_at']) ?></div>
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-semibold text-gray-900"><?= e($wc['full_name']) ?></div>
                                        <div class="text-gray-500"><?= e($wc['user_phone'] ?? $wc['user_email']) ?></div>
                                    </td>
                                    <td class="py-3 px-4 max-w-xs">
                                        <div class="font-semibold text-gray-900"><?= e($wc['product_name']) ?></div>
                                        <code class="text-[11px] text-brand font-bold">S/N: <?= e($wc['serial_number']) ?></code>
                                        <p class="text-gray-600 mt-1"><?= e($wc['issue_description']) ?></p>
                                    </td>
                                    <td class="py-3 px-4">
                                        <form action="/?page=admin&action=update_warranty" method="POST" class="space-y-1.5 min-w-[240px]">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="claim_id" value="<?= (int) $wc['id'] ?>"/>
                                            <div class="flex items-center gap-1.5">
                                                <select name="status" class="flex-1 px-2 py-1 border border-gray-300 rounded text-xs">
                                                    <?php foreach (['received', 'inspecting', 'repairing', 'resolved', 'rejected'] as $wst): ?>
                                                        <option value="<?= $wst ?>" <?= $wc['status'] === $wst ? 'selected' : '' ?>><?= e(warranty_status_label($wst)) ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <button type="submit" class="px-2.5 py-1 bg-brand hover:bg-brand-dark text-white rounded text-xs font-bold">Lưu</button>
                                            </div>
                                            <input type="text" name="admin_note" value="<?= e($wc['admin_note'] ?? '') ?>" placeholder="Ghi chú kỹ thuật viên gửi khách..."
                                                   class="w-full px-2 py-1 border border-gray-300 rounded text-xs"/>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- TAB 8: NHẬT KÝ HOẠT ĐỘNG QUẢN TRỊ (AUDIT LOG - CHỈ ADMIN) -->
    <?php elseif ($tab === 'audit' && $canAdmin): ?>
        <div class="bg-white border border-gray-200 rounded-lg overflow-hidden">
            <div class="px-5 py-3 bg-gray-50 border-b border-gray-200 flex items-center justify-between">
                <span class="text-sm font-bold text-gray-900">Nhật ký hoạt động quản trị (100 thao tác gần nhất)</span>
                <span class="text-xs text-gray-500">Tự động ghi nhận mọi thay đổi dữ liệu của Admin & Staff</span>
            </div>
            <?php if (empty($auditLogs)): ?>
                <div class="p-8 text-center text-xs text-gray-500">Chưa có bản ghi nhật ký nào.</div>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs text-gray-500 uppercase">
                                <th class="py-2.5 px-4">Thời gian</th>
                                <th class="py-2.5 px-4">Người thực hiện</th>
                                <th class="py-2.5 px-4">Hành động</th>
                                <th class="py-2.5 px-4">Chi tiết thay đổi</th>
                                <th class="py-2.5 px-4 text-right">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 text-xs">
                            <?php foreach ($auditLogs as $lg): ?>
                                <tr>
                                    <td class="py-2.5 px-4 text-gray-500 whitespace-nowrap font-mono"><?= e($lg['created_at']) ?></td>
                                    <td class="py-2.5 px-4 whitespace-nowrap">
                                        <span class="font-semibold text-gray-900"><?= e($lg['actor_email']) ?></span>
                                        <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold uppercase <?= $lg['actor_role'] === 'admin' ? 'bg-brand-light text-brand' : 'bg-amber-100 text-amber-800' ?>">
                                            <?= e($lg['actor_role']) ?>
                                        </span>
                                    </td>
                                    <td class="py-2.5 px-4 whitespace-nowrap">
                                        <code class="px-2 py-0.5 bg-gray-100 rounded text-gray-800 font-semibold"><?= e($lg['action']) ?></code>
                                    </td>
                                    <td class="py-2.5 px-4 text-gray-700"><?= e($lg['details']) ?></td>
                                    <td class="py-2.5 px-4 text-right font-mono text-gray-400 whitespace-nowrap"><?= e($lg['ip_address'] ?? '—') ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
