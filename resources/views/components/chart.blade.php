@props(['slices' => [], 'size' => 230, 'unit' => '', 'legend' => null, 'nameOnly' => false, 'textColor' => '#ffffff'])

@php
    // slices: [[label, nilai, warna-hex, [teks tooltip (opsional)]], ...]
    // legend (opsional): [[label, warna-hex, jumlah], ...]
    $total = collect($slices)->sum(fn ($s) => $s[1]);
    $many  = $nameOnly || count($slices) > 4;
    $acc   = 0;
    $parts = [];

    $labelR = $many ? 0.64 : 0.56;
    $shadow = $textColor === '#ffffff' ? 'text-shadow:0 1px 2px rgba(0,0,0,.3);' : '';

    foreach ($slices as $s) {
        $frac = $total > 0 ? $s[1] / $total : 0;
        $a0   = $acc * 2 * M_PI;
        $a1   = ($acc + $frac) * 2 * M_PI;
        $mid  = ($acc + $frac / 2) * 2 * M_PI;

        $path = sprintf(
            'M50 50 L%.3f %.3f A50 50 0 %d 1 %.3f %.3f Z',
            50 + 50 * sin($a0), 50 - 50 * cos($a0),
            $frac > 0.5 ? 1 : 0,
            50 + 50 * sin($a1), 50 - 50 * cos($a1)
        );

        $arcW = 2 * ($size / 2 * $labelR) * sin(min($frac, 0.5) * M_PI) * 0.9;

        $parts[] = [
            'label' => $s[0],
            'value' => $s[1],
            'color' => $s[2],
            'names' => $s[3] ?? [],
            'frac'  => $frac,
            'full'  => $frac > 0.999,
            'path'  => $path,
            'w'     => max(44, round($arcW)),
            'x'     => $frac > 0.99 ? 50 : 50 + 50 * $labelR * sin($mid),
            'y'     => $frac > 0.99 ? 50 : 50 - 50 * $labelR * cos($mid),
        ];
        $acc += $frac;
    }

    $nameFs = max(9, round($size * 0.042));
    $pctFs  = max(10, round($size * 0.05));

    $legendItems = $legend ?? collect($parts)->map(fn ($p) => [$p['label'], $p['color'], $p['value']])->all();
    $legendTotal = collect($legendItems)->sum(fn ($l) => $l[2]);
@endphp

<div style="display:flex; flex-direction:column; align-items:center; gap:0.9rem; width:100%;">

    <div style="position:relative; width:{{ $size }}px; height:{{ $size }}px; max-width:100%;">
        <svg viewBox="0 0 100 100" style="position:absolute; inset:0; width:100%; height:100%;" role="img" aria-label="Pie chart">
            @if ($total > 0)
                @foreach ($parts as $p)
                    @continue($p['frac'] <= 0)
                    @if ($p['full'])
                        <circle cx="50" cy="50" r="50" fill="{{ $p['color'] }}">
                            <title>{{ $p['label'] }}: {{ $p['value'] }} {{ $unit }} (100%)</title>
                        </circle>
                    @else
                        <path d="{{ $p['path'] }}" fill="{{ $p['color'] }}" stroke="#fff" stroke-width="0.8" stroke-linejoin="round">
                            <title>{{ $p['label'] }}: {{ $p['value'] }} {{ $unit }} ({{ round($p['frac'] * 100) }}%){{ count($p['names']) ? "\n- " . implode("\n- ", $p['names']) : '' }}</title>
                        </path>
                    @endif
                @endforeach
            @else
                <circle cx="50" cy="50" r="50" fill="#e2e8f0"/>
            @endif
        </svg>

        @foreach ($parts as $p)
            @if ($many)
                {{-- Nama instansi + persen, horizontal rata tengah --}}
                @if ($p['frac'] >= 0.04)
                    <div style="position:absolute; left:{{ $p['x'] }}%; top:{{ $p['y'] }}%; transform:translate(-50%,-50%);
                                width:{{ $p['w'] }}px; text-align:center; color:{{ $textColor }}; line-height:1.2;
                                overflow-wrap:break-word; pointer-events:none; {{ $shadow }}">
                        <div style="font-size:{{ $nameFs }}px; font-weight:600;">{{ $p['label'] }}</div>
                        <div style="font-size:{{ $pctFs }}px; font-weight:700; margin-top:2px;">{{ round($p['frac'] * 100) }}%</div>
                    </div>
                @endif
            @else
                {{-- Nama + jumlah + persen --}}
                @if ($p['frac'] >= 0.12)
                    <div style="position:absolute; left:{{ $p['x'] }}%; top:{{ $p['y'] }}%; transform:translate(-50%,-50%);
                                text-align:center; color:{{ $textColor }}; line-height:1.3; white-space:nowrap; pointer-events:none; {{ $shadow }}">
                        <div style="font-size:{{ max(10, round($size * 0.055)) }}px; font-weight:700;">{{ $p['label'] }}</div>
                        <div style="font-size:{{ max(9, round($size * 0.048)) }}px; margin-top:1px;">{{ $p['value'] }} {{ $unit }}</div>
                        <div style="font-size:{{ max(11, round($size * 0.065)) }}px; font-weight:700;">{{ round($p['frac'] * 100) }}%</div>
                    </div>
                @endif
            @endif
        @endforeach
    </div>

    {{-- Legenda --}}
    <ul style="list-style:none; margin:0; padding:0; display:flex; flex-wrap:wrap; justify-content:center; gap:0.4rem 1.25rem;">
        @foreach ($legendItems as [$lLabel, $lColor, $lValue])
            <li style="display:flex; align-items:center; gap:0.5rem;">
                <span style="width:0.7rem; height:0.7rem; border-radius:9999px; flex-shrink:0; background:{{ $lColor }};"></span>
                <span class="text-sm font-medium text-slate-800">{{ $lLabel }}</span>
                <span class="text-xs text-slate-500">
                    <b class="text-slate-800">{{ $lValue }}</b> {{ $unit }}
                    @if ($legendTotal > 0 && count($legendItems) > 1) &middot; <b class="text-slate-800">{{ round($lValue / $legendTotal * 100) }}%</b> @endif
                </span>
            </li>
        @endforeach
        @if ($total === 0)
            <li class="text-xs text-slate-400">Belum ada data.</li>
        @endif
    </ul>
</div>