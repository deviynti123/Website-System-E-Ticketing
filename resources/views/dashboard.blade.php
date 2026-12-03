@php
    // Fallbacks so the page still renders if the controller does not pass everything yet.
    $tickets = $tickets ?? [];

    $stats = $stats ?? [
        'total'   => count($tickets),
        'open'    => collect($tickets)->where('status', 'open')->count(),
        'ongoing' => collect($tickets)->where('status', 'ongoing')->count(),
        'closed'  => collect($tickets)->where('status', 'closed')->count(),
    ];
    $palette = ['bg-rose-500', 'bg-amber-500', 'bg-indigo-500', 'bg-blue-500', 'bg-blue-400', 'bg-sky-400', 'bg-red-400', 'bg-slate-400'];
    $defaultOwasp = [
        ['A01: Broken Access Control', 38],
        ['A03: Injection (SQLi / XSS / Command)', 29],
        ['A07: Identification & Auth Failures', 24],
        ['A02: Cryptographic Failures & Weak Cipher', 19],
        ['A05: Security Misconfiguration', 15],
        ['A06: Vulnerable & Outdated Components', 11],
        ['A08: Software and Data Integrity Failures', 7],
        ['A09: Security Logging & Monitoring Failures', 5],
    ];

    // Accept either [name, count, color?] rows or ['name' => .., 'count' => .., 'color' => ..] rows.
    $owasp = collect($owasp ?? [])
        ->map(fn ($row) => array_values((array) $row))
        ->filter(fn ($row) => count($row) >= 2)
        ->values()
        ->map(fn ($row, $i) => [$row[0], (int) $row[1], $row[2] ?? $palette[$i % count($palette)]])
        ->all();

    if (empty($owasp)) {
        $owasp = collect($defaultOwasp)->map(fn ($row, $i) => [$row[0], $row[1], $palette[$i % count($palette)]])->all();
    }

    $maxOwasp = max(array_column($owasp, 1)) ?: 1;

    $incident = $incident ?? ['ransomware' => 0, 'defacement' => 0];

    // Instansi (unik) per jenis layanan.
    $isPen = fn ($t) => str_contains(strtolower($t['service'] ?? ''), 'pen');
    $pentestList  = collect($tickets)->filter($isPen)->pluck('institution')->filter()->unique()->sort()->values();
    $incidentList = collect($tickets)->reject($isPen)->pluck('institution')->filter()->unique()->sort()->values();

    // Jumlah tiket per instansi (dipakai untuk persentase pie)
    $penCount = collect($tickets)->filter($isPen)->countBy('institution');
    $incCount = collect($tickets)->reject($isPen)->countBy('institution');

    // Warna pie: biru & kuning bergantian
    $pieColors = ['#3b82f6', '#f59e0b', '#1d4ed8', '#d97706'];

    $pentestSlices = $pentestList->values()
        ->map(fn ($n, $i) => [$n, $penCount[$n] ?? 1, $pieColors[$i % count($pieColors)], ['Uji Penetrasi']])
        ->all();

    $incidentSlices = $incidentList->values()
        ->map(fn ($n, $i) => [$n, $incCount[$n] ?? 1, $pieColors[$i % count($pieColors)], ['Tanggap Insiden']])
        ->all();

    // Nama lengkap kategori OWASP (untuk chip temuan)
    $owaspNames = [
        'A01' => 'Broken Access Control',
        'A02' => 'Cryptographic Failures',
        'A03' => 'Injection',
        'A04' => 'Insecure Design',
        'A05' => 'Security Misconfiguration',
        'A06' => 'Vulnerable & Outdated Components',
        'A07' => 'Identification & Authentication Failures',
        'A08' => 'Software and Data Integrity Failures',
        'A09' => 'Security Logging & Monitoring Failures',
        'A10' => 'Server-Side Request Forgery',
    ];

    // Normalisasi temuan tiap tiket: selalu jadi [kode => jumlah]
    $normFindings = function ($t) {
        $out = [];
        foreach ((array) ($t['findings'] ?? []) as $k => $v) {
            if (is_int($k)) { $out[$v] = ($out[$v] ?? 0) + 1; }   // ['A01','A01','A05']
            else            { $out[$k] = (int) $v; }               // ['A01' => 2]
        }
        return $out;
    };

    $svcStyle = [
        'pentest'  => ['Uji Penetrasi',   'bg-blue-50 text-blue-700 ring-blue-200'],
        'incident' => ['Tanggap Insiden', 'bg-purple-50 text-purple-700 ring-purple-200'],
    ];
    $perPageInst = 6;
    $findingOptions = \App\Support\OwaspProgress::filterOptions();
