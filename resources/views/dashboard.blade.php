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
    // Falls back to the sample data when the controller passes nothing usable.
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

    $sla = $sla ?? 68;
    $incident = $incident ?? ['ransomware' => 43, 'defacement' => 42];

    $statusStyle = [
        'open'    => ['Open', 'bg-emerald-50 text-emerald-700 ring-emerald-200'],
        'ongoing' => ['On Going', 'bg-amber-50 text-amber-700 ring-amber-200'],
        'closed'  => ['Closed', 'bg-red-50 text-red-600 ring-red-200'],
    ];
    $actionLabel = ['open' => 'Tinjau', 'ongoing' => 'Lanjutkan', 'closed' => 'Lihat'];
@endphp

<x-layouts.app title="Dashboard">
    {{-- Page header --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900">Dashboard</h1>
            <p class="mt-1 text-sm text-slate-500">Monitoring Operasi Keamanan Siber, Penilaian Kerentanan &amp; Respon Insiden</p>
        </div>
        <a href="{{ Route::has('report.download') ? route('report.download') : '#' }}"
           class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white hover:bg-blue-700">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3v12m0 0-4-4m4 4 4-4M4 21h16"/></svg>
            Unduh Laporan
        </a>
    </div>

    {{-- Stat cards --}}
    <div class="mt-6 grid grid-cols-2 xl:grid-cols-4 gap-4">
        @foreach ([
            ['Total Tiket Masuk', $stats['total'],   'bg-blue-50 text-blue-600',     'M7 3h7l5 5v13H7zM14 3v5h5'],
            ['Open',              $stats['open'],    'bg-emerald-50 text-emerald-600','M13 2 4 14h7l-1 8 9-12h-7z'],
            ['On Going',          $stats['ongoing'], 'bg-amber-50 text-amber-600',    'M12 7v5l3 2M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
            ['Closed',            $stats['closed'],  'bg-red-50 text-red-500',        'M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0ZM9 12h6'],
        ] as [$label, $value, $tone, $icon])
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between">
                    <p class="text-sm text-slate-500">{{ $label }}</p>
                    <span class="w-8 h-8 rounded-lg grid place-items-center {{ $tone }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold text-slate-900">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    {{-- OWASP + SLA --}}
    <div class="mt-6 grid grid-cols-1 xl:grid-cols-3 gap-4">
        <section class="xl:col-span-2 rounded-xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-slate-900">Distribusi Kategori OWASP Top 10</h2>
                <a href="#" class="text-xs font-medium text-blue-600 hover:underline">Lihat OWASP Matrix &rarr;</a>
            </div>
            <p class="mt-1 text-xs text-slate-500">Akumulasi klasifikasi kerentanan terdeteksi pada seluruh pengujian aplikasi pemerintah.</p>

            <ul class="mt-5 space-y-3.5">
                @foreach ($owasp as [$name, $count, $color])
                    <li>
                        <div class="flex items-center justify-between text-xs">
                            <span class="flex items-center gap-2 text-slate-700">
                                <span class="w-2 h-2 rounded-full {{ $color }}"></span>{{ $name }}
                            </span>
                            <span class="font-semibold text-slate-800">{{ $count }} Temuan</span>
                        </div>
                        <div class="mt-1.5 h-1.5 rounded-full bg-slate-100">
                            <div class="h-1.5 rounded-full {{ $color }}" style="width: {{ round($count / $maxOwasp * 100) }}%"></div>
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold text-slate-900">Status Tanggap Insiden</h2>

            {{-- Semi-circle gauge --}}
            @php $arc = 157 * $sla / 100; @endphp
            <div class="relative mx-auto mt-6 w-52">
                <svg viewBox="0 0 120 70" class="w-full">
                    <defs>
                        <linearGradient id="slaGrad" x1="0" x2="1">
                            <stop offset="0" stop-color="#10b981"/><stop offset="1" stop-color="#3b82f6"/>
                        </linearGradient>
                    </defs>
                    <path d="M10 60a50 50 0 0 1 100 0" fill="none" stroke="#e2e8f0" stroke-width="10" stroke-linecap="round"/>
                    <path d="M10 60a50 50 0 0 1 100 0" fill="none" stroke="url(#slaGrad)" stroke-width="10" stroke-linecap="round"
                          stroke-dasharray="{{ $arc }} 157"/>
                </svg>
                <div class="absolute inset-x-0 bottom-0 text-center">
                    <p class="text-3xl font-bold text-slate-900">{{ $sla }}%</p>
                    <p class="text-[11px] text-slate-500">Terselesaikan (SLA)</p>
                </div>
            </div>

            <div class="mt-6 grid grid-cols-2 gap-3">
                <div class="rounded-lg border border-red-100 bg-red-50 p-3">
                    <p class="text-xs font-medium text-red-600">Ransomware</p>
                    <p class="mt-1 text-xl font-bold text-slate-900">{{ $incident['ransomware'] }}</p>
                </div>
                <div class="rounded-lg border border-emerald-100 bg-emerald-50 p-3">
                    <p class="text-xs font-medium text-emerald-600">Defacement</p>
                    <p class="mt-1 text-xl font-bold text-slate-900">{{ $incident['defacement'] }}</p>
                </div>
            </div>
        </section>
    </div>

    {{-- Ticket list --}}
    <section class="mt-6 rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 p-6">
            <h2 class="font-semibold text-slate-900">Daftar Tiket Pengajuan</h2>
            <div class="flex items-center gap-3">
                <input id="ticketSearch" type="search" placeholder="Cari tiket, instansi, atau CVE..."
                       class="w-64 rounded-lg border border-slate-200 px-3 py-2 text-sm placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500">
                <div id="ticketTabs" class="flex rounded-lg bg-slate-100 p-1 text-xs font-medium text-slate-500">
                    @foreach (['all' => 'Semua', 'open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'] as $key => $text)
                        <button type="button" data-filter="{{ $key }}"
                                class="rounded-md px-3 py-1.5 {{ $key === 'all' ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-800' }}">{{ $text }}</button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="overflow-x-auto border-t border-slate-100">
            <table class="w-full text-left text-sm">
                <thead class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="px-6 py-3">ID Tiket</th>
                        <th class="px-3 py-3">Instansi / Target Aset</th>
                        <th class="px-3 py-3">Jenis Layanan</th>
                        <th class="px-3 py-3">Analis PIC</th>
                        <th class="px-3 py-3">Waktu Update</th>
                        <th class="px-3 py-3">Status</th>
                        <th class="px-6 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100" id="ticketBody">
                    @foreach ($tickets as $ticket)
                        @php
                            $st = $ticket['status'] ?? 'closed';
                            [$stLabel, $stClass] = $statusStyle[$st] ?? $statusStyle['closed'];
                            $isPentest = str_contains(strtolower($ticket['service'] ?? ''), 'pen');
                            $serviceLabel = $isPentest ? 'Uji Penetrasi' : 'Tanggap Insiden';
                            $svcKey = $isPentest ? 'pentest' : 'incident';

                            // Uji Penetrasi tickets open the vulnerability analysis page.
                            // The leading "#" is removed because it would cut the URL.
                            $cleanId = ltrim((string) ($ticket['id'] ?? ''), '#');
                            $actionUrl = $isPentest && $cleanId !== ''
                                ? route('analysis.show', $cleanId)
                                : (Route::has($svcKey.'.analysis') ? route($svcKey.'.analysis') : '#');

                            $analyst = $ticket['analyst'] ?? '-';
                            $initials = collect(explode(' ', $analyst))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                        @endphp
                        <tr data-status="{{ $st }}" class="hover:bg-slate-50/60">
                            <td class="px-6 py-4 font-semibold text-blue-600">{{ $ticket['id'] ?? '' }}</td>
                            <td class="px-3 py-4">
                                <p class="font-semibold text-slate-900">{{ $ticket['institution'] ?? '' }}</p>
                                <p class="text-xs text-slate-500">{{ $ticket['target'] ?? '' }}</p>
                            </td>
                            <td class="px-3 py-4">
                                <span class="inline-block rounded-full px-3 py-1 text-xs font-medium ring-1
                                    {{ $isPentest ? 'bg-blue-50 text-blue-700 ring-blue-200' : 'bg-purple-50 text-purple-700 ring-purple-200' }}">
                                    {{ $serviceLabel }}
                                </span>
                            </td>
                            <td class="px-3 py-4">
                                <span class="flex items-center gap-2 text-slate-700">
                                    <span class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 text-[11px] font-semibold grid place-items-center">{{ $initials }}</span>
                                    {{ $analyst }}
                                </span>
                            </td>
                            <td class="px-3 py-4 text-slate-500">{{ $ticket['updated'] ?? '' }}</td>
                            <td class="px-3 py-4">
                                <span class="inline-block rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $stClass }}">{{ $stLabel }}</span>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <a href="{{ $actionUrl }}" class="inline-block rounded-md bg-blue-600 px-4 py-1.5 text-xs font-semibold text-white hover:bg-blue-700">
                                    {{ $actionLabel[$st] ?? 'Lihat' }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between border-t border-slate-100 px-6 py-4 text-xs text-slate-500">
            <p>Menampilkan <b class="text-slate-800">{{ count($tickets) ? '1 - ' . count($tickets) : '0' }}</b> dari <b class="text-slate-800">{{ $stats['total'] }}</b> tiket kerentanan</p>
            <div class="flex items-center gap-1">
                <button class="w-8 h-8 rounded-md border border-slate-200 text-slate-400">&lsaquo;</button>
                <button class="w-8 h-8 rounded-md bg-blue-600 font-semibold text-white">1</button>
                <button class="w-8 h-8 rounded-md border border-slate-200">2</button>
                <button class="w-8 h-8 rounded-md border border-slate-200">3</button>
                <span class="px-1">...</span>
                <button class="w-8 h-8 rounded-md border border-slate-200">25</button>
                <button class="w-8 h-8 rounded-md border border-slate-200 text-slate-400">&rsaquo;</button>
            </div>
        </div>
    </section>

    @push('scripts')
    <script>
        (() => {
            const rows = [...document.querySelectorAll('#ticketBody tr')];
            const tabs = [...document.querySelectorAll('#ticketTabs button')];
            const search = document.getElementById('ticketSearch');
            if (!search) return;
            let filter = 'all';

            function apply() {
                const q = search.value.trim().toLowerCase();
                rows.forEach(r => {
                    const okStatus = filter === 'all' || r.dataset.status === filter;
                    const okText = !q || r.textContent.toLowerCase().includes(q);
                    r.classList.toggle('hidden', !(okStatus && okText));
                });
            }
            tabs.forEach(t => t.addEventListener('click', () => {
                filter = t.dataset.filter;
                tabs.forEach(x => x.className = 'rounded-md px-3 py-1.5 hover:text-slate-800');
                t.className = 'rounded-md px-3 py-1.5 bg-white text-slate-900 shadow-sm';
                apply();
            }));
            search.addEventListener('input', apply);
        })();
    </script>
    @endpush
</x-layouts.app>