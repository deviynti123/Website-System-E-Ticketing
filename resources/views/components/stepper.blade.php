@props(['current' => 1, 'team' => true])
@php
    // Langkah dikelompokkan per role supaya tugas tim piket dan ketua piket terpisah jelas.
    $steps = [
        1 => ['Data Instansi',   $current > 1 ? 'Terisi Lengkap' : 'Wajib diisi'],
        2 => ['Upload Dokumen',  $current > 2 ? 'Sudah Lengkap' : 'Wajib diunggah'],
        3 => ['Verifikasi',      $current > 3 ? 'Sudah Diverifikasi' : 'Verifikasi Akhir'],
        4 => ['Pemilihan Tim',   $current > 4 ? 'Tim Ditugaskan' : ($current === 4 ? 'Pilih tim & jadwal' : 'Menunggu ketua piket')],
    ];
    $groups = [
        ['label' => 'Tim Piket',   'hint' => 'Mengajukan tiket',     'steps' => [1, 2, 3], 'bg' => '#f0f9ff', 'fg' => '#0369a1'],
        ['label' => 'Ketua Piket', 'hint' => 'Menugaskan tim',       'steps' => [4],       'bg' => '#f5f3ff', 'fg' => '#6d28d9'],
    ];

    // Halaman pengajuan (tim piket) tidak menampilkan langkah penugasan milik ketua piket.
    if (! $team) {
        $groups = array_slice($groups, 0, 1);
    }
@endphp
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white shadow-sm', 'style' => 'display:flex; flex-wrap:wrap; gap:1.25rem; padding:1rem;']) }}>
    @foreach ($groups as $group)
        <div style="flex:{{ count($group['steps']) }} 1 {{ count($group['steps']) * 10 }}rem; min-width:0; {{ $loop->last && $loop->count > 1 ? 'border-left:1px dashed #cbd5e1; padding-left:1.25rem;' : '' }}">
            @if ($team)
            <div style="display:flex; align-items:center; gap:.5rem; margin-bottom:.6rem;">
                <span style="padding:.1rem .6rem; border-radius:9999px; font-size:.7rem; font-weight:700; background:{{ $group['bg'] }}; color:{{ $group['fg'] }};">{{ $group['label'] }}</span>
                <span class="text-xs text-slate-400">{{ $group['hint'] }}</span>
            </div>
            @endif
            <div style="display:grid; grid-template-columns:repeat({{ count($group['steps']) }}, minmax(0, 1fr)); gap:.75rem;">
                @foreach ($group['steps'] as $n)
                    @php [$title, $sub] = $steps[$n]; $done = $n < $current; $active = $n === $current; @endphp
                    <div data-step="{{ $n }}" @if ($n === 4) data-locked @endif class="flex items-center gap-3 rounded-xl border px-4 py-3 {{ $active ? 'border-blue-200 bg-blue-50' : 'border-transparent bg-slate-50' }}">
                        <span data-step-circle class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-semibold {{ $done ? 'bg-emerald-500 text-white' : ($active ? 'bg-blue-600 text-white' : 'bg-slate-200 text-slate-500') }}">
                            @if ($done)
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m5 13 4 4L19 7"/></svg>
                            @else
                                {{ $n }}
                            @endif
                        </span>
                        <div class="leading-tight">
                            <p data-step-title class="text-sm font-semibold {{ $done ? 'text-emerald-700' : ($active ? 'text-blue-700' : 'text-slate-500') }}">{{ $n }}. {{ $title }}</p>
                            <p data-step-sub class="text-xs text-slate-400">{{ $sub }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
