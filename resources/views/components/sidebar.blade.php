@php
    $link = fn (?string $name) => $name && Route::has($name) ? route($name) : '#';
    $active = fn (?string $pattern) => $pattern && request()->routeIs($pattern);

    // label => [route name, active pattern]
    $groups = [
        'Uji Penetrasi' => [
            'icon' => 'M12 2 4 6v6c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-4Z',
            'items' => [
                'Pengajuan Tiket'      => ['tickets.create', 'tickets.*'],
                'Analisis Kerentanan'  => ['analysis.show', 'analysis.*'],
                'Perbaikan Kerentanan' => ['remediation.show', 'remediation.*'],
            ],
        ],
        'Tanggap Insiden' => [
            'icon' => 'M12 3 4 7v5c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V7l-8-4Z',
            'items' => [
                'Pengajuan Tiket'      => ['incident.create', 'incident.create'],
                'Analisis Kerentanan'  => ['incident.analysis', 'incident.analysis'],
                'Perbaikan Kerentanan' => ['incident.remediation', 'incident.remediation'],
            ],
        ],
    ];
@endphp
<aside class="sidebar shrink-0 overflow-hidden bg-white border-r border-slate-200 flex flex-col sticky top-0 h-screen">
    <div class="sb-brand px-5 h-16 flex items-center gap-3 border-b border-slate-100">
        <div class="w-9 h-9 shrink-0 rounded-lg bg-blue-600 grid place-items-center text-white">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 3 4 7v5c0 4.5 3.2 7.8 8 9 4.8-1.2 8-4.5 8-9V7l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg>
        </div>
        <div class="sb-brand-text leading-tight whitespace-nowrap">
            <p class="font-bold text-slate-900">CSIRT</p>
            <p class="text-[11px] text-slate-500">Government Cyber Security</p>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto p-3 space-y-1 text-sm">
        <a href="{{ $link('dashboard') }}" title="Dashboard"
           class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium {{ request()->routeIs('dashboard') ? 'bg-blue-50 text-blue-600' : 'text-slate-600 hover:bg-slate-50' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9Z"/></svg>
            <span class="sb-label">Dashboard</span>
        </a>

        @foreach ($groups as $label => $group)
            @php $open = collect($group['items'])->contains(fn ($i) => $active($i[1])); @endphp
            <details class="group" {{ $open ? 'open' : '' }}>
                <summary title="{{ $label }}" class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 cursor-pointer list-none text-slate-600 hover:bg-slate-50 font-medium">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="{{ $group['icon'] }}"/></svg>
                    <span class="sb-label flex-1 whitespace-nowrap">{{ $label }}</span>
                    <svg class="sb-chev w-4 h-4 text-slate-400 transition group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="sb-sub mt-1 ml-7 space-y-0.5">
                    @foreach ($group['items'] as $text => [$route, $pattern])
                        <a href="{{ $link($route) }}"
                           class="block rounded-md px-3 py-1.5 text-[13px] whitespace-nowrap {{ $active($pattern) ? 'text-blue-600 font-medium bg-blue-50/60' : 'text-slate-500 hover:text-slate-800' }}">
                            {{ $text }}
                        </a>
                    @endforeach
                </div>
            </details>
        @endforeach

        <a href="{{ $link('monitoring') }}" title="Monitoring" class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-slate-600 hover:bg-slate-50">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 21V10M12 21V4M19 21v-7"/></svg>
            <span class="sb-label whitespace-nowrap">Monitoring</span>
        </a>
        <a href="{{ $link('settings') }}" title="Pengaturan Sistem" class="sb-item flex items-center gap-3 rounded-lg px-3 py-2.5 font-medium text-slate-600 hover:bg-slate-50">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9 7 7M17 17l2.1 2.1M4.9 19.1 7 17M17 7l2.1-2.1"/></svg>
            <span class="sb-label whitespace-nowrap">Pengaturan Sistem</span>
        </a>
    </nav>

</aside>