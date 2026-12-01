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
                <div class="relative" data-dropdown>
                    <button type="button" data-dropdown-toggle class="relative w-9 h-9 grid place-items-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 transition-colors" aria-label="Notifikasi">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9ZM10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                        <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-red-500 text-[9px] font-bold text-white grid place-items-center">3</span>
                    </button>
                    <div data-dropdown-panel class="hidden absolute right-0 mt-2 w-80 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                        <p class="px-4 py-3 text-sm font-semibold text-slate-900 border-b border-slate-100">Notifikasi</p>
                        @foreach (($notifications ?? [
                            ['#TCK-002 berubah menjadi On Going', '25 menit lalu'],
                            ['Tiket baru #TCK-001 menunggu tinjauan', '10 menit lalu'],
                            ['#TCK-005 telah ditutup', '3 jam lalu'],
                        ]) as [$msg, $time])
                            <a href="#" class="block px-4 py-3 hover:bg-slate-50 border-b border-slate-50 last:border-0">
                                <p class="text-sm text-slate-700">{{ $msg }}</p>
                                <p class="text-xs text-slate-400">{{ $time }}</p>
                            </a>
                        @endforeach
                    </div>
                </div>

                               {{-- Account --}}
                <div class="relative" data-dropdown>
                    <button type="button" data-dropdown-toggle class="w-9 h-9 rounded-full bg-sky-600 text-white grid place-items-center" aria-label="Akun">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                    </button>
                    <div data-dropdown-panel class="hidden absolute right-0 mt-2 w-56 rounded-xl border border-slate-200 bg-white shadow-lg overflow-hidden">
                        <div class="px-4 py-3">
                            <p class="text-sm font-semibold text-slate-900">{{ auth()->user()->name ?? 'Pengguna' }}</p>
                            <p class="truncate text-xs text-slate-500">{{ auth()->user()->email ?? '' }}</p>
                        </div>
                    </div>
                </div>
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

        var SHOW = 0.08;
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) {
                var once = e.target.getAttribute('data-aos-once') === 'true';
                if (e.intersectionRatio >= SHOW) {
                    e.target.classList.add('aos-animate');
                    if (once) io.unobserve(e.target);
                } else if (!once) {
                    e.target.classList.remove('aos-animate');
                }
            });
        }, { threshold: [SHOW], rootMargin: '0px 0px -6% 0px' });

        items.forEach(function (el) { io.observe(el); });
    })();
</script>
@stack('scripts')
</body>
</html>