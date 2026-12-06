// RimbaCamp UI Motion, Hero Video, AJAX Cart & Staff Order Notifications

const prefersReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Bersihkan atribut & inline style scroll-reveal setelah animasi selesai
 * agar tidak menyisakan transition/transform yang mengganggu interaksi hover.
 */
function cleanupReveal(el) {
    el.removeAttribute('data-reveal');
    el.classList.remove('is-revealed');
    el.style.removeProperty('--reveal-delay');
}

/**
 * Scroll-reveal ringan berbasis IntersectionObserver (fade-in + geser naik bertahap).
 */
function initScrollReveal() {
    const elements = Array.from(document.querySelectorAll('[data-reveal]'));
    if (!elements.length) return;

    if (prefersReducedMotion() || !('IntersectionObserver' in window)) {
        elements.forEach((el) => cleanupReveal(el));
        return;
    }

    document.documentElement.classList.add('js-reveal-ready');

    const revealElement = (el) => {
        if (!el.hasAttribute('data-reveal') || el.classList.contains('is-revealed')) return;

        el.classList.add('is-revealed');

        const rawDelay = getComputedStyle(el).getPropertyValue('--reveal-delay').trim();
        const delayMs = Number.parseFloat(rawDelay) || 0;
        let cleaned = false;

        const finish = () => {
            if (cleaned) return;
            cleaned = true;
            el.removeEventListener('transitionend', onTransitionEnd);
            cleanupReveal(el);
        };

        const onTransitionEnd = (event) => {
            if (event.target === el && (event.propertyName === 'transform' || event.propertyName === 'opacity')) {
                finish();
            }
        };

        el.addEventListener('transitionend', onTransitionEnd);
        window.setTimeout(finish, delayMs + 650);
    };

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                revealElement(entry.target);
                observer.unobserve(entry.target);
            });
        },
        {
            threshold: 0.08,
            rootMargin: '0px 0px -28px 0px',
        },
    );

    elements.forEach((el) => observer.observe(el));
}

/**
 * Video hero ambient (autoplay muted loop, fallback gambar otomatis, & prefers-reduced-motion).
 */
function initHeroVideo() {
    const video = document.getElementById('hero-video-bg');
    if (!video) return;

    const source = video.querySelector('source');
    let videoErrored = false;

    const revealVideo = () => {
        if (videoErrored) return;
        video.classList.remove('opacity-0');
        video.classList.add('opacity-100');
    };

    const handleFallback = () => {
        videoErrored = true;
        video.classList.remove('opacity-100');
        video.classList.add('opacity-0');
    };

    const playAmbient = () => {
        if (videoErrored) return;
        const playPromise = video.play();
        if (playPromise && typeof playPromise.catch === 'function') {
            playPromise.catch(() => {});
        }
    };

    video.addEventListener('loadeddata', revealVideo);
    video.addEventListener('canplay', revealVideo);
    video.addEventListener('error', handleFallback);
    if (source) {
        source.addEventListener('error', handleFallback);
    }

    const motionQuery = window.matchMedia('(prefers-reduced-motion: reduce)');

    const applyMotionPreference = (reduce) => {
        if (reduce) {
            video.pause();
        } else {
            playAmbient();
        }
    };

    if (motionQuery.matches) {
        applyMotionPreference(true);
    } else {
        if (video.readyState >= 2) {
            revealVideo();
        }
        playAmbient();
    }

    if (typeof motionQuery.addEventListener === 'function') {
        motionQuery.addEventListener('change', (event) => {
            applyMotionPreference(event.matches);
        });
    }
}

/**
 * Animasi pop halus untuk badge penghitung.
 */
function triggerBadgePop(el) {
    if (!el || prefersReducedMotion()) return;
    el.classList.remove('m3-badge-pop');
    void el.offsetWidth;
    el.classList.add('m3-badge-pop');
}

/**
 * Buat elemen SVG ikon Heroicons secara aman (tanpa innerHTML).
 */
