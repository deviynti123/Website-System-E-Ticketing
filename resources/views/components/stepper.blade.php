@props(['current' => 1])
@php
    $steps = [
        1 => ['Data Instansi',   $current > 1 ? 'Terisi Lengkap' : 'Wajib diisi'],
        2 => ['Upload Dokumen',  $current > 2 ? 'Sudah Lengkap' : 'Wajib diunggah'],
        3 => ['Pemilihan Tim',   $current > 3 ? 'Tim Ditentukan' : 'Pilih tim & jadwal'],
        4 => ['Verifikasi',      'Verifikasi Akhir'],
    ];
@endphp
<div {{ $attributes->merge(['class' => 'rounded-2xl border border-slate-200 bg-white shadow-sm', 'style' => 'display:grid; grid-template-columns:repeat(auto-fit, minmax(11rem, 1fr)); gap:1rem; padding:1rem;']) }}>
    @foreach ($steps as $n => [$title, $sub])
        @php $done = $n < $current; $active = $n === $current; @endphp
        <div data-step="{{ $n }}" class="flex items-center gap-3 rounded-xl border px-4 py-3 {{ $active ? 'border-blue-200 bg-blue-50' : 'border-transparent bg-slate-50' }}">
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
