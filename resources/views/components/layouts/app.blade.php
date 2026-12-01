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