function createToastSvgIcon(pathD, sizeClass = 'h-4 w-4') {
    const svgNS = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(svgNS, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.75');
    svg.setAttribute('aria-hidden', 'true');
    svg.setAttribute('class', sizeClass);

    const path = document.createElementNS(svgNS, 'path');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    path.setAttribute('d', pathD);
    svg.appendChild(path);

    return svg;
}

/**
 * Siklus hidup toast terpadu: auto-dismiss 4,5 detik (jeda saat hover/fokus) + tutup manual smooth.
 */
function attachToastLifecycle(card, durationMs = 4500) {
    if (!card || card.dataset.toastBound === 'true') return;
    card.dataset.toastBound = 'true';

    let remaining = Math.max(1500, Number.parseInt(durationMs, 10) || 4500);
    let startedAt = Date.now();
    let timerId = null;
    let dismissed = false;

    const dismiss = () => {
        if (dismissed) return;
        dismissed = true;
        if (timerId) {
            window.clearTimeout(timerId);
            timerId = null;
        }

        card.classList.remove('m3-toast-enter');
        card.classList.add('opacity-0', '-translate-y-2', 'scale-[0.98]', 'pointer-events-none');
        window.setTimeout(() => card.remove(), 260);
    };

    const startTimer = () => {
        if (dismissed) return;
        startedAt = Date.now();
        timerId = window.setTimeout(dismiss, remaining);
    };

    const pauseTimer = () => {
        if (dismissed || !timerId) return;
        window.clearTimeout(timerId);
        timerId = null;
        remaining = Math.max(800, remaining - (Date.now() - startedAt));
    };

    card.addEventListener('mouseenter', pauseTimer);
    card.addEventListener('mouseleave', startTimer);
    card.addEventListener('focusin', pauseTimer);
    card.addEventListener('focusout', startTimer);

    const closeBtn = card.querySelector('[data-toast-close]');
    if (closeBtn) {
        closeBtn.addEventListener('click', dismiss);
    }

    startTimer();
}

/**
 * Inisialisasi seluruh toast flash sesi yang dirender dari Blade.
 */
function initFlashToasts() {
    document.querySelectorAll('#m3-toast-container [data-toast-item]').forEach((card) => {
        const duration = Number.parseInt(card.getAttribute('data-toast-duration') || '4500', 10);
        attachToastLifecycle(card, duration);
    });
}

/**
 * Toast ringan bergaya Material You liquid-glass (aman terhadap XSS — seluruh teks via textContent).
 */
function getToastContainer() {
    let container = document.getElementById('m3-toast-container');
    if (container) return container;

    container = document.createElement('div');
    container.id = 'm3-toast-container';
    container.setAttribute('aria-live', 'polite');
    container.setAttribute('aria-atomic', 'false');
    container.className = 'pointer-events-none fixed inset-x-4 top-20 z-[70] flex flex-col gap-2.5 sm:inset-x-auto sm:right-6 sm:top-24 sm:w-full sm:max-w-sm';
    document.body.appendChild(container);
    return container;
}

function showMaterialToast({ type = 'success', title = '', message = '', actionLabel = '', actionUrl = '', duration = 4500 }) {
    const container = getToastContainer();

    const isError = type === 'error';
    const isWarning = type === 'info' || type === 'warning';

    const card = document.createElement('div');
    card.setAttribute('data-toast-item', '');
    card.setAttribute('role', isError ? 'alert' : 'status');
    card.className = [
        'pointer-events-auto flex transform-gpu items-start gap-3 rounded-2xl border border-stone-900/[0.08] bg-white/90 px-4 py-3.5 text-stone-900 shadow-[0_12px_32px_rgba(15,23,42,0.12)] backdrop-blur-xl backdrop-saturate-150 transition-[opacity,transform] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)]',
        'opacity-0 -translate-y-2 scale-[0.98]',
    ].join(' ');

    const iconWrap = document.createElement('span');
    iconWrap.setAttribute('aria-hidden', 'true');
    iconWrap.className = [
        'flex h-8 w-8 shrink-0 items-center justify-center rounded-xl',
        isError
            ? 'bg-rose-500/10 text-rose-700'
            : isWarning
              ? 'bg-amber-500/10 text-amber-800'
              : 'bg-emerald-900/10 text-emerald-800',
    ].join(' ');

    const iconPath = isError
        ? 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z'
        : isWarning
          ? 'm11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z'
          : 'M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z';

    iconWrap.appendChild(createToastSvgIcon(iconPath, 'h-4 w-4'));

    const body = document.createElement('div');
    body.className = 'min-w-0 flex-1 pt-0.5';

    if (title) {
        const titleEl = document.createElement('p');
        titleEl.className = 'text-xs font-semibold leading-snug text-stone-900';
        titleEl.textContent = title;
        body.appendChild(titleEl);
    }

    if (message) {
        const msgEl = document.createElement('p');
        msgEl.className = title
            ? isError
                ? 'mt-0.5 text-xs leading-relaxed text-rose-700'
                : 'mt-0.5 text-xs leading-relaxed text-stone-600'
            : 'text-[13px] font-medium leading-relaxed text-stone-800';
        msgEl.textContent = message;
        body.appendChild(msgEl);
    }

    if (actionLabel && actionUrl) {
        const actionLink = document.createElement('a');
        actionLink.href = actionUrl;
        actionLink.className = 'mt-2 inline-flex items-center gap-1 rounded-full bg-emerald-900/10 px-3 py-1 text-[11px] font-semibold text-emerald-900 transition-colors duration-200 hover:bg-emerald-900/15';
        actionLink.textContent = actionLabel;
        body.appendChild(actionLink);
    }

    const closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.setAttribute('data-toast-close', '');
    closeBtn.setAttribute('aria-label', 'Tutup notifikasi');
    closeBtn.className = '-mr-1 -mt-0.5 inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-stone-400 transition-colors duration-200 hover:bg-stone-900/[0.06] hover:text-stone-700';
    closeBtn.appendChild(createToastSvgIcon('M6 18 18 6M6 6l12 12', 'h-3.5 w-3.5'));

    card.appendChild(iconWrap);
    card.appendChild(body);
    card.appendChild(closeBtn);
    container.appendChild(card);

    // Batasi maksimal 3 toast tampil bersamaan agar layar tetap bersih
    while (container.children.length > 3) {
        container.firstElementChild?.remove();
    }

    // Transisi masuk berbasis GPU dari opacity-0 -translate-y-2 scale-[0.98] -> opacity-100 translate-y-0 scale-100
    window.requestAnimationFrame(() => {
        window.requestAnimationFrame(() => {
            card.classList.remove('opacity-0', '-translate-y-2', 'scale-[0.98]');
            card.classList.add('opacity-100', 'translate-y-0', 'scale-100');
        });
    });

    attachToastLifecycle(card, duration);
}

/**
 * Sinkronkan angka semua elemen [data-cart-badge] di navbar desktop & mobile.
 */
function updateCartBadges(count) {
    const safeCount = Math.max(0, Number.parseInt(count, 10) || 0);
    document.querySelectorAll('[data-cart-badge]').forEach((badge) => {
        badge.textContent = String(safeCount);
        if (badge.hasAttribute('data-cart-badge-hide-zero')) {
            badge.classList.toggle('hidden', safeCount <= 0);
        }
        triggerBadgePop(badge);
    });
}

/**
 * Script AJAX terpusat dengan event delegation untuk semua form[data-ajax-cart].
 */
function initAjaxCart() {
    document.addEventListener('submit', async (event) => {
        const form = event.target instanceof Element ? event.target.closest('form[data-ajax-cart]') : null;
        if (!form) return;

        event.preventDefault();

        if (form.dataset.submitting === 'true') return;
        form.dataset.submitting = 'true';

        const submitButton =
            (event.submitter instanceof HTMLButtonElement || event.submitter instanceof HTMLInputElement
                ? event.submitter
                : null) ||
            form.querySelector('button[type="submit"], input[type="submit"]');

        const wasDisabled = submitButton ? submitButton.disabled : false;
        if (submitButton) {
            submitButton.disabled = true;
            submitButton.setAttribute('aria-busy', 'true');
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
                },
            });

            let data = null;
            const contentType = response.headers.get('content-type') || '';
            if (contentType.includes('application/json')) {
                data = await response.json();
            }

            if (response.status === 401) {
                window.location.assign(data?.redirect_url || '/masuk');
                return;
            }

            if (response.ok && data?.success) {
                if (typeof data.cart_count !== 'undefined') {
                    updateCartBadges(data.cart_count);
                }

                if (data.redirect_url) {
                    window.location.assign(data.redirect_url);
                    return;
                }

                showMaterialToast({
                    type: 'success',
                    title: 'Ditambahkan ke keranjang',
                    message: data.message || 'Produk berhasil ditambahkan ke keranjang.',
                    actionLabel: 'Lihat Keranjang',
                    actionUrl: '/keranjang',
                });
                return;
            }

            const errorMsg =
                data?.message ||
                (data?.errors ? Object.values(data.errors).flat()[0] : null) ||
                'Gagal menambahkan produk ke keranjang.';

            showMaterialToast({
                type: 'error',
                title: 'Tidak dapat menambahkan',
                message: errorMsg,
            });
        } catch {
            showMaterialToast({
                type: 'error',
                title: 'Koneksi bermasalah',
                message: 'Gagal menghubungi server. Silakan coba lagi.',
            });
        } finally {
            delete form.dataset.submitting;
            if (submitButton) {
                submitButton.disabled = wasDisabled;
                submitButton.removeAttribute('aria-busy');
            }
        }
    });
}

