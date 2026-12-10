</main>

<footer class="w-full bg-[#0B1224] text-slate-300 border-t-4 border-brand mt-16 no-print">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-9">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-6 border-b border-white/10 text-sm">
            <div class="max-w-md">
                <div class="flex items-center gap-2 mb-2">
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-gradient-to-br from-blue-600 to-indigo-600 text-white font-extrabold text-xs shadow-sm">PC</span>
                    <span class="font-extrabold text-base text-white">PCStore<span class="text-sky-400">.vn</span></span>
                </div>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Linh kiện máy tính chính hãng và công cụ xây dựng cấu hình PC tự động kiểm tra tương thích phần cứng.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-slate-300">
                <a href="/?page=catalog" class="hover:text-sky-400 transition-colors">Sản phẩm</a>
                <a href="/?page=builder" class="hover:text-sky-400 transition-colors">Xây dựng PC</a>
                <a href="/?page=compare" class="hover:text-sky-400 transition-colors">So sánh</a>
                <a href="/?page=orders" class="hover:text-sky-400 transition-colors">Tra cứu đơn & bảo hành</a>
                <a href="/?page=cart" class="hover:text-sky-400 transition-colors">Giỏ hàng</a>
            </div>
        </div>

        <div class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-slate-400">
            <span>© 2026 PCStore.vn — Hệ thống linh kiện PC & Build cấu hình tự động</span>
            <span>Thanh toán: COD • VietQR • VNPay</span>
        </div>
    </div>
</footer>

<!-- Floating Chatbot Widget (Bottom-Right) -->
<div id="pcstore-chatbot" class="fixed bottom-5 right-5 z-50 flex flex-col items-end no-print">
    <!-- Chat Window -->
    <div id="chatbot-panel" class="hidden mb-3 w-[340px] sm:w-[375px] max-w-[calc(100vw-2rem)] bg-white border border-gray-200 rounded-xl shadow-2xl overflow-hidden flex flex-col">
        <!-- Header -->
        <div class="hero-tech-banner text-white px-4 py-3 flex items-center justify-between gap-2">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="w-9 h-9 rounded-full bg-blue-500/20 border border-sky-400/35 text-sky-300 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-[21px]">support_agent</span>
                </span>
                <div class="min-w-0">
                    <div class="font-bold text-sm leading-tight truncate">Tư vấn PCStore.vn</div>
                    <div class="text-[11px] text-slate-300 truncate">Gợi ý cấu hình & tra cứu kho linh kiện</div>
                </div>
            </div>
            <div class="flex items-center gap-1 shrink-0">
                <button type="button" id="chatbot-clear" title="Làm mới cuộc trò chuyện" class="p-1.5 rounded-md text-white/80 hover:text-white hover:bg-white/10 transition-colors">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                </button>
                <button type="button" id="chatbot-close" title="Đóng khung chat" class="p-1.5 rounded-md text-white/80 hover:text-white hover:bg-white/10 transition-colors">
                    <span class="material-symbols-outlined text-[19px]">close</span>
                </button>
            </div>
        </div>

        <!-- Messages -->
        <div id="chatbot-messages" class="h-[345px] overflow-y-auto p-3.5 space-y-3 bg-slate-50 text-sm"></div>

        <!-- Quick Prompts -->
        <div id="chatbot-quick" class="px-3 py-2 bg-white border-t border-gray-100 flex flex-wrap gap-1.5">
            <button type="button" data-prompt="Build PC Gaming 15tr" class="chatbot-chip text-xs px-2.5 py-1 rounded-full bg-brand-light text-brand hover:bg-brand hover:text-white font-medium transition-colors">Build Gaming 15tr</button>
            <button type="button" data-prompt="PC Văn phòng 9tr" class="chatbot-chip text-xs px-2.5 py-1 rounded-full bg-brand-light text-brand hover:bg-brand hover:text-white font-medium transition-colors">PC Văn phòng 9tr</button>
            <button type="button" data-prompt="Tìm RTX 4060" class="chatbot-chip text-xs px-2.5 py-1 rounded-full bg-brand-light text-brand hover:bg-brand hover:text-white font-medium transition-colors">Tìm RTX 4060</button>
            <button type="button" data-prompt="Mã giảm giá hiện có" class="chatbot-chip text-xs px-2.5 py-1 rounded-full bg-brand-light text-brand hover:bg-brand hover:text-white font-medium transition-colors">Mã giảm giá</button>
        </div>

        <!-- Input Bar -->
        <form id="chatbot-form" class="bg-white border-t border-gray-200 p-2.5 flex items-center gap-2">
            <input
                type="text"
                id="chatbot-input"
                autocomplete="off"
                placeholder="Nhập câu hỏi (vd: Build PC 20tr)..."
                class="flex-1 bg-gray-50 border border-gray-300 rounded-lg px-3 py-2 text-sm text-gray-800 placeholder:text-gray-400 focus:outline-none focus:border-brand focus:bg-white"
            />
            <button
                type="submit"
                id="chatbot-send"
                aria-label="Gửi tin nhắn"
                class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-brand hover:bg-brand-dark text-white shrink-0 transition-colors disabled:opacity-50"
            >
                <span class="material-symbols-outlined text-[19px]">send</span>
            </button>
        </form>
    </div>

    <!-- Toggle Button -->
    <button
        type="button"
        id="chatbot-toggle"
        aria-expanded="false"
        aria-controls="chatbot-panel"
        class="inline-flex items-center gap-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 text-white font-semibold text-sm pl-2.5 pr-4 py-2 rounded-full shadow-lg shadow-blue-600/30 border border-white/15 transition-all hover:shadow-xl hover:-translate-y-0.5"
    >
        <span id="chatbot-mascot-badge" class="relative w-8 h-8 rounded-full bg-white/15 flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px] text-white">support_agent</span>
            <span class="absolute -top-0.5 -right-0.5 flex h-2.5 w-2.5">
                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-200 opacity-75"></span>
                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-sky-300 border border-blue-800"></span>
            </span>
        </span>
        <span id="chatbot-close-icon" class="hidden w-8 h-8 rounded-full bg-white/15 items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]">close</span>
        </span>
        <span id="chatbot-toggle-label">Tư vấn PC</span>
    </button>
