<?php
$navUser = current_user();
$navFlash = get_flash();
$navPage = $_GET['page'] ?? 'home';
$navCatId = (int) ($_GET['category_id'] ?? 0);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title><?= e($pageTitle ?? APP_NAME) ?></title>
    <script>
        (function () {
            try {
                if (localStorage.getItem('pcstore_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..24,400,0,0" rel="stylesheet"/>
    <link href="/assets/css/style.css?v=<?= (int) @filemtime(dirname(__DIR__, 3) . '/public/assets/css/style.css') ?>" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Be Vietnam Pro"', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            DEFAULT: '#2563EB',
                            dark: '#1D4ED8',
                            deep: '#0F172A',
                            mid: '#3B82F6',
                            light: '#EFF6FF',
                            soft: '#F8FAFC',
                            border: '#E2E8F0',
                        },
                        canvas: '#EEF2F7',
                        accent: {
                            DEFAULT: '#E11D48',
                            light: '#FFF1F2',
                        }
                    }
                }
            }
        };
    </script>
</head>
<body class="bg-canvas font-sans text-gray-900 antialiased flex flex-col min-h-screen">

<!-- Dải nhấn trên cùng Midnight Silicon Navy -->
<div class="w-full bg-[#0B1224] text-slate-300 text-[11px] border-b border-white/5 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-8 flex items-center justify-between gap-4">
        <div class="flex items-center gap-4 truncate">
            <span class="inline-flex items-center gap-1.5 font-medium text-slate-200"><span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span> Linh kiện chính hãng 100%</span>
            <span class="hidden sm:inline text-white/20">|</span>
            <span class="hidden sm:inline">Miễn phí lắp ráp & kiểm tra tương thích PC</span>
        </div>
        <div class="flex items-center gap-3 flex-shrink-0 text-slate-300">
            <a href="/?page=orders" class="hover:text-sky-400 transition-colors">Tra cứu bảo hành S/N</a>
            <span class="hidden md:inline text-white/20">•</span>
            <span class="hidden md:inline font-semibold text-white">Hotline: 1900 6868</span>
        </div>
    </div>
</div>