/**
 * Render item notifikasi pesanan masuk menggunakan DOM API murni (anti-XSS).
 */
function renderOrderNotificationList(listEl, emptyEl, items) {
    if (!listEl) return;

    while (listEl.firstChild) {
        listEl.removeChild(listEl.firstChild);
    }

    const safeItems = Array.isArray(items) ? items : [];

    if (emptyEl) {
        emptyEl.classList.toggle('hidden', safeItems.length > 0);
    }

    safeItems.forEach((item) => {
        const link = document.createElement('a');
        link.href = typeof item.url === 'string' ? item.url : '#';
        link.className = 'group flex items-start justify-between gap-3 rounded-xl px-3 py-2.5 transition-colors duration-200 hover:bg-[#F3F8F4]';

        const left = document.createElement('div');
        left.className = 'min-w-0 flex-1';

        const topRow = document.createElement('div');
        topRow.className = 'flex items-center gap-2';

        const dot = document.createElement('span');
        dot.className = 'h-1.5 w-1.5 shrink-0 rounded-full bg-amber-600';

        const nameEl = document.createElement('p');
        nameEl.className = 'truncate text-xs font-semibold text-[#102A1B] group-hover:text-[#14532D]';
        nameEl.textContent = String(item.nama_penyewa ?? 'Pelanggan');

        topRow.appendChild(dot);
        topRow.appendChild(nameEl);

        const metaEl = document.createElement('p');
        metaEl.className = 'mt-0.5 truncate pl-3.5 font-mono text-[11px] text-[#546C5D]';
        const kode = String(item.kode_booking ?? '');
        const waktu = String(item.waktu_relatif ?? '');
        metaEl.textContent = waktu ? `${kode} · ${waktu}` : kode;

        left.appendChild(topRow);
        left.appendChild(metaEl);

        const priceEl = document.createElement('span');
        priceEl.className = 'shrink-0 text-xs font-semibold text-[#14532D] tabular-nums';
        priceEl.textContent = String(item.total_harga ?? '');

        link.appendChild(left);
        link.appendChild(priceEl);
        listEl.appendChild(link);
    });
}

