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

    // label => [nama route, pola menu aktif, parameter]
    // Kedua layanan memakai alur yang sama; dibedakan lewat ?service= atau nama route list.*
    $me = auth()->user();
    $menu = fn (string $service) => array_filter([
        'Pengajuan Tiket'      => $me?->canSubmitTickets() ? ['tickets.create', 'tickets.*', ['service' => $service]] : null,
        ($me?->hasRole(\App\Models\User::ROLE_PELAKSANA) ? 'Tiket Saya' : 'Daftar Tiket') => ["list.$service", "list.$service", []],
    ]);

    // Konfigurasi menu sidebar
    $groups = [
        'Uji Penetrasi' => [
            'service' => 'pentest',
            'icon' => 'm8 2 1.88 1.88M14.12 3.88 16 2M9 7.13v-1a3.003 3.003 0 1 1 6 0v1M12 20c-3.3 0-6-2.7-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3c0 3.3-2.7 6-6 6M12 20v-9M6.53 9C4.6 8.8 3 7.1 3 5M6 13H2M3 21c0-2.1 1.7-3.9 3.8-4M20.97 5c0 2.1-1.6 3.8-3.5 4M22 13h-4M17.2 17c2.1.1 3.8 1.9 3.8 4',
            'items' => $menu('pentest'),
        ],

        'Tanggap Insiden' => [
            'service' => 'incident',
            'icon' => 'M12 9v4m0 4h.01M10.3 3.9 2.6 17.2A2 2 0 0 0 4.3 20h15.4a2 2 0 0 0 1.7-2.8L13.7 3.9a2 2 0 0 0-3.4 0Z',
            'items' => $menu('incident'),
        ],
    ];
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
    <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm">

        {{-- Dashboard --}}
        <a href="{{ $link('dashboard') }}"
           title="Dashboard"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z"/>
            </svg>

            <span class="sb-label">Dashboard</span>
        </a>

        {{-- Penugasan Tim (ketua piket, admin) --}}
        @if ($me?->canAssignTeam())
            @php $waiting = \App\Models\Ticket::where('stage', \App\Models\Ticket::STAGE_SUBMITTED)->count(); @endphp
            <a href="{{ $link('team-assignment.index') }}"
               title="Penugasan Tim"
               class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ $active('team-assignment.*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>

                <span class="sb-label flex-1 whitespace-nowrap">Penugasan Tim</span>
                @if ($waiting > 0)
                    <span class="sb-label rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-4 text-white">{{ $waiting }}</span>
                @endif
            </a>
        @endif

        {{-- Menu Uji Penetrasi dan Tanggap Insiden --}}
        @foreach ($groups as $label => $group)

            @php
                $isCurrent = $group['service'] === $currentService;
                $open = $isCurrent && collect($group['items'])->contains(fn ($i) => $active($i[1]));
            @endphp

            <details class="group" {{ $open ? 'open' : '' }}>

                <summary title="{{ $label }}"
                         class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 cursor-pointer list-none text-slate-600 hover:bg-slate-50 font-medium">

                    {{-- Ikon masing-masing layanan --}}
                    <svg class="w-5 h-5 shrink-0"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         stroke-linecap="round"
                         stroke-linejoin="round"
                         viewBox="0 0 24 24">

                        <path d="{{ $group['icon'] }}"/>
                    </svg>

                    <span class="sb-label flex-1 whitespace-nowrap">
                        {{ $label }}
                    </span>

                    {{-- Dropdown Arrow --}}
                    <svg class="sb-chev w-4 h-4 text-slate-400 transition group-open:rotate-180"
                         fill="none"
                         stroke="currentColor"
                         stroke-width="2"
                         viewBox="0 0 24 24">

                        <path d="m6 9 6 6 6-6"/>
                    </svg>

                </summary>

                {{-- Submenu --}}
                <div class="sb-sub mt-1 ml-7 space-y-0.5">

                    @foreach ($group['items'] as $text => [$route, $pattern, $params])

                        <a href="{{ $link($route, $params) }}"
                           class="block rounded-md px-3 py-1.5 text-[13px] whitespace-nowrap {{ $isCurrent && $active($pattern) ? 'text-blue-600 font-medium bg-blue-50/60' : 'text-slate-500 hover:text-slate-800' }}">

                            {{ $text }}

                        </a>

                    @endforeach

                </div>

            </details>

        @endforeach

        {{-- Monitoring --}}
        <a href="{{ $link('monitoring') }}"
           title="Monitoring"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ $active('monitoring*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M5 21V10M12 21V4M19 21v-7"/>
            </svg>

            <span class="sb-label whitespace-nowrap">Monitoring</span>
        </a>

        {{-- Data Instansi (tim piket, ketua piket, admin) --}}
        @if ($me?->canManageInstitutions())
        <a href="{{ $link('institutions.index') }}"
           title="Data Instansi"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ $active('institutions.*') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">

            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-4h6v4M9 10h.01M15 10h.01M9 13h.01M15 13h.01"/>
            </svg>

            <span class="sb-label whitespace-nowrap">Data Instansi</span>
        </a>
        @endif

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