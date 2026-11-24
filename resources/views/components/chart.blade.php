@props(['slices' => [], 'size' => 260, 'unit' => '', 'legend' => null, 'nameOnly' => false, 'showNames' => true, 'textColor' => '#ffffff', 'hole' => null])

@php
    // slices: [[label, nilai, warna-hex, [teks tooltip (opsional)]], ...]
    // legend (opsional): [[label, warna-hex, jumlah], ...]  (kalau kosong, otomatis dari irisan)
    // showNames: tulis nama irisan di dalam cincin
    // hole: lubang donut. null = otomatis (0.34 kalau nameOnly supaya cincin tebal, selain itu 0.5)
    $total = collect($slices)->sum(fn ($s) => $s[1]);
    $hole  = min(0.75, max(0.2, (float) ($hole ?? ($nameOnly ? 0.34 : 0.5))));
    $R     = 50;
    $r     = $R * $hole;
    $rm    = ($R + $r) / 2;          // jari-jari tengah cincin (posisi label)
    $acc   = 0;
    $parts = [];

    $pt = fn ($rad, $ang) => [50 + $rad * sin($ang), 50 - $rad * cos($ang)];

    $ringPx = ($R - $r) / 100 * $size;   // tebal cincin dalam px

    foreach ($slices as $s) {
        $frac  = $total > 0 ? $s[1] / $total : 0;
        $a0    = $acc * 2 * M_PI;
        $a1    = ($acc + $frac) * 2 * M_PI;
        $mid   = ($acc + $frac / 2) * 2 * M_PI;
        $large = $frac > 0.5 ? 1 : 0;

        [$ox0, $oy0] = $pt($R, $a0);
        [$ox1, $oy1] = $pt($R, $a1);
        [$ix0, $iy0] = $pt($r, $a0);
        [$ix1, $iy1] = $pt($r, $a1);
        [$lx, $ly]   = $pt($rm, $mid);

        $path = sprintf(
            'M%.3f %.3f A%.3f %.3f 0 %d 1 %.3f %.3f L%.3f %.3f A%.3f %.3f 0 %d 0 %.3f %.3f Z',
            $ox0, $oy0, $R, $R, $large, $ox1, $oy1,
            $ix1, $iy1, $r, $r, $large, $ix0, $iy0
        );

        // Lebar kotak teks: dibatasi lebar busur irisan dan tebal cincin
        $chord = 2 * ($rm / 100 * $size) * sin(min($frac, 0.5) * M_PI);
        $boxW  = max(44, min($chord * 0.88, max($ringPx * 1.25, 60)));

        $parts[] = [
            'label' => $s[0],
            'value' => $s[1],
            'color' => $s[2],
            'names' => $s[3] ?? [],
            'frac'  => $frac,
            'full'  => $frac > 0.999,
            'path'  => $path,
            'w'     => round($boxW),
            'x'     => $lx,
            'y'     => $ly,
        ];
        $acc += $frac;
    }

    $shadow = $textColor === '#ffffff' ? 'text-shadow:0 1px 2px rgba(0,0,0,.35);' : '';
    $nameFs = max(8, round($size * 0.037));
    $pctFs  = max(10, round($size * 0.05));

    $legendItems = $legend ?? collect($parts)->map(fn ($p) => [$p['label'], $p['color'], $p['value']])->all();
    $legendTotal = collect($legendItems)->sum(fn ($l) => $l[2]);
@endphp

<div style="display:flex; flex-direction:column; align-items:center; gap:0.9rem; width:100%;">

    <div style="position:relative; width:{{ $size }}px; height:{{ $size }}px; max-width:100%;">
        <svg viewBox="0 0 100 100" style="position:absolute; inset:0; width:100%; height:100%;" role="img" aria-label="Donut chart">
            @if ($total > 0)
                @foreach ($parts as $p)
                    @continue($p['frac'] <= 0)
                    @if ($p['full'])
                        <circle cx="50" cy="50" r="{{ $rm }}" fill="none" stroke="{{ $p['color'] }}" stroke-width="{{ $R - $r }}">
                            <title>{{ $p['label'] }}: {{ $p['value'] }} {{ $unit }} (100%)</title>
                        </circle>
                    @else
                        <path d="{{ $p['path'] }}" fill="{{ $p['color'] }}" stroke="#fff" stroke-width="0.8" stroke-linejoin="round">
                            <title>{{ $p['label'] }}: {{ $p['value'] }} {{ $unit }} ({{ round($p['frac'] * 100) }}%){{ count($p['names']) ? "\n- " . implode("\n- ", $p['names']) : '' }}</title>
                        </path>
                    @endif
                @endforeach
            @else
                <circle cx="50" cy="50" r="{{ $rm }}" fill="none" stroke="#e2e8f0" stroke-width="{{ $R - $r }}"/>
            @endif
        </svg>

        {{-- Nama + persen di dalam tiap warna (lubang tengah dibiarkan kosong) --}}
        @foreach ($parts as $p)
            @if ($p['frac'] >= 0.05)
                <div style="position:absolute; left:{{ $p['x'] }}%; top:{{ $p['y'] }}%; transform:translate(-50%,-50%);
                            width:{{ $p['w'] }}px; text-align:center; color:{{ $textColor }}; line-height:1.15;
                            overflow-wrap:break-word; pointer-events:none; {{ $shadow }}">
                    @if ($showNames)
                        <div style="font-size:{{ $nameFs }}px; font-weight:600;">{{ $p['label'] }}</div>
                    @endif
                    <div style="font-size:{{ $pctFs }}px; font-weight:700; margin-top:{{ $showNames ? 2 : 0 }}px;">{{ round($p['frac'] * 100) }}%</div>
                </div>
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