/**
 * Polling notifikasi pesanan masuk khusus panel Admin & Petugas (setiap 25 detik saat tab aktif).
 */
function initOrderNotifications() {
    const root = document.querySelector('[data-order-notif-root]');
    if (!root) return;

    const endpoint = root.getAttribute('data-order-notif-url');
    if (!endpoint) return;

    let lastCount = Number.parseInt(root.getAttribute('data-order-notif-initial') || '0', 10) || 0;
    let isFetching = false;

    const badges = () => Array.from(document.querySelectorAll('[data-order-notif-badge]'));
    const summaryEl = root.querySelector('[data-order-notif-summary]');
    const listEl = root.querySelector('[data-order-notif-list]');
    const emptyEl = root.querySelector('[data-order-notif-empty]');

    const pollNotifications = async () => {
        if (document.visibilityState !== 'visible' || isFetching) return;
        isFetching = true;

        try {
            const response = await fetch(endpoint, {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) return;
            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('application/json')) return;

            const data = await response.json();
            const newCount = Math.max(0, Number.parseInt(data?.count, 10) || 0);
            const items = Array.isArray(data?.items) ? data.items : [];
            const increased = newCount > lastCount;

            badges().forEach((badge) => {
                badge.textContent = String(newCount);
                badge.classList.toggle('hidden', newCount <= 0);
                if (increased) {
                    triggerBadgePop(badge);
                }
            });

            if (summaryEl) {
                summaryEl.textContent = `${newCount} menunggu`;
            }

            renderOrderNotificationList(listEl, emptyEl, items);

            if (increased) {
                const newest = items[0];
                const detailMsg = newest
                    ? `${newest.nama_penyewa} (${newest.kode_booking}) menunggu verifikasi.`
                    : 'Ada pesanan baru yang menunggu verifikasi petugas.';

                showMaterialToast({
                    type: 'info',
                    title: 'Pesanan baru masuk',
                    message: detailMsg,
                    actionLabel: 'Klik untuk verifikasi',
                    actionUrl: newest?.url || '/petugas/antrean?status=menunggu_acc',
                });
            }

            lastCount = newCount;
        } catch {
            // Abaikan error jaringan sementara agar tidak membanjiri console
        } finally {
            isFetching = false;
        }
    };

    window.setInterval(pollNotifications, 25000);
}