<header class="sticky top-0 z-50 bg-white/90 backdrop-blur-md border-b border-slate-200/90 shadow-[0_1px_8px_rgba(15,23,42,0.05)] no-print">
    <!-- Thanh điều hướng duy nhất — gọn, thoáng, cân đối -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 xl:gap-3 relative">
        <!-- Trái: Logo + Icon tìm kiếm bung mượt ngay bên cạnh -->
        <div class="flex items-center gap-2 xl:gap-2.5 min-w-0 flex-1 lg:flex-initial lg:flex-shrink-0">
            <a href="/?page=home" class="flex items-center gap-2 flex-shrink-0 group">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-extrabold text-sm tracking-tighter shadow-sm shadow-blue-600/25 group-hover:scale-[1.03] transition-transform">PC</span>
                <div class="leading-none whitespace-nowrap">
                    <span class="text-lg font-extrabold tracking-tight text-gray-900 block">PCStore<span class="text-brand">.vn</span></span>
                    <span class="text-[10px] font-medium text-gray-500 hidden 2xl:block mt-0.5">Hardware & Smart Builder</span>
                </div>
            </a>

            <div id="header-search-wrap" class="flex items-center flex-1 lg:flex-initial lg:flex-shrink-0 min-w-0">
                <button type="button" id="header-search-toggle" aria-expanded="false" aria-controls="header-search-form" title="Tìm kiếm linh kiện"
                        class="relative inline-flex items-center justify-center w-9 h-9 rounded-full bg-brand-soft hover:bg-brand-light text-brand-deep hover:text-brand transition-colors flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]">search</span>
                    <?php if (!empty($_GET['q'])): ?>
                        <span class="absolute top-1.5 right-1.5 w-2 h-2 rounded-full bg-brand"></span>
                    <?php endif; ?>
                </button>

                <form action="/" method="GET" id="header-search-form"
                      class="hidden w-full max-w-0 opacity-0 pointer-events-none overflow-hidden transition-all duration-200 ease-out relative">
                    <input type="hidden" name="page" value="catalog"/>
                    <div class="relative flex items-center w-full">
                        <input id="header-search-input" name="q" value="<?= e($_GET['q'] ?? '') ?>" type="text" autocomplete="off"
                               placeholder="Tìm linh kiện (i5-12400F, RTX 4060...)"
                               class="w-full pl-3.5 pr-20 py-2 bg-brand-soft border border-brand-border rounded-lg text-sm text-gray-900 placeholder-gray-500 focus:outline-none focus:bg-white focus:border-brand transition-colors"/>
                        <div class="absolute right-1.5 flex items-center gap-1">
                            <button type="submit" class="px-2.5 py-1 bg-brand hover:bg-brand-dark text-white text-xs font-semibold rounded-md transition-colors">
                                Tìm
                            </button>
                            <button type="button" id="header-search-close" title="Đóng tìm kiếm"
                                    class="p-1 rounded text-gray-400 hover:text-gray-700 flex items-center">
                                <span class="material-symbols-outlined text-[16px]">close</span>
                            </button>
                        </div>
                    </div>
                    <div id="header-search-dropdown" class="hidden absolute left-0 right-0 top-full mt-1.5 bg-white border border-brand-border rounded-lg shadow-xl overflow-hidden z-50"></div>
                </form>
            </div>
        </div>

        <!-- Giữa: 5 liên kết chính gọn gàng (luôn giữ 1 dòng, không rớt chữ hay chạm kính lúp) -->
        <nav id="header-main-nav" class="hidden lg:flex items-center gap-0.5 xl:gap-1 text-[13px] xl:text-sm whitespace-nowrap flex-shrink-0">
            <a href="/?page=home" class="px-2 xl:px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors <?= $navPage === 'home' ? 'bg-brand-light text-brand font-bold' : 'text-gray-700 hover:bg-brand-soft hover:text-brand font-medium' ?>">Trang chủ</a>
            <a href="/?page=catalog" class="px-2 xl:px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors <?= ($navPage === 'catalog' || $navPage === 'product') ? 'bg-brand-light text-brand font-bold' : 'text-gray-700 hover:bg-brand-soft hover:text-brand font-medium' ?>">Sản phẩm</a>
            <a href="/?page=builder" class="inline-flex items-center gap-1 px-2 xl:px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors <?= $navPage === 'builder' ? 'bg-brand-light text-brand font-bold' : 'text-gray-700 hover:bg-brand-soft hover:text-brand font-medium' ?>">
                <span>Xây dựng PC</span>
                <?php if (builder_selected_count() > 0): ?>
                    <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-brand text-white font-bold leading-none"><?= builder_selected_count() ?>/8</span>
                <?php endif; ?>
            </a>
            <a href="/?page=compare" class="inline-flex items-center gap-1 px-2 xl:px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors <?= $navPage === 'compare' ? 'bg-brand-light text-brand font-bold' : 'text-gray-700 hover:bg-brand-soft hover:text-brand font-medium' ?>">
                <span>So sánh</span>
                <?php if (compare_count() > 0): ?>
                    <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-brand text-white font-bold leading-none"><?= compare_count() ?></span>
                <?php endif; ?>
            </a>
            <a href="/?page=orders" class="px-2 xl:px-2.5 py-1.5 rounded-lg whitespace-nowrap transition-colors <?= $navPage === 'orders' ? 'bg-brand-light text-brand font-bold' : 'text-gray-700 hover:bg-brand-soft hover:text-brand font-medium' ?>">Đơn hàng</a>
        </nav>

        <!-- Phải: Chuyển đổi Sáng/Tối, Giỏ hàng, Quản trị & Tài khoản -->
        <div class="flex items-center gap-1.5 flex-shrink-0 whitespace-nowrap">
            <button type="button" id="theme-toggle-btn" title="Chuyển giao diện Sáng / Tối" aria-label="Chuyển giao diện Sáng / Tối"
                    class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-brand-soft hover:bg-brand-light text-brand-deep transition-colors">
                <span id="theme-toggle-icon" class="material-symbols-outlined text-[20px]">dark_mode</span>
            </button>

            <a href="/?page=cart" title="Giỏ hàng"
               class="relative inline-flex items-center gap-1.5 px-2.5 py-2 rounded-lg bg-brand-soft hover:bg-brand-light text-sm font-semibold text-brand-deep whitespace-nowrap transition-colors">
                <span class="material-symbols-outlined text-[20px] text-brand">shopping_cart</span>
                <span class="hidden sm:inline">Giỏ hàng</span>
                <?php if (cart_count() > 0): ?>
                    <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-full bg-brand text-white leading-none"><?= cart_count() ?></span>
                <?php endif; ?>
            </a>

            <?php if (is_admin()): ?>
                <a href="/?page=admin" title="Trang quản trị"
                   class="hidden sm:inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-brand-deep hover:bg-brand text-white text-xs font-bold whitespace-nowrap transition-colors">
                    <span class="material-symbols-outlined text-[16px]">admin_panel_settings</span>
                    <span>Quản trị</span>
                </a>
            <?php endif; ?>

            <?php if ($navUser): ?>
                <div class="flex items-center gap-1 pl-1.5 border-l border-brand-border">
                    <a href="/?page=profile" class="inline-flex items-center gap-1.5 px-1.5 py-1.5 rounded-lg hover:bg-brand-soft text-sm font-medium text-brand-deep whitespace-nowrap" title="Hồ sơ & Đơn hàng">
                        <span class="w-7 h-7 rounded-full bg-brand text-white text-xs font-bold inline-flex items-center justify-center flex-shrink-0">
                            <?= e(mb_substr($navUser['full_name'], 0, 1)) ?>
                        </span>
                        <span class="hidden 2xl:inline max-w-[110px] truncate"><?= e($navUser['full_name']) ?></span>
                    </a>
                    <form action="/?page=auth&action=logout" method="POST" class="inline" onsubmit="try{sessionStorage.removeItem('pcstore_chat_history_v1')}catch(e){}">
                        <?= csrf_field() ?>
                        <button type="submit" title="Đăng xuất" class="p-1.5 rounded-lg text-gray-500 hover:text-brand-deep hover:bg-brand-soft flex items-center transition-colors">
                            <span class="material-symbols-outlined text-[18px]">logout</span>
                        </button>
                    </form>
                </div>
            <?php else: ?>
                <a href="/?page=auth"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-brand hover:bg-brand-dark text-white text-sm font-semibold whitespace-nowrap transition-colors shadow-sm">
                    <span>Đăng nhập</span>
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Thanh điều hướng gọn chỉ hiện trên Mobile / Tablet (< lg) -->
    <nav class="lg:hidden bg-brand-soft border-t border-brand-border/70">
        <div class="max-w-7xl mx-auto px-4 flex items-center gap-5 overflow-x-auto whitespace-nowrap h-10 text-xs scrollbar-none">
            <a href="/?page=home" class="h-10 inline-flex items-center <?= $navPage === 'home' ? 'text-brand font-bold border-b-2 border-brand' : 'text-gray-700' ?>">Trang chủ</a>
            <a href="/?page=catalog" class="h-10 inline-flex items-center <?= ($navPage === 'catalog' || $navPage === 'product') ? 'text-brand font-bold border-b-2 border-brand' : 'text-gray-700' ?>">Sản phẩm</a>
            <a href="/?page=builder" class="h-10 inline-flex items-center <?= $navPage === 'builder' ? 'text-brand font-bold border-b-2 border-brand' : 'text-gray-700' ?>">Xây dựng PC</a>
            <a href="/?page=compare" class="h-10 inline-flex items-center gap-1 <?= $navPage === 'compare' ? 'text-brand font-bold border-b-2 border-brand' : 'text-gray-700' ?>">
                <span>So sánh</span>
                <?php if (compare_count() > 0): ?>
                    <span class="px-1.5 py-0.5 text-[10px] rounded-full bg-brand text-white font-bold leading-none"><?= compare_count() ?></span>
                <?php endif; ?>
            </a>
            <a href="/?page=orders" class="h-10 inline-flex items-center <?= $navPage === 'orders' ? 'text-brand font-bold border-b-2 border-brand' : 'text-gray-700' ?>">Đơn hàng</a>
            <?php if (is_admin()): ?>
                <a href="/?page=admin" class="h-10 inline-flex items-center text-brand font-bold">Quản trị</a>
            <?php endif; ?>
        </div>
    </nav>