</div>

<script>
(function () {
    const STORAGE_KEY = 'pcstore_chat_history_v1';
    const CSRF_TOKEN = <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    const panel = document.getElementById('chatbot-panel');
    const toggleBtn = document.getElementById('chatbot-toggle');
    const mascotBadge = document.getElementById('chatbot-mascot-badge');
    const closeIconWrap = document.getElementById('chatbot-close-icon');
    const toggleLabel = document.getElementById('chatbot-toggle-label');
    const closeBtn = document.getElementById('chatbot-close');
    const clearBtn = document.getElementById('chatbot-clear');
    const messagesEl = document.getElementById('chatbot-messages');
    const form = document.getElementById('chatbot-form');
    const input = document.getElementById('chatbot-input');
    const sendBtn = document.getElementById('chatbot-send');

    if (!panel || !toggleBtn || !messagesEl || !form || !input) return;

    const welcomeMsg = {
        role: 'bot',
        reply: 'Chào bạn! Mình là trợ lý tư vấn linh kiện của PCStore.vn.\nBạn cần tìm linh kiện gì, hỏi mã giảm giá, hay muốn mình lên sẵn cấu hình PC theo ngân sách?',
        items: [],
        actions: []
    };

    let history = loadHistory();
    let isBusy = false;

    function loadHistory() {
        try {
            const raw = sessionStorage.getItem(STORAGE_KEY);
            if (raw) {
                const parsed = JSON.parse(raw);
                if (Array.isArray(parsed) && parsed.length > 0) return parsed.slice(-24);
            }
        } catch (e) {}
        return [welcomeMsg];
    }

    function saveHistory() {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(history.slice(-24)));
        } catch (e) {}
    }

    function renderAll() {
        messagesEl.innerHTML = '';
        history.forEach(appendMessageNode);
        scrollToBottom();
    }

    function scrollToBottom() {
        messagesEl.scrollTop = messagesEl.scrollHeight;
    }

    function appendMessageNode(msg) {
        const wrapper = document.createElement('div');
        wrapper.className = msg.role === 'user' ? 'flex justify-end' : 'flex justify-start';

        const bubble = document.createElement('div');
        if (msg.role === 'user') {
            bubble.className = 'max-w-[85%] bg-brand text-white rounded-2xl rounded-br-sm px-3.5 py-2 text-[13px] leading-relaxed whitespace-pre-line';
            bubble.textContent = msg.text || '';
        } else {
            bubble.className = 'max-w-[92%] bg-white border border-gray-200 text-gray-800 rounded-2xl rounded-bl-sm px-3.5 py-2.5 text-[13px] leading-relaxed space-y-2 shadow-sm';

            const textEl = document.createElement('div');
            textEl.className = 'whitespace-pre-line';
            textEl.textContent = msg.reply || '';
            bubble.appendChild(textEl);

            if (Array.isArray(msg.items) && msg.items.length > 0) {
                const list = document.createElement('div');
                list.className = 'space-y-1.5 pt-1';
                msg.items.forEach(function (item) {
                    const row = document.createElement('a');
                    row.href = item.url || '/?page=catalog';
                    row.className = 'flex items-center justify-between gap-2 px-2.5 py-1.5 rounded-lg bg-slate-50 hover:bg-brand-light border border-gray-200 transition-colors text-xs';

                    const nameSpan = document.createElement('span');
                    nameSpan.className = 'text-gray-800 font-medium line-clamp-2';
                    nameSpan.textContent = item.label || '';

                    const priceSpan = document.createElement('span');
                    priceSpan.className = 'text-brand font-bold shrink-0 whitespace-nowrap';
                    priceSpan.textContent = item.price || '';

                    row.appendChild(nameSpan);
                    row.appendChild(priceSpan);
                    list.appendChild(row);
                });
                bubble.appendChild(list);
            }

            if (Array.isArray(msg.actions) && msg.actions.length > 0) {
                const actWrap = document.createElement('div');
                actWrap.className = 'flex flex-wrap gap-1.5 pt-1';
                msg.actions.forEach(function (act) {
                    const link = document.createElement('a');
                    link.href = act.url || '/';
                    link.className = act.primary
                        ? 'inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-brand hover:bg-brand-dark text-white font-semibold text-xs transition-colors'
                        : 'inline-flex items-center gap-1 px-3 py-1.5 rounded-md bg-white hover:bg-gray-50 border border-gray-300 text-gray-700 font-medium text-xs transition-colors';
                    link.textContent = act.label || 'Xem thêm';
                    actWrap.appendChild(link);
                });
                bubble.appendChild(actWrap);
            }
        }

        wrapper.appendChild(bubble);
        messagesEl.appendChild(wrapper);
    }

    function setOpen(open) {
        panel.classList.toggle('hidden', !open);
        toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (mascotBadge) {
            mascotBadge.classList.toggle('hidden', open);
            mascotBadge.classList.toggle('flex', !open);
        }
        if (closeIconWrap) {
            closeIconWrap.classList.toggle('hidden', !open);
            closeIconWrap.classList.toggle('inline-flex', open);
        }
        toggleLabel.textContent = open ? 'Đóng' : 'Tư vấn PC';
        if (open) {
            scrollToBottom();
            setTimeout(function () { input.focus(); }, 60);
        }
    }

    async function sendMessage(text) {
        const clean = text.trim();
        if (!clean || isBusy) return;

        isBusy = true;
        sendBtn.disabled = true;

        const userMsg = { role: 'user', text: clean };
        history.push(userMsg);
        appendMessageNode(userMsg);
        saveHistory();
        input.value = '';
        scrollToBottom();

        // Typing placeholder
        const loadingWrap = document.createElement('div');
        loadingWrap.className = 'flex justify-start';
        const loadingBubble = document.createElement('div');
        loadingBubble.className = 'bg-white border border-gray-200 text-gray-500 rounded-2xl rounded-bl-sm px-3.5 py-2 text-xs';
        loadingBubble.textContent = 'Đang tra cứu...';
        loadingWrap.appendChild(loadingBubble);
        messagesEl.appendChild(loadingWrap);
        scrollToBottom();

        try {
            const res = await fetch('/?page=chat&action=ask', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': CSRF_TOKEN
                },
                body: JSON.stringify({
                    message: clean,
                    csrf_token: CSRF_TOKEN
                })
            });

            const data = await res.json();
            loadingWrap.remove();

            const botMsg = {
                role: 'bot',
                reply: data.reply || 'Xin lỗi, mình chưa hiểu ý bạn. Bạn thử hỏi lại cụ thể hơn nhé.',
                items: Array.isArray(data.items) ? data.items : [],
                actions: Array.isArray(data.actions) ? data.actions : []
            };
            history.push(botMsg);
            appendMessageNode(botMsg);
            saveHistory();
        } catch (err) {
            loadingWrap.remove();
            const errMsg = {
                role: 'bot',
                reply: 'Không kết nối được tới máy chủ tư vấn. Bạn kiểm tra lại server rồi thử lại nhé.',
                items: [],
                actions: []
            };
            history.push(errMsg);
            appendMessageNode(errMsg);
        } finally {
            isBusy = false;
            sendBtn.disabled = false;
            scrollToBottom();
            input.focus();
        }
    }

    toggleBtn.addEventListener('click', function () {
        setOpen(panel.classList.contains('hidden'));
    });

    closeBtn.addEventListener('click', function () {
        setOpen(false);
    });

    clearBtn.addEventListener('click', function () {
        history = [welcomeMsg];
        saveHistory();
        renderAll();
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !panel.classList.contains('hidden')) {
            setOpen(false);
        }
    });

    form.addEventListener('submit', function (e) {
        e.preventDefault();
        sendMessage(input.value);
    });

    document.querySelectorAll('.chatbot-chip').forEach(function (chip) {
        chip.addEventListener('click', function () {
            const prompt = chip.getAttribute('data-prompt') || '';
            sendMessage(prompt);
        });
    });

    renderAll();
})();

