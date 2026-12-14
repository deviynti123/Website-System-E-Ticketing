@php
    $link = fn (?string $name, array $params = []) => $name && Route::has($name) ? route($name, $params) : '#';
    $active = fn (?string $pattern) => $pattern && request()->routeIs($pattern);

    // Layanan yang sedang dibuka: dari halaman daftar (list.*), ?service=..., tiket di URL, atau sesi form pengajuan.
    $ticketCode = request()->route('ticket');
    $routeName  = request()->route()?->getName() ?? '';
    $currentService = (str_starts_with($routeName, 'list.') ? substr($routeName, 5) : null)
        ?? request('service')
        ?? ($ticketCode ? \App\Models\Ticket::byCode($ticketCode)->value('service_type') : null)
        ?? session('ticket_service', 'pentest');

    $me = auth()->user();

    // Tiket pertama milik pelaksana di tiap tahap kerja, supaya menu langsung membuka tiketnya.
    $myTicketCode = fn (array $stages) => $me?->hasRole(\App\Models\User::ROLE_PELAKSANA)
        ? $me->assignedTickets()->whereIn('stage', $stages)->orderBy('tickets.created_at')->value('tickets.code')
        : null;
    $analysisCode = $myTicketCode([\App\Models\Ticket::STAGE_ASSIGNED, \App\Models\Ticket::STAGE_ANALYSIS]);
    $remediationCode = $myTicketCode([\App\Models\Ticket::STAGE_REMEDIATION, \App\Models\Ticket::STAGE_VERIFICATION]);
    $remediationRoute = ($me && $remediationCode && \App\Models\Ticket::byCode($remediationCode)->value('stage') === \App\Models\Ticket::STAGE_VERIFICATION) ? 'remediation.result' : 'remediation.show';

    // Path ikon (gaya sama dengan Dashboard/Monitoring: stroke 2, 24x24)
    $icons = [
        'submit'   => 'M12 5v14M5 12h14',
        'import'   => 'M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2',
        'list'     => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
        'assign'   => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
        'analysis' => 'M11 19a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM21 21l-4.3-4.3M11 8v3l2 2',
        'fix'      => 'M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z',
    ];

    // Item segmen: [label, ikon, route, parameter, pola route aktif, service (opsional, untuk membedakan item satu route), badge]
    $item = fn (string $label, string $icon, string $route, array $params = [], ?string $pattern = null, ?string $service = null, int $badge = 0) =>
        compact('label', 'icon', 'route', 'params', 'pattern', 'service', 'badge');

    // Item bergabung yang bisa dibuka ke dua layanan (Uji Penetrasi / Tanggap Insiden)
    $serviceGroup = fn (string $label, string $icon, array $children) => [
        'label' => $label, 'icon' => $icon, 'children' => $children, 'badge' => 0,
    ];

    $submitItem = $serviceGroup('Pengajuan Tiket', 'submit', [
        $item('Uji Penetrasi', 'submit', 'tickets.create', ['service' => 'pentest'], 'tickets.*', 'pentest'),
        $item('Tanggap Insiden', 'submit', 'tickets.create', ['service' => 'incident'], 'tickets.*', 'incident'),
    ]);
    $listItem = $serviceGroup('Daftar Tiket', 'list', [
        $item('Uji Penetrasi', 'list', 'list.pentest', [], 'list.pentest'),
        $item('Tanggap Insiden', 'list', 'list.incident', [], 'list.incident'),
    ]);
    $importItem = $item('Impor Tiket Excel', 'import', 'ticket-import.index', [], 'ticket-import.*');

    $waiting = $me?->canAssignTeam() ? \App\Models\Ticket::where('stage', \App\Models\Ticket::STAGE_SUBMITTED)->count() : 0;

    // Segmen per role. Admin melihat segmen Admin (paling atas) lalu segmen role lain untuk pengecekan.
    $segments = array_values(array_filter([
        $me?->hasRole(\App\Models\User::ROLE_ADMIN) ? ['title' => 'Admin', 'items' => [$listItem, $importItem]] : null,
        $me?->canSubmitTickets() ? ['title' => 'Tim Piket', 'items' => [$submitItem, $importItem, $listItem]] : null,
        $me?->canAssignTeam() ? ['title' => 'Ketua Piket', 'items' => [
            $item('Penugasan Tim', 'assign', 'team-assignment.index', [], 'team-assignment.*', null, $waiting),
            $listItem,
        ]] : null,
        $me?->hasRole(\App\Models\User::ROLE_PELAKSANA, \App\Models\User::ROLE_ADMIN) ? ['title' => 'Pelaksana', 'items' => [
            $listItem,
            $item('Analisis Kerentanan', 'analysis', 'analysis.show', array_filter(['ticket' => $analysisCode]), 'analysis.*'),
            $item('Perbaikan & Verifikasi', 'fix', $remediationRoute, array_filter(['ticket' => $remediationCode]), 'remediation.*'),
        ]] : null,
    ]));

    $isItemActive = function (array $i) use ($active, $currentService, &$isItemActive): bool {
        if (isset($i['children'])) {
            return collect($i['children'])->contains(fn ($c) => $isItemActive($c));
        }

        if (! $active($i['pattern'])) {
            return false;
        }

        return $i['service'] === null || $i['service'] === $currentService;
    };
