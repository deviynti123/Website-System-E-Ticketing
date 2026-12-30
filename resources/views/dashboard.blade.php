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

    // Ringkasan status temuan seluruh kategori OWASP (warna sama dengan bar di atas)
    $statusTotals = collect($owaspStatus ?? [])->reduce(fn ($carry, $row) => [
        'open' => $carry['open'] + $row['open'],
        'partial' => $carry['partial'] + $row['partial'],
        'close' => $carry['close'] + $row['close'],
    ], ['open' => 0, 'partial' => 0, 'close' => 0]);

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
    <style>
        .cf-trigger{display:inline-flex;align-items:center;gap:.4rem;padding:.2rem .35rem;margin:-.2rem -.35rem;border:0;border-radius:.4rem;background:transparent;color:inherit;font:inherit;letter-spacing:inherit;text-transform:inherit;cursor:pointer;transition:background-color .15s ease,color .15s ease}
        .cf-trigger:hover{background:#e2e8f0;color:#334155}
        .cf-ic{display:inline-grid;place-items:center;width:1.25rem;height:1.25rem;border-radius:.3rem;opacity:.6}
        .cf-trigger.is-on{color:#1d4ed8}
        .cf-trigger.is-on .cf-ic{background:#dbeafe;opacity:1}
        .cf-pop{position:fixed;z-index:80;width:15.5rem;padding:.6rem;background:#fff;border:1px solid #e2e8f0;border-radius:.8rem;box-shadow:0 18px 38px -14px rgba(15,23,42,.3);color:#334155;text-transform:none;letter-spacing:normal;font-weight:400}
        .cf-pop input[type=search]{width:100%;padding:.4rem .6rem;border:1px solid #e2e8f0;border-radius:.5rem;font-size:.8125rem;margin-bottom:.4rem}
        .cf-list{max-height:min(14rem, 40vh);overflow:auto;margin:0;padding:0;list-style:none}
        .cf-row{display:flex;align-items:center;gap:.55rem;padding:.35rem .4rem;border-radius:.45rem;font-size:.8125rem;cursor:pointer}
        .cf-row:hover{background:#f1f5f9}
        .cf-row span.n{margin-left:auto;font-size:.6875rem;color:#94a3b8}
        .cf-foot{display:flex;justify-content:space-between;align-items:center;margin-top:.4rem;padding-top:.45rem;border-top:1px solid #f1f5f9;font-size:.75rem}
        .cf-foot button{border:0;background:none;color:#2563eb;cursor:pointer;font-size:.75rem;font-weight:600}
        html.dark .cf-trigger:hover{background:#1e293b;color:#e2e8f0}
        html.dark .cf-trigger.is-on{color:#93c5fd}
        html.dark .cf-trigger.is-on .cf-ic{background:rgba(59,130,246,.25)}
        html.dark .cf-pop{background:#111827;border-color:#1f2a3d;color:#e2e8f0}
        html.dark .cf-pop input[type=search]{background:#0f172a;border-color:#1f2a3d;color:#e2e8f0}
        html.dark .cf-row:hover{background:#1e293b}
        html.dark .cf-foot{border-color:#1a2436}
    </style>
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

    {{-- Ketua piket: pengingat tiket yang menunggu penugasan --}}
    @if (($waitingAssignment ?? 0) > 0)
        <a href="{{ route('team-assignment.index') }}" class="mt-4 flex items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800 hover:bg-blue-100">
            <span><b>{{ $waitingAssignment }}</b> tiket menunggu penugasan tim.</span>
            <span class="font-semibold">Tugaskan sekarang &rarr;</span>
        </a>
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
                    @php
                        $st = ($owaspStatus ?? [])[strstr($name, ':', true) ?: $name] ?? null;
                        $stTotal = $st ? array_sum($st) : 0;
                    @endphp
                    <div class="mt-1.5 h-1.5 rounded-full bg-slate-100">
                        @if ($stTotal > 0)
                            {{-- Satu bar dibagi menurut status temuan: open, partially open, close --}}
                            <div class="h-1.5 bar-fill" style="--w: {{ round($count / $maxOwasp * 100) }}%; display:flex; overflow:hidden; border-radius:9999px;">
                                <span style="width:{{ $st['open'] / $stTotal * 100 }}%; background:#f97316;"></span>
                                <span style="width:{{ $st['partial'] / $stTotal * 100 }}%; background:#fbbf24;"></span>
                                <span style="width:{{ $st['close'] / $stTotal * 100 }}%; background:#10b981;"></span>
                            </div>
                        @else
                            <div class="h-1.5 rounded-full {{ $color }} bar-fill" style="--w: {{ round($count / $maxOwasp * 100) }}%"></div>
                        @endif
                    </div>
                    @if ($stTotal > 0)
                        <p class="mt-1.5 text-[11px] text-slate-500" style="display:flex; gap:.9rem; flex-wrap:wrap;">
                            <span><span style="color:#f97316;">●</span> Open {{ $st['open'] }}</span>
                            <span><span style="color:#fbbf24;">●</span> Partially open {{ $st['partial'] }}</span>
                            <span><span style="color:#10b981;">●</span> Close {{ $st['close'] }}</span>
                        </p>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Tiga donut chart sejajar: Uji Penetrasi | Tanggap Insiden | Status Insiden --}}
    <div style="display:grid; grid-template-columns:repeat(4, minmax(0, 1fr)); gap:1.5rem; align-items:stretch; margin-top:2rem;">

        {{-- 0. Status temuan OWASP: open / partially open / close --}}
        <section class="rounded-xl border border-slate-200 bg-white" style="display:flex; flex-direction:column; min-width:0; padding:1.75rem;" data-aos="fade-up">
            <h2 class="font-semibold text-slate-900">Status Temuan OWASP</h2>
            <p class="mt-1 text-xs text-slate-500" style="min-height:2rem;">Temuan yang masih open, partially open, dan sudah close.</p>

            <div style="display:flex; justify-content:center; padding:1.5rem 0 0.5rem; flex:1;">
                <x-chart unit="temuan" :size="220" :slices="[
                    ['Open', $statusTotals['open'], '#f97316'],
                    ['Partially open', $statusTotals['partial'], '#fbbf24'],
                    ['Close', $statusTotals['close'], '#10b981'],
                ]" />
            </div>
        </section>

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

    {{-- Status tiket per instansi: open / on going / closed --}}
    @php
        $instStatus = collect($institutionStatus ?? []);
        $maxInst = max(1, (int) $instStatus->max('total'));
        $instLegend = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'];
    @endphp
    <style>
        .ist { --ist-open:#10b981; --ist-ongoing:#f59e0b; --ist-closed:#ef4444; --ist-track:#f1f5f9; --ist-ink:#0f172a; --ist-ink2:#64748b; }
        html.dark .ist { --ist-open:#34d399; --ist-ongoing:#fbbf24; --ist-closed:#f87171; --ist-track:#1e293b; --ist-ink:#e2e8f0; --ist-ink2:#94a3b8; }
        .ist-legend { display:flex; flex-wrap:wrap; gap:.4rem 1.1rem; font-size:.75rem; color:var(--ist-ink2); }
        .ist-legend i { display:inline-block; width:.6rem; height:.6rem; border-radius:9999px; margin-right:.4rem; vertical-align:baseline; }
        .ist-list { list-style:none; margin:1.75rem 0 0; padding:0; display:flex; flex-direction:column; gap:1.1rem; }
        .ist-row { display:grid; grid-template-columns:minmax(0, 15rem) minmax(0, 1fr) 3rem; align-items:center; gap:1.25rem; }
        .ist-name { min-width:0; }
        .ist-name b { display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; font-size:.8125rem; font-weight:600; color:var(--ist-ink); }
        .ist-name small { display:block; margin-top:.1rem; font-size:.6875rem; color:var(--ist-ink2); }
        .ist-track { height:.75rem; border-radius:9999px; background:var(--ist-track); overflow:hidden; }
        .ist-bar { display:flex; height:100%; gap:2px; border-radius:9999px; overflow:hidden; }
        .ist-seg { min-width:.35rem; }
        .ist-seg--open { background:var(--ist-open); }
        .ist-seg--ongoing { background:var(--ist-ongoing); }
        .ist-seg--closed { background:var(--ist-closed); }
        .ist-total { text-align:right; font-size:.875rem; font-weight:700; color:var(--ist-ink); font-variant-numeric:tabular-nums; }
        @media (max-width: 640px) { .ist-row { grid-template-columns:minmax(0, 1fr) 2.5rem; } .ist-track { grid-column:1 / -1; order:3; } }
    </style>
    <section class="ist rounded-xl border border-slate-200 bg-white" style="margin-top:2rem; padding:2rem;" data-aos="fade-up" id="institutionStatus">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-semibold text-slate-900">Status Tiket per Instansi</h2>
                <p class="mt-1 text-xs text-slate-500">Jumlah tiket open, on going, dan closed pada tiap instansi{{ $instStatus->isNotEmpty() ? ' (maksimal 8 instansi dengan tiket terbanyak)' : '' }}.</p>
            </div>
            <div class="ist-legend" aria-hidden="true">
                @foreach ($instLegend as $key => $text)
                    <span><i style="background:var(--ist-{{ $key }})"></i>{{ $text }}</span>
                @endforeach
            </div>
        </div>

        @if ($instStatus->isEmpty())
            <p class="text-sm text-slate-500" style="margin-top:1.5rem; text-align:center;">Belum ada tiket yang terkait dengan instansi.</p>
        @else
            <ul class="ist-list">
                @foreach ($instStatus as $row)
                    <li class="ist-row">
                        <div class="ist-name">
                            <b title="{{ $row['name'] }}">{{ $row['name'] }}</b>
                            <small>{{ $row['code'] }} · {{ $row['open'] }} open · {{ $row['ongoing'] }} on going · {{ $row['closed'] }} closed</small>
                        </div>
                        <div class="ist-track" role="img" aria-label="{{ $row['name'] }}: {{ $row['open'] }} open, {{ $row['ongoing'] }} on going, {{ $row['closed'] }} closed">
                            <div class="ist-bar" style="width: {{ round($row['total'] / $maxInst * 100) }}%;">
                                @foreach ($instLegend as $key => $text)
                                    @if ($row[$key] > 0)
                                        <span class="ist-seg ist-seg--{{ $key }}" style="flex: {{ $row[$key] }} 1 0;" title="{{ $text }}: {{ $row[$key] }}"></span>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                        <span class="ist-total" title="Total tiket">{{ $row['total'] }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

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

                <button type="button" id="instResetAll" style="display:none; border:0; background:none; color:#2563eb; font-size:.8125rem; font-weight:600; cursor:pointer;">Hapus semua filter</button>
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

                {{-- Klik tombol: pilih berkas dari komputer, lalu otomatis dibaca dan dibuka di halaman pratinjau --}}
                @if (auth()->user()->canSubmitTickets())
                <form method="POST" action="{{ route('ticket-import.preview') }}" enctype="multipart/form-data" id="importQuick" style="margin:0;">
                    @csrf
                    <input type="file" name="file" id="importQuickFile" accept=".xlsx,.csv,.txt" style="display:none;"
                           onchange="if (this.files.length) { document.getElementById('importQuickBtn').disabled = true; document.getElementById('importQuickLabel').textContent = 'Membaca berkas...'; this.form.submit(); }">
                    <button type="button" id="importQuickBtn" class="btn-ghost" style="padding:.4rem .9rem; font-size:.8125rem;" title="Buat tiket dan temuan dari file Excel"
                            onclick="document.getElementById('importQuickFile').click()">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 16V4M8 8l4-4 4 4M4 20h16"/></svg>
                        <span id="importQuickLabel">Impor Excel</span>
                    </button>
                </form>
                @endif
            </div>
        </div>

        @if ($errors->has('file'))
            <div class="border-t border-slate-100 bg-red-50 text-sm text-red-700" style="padding:.75rem 1.75rem;">{{ $errors->first('file') }}</div>
        @endif

        @if ($importPreview)
            @php $ps = $importPreview['summary']; @endphp
            <div class="border-t border-blue-100 bg-blue-50/60" style="padding:.9rem 1.75rem; display:flex; flex-wrap:wrap; align-items:center; gap:.75rem;">
                <div style="margin-right:auto; min-width:0;">
                    <p class="text-sm font-semibold text-slate-900">Pratinjau impor: {{ $importPreview['file_name'] }}</p>
                    <p class="text-xs text-slate-600">{{ $ps['ok'] }} tiket siap, {{ $ps['findings'] }} temuan{{ '' }}@if ($ps['error'] > 0)<span class="text-red-600">, {{ $ps['error'] }} tiket error (dilewati)</span>@endif. Baris biru di bawah belum disimpan.</p>
                </div>
                <form method="POST" action="{{ route('ticket-import.cancel') }}" style="margin:0;">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-ghost" style="padding:.4rem .9rem; font-size:.8125rem;">Batal</button>
                </form>
                <form method="POST" action="{{ route('ticket-import.store') }}" style="margin:0;">
                    @csrf
                    <button type="submit" class="btn-cta" style="padding:.45rem 1.1rem; font-size:.8125rem;" @disabled($ps['ok'] === 0)>Simpan {{ $ps['ok'] }} tiket</button>
                </form>
            </div>
        @endif

        <div class="overflow-x-auto border-t border-slate-100">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50/60 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                    <tr>
                        <th class="whitespace-nowrap px-6 py-3">ID Tiket</th>
                        <th class="whitespace-nowrap px-3 py-3"><button type="button" class="cf-trigger" data-cf="institution" aria-haspopup="true">Instansi / Target Aset <span class="cf-ic"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 4h18l-7 8.5V19l-4 2v-8.5z"/></svg></span></button></th>
                        <th class="whitespace-nowrap px-3 py-3 text-center"><button type="button" class="cf-trigger" data-cf="service" aria-haspopup="true">Jenis Layanan <span class="cf-ic"><svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 4h18l-7 8.5V19l-4 2v-8.5z"/></svg></span></button></th>
                        <th class="whitespace-nowrap px-3 py-3">Temuan</th>
                        <th class="whitespace-nowrap px-3 py-3 text-center">Total</th>
                        <th class="whitespace-nowrap px-6 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                @if ($importPreview)
                    <tbody id="importPreviewBody" style="background:#eff6ff;">
                        @foreach ($importPreview['tickets'] as $pt)
                            @php
                                $pSvc = $pt['service'] === 'incident' ? 'incident' : 'pentest';
                                [$pLabel, $pClass] = $svcStyle[$pSvc];
                                $pFound = collect($pt['findings'])->groupBy('category')->map->count()->sortDesc();
                                $pNames = array_merge($owaspNames, (array) config('incident'));
                            @endphp
                            <tr style="border-top:1px solid #dbeafe;">
                                <td class="whitespace-nowrap px-6 py-4 align-middle text-xs font-semibold text-blue-500">Baru</td>
                                <td class="px-3 py-4 align-middle" style="min-width:11rem;">
                                    <p class="font-semibold leading-snug text-slate-900">{{ $pt['institution'] ?: '-' }}</p>
                                    <p class="mt-0.5 text-xs leading-snug text-slate-500">Baris {{ implode(', ', $pt['lines']) }}</p>
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-center align-middle">
                                    @if ($pt['service'])
                                        <span class="inline-flex min-w-[7rem] items-center justify-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $pClass }}">{{ $pLabel }}</span>
                                    @else
                                        <span class="text-xs text-red-600">{{ $pt['service_label'] ?: '-' }}</span>
                                    @endif
                                </td>
                                <td class="px-3 py-4 align-middle" style="min-width:12rem;">
                                    @if ($pFound->isNotEmpty())
                                        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:.35rem;">
                                            @foreach ($pFound as $code => $n)
                                                <span class="bg-white text-slate-700" style="display:inline-flex; align-items:center; gap:.3rem; white-space:nowrap; padding:.2rem .55rem; border-radius:.5rem; font-size:.6875rem; font-weight:500;">
                                                    <b class="text-blue-600">{{ $pSvc === 'incident' ? ($pNames[$code] ?? $code) : $code }}</b>
                                                    <span class="text-slate-500">{{ $n }}</span>
                                                </span>
                                            @endforeach
                                        </div>
                                    @else
                                        <span class="text-xs text-slate-400">Belum ada temuan</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-3 py-4 text-center align-middle font-semibold {{ $pFound->sum() ? 'text-red-600' : 'text-slate-400' }}">{{ $pFound->sum() }}</td>
                                <td class="px-6 py-4 text-center align-middle" style="max-width:14rem;">
                                    @if ($pt['status'] === 'ok')
                                        <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200">Siap disimpan</span>
                                    @else
                                        <span class="rounded-full bg-red-50 px-3 py-1 text-xs font-semibold text-red-600 ring-1 ring-red-200">Error</span>
                                        @foreach ($pt['errors'] as $err)
                                            <p class="mt-1 text-[11px] leading-snug text-red-600">{{ $err }}</p>
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                @endif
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
                            $haystack = strtolower(($ticket['id'] ?? '') . ' ' . ($ticket['institution'] ?? '') . ' ' . ($ticket['institution_code'] ?? '') . ' ' . ($ticket['target'] ?? '') . ' ' . implode(' ', array_keys($found)) . ' ' . $incidentType);
                        @endphp
                        <tr data-service="{{ $svcKey }}" data-institution="{{ $ticket['institution'] ?? '' }}" data-findings="{{ implode(' ', \App\Support\OwaspProgress::codesForTicketArray($ticket)) }}" data-search="{{ $haystack }}" class="hover:bg-slate-50/60">
                            <td class="whitespace-nowrap px-6 py-4 align-middle font-semibold text-blue-600">{{ $ticket['id'] ?? '' }}</td>

                            <td class="px-3 py-4 align-middle" style="min-width:11rem;">
                                <p class="font-semibold leading-snug text-slate-900">{{ $ticket['institution'] ?? '' }}</p>
                                @if (! empty($ticket['institution_code']))
                                    <p class="mt-0.5 font-mono text-[11px] leading-snug text-slate-400">{{ $ticket['institution_code'] }}</p>
                                @endif
                                <p class="mt-0.5 text-xs leading-snug text-slate-500">{{ $ticket['target'] ?? '' }}</p>
                            </td>

                            <td class="whitespace-nowrap px-3 py-4 text-center align-middle">
                                <span class="inline-flex min-w-[7rem] items-center justify-center whitespace-nowrap rounded-full px-3 py-1 text-xs font-medium ring-1 {{ $svcClass }}">{{ $svcLabel }}</span>
                            </td>

                            <td class="px-3 py-4 align-middle" style="min-width:12rem;">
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
                                @if (! empty($ticket['url']))
                                    <a href="{{ $ticket['url'] }}" class="btn-row btn-row--soft has-arrow" style="width:6.25rem;">
                                        <span>Lihat</span>
                                        <span class="ico"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                                    </a>
                                @else
                                    <span class="text-slate-300" title="Tiket ini dikerjakan oleh tim pelaksana">&mdash;</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach

                    <tr id="instEmpty" class="hidden">
                        <td colspan="6" class="px-6 py-10 text-center text-sm text-slate-400">
                            <span id="instEmptyMsg">Tidak ada data yang cocok.</span>
                            <button type="button" id="instEmptyReset" class="btn-ghost" style="display:none; margin:.9rem auto 0; padding:.4rem 1rem; font-size:.8125rem;">Hapus semua filter</button>
                        </td>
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

            // ---------- Filter kolom ala Excel (Instansi dan Jenis Layanan) ----------
            const SERVICE_LABEL = { pentest: 'Uji Penetrasi', incident: 'Tanggap Insiden' };
            const colKey = { institution: (r) => r.dataset.institution, service: (r) => r.dataset.service };
            const colLabel = { institution: (v) => v, service: (v) => SERVICE_LABEL[v] || v };
            const colSel = { institution: null, service: null };   // null = semua nilai

            const matches = (r) => {
                const q = search.value.trim().toLowerCase();
                return (colSel.institution === null || colSel.institution.has(r.dataset.institution)) &&
                       (colSel.service === null || colSel.service.has(r.dataset.service)) &&
                       (selFinding.value === 'all' || r.dataset.findings.split(' ').includes(selFinding.value)) &&
                       (!q || r.dataset.search.includes(q));
            };

            let pop = null, popCol = null, popTrigger = null;
            const triggers = [...document.querySelectorAll('[data-cf]')];
            const resetAllBtn = document.getElementById('instResetAll');
            const emptyReset = document.getElementById('instEmptyReset');
            const emptyMsg = document.getElementById('instEmptyMsg');
            const anyFilter = () => colSel.institution !== null || colSel.service !== null || selFinding.value !== 'all' || search.value.trim() !== '';
            const colFilterOn = () => colSel.institution !== null || colSel.service !== null;
            const markTriggers = () => {
                triggers.forEach((t) => t.classList.toggle('is-on', colSel[t.dataset.cf] !== null));
                resetAllBtn.style.display = anyFilter() ? '' : 'none';
            };
            function clearAll() {
                colSel.institution = null; colSel.service = null;
                selFinding.value = 'all'; search.value = '';
                closePop(); markTriggers(); page = 1; render();
            }
            resetAllBtn.addEventListener('click', clearAll);
            emptyReset.addEventListener('click', clearAll);
            // dipakai saat kotak pencarian atau dropdown temuan berubah
            [search, selFinding].forEach((el) => el.addEventListener('input', markTriggers));
            selFinding.addEventListener('change', markTriggers);

            function closePop() { if (pop) { pop.remove(); pop = null; popCol = null; popTrigger = null; } }

            function placePop() {
                if (!pop || !popTrigger) return;
                const r = popTrigger.getBoundingClientRect();
                if (r.bottom < 0 || r.top > window.innerHeight) { closePop(); return; }   // header keluar layar
                const h = pop.offsetHeight, below = r.bottom + 6, above = r.top - 6 - h;
                // muat di bawah header; kalau tidak, naik ke atas; kalau tetap tidak, geser agar seluruhnya terlihat
                const top = below + h <= window.innerHeight - 8 ? below : (above >= 8 ? above : Math.max(8, window.innerHeight - h - 8));
                pop.style.left = Math.max(8, Math.min(r.left, window.innerWidth - pop.offsetWidth - 8)) + 'px';
                pop.style.top = top + 'px';
            }

            function openPop(trigger) {
                const col = trigger.dataset.cf;
                if (popCol === col) { closePop(); return; }
                closePop();
                popCol = col;
                popTrigger = trigger;

                // nilai unik beserta jumlah baris
                const other = col === 'institution' ? 'service' : 'institution';
                const q0 = search.value.trim().toLowerCase();
                const counts = new Map();   // jumlah baris yang masih lolos filter lain (0 = pasti kosong jika dipilih)
                rows.forEach((r) => {
                    const v = colKey[col](r);
                    if (!counts.has(v)) counts.set(v, 0);
                    const pass = (colSel[other] === null || colSel[other].has(colKey[other](r))) &&
                                 (selFinding.value === 'all' || r.dataset.findings.split(' ').includes(selFinding.value)) &&
                                 (!q0 || r.dataset.search.includes(q0));
                    if (pass) counts.set(v, counts.get(v) + 1);
                });
                const values = [...counts.keys()]
                    .filter((v) => counts.get(v) > 0 || (colSel[col] !== null && colSel[col].has(v)))
                    .sort((a, b) => colLabel[col](a).localeCompare(colLabel[col](b), 'id'));

                pop = document.createElement('div');
                pop.className = 'cf-pop';
                pop.innerHTML = (values.length > 6 ? '<input type="search" placeholder="Cari...">' : '') +
                    '<label class="cf-row"><input type="checkbox" data-all> <b>Pilih semua</b></label><ul class="cf-list"></ul>' +
                    '<div class="cf-foot"><span data-info></span><button type="button" data-clear>Hapus filter</button></div>';
                const list = pop.querySelector('.cf-list');
                const all = pop.querySelector('[data-all]');
                const info = pop.querySelector('[data-info]');

                const isChecked = (v) => colSel[col] === null || colSel[col].has(v);
                values.forEach((v) => {
                    const li = document.createElement('li');
                    const lab = document.createElement('label');
                    lab.className = 'cf-row';
                    lab.dataset.text = colLabel[col](v).toLowerCase();
                    const cb = document.createElement('input');
                    cb.type = 'checkbox'; cb.value = v; cb.checked = isChecked(v);
                    const t = document.createElement('span');
                    t.textContent = colLabel[col](v);          // teks dari data: pakai textContent
                    const n = document.createElement('span');
                    n.className = 'n'; n.textContent = counts.get(v);
                    if (counts.get(v) === 0) { n.style.color = '#dc2626'; n.title = 'Tidak ada tiket dengan filter lain yang sedang aktif'; }
                    lab.append(cb, t, n); li.appendChild(lab); list.appendChild(li);
                });

                const sync = () => {
                    const boxes = [...list.querySelectorAll('input')];
                    const on = boxes.filter((b) => b.checked).map((b) => b.value);
                    all.checked = on.length === boxes.length;
                    all.indeterminate = on.length > 0 && on.length < boxes.length;
                    // tidak ada yang dicentang = tidak memfilter (tampil semua), supaya pengguna bisa melepas semua lalu memilih satu
                    colSel[col] = (on.length === boxes.length || on.length === 0) ? null : new Set(on);
                    info.textContent = on.length === 0 ? 'Tidak ada yang dipilih (tampil semua)' : (colSel[col] === null ? 'Semua' : on.length + ' dipilih');
                    markTriggers(); page = 1; render();
                };
                list.addEventListener('change', sync);
                all.addEventListener('change', () => { list.querySelectorAll('input').forEach((b) => (b.checked = all.checked)); sync(); });
                pop.querySelector('[data-clear]').addEventListener('click', () => { list.querySelectorAll('input').forEach((b) => (b.checked = true)); sync(); });
                const q = pop.querySelector('input[type=search]');
                if (q) q.addEventListener('input', () => list.querySelectorAll('.cf-row').forEach((l) => { l.parentElement.style.display = l.dataset.text.includes(q.value.trim().toLowerCase()) ? '' : 'none'; }));

                document.body.appendChild(pop);
                placePop();
                all.checked = colSel[col] === null; info.textContent = colSel[col] === null ? 'Semua' : colSel[col].size + ' dipilih';
                if (colSel[col] !== null) { all.indeterminate = true; all.checked = false; }
            }

            triggers.forEach((t) => t.addEventListener('click', (e) => { e.stopPropagation(); openPop(t); }));
            document.addEventListener('click', (e) => { if (pop && !pop.contains(e.target)) closePop(); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closePop(); });
            window.addEventListener('scroll', (e) => { if (pop && !pop.contains(e.target)) placePop(); }, true);
            window.addEventListener('resize', closePop);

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
                if (filtered.length === 0) {
                    const active = anyFilter();
                    emptyMsg.textContent = active ? 'Tidak ada tiket yang cocok dengan filter yang sedang aktif.' : 'Tidak ada data yang cocok.';
                    emptyReset.style.display = active ? 'flex' : 'none';
                }
                markTriggers();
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