// Ảnh SVG dự phòng nội bộ chống vỡ ảnh khi mất mạng / lỗi link ảnh ngoài
(function () {
    const FALLBACK_SVG = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 160 120" fill="none">'
        + '<rect width="160" height="120" rx="12" fill="#F1F5F9"/>'
        + '<rect x="52" y="28" width="56" height="44" rx="8" fill="#FFFFFF" stroke="#2563EB" stroke-width="3"/>'
        + '<rect x="64" y="40" width="32" height="20" rx="4" fill="#DBEAFE"/>'
        + '<path d="M68 20v8M80 20v8M92 20v8M68 72v8M80 72v8M92 72v8M44 42h8M44 58h8M108 42h8M108 58h8" stroke="#2563EB" stroke-width="2.5" stroke-linecap="round"/>'
        + '<text x="80" y="102" text-anchor="middle" fill="#0F172A" font-family="sans-serif" font-size="11" font-weight="700">PCStore.vn</text>'
        + '</svg>'
    );

    function applyFallback(img) {
        if (!img || img.tagName !== 'IMG' || img.dataset.fallbackApplied === '1' || img.hasAttribute('onerror')) {
            return;
        }
        img.dataset.fallbackApplied = '1';
        img.src = FALLBACK_SVG;
    }

    document.addEventListener('error', function (e) {
        applyFallback(e.target);
    }, true);

    document.querySelectorAll('img').forEach(function (img) {
        if (img.getAttribute('src') && img.complete && img.naturalWidth === 0) {
            applyFallback(img);
        }
    });
})();
</script>
</body>
</html>
