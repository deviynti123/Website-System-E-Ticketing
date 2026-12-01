@php
    $tickets = collect($tickets ?? [])->values();

    $statusStyle = [
        'open'    => ['Open', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'ongoing' => ['On Going', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'closed'  => ['Closed', 'bg-red-50 text-red-600 ring-red-200'],
    ];
    $actionLabel = ['open' => 'Tinjau', 'ongoing' => 'Lanjutkan', 'closed' => 'Lihat'];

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
        /* Tombol utama "Pengajuan Tiket" */
        .btn-cta {
            display: inline-flex; align-items: center; gap: .6rem; flex-shrink: 0;
            padding: .6rem 1.2rem .6rem .7rem; border-radius: .9rem;
            font-size: .875rem; font-weight: 600; letter-spacing: .01em; color: #fff; text-decoration: none;
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 55%, #1d4ed8 100%);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.28), 0 8px 18px -8px rgba(37,99,235,.75);
            transition: transform .2s ease, box-shadow .2s ease, filter .2s ease;
        }
        .btn-cta .ic {
            display: grid; place-items: center; width: 1.65rem; height: 1.65rem; border-radius: 9999px;
            background: rgba(255,255,255,.22); transition: transform .3s ease, background-color .2s ease;
        }
        .btn-cta:hover { transform: translateY(-2px); filter: brightness(1.06);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.32), 0 14px 26px -10px rgba(37,99,235,.85); }
        .btn-cta:hover .ic { transform: rotate(90deg); background: rgba(255,255,255,.32); }
        .btn-cta:active { transform: translateY(0); filter: brightness(.97);
            box-shadow: inset 0 1px 0 rgba(255,255,255,.2), 0 4px 10px -6px rgba(37,99,235,.8); }
        .btn-cta:focus-visible { outline: 3px solid rgba(59,130,246,.45); outline-offset: 2px; }
        #ticketTabs button { transition: background-color .2s ease, color .2s ease, box-shadow .2s ease; }
        #ticketPager button { transition: background-color .2s ease; }

        @media (prefers-reduced-motion: reduce) {
            .fade-row, .sk { animation: none !important; }
            .fade-soft, .btn-cta, .btn-cta .ic { transition: none !important; }
        }
    </style>

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4" data-aos="fade">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Daftar Tiket {{ $title }}</h1>
            <p class="mt-1 text-sm text-slate-500">Seluruh tiket pengajuan layanan {{ $title }}.</p>
        </div>
        <a href="{{ route('tickets.create', ['service' => $service]) }}" class="btn-cta">
            <span class="ic">
                <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
            </span>
            Pengajuan Tiket
        </a>
    </div>

    <section class="mt-6 rounded-xl border border-slate-200 bg-white" data-aos="fade">
        <div class="flex flex-wrap items-center justify-between gap-3 p-6">
            <h2 class="font-semibold text-slate-900">Daftar Tiket Pengajuan</h2>

            <div class="flex flex-wrap items-center gap-3" style="margin-left:auto;">
                {{-- Pencarian --}}
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input id="ticketSearch" type="search" placeholder="Cari tiket atau instansi..." style="width:14rem; padding-top:.4rem; padding-bottom:.4rem; font-size:.8125rem;"
                           class="rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                {{-- Filter temuan --}}
                <select id="filterFinding" aria-label="Filter temuan" style="width:11.5rem; max-width:100%; padding-top:.4rem; padding-bottom:.4rem; font-size:.8125rem;"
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
                                @php
                                    $rowBtn = ['open' => 'soft', 'ongoing' => 'solid'][$st] ?? 'ghost';
                                @endphp
                                <a href="{{ $ticket['url'] ?? '#' }}" class="btn-row btn-row--{{ $rowBtn }} {{ $rowBtn === 'ghost' ? '' : 'has-arrow' }}">
                                    <span>{{ $actionLabel[$st] ?? 'Lihat' }}</span>
                                    <span class="ico">
                                        @if ($rowBtn === 'ghost')
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                        @else
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                        @endif
                                    </span>
                                </a>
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
            const selFinding = document.getElementById('filterFinding');
            const search     = document.getElementById('ticketSearch');
            const resetBtn   = document.getElementById('filterReset');
            const emptyRow   = document.getElementById('ticketEmpty');
            const shownEl    = document.getElementById('ticketShown');
            const totalEl    = document.getElementById('ticketTotal');
            const pager      = document.getElementById('ticketPager');

            let page   = 1;

            function matches(r) {
                const q = search.value.trim().toLowerCase();
                return (selFinding.value === 'all' || r.dataset.findings.split(' ').includes(selFinding.value)) &&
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

                const active = selFinding.value !== 'all' || search.value.trim() !== '';
                resetBtn.classList.toggle('hidden', !active);
            }

            selFinding.addEventListener('change', () => { page = 1; render(); });
            search.addEventListener('input', () => { page = 1; render(); });
            resetBtn.addEventListener('click', () => {
                selFinding.value = 'all';
                search.value = '';
                page = 1;
                render();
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