</header>

<script>
(function () {
    const wrap = document.getElementById('header-search-wrap');
    const toggleBtn = document.getElementById('header-search-toggle');
    const closeBtn = document.getElementById('header-search-close');
    const mainNav = document.getElementById('header-main-nav');
    const input = document.getElementById('header-search-input');
    const dropdown = document.getElementById('header-search-dropdown');
    const form = document.getElementById('header-search-form');
    if (!wrap || !toggleBtn || !input || !dropdown || !form) return;

    let timer = null;
    let lastQuery = '';
    let isOpen = false;

    function hideDropdown() {
        dropdown.classList.add('hidden');
        dropdown.innerHTML = '';
    }

    function setSearchOpen(open) {
        isOpen = open;
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');

        if (open) {
            toggleBtn.classList.add('hidden');
            if (mainNav) mainNav.classList.remove('lg:flex');
            form.classList.remove('hidden', 'max-w-0', 'opacity-0', 'pointer-events-none', 'overflow-hidden');
            form.classList.add('overflow-visible', 'max-md:absolute', 'max-md:inset-x-0', 'max-md:top-0', 'max-md:h-16', 'max-md:bg-white', 'max-md:px-4', 'max-md:flex', 'max-md:items-center', 'max-md:z-50', 'md:w-80', 'lg:w-96', 'max-w-md', 'opacity-100');
            setTimeout(function () {
                input.focus();
                input.select();
            }, 60);
        } else {
            hideDropdown();
            form.classList.remove('overflow-visible', 'max-md:absolute', 'max-md:inset-x-0', 'max-md:top-0', 'max-md:h-16', 'max-md:bg-white', 'max-md:px-4', 'max-md:flex', 'max-md:items-center', 'max-md:z-50', 'md:w-80', 'lg:w-96', 'max-w-md', 'opacity-100');
            form.classList.add('hidden', 'max-w-0', 'opacity-0', 'pointer-events-none', 'overflow-hidden');
            if (mainNav) mainNav.classList.add('lg:flex');
            toggleBtn.classList.remove('hidden');
        }
    }

    toggleBtn.addEventListener('click', function () {
        setSearchOpen(true);
    });

    if (closeBtn) {
        closeBtn.addEventListener('click', function () {
            setSearchOpen(false);
        });
    }

    function renderSuggestions(query, items) {
        dropdown.innerHTML = '';
        if (!items.length) {
            const empty = document.createElement('div');
            empty.className = 'px-4 py-3 text-xs text-gray-500';
            empty.textContent = 'Không tìm thấy sản phẩm khớp với "' + query + '".';
            dropdown.appendChild(empty);
            dropdown.classList.remove('hidden');
            return;
        }

        const list = document.createElement('div');
        list.className = 'divide-y divide-gray-100 max-h-80 overflow-y-auto';

        items.forEach(function (it) {
            const row = document.createElement('a');
            row.href = it.url;
            row.className = 'flex items-center gap-3 px-3.5 py-2.5 hover:bg-brand-light/70 transition-colors';

            const imgWrap = document.createElement('div');
            imgWrap.className = 'w-10 h-10 rounded bg-gray-50 border border-gray-100 flex items-center justify-center p-1 shrink-0';
            const img = document.createElement('img');
            img.src = it.image_url;
            img.alt = it.name;
            img.className = 'max-h-full max-w-full object-contain';
            imgWrap.appendChild(img);

            const info = document.createElement('div');
            info.className = 'min-w-0 flex-1';
            const nameEl = document.createElement('div');
            nameEl.className = 'text-xs font-semibold text-gray-900 truncate';
            nameEl.textContent = it.name;
            const metaEl = document.createElement('div');
            metaEl.className = 'text-[11px] text-gray-500 truncate';
            metaEl.textContent = it.category_name + ' • ' + it.sku + (it.stock_qty > 0 ? ' • Còn hàng' : ' • Hết hàng');
            info.appendChild(nameEl);
            info.appendChild(metaEl);

            const priceEl = document.createElement('div');
            priceEl.className = 'text-xs font-bold text-brand tabular-nums shrink-0';
            priceEl.textContent = it.price_fmt;

            row.appendChild(imgWrap);
            row.appendChild(info);
            row.appendChild(priceEl);
            list.appendChild(row);
        });

        const footer = document.createElement('a');
        footer.href = '/?page=catalog&q=' + encodeURIComponent(query);
        footer.className = 'block px-4 py-2 bg-gray-50 hover:bg-gray-100 border-t border-gray-200 text-xs font-semibold text-brand text-center';
        footer.textContent = 'Xem tất cả kết quả cho "' + query + '" →';

        dropdown.appendChild(list);
        dropdown.appendChild(footer);
        dropdown.classList.remove('hidden');
    }

    input.addEventListener('input', function () {
        const q = input.value.trim();
        clearTimeout(timer);
        if (q.length < 2) {
            lastQuery = '';
            hideDropdown();
            return;
        }
        timer = setTimeout(async function () {
            lastQuery = q;
            try {
                const res = await fetch('/?page=catalog&action=suggest&q=' + encodeURIComponent(q));
                if (!res.ok) return;
                const data = await res.json();
                if (input.value.trim() === lastQuery && isOpen) {
                    renderSuggestions(q, Array.isArray(data.items) ? data.items : []);
                }
            } catch (e) {}
        }, 220);
    });

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            setSearchOpen(false);
        }
    });

    document.addEventListener('click', function (e) {
        if (isOpen && !wrap.contains(e.target)) {
            setSearchOpen(false);
        }
    });
})();