@endphp

<x-layouts.app title="Dashboard">
    <style>#instBody td { padding-top: 1.25rem; padding-bottom: 1.25rem; }</style>
    {{-- Page header --}}
    <div class="flex items-start justify-between gap-4" data-aos="fade-down">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Monitoring Operasi Keamanan Siber, Penilaian Kerentanan &amp; Respon Insiden</p>
        </div>
        <a href="{{ route('dashboard.report') }}"
           class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 21h16"/></svg>
            Unduh Laporan
        </a>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif

    {{-- Stat cards --}}
    <div class="grid grid-cols-2 xl:grid-cols-4" style="margin-top:2rem; gap:1.5rem;">
        @foreach ([
            ['Total Tiket Masuk', $stats['total'],   'bg-blue-50 text-blue-600',     'M7 3h7l5 5v13H7zM14 3v5h5'],
            ['Open',              $stats['open'],    'bg-emerald-50 text-emerald-600','M13 2 4 14h7l-1 8 9-12h-7z'],
            ['On Going',          $stats['ongoing'], 'bg-amber-50 text-amber-600',    'M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
            ['Closed',            $stats['closed'],  'bg-red-50 text-red-500',        'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM9 12h6'],
        ] as [$label, $value, $tone, $icon])
            {{-- Animasi masuk (AOS) di pembungkus, efek hover di kartu dalam, supaya transisinya tidak saling mengganggu --}}
            <div data-aos="fade-up" data-aos-delay="{{ $loop->index * 100 }}">
            <div class="card-hover rounded-xl border border-slate-200 bg-white p-6" style="height:100%;">
                <div class="flex items-start justify-between">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <span class="w-8 h-8 rounded-lg grid place-items-center {{ $tone }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold text-slate-900" data-count="{{ $value }}">{{ $value }}</p>
            </div>
            </div>
        @endforeach
    </div>

    {{-- OWASP: satu kartu selebar halaman, bar dibagi dua kolom --}}
    <section class="rounded-xl border border-slate-200 bg-white" style="margin-top:2rem; padding:2rem;" data-aos="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-semibold text-slate-900">Distribusi Kategori OWASP Top 10</h2>
                <p class="mt-1 text-xs text-slate-500">Akumulasi klasifikasi kerentanan terdeteksi pada seluruh pengujian aplikasi pemerintah.</p>
            </div>
            <a href="#" class="text-xs font-medium text-blue-600 hover:underline">Lihat OWASP Matrix &rarr;</a>
        </div>

        <ul style="margin-top:2rem; list-style:none; margin-bottom:0; padding:0; display:grid; grid-template-columns:repeat(auto-fit, minmax(340px, 1fr)); column-gap:3.5rem; row-gap:2rem;">
            @foreach ($owasp as [$name, $count, $color])
                <li>
                    <div class="flex items-center justify-between gap-3 text-xs">
                        <span class="flex min-w-0 items-center gap-2 text-slate-700">
                            <span class="h-2 w-2 shrink-0 rounded-full {{ $color }}"></span>
                            <span class="truncate">{{ $name }}</span>
                        </span>
                        <span class="shrink-0 font-semibold text-slate-800">{{ $count }} Temuan</span>
                    </div>
                    <div class="mt-1.5 h-1.5 rounded-full bg-slate-100">
                        <div class="h-1.5 rounded-full {{ $color }} bar-fill" style="--w: {{ round($count / $maxOwasp * 100) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Tiga donut chart sejajar: Uji Penetrasi | Tanggap Insiden | Status Insiden --}}
    <div style="display:grid; grid-template-columns:repeat(3, minmax(0, 1fr)); gap:1.5rem; align-items:stretch; margin-top:2rem;">

        {{-- 1. Instansi pengguna Uji Penetrasi --}}
        <section class="rounded-xl border border-slate-200 bg-white" style="display:flex; flex-direction:column; min-width:0; padding:1.75rem;" data-aos="fade-up">
            <h2 class="font-semibold text-slate-900">Layanan Uji Penetrasi</h2>
            <p class="mt-1 text-xs text-slate-500" style="min-height:2rem;">Persentase instansi pengguna berdasarkan jumlah tiket.</p>

            <div style="display:flex; justify-content:center; padding:1.5rem 0 0.5rem; flex:1;">
                <x-chart unit="tiket" :size="220" :slices="$pentestSlices" />
            </div>
        </section>

        {{-- 2. Instansi pengguna Tanggap Insiden --}}
        <section class="rounded-xl border border-slate-200 bg-white" style="display:flex; flex-direction:column; min-width:0; padding:1.75rem;" data-aos="fade-up" data-aos-delay="100">
            <h2 class="font-semibold text-slate-900">Layanan Tanggap Insiden</h2>
            <p class="mt-1 text-xs text-slate-500" style="min-height:2rem;">Persentase instansi pengguna berdasarkan jumlah tiket.</p>

            <div style="display:flex; justify-content:center; padding:1.5rem 0 0.5rem; flex:1;">
                <x-chart unit="tiket" :size="220" :slices="$incidentSlices" />
            </div>
        </section>

        {{-- 3. Status Tanggap Insiden: Ransomware vs Defacement --}}
        <section class="rounded-xl border border-slate-200 bg-white" style="display:flex; flex-direction:column; min-width:0; padding:1.75rem;" data-aos="fade-up" data-aos-delay="200">
            <h2 class="font-semibold text-slate-900">Status Tanggap Insiden</h2>
            <p class="mt-1 text-xs text-slate-500" style="min-height:2rem;">Perbandingan jenis insiden yang ditangani.</p>

            <div style="display:flex; justify-content:center; padding:1.5rem 0 0.5rem; flex:1;">
                <x-chart unit="insiden" :size="220" :slices="[
                    ['Ransomware', (int) ($incident['ransomware'] ?? 0)],
                    ['Defacement', (int) ($incident['defacement'] ?? 0)],
                ]" />
            </div>
        </section>
    </div>

    {{-- Instansi, layanan, dan temuannya --}}
    <section class="rounded-xl border border-slate-200 bg-white" style="margin-top:2rem;" data-aos="fade-up">
        <div class="flex flex-wrap items-center justify-between gap-3" style="padding:1.75rem;">
            <div>
                <h2 class="font-semibold text-slate-900">Instansi &amp; Temuan</h2>
                <p class="mt-1 text-xs text-slate-500">Layanan yang digunakan tiap instansi beserta jumlah temuannya.</p>
            </div>

            <div class="flex flex-wrap items-center gap-3" style="margin-left:auto;">
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                    <input id="instSearch" type="search" placeholder="Cari instansi atau temuan..." style="width:14rem; padding-top:.4rem; padding-bottom:.4rem; font-size:.8125rem;"
                           class="rounded-lg border border-slate-200 bg-white py-2 pl-9 pr-3 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                <select id="instFinding" aria-label="Filter temuan" style="width:11.5rem; max-width:100%; padding-top:.4rem; padding-bottom:.4rem; font-size:.8125rem;"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm text-slate-700 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                    <option value="all">Semua Temuan</option>
                    @foreach ($findingOptions as $group => $options)
                        <optgroup label="{{ $group }}">
                            @foreach ($options as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="overflow-x-auto border-t border-slate-100">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="whitespace-nowrap px-6 py-3">ID Tiket</th>
                        <th class="whitespace-nowrap px-3 py-3">Instansi / Target Aset</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Jenis Layanan</th>
                        <th class="whitespace-nowrap px-3 py-3">Temuan</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Total</th>
                        <th class="whitespace-nowrap px-6 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="instBody">
                    @foreach ($tickets as $ticket)
                        @php
                            $svcKey = $isPen($ticket) ? 'pentest' : 'incident';
                            [$svcLabel, $svcClass] = $svcStyle[$svcKey];
                            // Hanya kategori yang ada temuannya, terbanyak dulu
                            $found = collect($normFindings($ticket))->filter(fn ($n) => $n > 0)->sortDesc()->all();
                            $visibleFound = array_slice($found, 0, 4, true);
                            $hiddenFound  = array_slice($found, 4, null, true);
                            $codeNames    = array_merge($owaspNames, (array) config('incident'));
                            $itemNames    = (array) ($ticket['finding_items'] ?? []);
                            // Teks tooltip: nama kategori dan jenis temuan di dalamnya
                            $tip = fn ($code, $n) => ($codeNames[$code] ?? $code) . ' (' . $n . ' temuan)' . (! empty($itemNames[$code]) ? "\n- " . implode("\n- ", $itemNames[$code]) : '');
                            $incidentType = $ticket['incident_type'] ?? null;
                            // Total temuan dari hasil analisis. Tiket insiden yang belum dianalisis dihitung 1 (jenis yang dilaporkan).
                            $analysed   = in_array($ticket['stage'] ?? '', ['remediation', 'verification', 'closed'], true);
                            $totalFound = array_sum($found) ?: ($svcKey === 'incident' && $incidentType && ! $analysed ? 1 : 0);
                            $haystack = strtolower(($ticket['id'] ?? '') . ' ' . ($ticket['institution'] ?? '') . ' ' . ($ticket['target'] ?? '') . ' ' . implode(' ', array_keys($found)) . ' ' . $incidentType);
                        @endphp
                        <tr data-service="{{ $svcKey }}" data-findings="{{ implode(' ', \App\Support\OwaspProgress::codesForTicketArray($ticket)) }}" data-search="{{ $haystack }}" class="hover:bg-slate-50/60">
                            <td class="whitespace-nowrap px-6 py-4 align-middle font-semibold text-blue-600">{{ $ticket['id'] ?? '' }}</td>

                            <td class="min-w-[15rem] px-3 py-4 align-middle">
                                <p class="font-semibold leading-snug text-slate-900">{{ $ticket['institution'] ?? '' }}</p>
                                <p class="mt-0.5 text-xs leading-snug text-slate-500">{{ $ticket['target'] ?? '' }}</p>
                            </td>

                            <td class="whitespace-nowrap px-3 py-4 text-center align-middle">
                                <span class="inline-flex min-w-[8rem] items-center justify-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $svcClass }}">{{ $svcLabel }}</span>
                            </td>

                            <td class="px-3 py-4 align-middle" style="min-width:15rem;">
                                @if (count($found))
                                    <div style="display:flex; flex-wrap:nowrap; align-items:center; gap:.35rem;">
                                        @foreach ($visibleFound as $code => $n)
                                            <span title="{{ $tip($code, $n) }}" class="bg-slate-100 text-slate-700" style="display:inline-flex; align-items:center; gap:.3rem; white-space:nowrap; padding:.2rem .55rem; border-radius:.5rem; font-size:.6875rem; font-weight:500; cursor:default;">
                                                <b class="text-blue-600">{{ $svcKey === 'incident' ? ($codeNames[$code] ?? $code) : $code }}</b>
                                                <span class="text-slate-500">{{ $n }}</span>
                                            </span>
                                        @endforeach
                                        @if ($hiddenFound)
                                            <span title="{{ collect($hiddenFound)->map(fn ($n, $code) => $tip($code, $n))->implode("\n\n") }}" class="bg-slate-100 text-slate-500" style="white-space:nowrap; padding:.2rem .55rem; border-radius:.5rem; font-size:.6875rem; font-weight:500; cursor:default;">+{{ count($hiddenFound) }}</span>
                                        @endif
                                    </div>
                                @elseif ($svcKey === 'incident' && $incidentType && ! $analysed)
                                    <span class="bg-slate-100 text-slate-500" style="white-space:nowrap; padding:.2rem .55rem; border-radius:.5rem; font-size:.6875rem;">{{ $incidentType }} (dilaporkan)</span>
                                @else
                                    <span class="text-xs text-slate-400">Belum ada temuan</span>
                                @endif
                            </td>

                            <td class="whitespace-nowrap px-3 py-4 text-center align-middle font-semibold {{ $totalFound ? 'text-red-600' : 'text-slate-400' }}">{{ $totalFound }}</td>

                            <td class="whitespace-nowrap px-6 py-4 text-center align-middle">
                                <a href="{{ $ticket['url'] ?? '#' }}" class="btn-row btn-row--soft has-arrow" style="width:7rem;">
                                    <span>Lihat</span>
                                    <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                                </a>
                            </td>
                        </tr>
                    @endforeach

                    <tr id="instEmpty" class="hidden">
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">Tidak ada data yang cocok.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-6 py-4 text-xs text-slate-500">
            <p>Menampilkan <b id="instShown" class="text-slate-800">0</b> dari <b id="instTotal" class="text-slate-800">0</b> tiket</p>
            <div id="instPager" class="flex items-center gap-1"></div>
        </div>
    </section>

    @push('scripts')
    <script>
        (() => {
            const PER_PAGE = {{ $perPageInst }};
            const rows   = [...document.querySelectorAll('#instBody tr[data-service]')];
            const search = document.getElementById('instSearch');
            const selFinding = document.getElementById('instFinding');
            const empty  = document.getElementById('instEmpty');
            const shown  = document.getElementById('instShown');
            const total  = document.getElementById('instTotal');
            const pager  = document.getElementById('instPager');
            let page = 1;

            const matches = (r) => {
                const q = search.value.trim().toLowerCase();
                return (selFinding.value === 'all' || r.dataset.findings.split(' ').includes(selFinding.value)) &&
                       (!q || r.dataset.search.includes(q));
            };

            function btn(label, target, o = {}) {
                const b = document.createElement('button');
                b.type = 'button';
                b.innerHTML = label;
                b.className = 'w-8 h-8 rounded-md border ' +
                    (o.active ? 'border-blue-600 bg-blue-600 font-semibold text-white'
                              : 'border-slate-200 ' + (o.disabled ? 'text-slate-300' : 'hover:bg-slate-50'));
                if (o.disabled) b.disabled = true;
                else b.addEventListener('click', () => { page = target; render(); });
                return b;
            }

            function render() {
                const filtered = rows.filter(matches);
                const pages = Math.max(1, Math.ceil(filtered.length / PER_PAGE));
                page = Math.min(page, pages);
                const start = (page - 1) * PER_PAGE;
                const slice = new Set(filtered.slice(start, start + PER_PAGE));

                rows.forEach((r) => r.classList.toggle('hidden', !slice.has(r)));
                empty.classList.toggle('hidden', filtered.length > 0);
                shown.textContent = filtered.length ? (start + 1) + ' - ' + (start + slice.size) : '0';
                total.textContent = filtered.length;

                pager.innerHTML = '';
                if (pages > 1) {
                    pager.appendChild(btn('&lsaquo;', page - 1, { disabled: page === 1 }));
                    for (let i = 1; i <= pages; i++) pager.appendChild(btn(i, i, { active: i === page }));
                    pager.appendChild(btn('&rsaquo;', page + 1, { disabled: page === pages }));
                }
            }

            search.addEventListener('input', () => { page = 1; render(); });
            selFinding.addEventListener('change', () => { page = 1; render(); });
            render();
        })();
    </script>
    @endpush
</x-layouts.app>