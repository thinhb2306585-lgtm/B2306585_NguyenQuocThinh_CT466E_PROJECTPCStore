<?php
$tab = ($activeTab ?? 'login') === 'register' ? 'register' : 'login';
?>
<div class="max-w-md mx-auto px-4 sm:px-6 py-10">
    <div class="bg-white border border-brand-border/80 rounded-xl shadow-md overflow-hidden">
        <!-- Đầu thẻ chào mừng Silicon Cobalt -->
        <div class="hero-tech-banner px-6 py-4 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-extrabold text-xs">PC</span>
                <div>
                    <div class="font-extrabold text-sm leading-tight">PCStore<span class="text-sky-400">.vn</span></div>
                    <div class="text-[11px] text-slate-300">Tài khoản thành viên & Bảo hành điện tử</div>
                </div>
            </div>
        </div>

        <!-- Thanh chuyển Tab Đăng Nhập / Đăng Ký -->
        <div class="grid grid-cols-2 border-b border-brand-border/70 bg-brand-soft">
            <button type="button" id="tabBtnLogin" onclick="switchAuthTab('login')"
                    class="py-3 text-sm font-bold border-b-2 transition-colors <?= $tab === 'login' ? 'bg-white text-brand-deep border-brand' : 'text-gray-500 border-transparent hover:text-brand-deep' ?>">
                Đăng nhập
            </button>
            <button type="button" id="tabBtnRegister" onclick="switchAuthTab('register')"
                    class="py-3 text-sm font-bold border-b-2 transition-colors <?= $tab === 'register' ? 'bg-white text-brand-deep border-brand' : 'text-gray-500 border-transparent hover:text-brand-deep' ?>">
                Đăng ký
            </button>
        </div>

        <!-- TAB 1: ĐĂNG NHẬP -->
        <div id="panelLogin" class="p-6 <?= $tab === 'login' ? '' : 'hidden' ?>">
            <h1 class="text-lg font-extrabold text-gray-900 mb-1">Đăng nhập tài khoản</h1>
            <p class="text-xs text-gray-500 mb-5">Đăng nhập để thêm giỏ hàng, thanh toán và theo dõi bảo hành.</p>

            <form action="/?page=auth&action=login" method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" id="loginEmail" required placeholder="email@domain.com"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gray-600"/>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Mật khẩu</label>
                    <input type="password" name="password" id="loginPass" required placeholder="Nhập mật khẩu"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gray-600"/>
                </div>
                <button type="submit" class="w-full py-2.5 bg-brand hover:bg-brand-dark text-white rounded-md text-sm font-bold transition-colors">
                    Đăng nhập
                </button>
            </form>

            <div class="relative my-5">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
                <div class="relative flex justify-center text-xs"><span class="bg-white px-3 text-gray-400 font-medium">hoặc tiếp tục với</span></div>
            </div>

            <a href="/?page=auth&action=google_login"
               class="w-full py-2.5 px-4 border border-gray-300 hover:bg-gray-50 rounded-md text-sm font-semibold text-gray-700 flex items-center justify-center gap-2.5 transition-colors shadow-sm">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.44 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.61H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.39l4-3.1z"/>
                    <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.61l4 3.1C6.23 6.87 8.88 4.76 12 4.76z"/>
                </svg>
                <span>Đăng nhập bằng Google</span>
            </a>

            <div class="mt-5 pt-4 border-t border-gray-100 text-center text-xs text-gray-500">
                Chưa có tài khoản?
                <button type="button" onclick="switchAuthTab('register')" class="text-brand font-bold hover:underline ml-1">Đăng ký ngay</button>
            </div>
        </div>

        <!-- TAB 2: ĐĂNG KÝ -->
        <div id="panelRegister" class="p-6 <?= $tab === 'register' ? '' : 'hidden' ?>">
            <h1 class="text-lg font-extrabold text-gray-900 mb-1">Tạo tài khoản mới</h1>
            <p class="text-xs text-gray-500 mb-5">Điền thông tin cơ bản để đăng ký mua hàng tại PCStore.vn.</p>

            <form action="/?page=auth&action=register" method="POST" class="space-y-3.5">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Họ và tên *</label>
                    <input type="text" name="full_name" required placeholder="Nguyễn Văn A"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gray-600"/>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Email *</label>
                    <input type="email" name="email" required placeholder="email@domain.com"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gray-600"/>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Số điện thoại *</label>
                    <input type="text" name="phone" required placeholder="0901234567"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gray-600"/>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-700 mb-1">Mật khẩu (tối thiểu 6 ký tự) *</label>
                    <input type="password" name="password" required minlength="6" placeholder="Nhập mật khẩu"
                           class="w-full px-3 py-2 border border-gray-300 rounded-md text-sm focus:outline-none focus:border-gray-600"/>
                </div>
                <button type="submit" class="w-full py-2.5 bg-gray-900 hover:bg-gray-800 text-white rounded-md text-sm font-bold transition-colors">
                    Đăng ký tài khoản
                </button>
            </form>

            <div class="relative my-4">
                <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-200"></div></div>
                <div class="relative flex justify-center text-xs"><span class="bg-white px-3 text-gray-400 font-medium">hoặc</span></div>
            </div>

            <a href="/?page=auth&action=google_login"
               class="w-full py-2.5 px-4 border border-gray-300 hover:bg-gray-50 rounded-md text-sm font-semibold text-gray-700 flex items-center justify-center gap-2.5 transition-colors shadow-sm">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.5 5.5 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.44 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.28v3.1A12 12 0 0 0 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.61H1.28A12 12 0 0 0 0 12c0 1.94.46 3.77 1.28 5.39l4-3.1z"/>
                    <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.28 6.61l4 3.1C6.23 6.87 8.88 4.76 12 4.76z"/>
                </svg>
                <span>Tiếp tục bằng Google</span>
            </a>

            <div class="mt-4 text-center text-xs text-gray-500">
                Đã có tài khoản?
                <button type="button" onclick="switchAuthTab('login')" class="text-brand font-bold hover:underline ml-1">Đăng nhập</button>
            </div>
        </div>
    </div>
</div>

<script>
function switchAuthTab(tab) {
    const isLogin = (tab === 'login');
    document.getElementById('panelLogin').classList.toggle('hidden', !isLogin);
    document.getElementById('panelRegister').classList.toggle('hidden', isLogin);

    const activeCls = 'py-3 text-sm font-bold border-b-2 transition-colors bg-white text-brand-deep border-brand';
    const inactiveCls = 'py-3 text-sm font-bold border-b-2 transition-colors text-gray-500 border-transparent hover:text-brand-deep';

    document.getElementById('tabBtnLogin').className = isLogin ? activeCls : inactiveCls;
    document.getElementById('tabBtnRegister').className = isLogin ? inactiveCls : activeCls;

    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url);
}
</script>
