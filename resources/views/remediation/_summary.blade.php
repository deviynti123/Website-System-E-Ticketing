@php
    $id     = $ticketId ?? data_get($ticket, 'id');
    $agency = data_get($ticket, 'institution', '-');
    $target = data_get($ticket, 'target', '');
    $team   = data_get($ticket, 'team', data_get($ticket, 'analyst', '-'));
    $status = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'][data_get($ticket, 'status')] ?? 'On Going';
    $statusClass = ['Open' => 'bg-emerald-100 text-emerald-700', 'On Going' => 'bg-amber-100 text-amber-700', 'Closed' => 'bg-red-100 text-red-600'][$status];
@endphp

<div class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4" data-aos="fade-up" data-aos-delay="100" style="margin-top:2rem;">
    <div class="flex-1" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(11rem, 1fr)); gap:1rem; min-width:0;">
        <div>
            <div class="text-[11px] uppercase text-slate-400">ID Tiket</div>
            <div class="font-semibold text-blue-600">{{ $id }}</div>
        </div>
        <div>
            <div class="text-[11px] uppercase text-slate-400">Instansi & Target</div>
            <div class="font-semibold text-slate-800">{{ $agency }}</div>
            @if ($target)
                <div class="text-xs text-slate-500">{{ $target }}</div>
            @endif
        </div>
        <div>
            <div class="text-[11px] uppercase text-slate-400">Tim Bertugas</div>
            <div class="font-semibold text-slate-800">{{ $team }}</div>
        </div>
        <x-ticket-schedule :ticket="$ticket" />
    </div>
    <span class="rounded-full {{ $statusClass }} px-3 py-1 text-xs font-medium" style="flex-shrink:0; margin-left:1.25rem; align-self:flex-start;">{{ $status }}</span>
</div>