/**
 * Proteksi double-submit global untuk seluruh form mutasi (POST/PUT/PATCH/DELETE)
 * selain form AJAX keranjang agar tidak terjadi transaksi ganda saat koneksi lambat.
 */
function initSubmitGuard() {
    document.addEventListener('submit', (event) => {
        if (event.defaultPrevented) return;

        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (!form) return;

        if (
            form.hasAttribute('data-ajax-cart') ||
            form.hasAttribute('data-allow-multi-submit') ||
            form.hasAttribute('data-custom-submit')
        ) {
            return;
        }

        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET') return;

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        form.dataset.submitting = 'true';

        const submitButton =
            (event.submitter instanceof HTMLButtonElement || event.submitter instanceof HTMLInputElement
                ? event.submitter
                : null) ||
            form.querySelector('button[type="submit"], input[type="submit"]');

        if (submitButton && !submitButton.disabled) {
            submitButton.dataset.prevOpacity = submitButton.style.opacity || '';
            submitButton.setAttribute('aria-busy', 'true');
            submitButton.classList.add('opacity-70', 'cursor-wait');

            // Tunda disable 0ms agar nilai name/value tombol tetap ikut terserialisasi ke FormData browser
            window.setTimeout(() => {
                submitButton.disabled = true;
            }, 0);
        }
    });

    // Pulihkan tombol bila pengguna kembali lewat tombol Back (bfcache browser)
    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            delete form.dataset.submitting;
            delete form.dataset.terkirim;
            form.querySelectorAll('[aria-busy="true"]').forEach((btn) => {
                btn.disabled = false;
                btn.removeAttribute('aria-busy');
                btn.classList.remove('opacity-70', 'cursor-wait');
            });
        });
    });
}

/**
 * Sembunyikan floating bottom dock mobile secara halus saat keyboard muncul
 * (pengguna memfokuskan kolom input, textarea, atau select).
 */
function initMobileDockFocusGuard() {
    const docks = () => Array.from(document.querySelectorAll('[data-mobile-dock]'));
    if (!docks().length) return;

    const tipeNonKeyboard = new Set(['checkbox', 'radio', 'file', 'button', 'submit', 'reset', 'hidden', 'range', 'color']);
    const adalahFieldInput = (el) => {
        if (!(el instanceof HTMLElement)) return false;
        const tag = el.tagName;
        if (tag === 'TEXTAREA' || tag === 'SELECT') return true;
        if (tag === 'INPUT') {
            return !tipeNonKeyboard.has((el.getAttribute('type') || 'text').toLowerCase());
        }
        return el.isContentEditable;
    };

    let restoreTimer = null;

    const sembunyikanDock = () => {
        if (window.innerWidth >= 1024) return;
        if (restoreTimer) {
            window.clearTimeout(restoreTimer);
            restoreTimer = null;
        }
        docks().forEach((dock) => {
            dock.classList.add('translate-y-16', 'opacity-0', 'pointer-events-none');
        });
    };

    const tampilkanDock = () => {
        docks().forEach((dock) => {
            dock.classList.remove('translate-y-16', 'opacity-0', 'pointer-events-none');
        });
    };

    document.addEventListener('focusin', (event) => {
        if (adalahFieldInput(event.target)) {
            sembunyikanDock();
        }
    });

    document.addEventListener('focusout', () => {
        if (restoreTimer) window.clearTimeout(restoreTimer);
        restoreTimer = window.setTimeout(() => {
            if (!adalahFieldInput(document.activeElement)) {
                tampilkanDock();
            }
        }, 120);
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initScrollReveal();
    initHeroVideo();
    initFlashToasts();
    initAjaxCart();
    initOrderNotifications();
    initSubmitGuard();
    initMobileDockFocusGuard();
});
