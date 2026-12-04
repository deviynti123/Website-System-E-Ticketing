@props(['ticket'])
@php
    $start  = filled(data_get($ticket, 'start_date')) ? \Illuminate\Support\Carbon::parse($ticket['start_date']) : null;
    $end    = filled(data_get($ticket, 'end_date')) ? \Illuminate\Support\Carbon::parse($ticket['end_date']) : null;
    $closed = (bool) data_get($ticket, 'closed');
    $fmt    = fn ($d) => $d->locale('id')->translatedFormat('j M Y');

    // Sisa waktu terhadap deadline (tanggal selesai)
    $note = null; $tone = '#64748b';
    if ($end && ! $closed) {
        $days = (int) now()->startOfDay()->diffInDays($end->copy()->startOfDay(), false);
        if ($days < 0)      { $note = 'Lewat ' . abs($days) . ' hari'; $tone = '#b91c1c'; }
        elseif ($days === 0) { $note = 'Deadline hari ini';             $tone = '#b45309'; }
        elseif ($days <= 3)  { $note = 'Sisa ' . $days . ' hari';       $tone = '#b45309'; }
        else                 { $note = 'Sisa ' . $days . ' hari';       $tone = '#047857'; }
    }
@endphp
<div style="min-width:0;">
    <div class="text-[11px] uppercase text-slate-400">Rentang Waktu</div>
    @if ($start || $end)
        <div class="font-semibold text-slate-800">{{ $start ? $fmt($start) : '-' }} <span class="text-slate-400">&rarr;</span> {{ $end ? $fmt($end) : '-' }}</div>
        <div class="text-xs" style="color:{{ $note ? $tone : '#64748b' }};">
            @if ($end) Deadline {{ $fmt($end) }}@if ($note) · {{ $note }}@endif @endif
        </div>
    @else
        <div class="text-sm text-slate-400">Belum ditentukan</div>
    @endif
</div>
