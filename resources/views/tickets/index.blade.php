@php
    $tickets = collect($tickets ?? [])->values();

    $statusStyle = [
        'open'    => ['Open', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'ongoing' => ['On Going', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'closed'  => ['Closed', 'bg-red-50 text-red-600 ring-red-200'],
    ];
    $actionLabel = ['open' => 'Tinjau', 'ongoing' => 'Lanjutkan', 'closed' => 'Lihat'];

    $analysts = $tickets->pluck('analyst')->filter()->unique()->sort()->values();
    $perPage  = 6;
    $findingOptions = $findingOptions ?? [];
@endphp

<x-layouts.app :title="'Daftar Tiket ' . $title">
    <style>
        /* Fade-in baris (hanya opacity) */
        @keyframes fadeRow { from { opacity: 0; } to { opacity: 1; } }
        .fade-row { animation: fadeRow .5s ease both; }

        /* Skeleton shimmer */
        @keyframes shimmer {
            0%   { background-position: -200px 0; }
            100% { background-position: calc(200px + 100%) 0; }
        }
        .sk {
            height: .75rem; border-radius: 9999px;
            background: linear-gradient(90deg, #e2e8f0 25%, #f1f5f9 37%, #e2e8f0 63%);
            background-size: 200px 100%;
            animation: shimmer 1.2s ease-in-out infinite;
        }

        /* Footer ikut fade */
        .fade-soft { transition: opacity .35s ease; }
        .is-loading { opacity: 0; }

        /* Hover halus */
        #ticketBody tr[data-status] { transition: background-color .2s ease; }
        .btn-action { transition: transform .2s ease, box-shadow .2s ease, background-color .2s ease; }
        .btn-action:hover { transform: translateY(-2px); box-shadow: 0 6px 14px -4px rgba(37, 99, 235, .55); }
        #ticketTabs button { transition: background-color .2s ease, color .2s ease, box-shadow .2s ease; }
        #ticketPager button { transition: background-color .2s ease; }

        @media (prefers-reduced-motion: reduce) {
            .fade-row, .sk { animation: none !important; }
            .fade-soft, .btn-action { transition: none !important; }
        }
    </style>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4" data-aos="fade">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar Tiket {{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Seluruh tiket pengajuan layanan {{ $title }}.</p>
        </div>
        <a href="{{ route('tickets.create', ['service' => $service]) }}"
           class="btn-action inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            + Pengajuan Tiket
        </a>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white" data-aos="fade">
        <div class="flex flex-wrap items-center justify-between gap-3 p-6">
            <h2 class="font-semibold text-slate-900">Daftar Tiket Pengajuan</h2>

            <div class="flex flex-wrap items-center gap-3">
                {{-- Pencarian --}}
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input id="ticketSearch" type="search" placeholder="Cari tiket, instansi, atau CVE..."
                           class="w-64 rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                {{-- Filter analis --}}
                <select id="filterAnalyst" aria-label="Filter analis PIC"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="all">Semua Analis</option>
                    @foreach ($analysts as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </select>

                {{-- Filter temuan --}}
                <select id="filterFinding" aria-label="Filter temuan"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="all">Semua Temuan</option>
                    @foreach ($findingOptions as $group => $options)
                        @if (count($findingOptions) > 1)<optgroup label="{{ $group }}">@endif
                        @foreach ($options as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                        @if (count($findingOptions) > 1)</optgroup>@endif
                    @endforeach
                </select>

                {{-- Filter status --}}
                <div id="ticketTabs" class="flex rounded-lg bg-slate-100 p-1 text-xs font-medium text-slate-500">
                    @foreach (['all' => 'Semua', 'open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'] as $key => $text)
                        <button type="button" data-filter="{{ $key }}"
                                class="rounded-md px-3 py-1.5 {{ $key === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-800' }}">{{ $text }}</button>
                    @endforeach
                </div>

                <button type="button" id="filterReset" class="hidden text-xs font-medium text-blue-600 hover:underline">Reset</button>
            </div>
        </div>

        <div class="overflow-x-auto border-t border-slate-100">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="whitespace-nowrap px-6 py-3">ID Tiket</th>
                        <th class="whitespace-nowrap px-3 py-3">Instansi / Target Aset</th>
                        <th class="whitespace-nowrap px-3 py-3">Analis PIC</th>
                        <th class="whitespace-nowrap px-3 py-3">Waktu Update</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Status</th>
                        <th class="whitespace-nowrap px-6 py-3 text-center">Aksi</th>
                    </tr>
                </thead>

                {{-- Skeleton saat loading --}}
                <tbody id="ticketSkeleton" class="divide-y divide-slate-100" aria-hidden="true">
                    @for ($i = 0; $i < $perPage; $i++)
                        <tr>
                            <td class="px-6 py-5"><div class="sk" style="width:4rem"></div></td>
                            <td class="px-3 py-5">
                                <div class="sk" style="width:11rem"></div>
                                <div class="sk mt-2" style="width:8rem; height:.6rem"></div>
                            </td>
                            <td class="px-3 py-5">
                                <div class="flex items-center gap-2">
                                    <div class="sk" style="width:1.75rem; height:1.75rem"></div>
                                    <div class="sk" style="width:5rem"></div>
                                </div>
                            </td>
                            <td class="px-3 py-5"><div class="sk" style="width:5rem"></div></td>
                            <td class="px-3 py-5 text-center"><div class="sk mx-auto" style="width:4.5rem; height:1.4rem"></div></td>
                            <td class="px-6 py-5 text-center"><div class="sk mx-auto" style="width:6rem; height:1.8rem; border-radius:.375rem"></div></td>
                        </tr>
                    @endfor
                </tbody>

                {{-- Data asli (disembunyikan sampai loading selesai) --}}
                <tbody class="hidden divide-y divide-slate-100" id="ticketBody">
                    @foreach ($tickets as $ticket)
                        @php
                            $st = $ticket['status'] ?? 'closed';
                            [$stLabel, $stClass] = $statusStyle[$st] ?? $statusStyle['closed'];
                            $analyst  = $ticket['analyst'] ?? '-';
                            $initials = collect(explode(' ', $analyst))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                            $haystack = strtolower(($ticket['id'] ?? '') . ' ' . ($ticket['institution'] ?? '') . ' ' . ($ticket['target'] ?? ''));
                        @endphp
                        <tr data-status="{{ $st }}" data-analyst="{{ $analyst }}" data-findings="{{ implode(' ', \App\Support\OwaspProgress::codesForTicketArray($ticket)) }}" data-search="{{ $haystack }}" class="hover:bg-slate-50/60">
                            <td class="whitespace-nowrap px-6 py-4 align-middle font-semibold text-blue-600">{{ $ticket['id'] ?? '' }}</td>

                            <td class="min-w-[16rem] px-3 py-4 align-middle">
                                <p class="font-semibold leading-snug text-slate-900">{{ $ticket['institution'] ?? '' }}</p>
                                <p class="mt-0.5 text-xs leading-snug text-slate-500">{{ $ticket['target'] ?? '' }}</p>
                            </td>

                            <td class="whitespace-nowrap px-3 py-4 align-middle">
                                <span class="flex items-center gap-2 text-slate-700">
                                    <span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-blue-100 text-[11px] font-semibold text-blue-700">{{ $initials }}</span>
                                    {{ $analyst }}
                                </span>
                            </td>

                            <td class="whitespace-nowrap px-3 py-4 align-middle text-slate-500">{{ $ticket['updated'] ?? '' }}</td>

                            <td class="whitespace-nowrap px-3 py-4 text-center align-middle">
                                <span class="inline-flex min-w-[5.5rem] items-center justify-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $stClass }}">{{ $stLabel }}</span>
                            </td>

                            <td class="whitespace-nowrap px-6 py-4 text-center align-middle">
                                <a href="{{ $ticket['url'] ?? '#' }}" style="width:7rem"
                                   class="btn-action inline-flex items-center justify-center whitespace-nowrap rounded-md bg-blue-600 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">{{ $actionLabel[$st] ?? 'Lihat' }}</a>
                            </td>
                        </tr>
                    @endforeach

                    <tr id="ticketEmpty" class="hidden">
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada tiket yang cocok dengan filter.</td>
                    </tr>
                    @if ($tickets->isEmpty())
                        <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">Belum ada tiket {{ $title }}.</td></tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div id="ticketFooter" class="fade-soft is-loading flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4 text-xs text-slate-500">
            <p>Menampilkan <b id="ticketShown" class="text-slate-800">0</b> dari <b id="ticketTotal" class="text-slate-800">0</b> tiket</p>
            <div id="ticketPager" class="flex items-center gap-1"></div>
        </div>
    </section>

    @push('scripts')
    <script>
        (() => {
            const PER_PAGE   = {{ $perPage }};
            const LOAD_MS    = 700;   // lama skeleton tampil
            const STAGGER_MS = 60;    // jeda fade antar baris

            const body       = document.getElementById('ticketBody');
            const skeleton   = document.getElementById('ticketSkeleton');
            const footer     = document.getElementById('ticketFooter');
            const rows       = [...document.querySelectorAll('#ticketBody tr[data-status]')];
            const tabs       = [...document.querySelectorAll('#ticketTabs button')];
            const selAnalyst = document.getElementById('filterAnalyst');
            const selFinding = document.getElementById('filterFinding');
            const search     = document.getElementById('ticketSearch');
            const resetBtn   = document.getElementById('filterReset');
            const emptyRow   = document.getElementById('ticketEmpty');
            const shownEl    = document.getElementById('ticketShown');
            const totalEl    = document.getElementById('ticketTotal');
            const pager      = document.getElementById('ticketPager');

            let status = 'all';
            let page   = 1;

            function matches(r) {
                const q = search.value.trim().toLowerCase();
                return (status === 'all' || r.dataset.status === status) &&
                       (selAnalyst.value === 'all' || r.dataset.analyst === selAnalyst.value) &&
                       (selFinding.value === 'all' || r.dataset.findings.split(' ').includes(selFinding.value)) &&
                       (!q || r.dataset.search.includes(q));
            }

            function btn(label, target, opts = {}) {
                const b = document.createElement('button');
                b.type = 'button';
                b.innerHTML = label;
                b.className = 'w-8 h-8 rounded-md border ' +
                    (opts.active ? 'border-blue-600 bg-blue-600 font-semibold text-white'
                                 : 'border-slate-200 ' + (opts.disabled ? 'text-slate-300' : 'hover:bg-slate-50'));
                if (opts.disabled) b.disabled = true;
                else b.addEventListener('click', () => { page = target; render(); });
                return b;
            }

            function render() {
                const filtered = rows.filter(matches);
                const pages    = Math.max(1, Math.ceil(filtered.length / PER_PAGE));
                page = Math.min(page, pages);
                const start = (page - 1) * PER_PAGE;
                const slice = filtered.slice(start, start + PER_PAGE);
                const set   = new Set(slice);

                // Fade-in berurutan, animasi diulang tiap render
                rows.forEach((r) => {
                    r.classList.remove('fade-row');
                    r.style.animationDelay = '';
                    r.classList.toggle('hidden', !set.has(r));
                });
                void body.offsetWidth; // restart animasi
                slice.forEach((r, i) => {
                    r.style.animationDelay = (i * STAGGER_MS) + 'ms';
                    r.classList.add('fade-row');
                });

                emptyRow.classList.toggle('hidden', filtered.length > 0 || rows.length === 0);

                shownEl.textContent = filtered.length ? (start + 1) + ' - ' + (start + slice.length) : '0';
                totalEl.textContent = filtered.length;

                pager.innerHTML = '';
                if (pages > 1) {
                    pager.appendChild(btn('&lsaquo;', page - 1, { disabled: page === 1 }));
                    for (let i = 1; i <= pages; i++) pager.appendChild(btn(i, i, { active: i === page }));
                    pager.appendChild(btn('&rsaquo;', page + 1, { disabled: page === pages }));
                }

                const active = status !== 'all' || selAnalyst.value !== 'all' || selFinding.value !== 'all' || search.value.trim() !== '';
                resetBtn.classList.toggle('hidden', !active);
            }

            function setTab(key) {
                status = key;
                page = 1;
                tabs.forEach((x) => {
                    x.className = 'rounded-md px-3 py-1.5 ' +
                        (x.dataset.filter === key ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-800');
                });
                render();
            }

            tabs.forEach((t) => t.addEventListener('click', () => setTab(t.dataset.filter)));
            selAnalyst.addEventListener('change', () => { page = 1; render(); });
            selFinding.addEventListener('change', () => { page = 1; render(); });
            search.addEventListener('input', () => { page = 1; render(); });
            resetBtn.addEventListener('click', () => {
                selAnalyst.value = 'all';
                selFinding.value = 'all';
                search.value = '';
                setTab('all');
            });

            // Loading awal: skeleton -> data fade-in
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            setTimeout(() => {
                skeleton.remove();
                body.classList.remove('hidden');
                render();
                footer.classList.remove('is-loading');
            }, reduce ? 0 : LOAD_MS);
        })();
    </script>
    @endpush
</x-layouts.app>