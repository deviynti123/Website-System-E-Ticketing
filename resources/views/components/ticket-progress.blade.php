@props(['stage' => 'analysis'])
@php
    $steps = ['Pengajuan', 'Penjadwalan', 'Analisis', 'Perbaikan', 'Verifikasi', 'Selesai'];

    // Langkah yang sedang menunggu / dikerjakan (indeks 0-5). 6 = semua selesai.
    $current = match ($stage) {
        'submitted'              => 1,
        'assigned', 'analysis'   => 2,
        'remediation'            => 3,
        'verification'           => 4,
        default                  => 6,
    };
@endphp
<ol {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-1 gap-y-2 rounded-2xl border border-slate-200 bg-white p-3 text-xs']) }} aria-label="Tahap tiket">
    @foreach ($steps as $i => $label)
        @php
            $done   = $i < $current;
            $active = $i === $current;
        @endphp
        <li class="flex items-center gap-2" @if ($active) aria-current="step" @endif>
            <span class="grid h-6 w-6 place-items-center rounded-full text-[11px] font-semibold {{ $done ? 'bg-emerald-500 text-white' : ($active ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                @if ($done)
                    <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="m5 13 4 4L19 7"/></svg>
                @else
                    {{ $i + 1 }}
                @endif
            </span>
            <span class="{{ $active ? 'font-semibold text-blue-700' : ($done ? 'text-emerald-700' : 'text-slate-400') }}">{{ $label }}</span>
            @unless ($loop->last)
                <span class="mx-1 text-slate-300">&rsaquo;</span>
            @endunless
        </li>
    @endforeach
</ol>