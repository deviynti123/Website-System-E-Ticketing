@props(['current' => 1])
@php
    $steps = [
        1 => ['Data Instansi',   $current > 1 ? 'Terisi Lengkap' : 'Wajib diisi', 'Tim Piket'],
        2 => ['Upload Dokumen',  $current > 2 ? 'Sudah Lengkap' : 'Wajib diunggah', 'Tim Piket'],
        3 => ['Verifikasi',      $current > 3 ? 'Sudah Diverifikasi' : 'Verifikasi Akhir', 'Tim Piket'],
        4 => ['Pemilihan Tim',   $current > 4 ? 'Tim Ditugaskan' : ($current === 4 ? 'Pilih tim & jadwal' : 'Menunggu ketua piket'), 'Ketua Piket'],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white shadow-sm', 'style' => 'display:grid; grid-template-columns:repeat(auto-fit, minmax(10rem, 1fr)); gap:1rem; padding:1rem;']) }}>
    @foreach ($steps as $n => [$title, $sub, $roleName])
        @php $done = $n < $current; $active = $n === $current; @endphp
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
                <span style="display:inline-block; margin-top:.3rem; padding:.05rem .5rem; border-radius:9999px; font-size:.65rem; font-weight:600; {{ $n === 4 ? 'background:#f5f3ff; color:#6d28d9;' : 'background:#f0f9ff; color:#0369a1;' }}">{{ $roleName }}</span>
            </div>
        </div>
    @endforeach
</div>