// Chuyển đổi Giao diện Sáng / Tối (lưu vào localStorage)
(function () {
    const btn = document.getElementById('theme-toggle-btn');
    const icon = document.getElementById('theme-toggle-icon');
    if (!btn || !icon) return;

    function syncThemeIcon() {
        const isDark = document.documentElement.classList.contains('dark');
        icon.textContent = isDark ? 'light_mode' : 'dark_mode';
        btn.title = isDark ? 'Chuyển sang giao diện Sáng' : 'Chuyển sang giao diện Tối';
        btn.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    }

    btn.addEventListener('click', function () {
        const nextDark = !document.documentElement.classList.contains('dark');
        document.documentElement.classList.toggle('dark', nextDark);
        try {
            localStorage.setItem('pcstore_theme', nextDark ? 'dark' : 'light');
        } catch (e) {}
        syncThemeIcon();
        window.dispatchEvent(new CustomEvent('pcstore:themechange', { detail: { dark: nextDark } }));
    });

    syncThemeIcon();
})();
</script>

<main class="w-full flex-grow">
    <?php if ($navFlash): ?>
        <?php
        $alertClass = match ($navFlash['type']) {
            'success' => 'bg-emerald-50 border-emerald-200 text-emerald-800',
            'danger'  => 'bg-red-50 border-red-200 text-red-800',
            'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
            default   => 'bg-blue-50 border-blue-200 text-blue-900',
        };
        $autoHide = in_array($navFlash['type'], ['success', 'info', 'secondary'], true);
        ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-4 no-print" id="flash-banner" data-autohide="<?= $autoHide ? '1' : '0' ?>">
            <div class="px-4 py-3 rounded-lg border <?= $alertClass ?> flex items-center justify-between text-sm transition-opacity duration-300">
                <span><?= e($navFlash['message']) ?></span>
                <button type="button" onclick="document.getElementById('flash-banner')?.remove()" class="ml-4 font-bold opacity-60 hover:opacity-100">✕</button>
            </div>
        </div>
        <?php if ($autoHide): ?>
            <script>
            (function () {
                const el = document.getElementById('flash-banner');
                if (!el) return;
                setTimeout(function () {
                    const box = el.firstElementChild;
                    if (box) box.style.opacity = '0';
                    setTimeout(function () { el.remove(); }, 320);
                }, 4500);
            })();
            </script>
        <?php endif; ?>
    <?php endif; ?>
