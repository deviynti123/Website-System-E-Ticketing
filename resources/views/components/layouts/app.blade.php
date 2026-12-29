@props(['title' => 'CSIRT'])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | CSIRT</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}" sizes="48x48">
    <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet">
    <script>  document.documentElement.classList.add('js-reveal');  setTimeout(function () { if (!window.__scrollReady) document.documentElement.classList.remove('js-reveal'); }, 3000); </script>
    <script>
         (function () {
        try {
            var t = localStorage.getItem('theme') || 'light';
            var dark = t === 'dark' || (t === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
        } catch (e) {}
    })();
</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body{font-family:'Inter',ui-sans-serif,system-ui,sans-serif}
        /* Tombol aksi di tabel: .btn-row--solid (Lanjutkan), --soft (Tinjau), --ghost (Lihat) */
        .btn-row{position:relative;overflow:hidden;display:inline-flex;align-items:center;justify-content:space-between;gap:.55rem;width:7.6rem;padding:.3rem .35rem .3rem 1rem;border:1px solid transparent;border-radius:9999px;font-size:.78rem;font-weight:600;line-height:1.2;white-space:nowrap;text-decoration:none;transition:transform .2s ease,box-shadow .25s ease,background-color .2s ease,color .2s ease,border-color .2s ease,filter .2s ease}
        .btn-row .ico{display:grid;place-items:center;width:1.45rem;height:1.45rem;border-radius:9999px;flex-shrink:0;transition:transform .25s ease,background-color .2s ease}
        .btn-row .ico svg{width:.8rem;height:.8rem}
        .btn-row:hover{transform:translateY(-1px)}
        .btn-row:active{transform:translateY(0)}
        .btn-row.has-arrow:hover .ico{transform:translateX(2px)}
        .btn-row:focus-visible{outline:3px solid rgba(59,130,246,.45);outline-offset:2px}
        .btn-row--solid{color:#fff;background:linear-gradient(135deg,#3b82f6 0%,#2563eb 60%,#1d4ed8 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.28),0 5px 12px -6px rgba(37,99,235,.75)}
        .btn-row--solid .ico{background:rgba(255,255,255,.22)}
        .btn-row--solid::after{content:"";position:absolute;inset:0;pointer-events:none;background:linear-gradient(110deg,transparent 30%,rgba(255,255,255,.3) 50%,transparent 70%);transform:translateX(-125%);transition:transform .65s ease}
        .btn-row--solid:hover{filter:brightness(1.05);box-shadow:inset 0 1px 0 rgba(255,255,255,.32),0 10px 18px -8px rgba(37,99,235,.9)}
        .btn-row--solid:hover::after{transform:translateX(125%)}
        .btn-row--soft{color:#1d4ed8;background:#eff6ff;border-color:#bfdbfe}
        .btn-row--soft .ico{background:#dbeafe}
        .btn-row--soft:hover{background:#e0edff;border-color:#93c5fd;box-shadow:0 6px 12px -8px rgba(37,99,235,.6)}
        .btn-row--soft:hover .ico{background:#bfdbfe}
        .btn-row--ghost{color:#475569;background:#fff;border-color:#e2e8f0}
        .btn-row--ghost .ico{background:#f1f5f9}
        .btn-row--ghost:hover{background:#f8fafc;border-color:#cbd5e1;color:#0f172a;box-shadow:0 6px 12px -9px rgba(15,23,42,.45)}
        .btn-row--ghost:hover .ico{background:#e2e8f0}
        html.dark .btn-row--soft{color:#93c5fd;background:rgba(59,130,246,.15);border-color:rgba(59,130,246,.35)}
        html.dark .btn-row--soft .ico{background:rgba(59,130,246,.28)}
        html.dark .btn-row--soft:hover{background:rgba(59,130,246,.25)}
        html.dark .btn-row--ghost{color:#cbd5e1;background:transparent;border-color:#334155}
        html.dark .btn-row--ghost .ico{background:#1e293b}
        html.dark .btn-row--ghost:hover{background:#1e293b;color:#f8fafc}
        html.dark .btn-row--ghost:hover .ico{background:#334155}
        @media (prefers-reduced-motion:reduce){.btn-row,.btn-row .ico,.btn-row--solid::after{transition:none}.btn-row:hover{transform:none}}
        /* Tombol utama (btn-cta) dan tombol sekunder (btn-ghost) */
        .btn-cta{display:inline-flex;align-items:center;gap:.6rem;flex-shrink:0;padding:.6rem 1.2rem .6rem .7rem;border:0;border-radius:.9rem;font:inherit;font-size:.875rem;font-weight:600;letter-spacing:.01em;color:#fff;text-decoration:none;cursor:pointer;background:linear-gradient(135deg,#3b82f6 0%,#2563eb 55%,#1d4ed8 100%);box-shadow:inset 0 1px 0 rgba(255,255,255,.28),0 8px 18px -8px rgba(37,99,235,.75);transition:transform .2s ease,box-shadow .2s ease,filter .2s ease}
        .btn-cta .ic{display:grid;place-items:center;width:1.65rem;height:1.65rem;border-radius:9999px;background:rgba(255,255,255,.22);transition:transform .3s ease,background-color .2s ease}
        .btn-cta:hover{transform:translateY(-2px);filter:brightness(1.06);box-shadow:inset 0 1px 0 rgba(255,255,255,.32),0 14px 26px -10px rgba(37,99,235,.85)}
        .btn-cta:hover .ic{transform:rotate(90deg);background:rgba(255,255,255,.32)}
        .btn-cta:active{transform:translateY(0);filter:brightness(.97);box-shadow:inset 0 1px 0 rgba(255,255,255,.2),0 4px 10px -6px rgba(37,99,235,.8)}
        .btn-cta:disabled{opacity:.5;cursor:not-allowed;filter:grayscale(.3);box-shadow:none}
        .btn-cta:disabled:hover{transform:none;filter:grayscale(.3);box-shadow:none}
        .btn-cta:focus-visible,.btn-ghost:focus-visible{outline:3px solid rgba(59,130,246,.45);outline-offset:2px}
        .btn-ghost{display:inline-flex;align-items:center;gap:.5rem;padding:.6rem 1.1rem;border:1px solid #e2e8f0;border-radius:.9rem;font:inherit;font-size:.875rem;font-weight:600;color:#475569;background:#fff;text-decoration:none;cursor:pointer;transition:background-color .2s ease,border-color .2s ease,color .2s ease,box-shadow .2s ease,transform .2s ease}
        .btn-ghost:hover{background:#f8fafc;border-color:#cbd5e1;color:#0f172a;box-shadow:0 6px 12px -9px rgba(15,23,42,.45);transform:translateY(-1px)}
        html.dark .btn-ghost{background:transparent;border-color:#334155;color:#cbd5e1}
        html.dark .btn-ghost:hover{background:#1e293b;color:#f8fafc}
        @media (prefers-reduced-motion:reduce){.btn-cta,.btn-cta .ic,.btn-ghost{transition:none}.btn-cta:hover,.btn-ghost:hover{transform:none}}

        /* Dropdown status kustom (x-status-select) dan lencana status */
        .ss{position:relative;display:inline-block}
        .ss-trigger,.ss-badge{position:relative;display:inline-flex;align-items:center;justify-content:center;gap:.5rem;box-sizing:border-box;width:9.5rem;padding:.34rem 1.5rem;border:1px solid;border-radius:9999px;font-size:.78rem;font-weight:600;line-height:1.2;white-space:nowrap}
        .ss-trigger{cursor:pointer;font-family:inherit;transition:box-shadow .2s ease,filter .2s ease}
        .ss-trigger svg{position:absolute;right:.7rem;top:50%;margin-top:-.375rem;width:.75rem;height:.75rem;opacity:.7;transition:transform .2s ease}
        .ss-trigger[aria-expanded="true"] svg{transform:rotate(180deg)}
        .ss-trigger:hover{filter:brightness(.98);box-shadow:0 4px 10px -7px currentColor}
        .ss-trigger:focus-visible{outline:3px solid rgba(59,130,246,.4);outline-offset:2px}
        .ss-dot{width:.5rem;height:.5rem;border-radius:9999px;background:currentColor;flex-shrink:0}
        .ss[data-value="open"] .ss-trigger,.ss-badge[data-value="open"]{color:#c2410c;background:#fff7ed;border-color:#fed7aa}
        .ss[data-value="partially_open"] .ss-trigger,.ss-badge[data-value="partially_open"]{color:#a16207;background:#fefce8;border-color:#fde047}
        .ss[data-value="close"] .ss-trigger,.ss-badge[data-value="close"]{color:#047857;background:#ecfdf5;border-color:#a7f3d0}
        .ss-menu{position:fixed;z-index:70;min-width:9.5rem;margin:0;padding:.35rem;list-style:none;background:#fff;border:1px solid #e2e8f0;border-radius:.9rem;box-shadow:0 20px 40px -14px rgba(15,23,42,.3),0 4px 10px -6px rgba(15,23,42,.16);opacity:0;transform:translateY(-4px) scale(.98);pointer-events:none;transition:opacity .15s ease,transform .15s ease}
        .ss-menu[hidden]{display:none}
        .ss-menu.is-open{opacity:1;transform:none;pointer-events:auto}
        .ss-opt{display:flex;align-items:center;gap:.6rem;padding:.5rem .65rem;border-radius:.6rem;font-size:.8rem;font-weight:500;color:#334155;cursor:pointer;outline:none;transition:background-color .12s ease}
        .ss-opt:hover,.ss-opt:focus-visible{background:#f1f5f9}
        .ss-opt[aria-selected="true"]{font-weight:600;color:#1e3a8a;background:#eff6ff}
        .ss-opt[aria-selected="true"]:hover,.ss-opt[aria-selected="true"]:focus-visible{background:#dbeafe}
        .ss-opt .ck{margin-left:auto;width:.85rem;height:.85rem;color:#2563eb;opacity:0}
        .ss-opt[aria-selected="true"] .ck{opacity:1}
        .ss-opt[data-value="open"] .ss-dot{color:#ea580c}
        .ss-opt[data-value="partially_open"] .ss-dot{color:#eab308}
        .ss-opt[data-value="close"] .ss-dot{color:#059669}
        html.dark .ss[data-value="open"] .ss-trigger,html.dark .ss-badge[data-value="open"]{color:#fdba74;background:rgba(234,88,12,.15);border-color:rgba(234,88,12,.4)}
        html.dark .ss[data-value="partially_open"] .ss-trigger,html.dark .ss-badge[data-value="partially_open"]{color:#fde047;background:rgba(234,179,8,.14);border-color:rgba(234,179,8,.4)}
        html.dark .ss[data-value="close"] .ss-trigger,html.dark .ss-badge[data-value="close"]{color:#6ee7b7;background:rgba(5,150,105,.15);border-color:rgba(5,150,105,.4)}
        html.dark .ss-menu{background:#111827;border-color:#1f2a3d;box-shadow:0 20px 40px -14px rgba(0,0,0,.7)}
        html.dark .ss-opt{color:#cbd5e1}
        html.dark .ss-opt:hover,html.dark .ss-opt:focus-visible{background:#1e293b}
        html.dark .ss-opt[aria-selected="true"]{color:#bfdbfe;background:rgba(59,130,246,.18)}
        @media (prefers-reduced-motion:reduce){.ss-menu,.ss-trigger svg,.ss-trigger{transition:none}}

        /* Animasi muncul saat scroll (dua arah). Pemicunya ada di skrip akhir halaman ini. */
        [data-reveal]{opacity:0;transition:opacity .8s cubic-bezier(.215,.61,.355,1),transform .8s cubic-bezier(.215,.61,.355,1);transition-delay:0s}
        [data-reveal="fade-up"]{transform:translate3d(0,40px,0)}
        [data-reveal="fade-down"]{transform:translate3d(0,-40px,0)}
        [data-reveal="fade-left"]{transform:translate3d(40px,0,0)}
        [data-reveal="fade-right"]{transform:translate3d(-40px,0,0)}
        [data-reveal].aos-animate{opacity:1;transform:none;transition-delay:var(--rv-delay,0s)}
        @media (prefers-reduced-motion:reduce){[data-reveal]{opacity:1;transform:none;transition:none}}
        @keyframes toast-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
        .toast-in{animation:toast-in .2s ease-out}
        @media (prefers-reduced-motion:reduce){*{transition:none!important;animation:none!important}}
    </style>
    <script>  if ('IntersectionObserver' in window) document.documentElement.classList.add('js-reveal'); </script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">

<div class="flex min-h-screen">
    <x-sidebar />
    <div class="flex-1 min-w-0 flex flex-col">
        <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between gap-3 px-4 sm:px-8 sticky top-0 z-20">
            {{-- Sapaan pengguna (disembunyikan di layar kecil) --}}
            @if (auth()->user())
                <p class="hidden min-w-0 truncate text-sm font-semibold text-slate-800 sm:block">Halo, {{ auth()->user()->name }}</p>
            @endif

            <div class="ml-auto flex items-center gap-2">
                {{-- Notifications --}}
                @php
                    $unread = auth()->user()?->unreadNotifications ?? collect();
                    $recent = auth()->user()?->notifications()->latest()->limit(10)->get() ?? collect();
                @endphp
                <div class="relative" data-dropdown>
                    <button type="button" data-dropdown-toggle class="relative w-9 h-9 grid place-items-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 transition-colors" aria-label="Notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9ZM10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                        @if ($unread->count() > 0)
                            <span class="absolute -top-1 -right-1 min-w-4 h-4 px-1 rounded-full bg-red-500 text-[9px] font-bold text-white grid place-items-center">{{ $unread->count() > 9 ? '9+' : $unread->count() }}</span>
                        @endif
                    </button>
                    <div data-dropdown-panel class="hidden absolute right-0 mt-2 w-80 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">Notifikasi</p>
                            <div class="flex items-center" style="gap:.75rem;">
                                @if ($unread->count() > 0)
                                    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
                                        <button class="text-xs font-medium text-blue-600 hover:underline">Tandai semua dibaca</button>
                                    </form>
                                @endif
                                @if ($recent->isNotEmpty())
                                    <form method="POST" action="{{ route('notifications.clear') }}">@csrf @method('DELETE')
                                        <button class="text-xs font-medium text-red-600 hover:underline">Hapus semua</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            {{-- Belum dibaca: tebal + disorot. Sudah dibaca: tetap tampil, tanpa sorotan. --}}
                            @forelse ($recent as $n)
                                @php $isUnread = $n->read_at === null; @endphp
                                <a href="{{ route('notifications.open', $n->id) }}"
                                   @if ($isUnread) data-unread @endif
                                   class="flex items-start gap-2 px-4 py-3 border-b border-slate-50 last:border-0 {{ $isUnread ? 'bg-blue-50/60 hover:bg-blue-50' : 'hover:bg-slate-50' }}">
                                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $isUnread ? 'bg-blue-600' : 'bg-transparent' }}"></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm {{ $isUnread ? 'font-semibold text-slate-900' : 'font-normal text-slate-500' }}">{{ $n->data['message'] ?? 'Notifikasi baru' }}</span>
                                        <span class="block text-xs {{ $isUnread ? 'text-slate-500' : 'text-slate-400' }}">{{ $n->created_at->diffForHumans() }}</span>
                                    </span>
                                </a>
                            @empty
                                <p class="px-4 py-6 text-center text-sm text-slate-400">Belum ada notifikasi.</p>
                            @endforelse
                        </div>
                    </div>
                </div>

                {{-- Akun: langsung ke Pengaturan Sistem --}}
                <a href="{{ route('settings') }}"
                   title="{{ auth()->user()?->name ?? 'Pengguna' }} ({{ auth()->user()?->roleLabel() }}) - Pengaturan"
                   class="w-9 h-9 rounded-full bg-sky-600 text-white grid place-items-center" aria-label="Pengaturan akun">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                </a>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-8">
            {{ $slot }}
        </main>
    </div>
</div>

<div id="toasts" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2"></div>

<script>
    // ---------- Toasts: window.toast('message') ----------
    window.toast = (msg, ms = 2600) => {
        const el = document.createElement('div');
        el.className = 'toast-in rounded-lg bg-slate-900 px-4 py-2.5 text-sm text-white shadow-lg';
        el.textContent = msg;
        document.getElementById('toasts').appendChild(el);
        setTimeout(() => el.remove(), ms);
    };

    // ---------- Remember which sidebar groups are open ----------
    document.querySelectorAll('details[data-group]').forEach(d => {
        const k = 'csirt.nav.' + d.dataset.group;
        try { const v = localStorage.getItem(k); if (v !== null && !d.hasAttribute('open')) d.open = v === '1'; } catch (e) {}
        d.addEventListener('toggle', () => { try { localStorage.setItem(k, d.open ? '1' : '0'); } catch (e) {} });
    });

    // ---------- Dropdowns ----------
    const dropdowns = [...document.querySelectorAll('[data-dropdown]')];
    const closeDropdowns = except => dropdowns.forEach(d => {
        if (d !== except) d.querySelector('[data-dropdown-panel]').classList.add('hidden');
    });
    dropdowns.forEach(d => d.querySelector('[data-dropdown-toggle]').addEventListener('click', e => {
        e.stopPropagation();
        closeDropdowns(d);
        d.querySelector('[data-dropdown-panel]').classList.toggle('hidden');
    }));
    document.addEventListener('click', e => { if (!e.target.closest('[data-dropdown-panel]')) closeDropdowns(); });

    // ---------- Keyboard: Esc menutup dropdown ----------
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeDropdowns();
    });
</script>
<script>
    // ---------- Animasi muncul saat scroll, dua arah (turun dan naik) ----------
    // Atribut data-aos pada elemen diubah jadi data-reveal supaya tidak diproses AOS lama,
    // lalu IntersectionObserver menambah/melepas kelas aos-animate setiap kali elemen
    // masuk atau keluar layar. data-aos-once="true" = hanya sekali.
    (function () {
        var items = Array.prototype.slice.call(document.querySelectorAll('[data-aos]'));
        if (!items.length) return;

        items.forEach(function (el) {
            el.setAttribute('data-reveal', el.getAttribute('data-aos') || 'fade');
            el.removeAttribute('data-aos');
            var delay = parseInt(el.getAttribute('data-aos-delay'), 10);
            if (delay) el.style.setProperty('--rv-delay', delay + 'ms');
        });

        var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce || !('IntersectionObserver' in window)) {
            items.forEach(function (el) { el.classList.add('aos-animate'); });
            return;
        }

        // Elemen yang sangat tinggi (tabel panjang) tidak pernah mencapai rasio SHOW,
        // jadi dianggap terlihat kalau sebagian cukup besar sudah masuk layar.
        var SHOW = 0.08;
        var MIN_PX = 120;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                var once = e.target.getAttribute('data-aos-once') === 'true';
                if (e.intersectionRatio >= SHOW || (e.isIntersecting && e.intersectionRect.height >= MIN_PX)) {
                    e.target.classList.add('aos-animate');
                    if (once) io.unobserve(e.target);
                } else if (!once) {
                    e.target.classList.remove('aos-animate');
                }
            });
        }, { threshold: [0, 0.002, 0.005, 0.01, 0.02, 0.04, SHOW], rootMargin: '0px 0px -6% 0px' });

        items.forEach(function (el) { io.observe(el); });
    })();
</script>
<script>
    // ---------- Dropdown status kustom (x-status-select) ----------
    (function () {
        var current = null;

        function trigger(ss) { return ss.querySelector('[data-ss-trigger]'); }
        function menuOf(ss) { return ss._menu || (ss._menu = ss.querySelector('.ss-menu')); }

        function place(ss) {
            var t = trigger(ss), m = menuOf(ss), r = t.getBoundingClientRect();
            m.style.minWidth = Math.max(r.width, 152) + 'px';
            m.style.left = Math.max(8, Math.min(r.left, window.innerWidth - m.offsetWidth - 8)) + 'px';
            var h = m.offsetHeight, below = r.bottom + 6, above = r.top - 6 - h;
            var up = below + h > window.innerHeight - 8 && above > 8;
            m.style.top = (up ? above : below) + 'px';
            m.style.transformOrigin = up ? 'bottom left' : 'top left';
        }

        function open(ss) {
            close(false);
            var m = menuOf(ss);
            document.body.appendChild(m);
            m._ss = ss;
            m.hidden = false;
            place(ss);
            requestAnimationFrame(function () { m.classList.add('is-open'); });
            trigger(ss).setAttribute('aria-expanded', 'true');
            current = ss;
            var sel = m.querySelector('[aria-selected="true"]') || m.querySelector('.ss-opt');
            if (sel) sel.focus({ preventScroll: true });
        }

        function close(restoreFocus) {
            if (!current) return;
            var ss = current, m = menuOf(ss);
            current = null;
            m.classList.remove('is-open');
            trigger(ss).setAttribute('aria-expanded', 'false');
            setTimeout(function () { if (!m.classList.contains('is-open')) m.hidden = true; }, 170);
            if (restoreFocus) trigger(ss).focus({ preventScroll: true });
        }

        function choose(ss, opt) {
            var input = ss.querySelector('[data-ss-input]');
            var changed = input.value !== opt.dataset.value;
            input.value = opt.dataset.value;
            ss.dataset.value = opt.dataset.value;
            ss.querySelector('[data-ss-label]').textContent = opt.dataset.label;
            menuOf(ss).querySelectorAll('.ss-opt').forEach(function (o) {
                o.setAttribute('aria-selected', o === opt ? 'true' : 'false');
            });
            if (changed) input.dispatchEvent(new Event('change', { bubbles: true }));
        }

        document.addEventListener('click', function (e) {
            var t = e.target.closest && e.target.closest('[data-ss-trigger]');
            if (t) {
                var ss = t.closest('[data-ss]');
                if (current === ss) close(false); else open(ss);
                return;
            }
            var opt = e.target.closest && e.target.closest('.ss-opt');
            if (opt && opt.parentNode._ss) {
                choose(opt.parentNode._ss, opt);
                close(true);
                return;
            }
            if (current && !(e.target.closest && e.target.closest('.ss-menu'))) close(false);
        });

        document.addEventListener('keydown', function (e) {
            if (!current) {
                var t = e.target.closest && e.target.closest('[data-ss-trigger]');
                if (t && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) { e.preventDefault(); open(t.closest('[data-ss]')); }
                return;
            }
            var m = menuOf(current), opts = Array.prototype.slice.call(m.querySelectorAll('.ss-opt'));
            var i = opts.indexOf(document.activeElement);
            if (e.key === 'Escape') { e.preventDefault(); close(true); }
            else if (e.key === 'ArrowDown') { e.preventDefault(); opts[(i + 1) % opts.length].focus(); }
            else if (e.key === 'ArrowUp') { e.preventDefault(); opts[(i - 1 + opts.length) % opts.length].focus(); }
            else if (e.key === 'Home') { e.preventDefault(); opts[0].focus(); }
            else if (e.key === 'End') { e.preventDefault(); opts[opts.length - 1].focus(); }
            else if ((e.key === 'Enter' || e.key === ' ') && i >= 0) { e.preventDefault(); choose(current, opts[i]); close(true); }
            else if (e.key === 'Tab') { close(false); }
        });

        window.addEventListener('scroll', function (e) { if (current && !(e.target.closest && e.target.closest('.ss-menu'))) close(false); }, true);
        window.addEventListener('resize', function () { close(false); });
    })();
</script>
@stack('scripts')
</body>
</html>