@endphp

<aside class="sidebar shrink-0 overflow-hidden bg-white border-r border-slate-200 flex flex-col sticky top-0 h-screen">

    {{-- Brand --}}
    <div class="sb-brand px-5 h-16 flex items-center gap-3 border-b border-slate-100">
        <div class="sb-logo w-9 h-9 shrink-0 rounded-lg bg-blue-600 grid place-items-center text-white">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3 4 7v5c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg>
        </div>

        <div class="sb-brand-text min-w-0 leading-tight">
            <p class="font-bold text-slate-900">CSIRT</p>
        </div>

        {{-- Buka / tutup sidebar (ditangani resources/js/sidebar.js) --}}
        <button type="button" data-sidebar-toggle title="Buka atau tutup menu" aria-label="Buka atau tutup menu"
                class="sb-toggle ml-auto w-9 h-9 shrink-0 grid place-items-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>

    {{-- Navigation --}}
    <nav class="flex-1 overflow-y-auto overflow-x-hidden p-3 space-y-1 text-sm">

        {{-- Dashboard --}}
        <a href="{{ $link('dashboard') }}"
           title="Dashboard"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z"/>
            </svg>

            <span class="sb-label">Dashboard</span>
        </a>

        {{-- Segmen per role: judul role, lalu daftar item langsung --}}
        @foreach ($segments as $segment)
            @php $segmentHasActive = collect($segment['items'])->contains(fn ($i) => $isItemActive($i)); @endphp
            <div class="mt-2 border-t border-slate-100 pt-3" data-segment="{{ \Illuminate\Support\Str::slug($segment['title']) }}">
                {{-- Judul segmen: klik untuk membuka / menutup daftar item (ditangani resources/js/sidebar.js) --}}
                <button type="button" data-segment-toggle aria-expanded="true"
                        class="sb-seg-head flex w-full items-center justify-between px-3 pb-1 text-left">
                    <span class="sb-label text-[10px] font-semibold uppercase tracking-wider text-slate-400">{{ $segment['title'] }}</span>
                    <svg class="sb-label sb-seg-chev h-3.5 w-3.5 text-slate-400 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>

                <div class="sb-seg-body space-y-1" @if ($segmentHasActive) data-has-active @endif>
                    @foreach ($segment['items'] as $i)
                        @if (isset($i['children']))
                            {{-- Item bergabung: dropdown ke dua layanan --}}
                            <details class="group" @if ($isItemActive($i)) open @endif>
                                <summary title="{{ $i['label'] }}"
                                         class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 cursor-pointer list-none font-medium {{ $isItemActive($i) ? 'text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">
                                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                        <path d="{{ $icons[$i['icon']] }}"/>
                                    </svg>
                                    <span class="sb-label flex-1 whitespace-nowrap">{{ $i['label'] }}</span>
                                    <svg class="sb-chev w-4 h-4 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                                </summary>

                                <div class="sb-sub mt-1 ml-7 space-y-0.5">
                                    @foreach ($i['children'] as $c)
                                        <a href="{{ $link($c['route'], $c['params']) }}"
                                           title="{{ $i['label'] }} {{ $c['label'] }}"
                                           class="block rounded-md px-3 py-1.5 text-[13px] whitespace-nowrap {{ $isItemActive($c) ? 'text-blue-600 font-medium bg-blue-50/60' : 'text-slate-500 hover:text-slate-800' }}">
                                            {{ $c['label'] }}
                                        </a>
                                    @endforeach
                                </div>
                            </details>
                        @else
                            <a href="{{ $link($i['route'], $i['params']) }}"
                               title="{{ $i['label'] }}"
                               class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ $isItemActive($i) ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                    <path d="{{ $icons[$i['icon']] }}"/>
                                </svg>

                                <span class="sb-label flex-1 whitespace-nowrap">{{ $i['label'] }}</span>

                                @if ($i['badge'] > 0)
                                    <span class="sb-label rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-4 text-white">{{ $i['badge'] }}</span>
                                @endif
                            </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="mt-2 border-t border-slate-100 pt-3"></div>

        {{-- Monitoring --}}
        <a href="{{ $link('monitoring') }}"
           title="Monitoring"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ $active('monitoring*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M5 21V10M12 21V4M19 21v-7"/>
            </svg>

            <span class="sb-label whitespace-nowrap">Monitoring</span>
        </a>

        {{-- Pengaturan Sistem --}}
        <a href="{{ $link('settings') }}"
           title="Pengaturan Sistem"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ $active('settings*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="3"/>
                <path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/>
            </svg>

            <span class="sb-label whitespace-nowrap">Pengaturan Sistem</span>
        </a>

    </nav>

    {{-- Keluar (logout) --}}
    <div class="border-t border-slate-100 p-3">

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <button type="submit"
                    title="Keluar"
                    class="sb-item flex w-full items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50">

                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>
                </svg>

                <span class="sb-label whitespace-nowrap">Keluar</span>

            </button>
        </form>

    </div>

</aside>