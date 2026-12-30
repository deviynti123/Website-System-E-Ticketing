@props(['slices' => [], 'size' => 220, 'unit' => '', 'maxSlices' => 6])

@php
    // slices: [[label, nilai, warna?], ...]  warna (elemen ke-3) opsional, mis. '#10b981'
    // Tanpa warna: mengikuti urutan tetap palet kategorikal (--dv-1 .. --dv-8).
    // Lebih dari $maxSlices bagian dilipat menjadi "Lainnya" supaya tetap terbaca sekilas.
    $items = collect($slices)->map(fn ($s) => ['label' => (string) $s[0], 'value' => max(0, (int) $s[1])] + (isset($s[2]) ? ['color' => (string) $s[2]] : []));

    if ($items->count() > $maxSlices) {
        $sorted = $items->sortByDesc('value')->values();
        $head   = $sorted->take($maxSlices - 1);
        $tail   = $sorted->slice($maxSlices - 1);
        $items  = $head->push(['label' => 'Lainnya', 'value' => (int) $tail->sum('value'), 'other' => true])->values();
    }

    $total = (int) $items->sum('value');

    // Geometri cincin tipis. Satuan pathLength = piksel supaya jarak antaririsan konsisten.
    $R      = 40;                                   // jari-jari garis tengah (viewBox 100)
    $sw     = 11;                                   // tebal cincin (viewBox)
    $circ   = 2 * M_PI * $R / 100 * $size;          // keliling dalam px
    $swPx   = $sw / 100 * $size;
    $gapPx  = 3;                                    // jarak antaririsan
    $drawn  = $items->filter(fn ($i) => $i['value'] > 0)->count();

    $acc   = 0;
    $color = 0;
    $parts = $items->map(function ($i) use (&$acc, &$color, $total, $circ, $swPx, $gapPx, $drawn) {
        $frac  = $total > 0 ? $i['value'] / $total : 0;
        $lenPx = $frac * $circ;
        $start = $acc * $circ;
        $acc  += $frac;

        if ($frac >= 0.999 || $drawn === 1) {
            $dash = $circ; $offset = 0;                              // satu irisan penuh, tanpa celah
        } elseif ($lenPx - $swPx - $gapPx > 0.1) {
            $dash   = $lenPx - $swPx - $gapPx;                       // ujung membulat menambah $swPx/2 di tiap sisi
            $offset = $start + $swPx / 2 + $gapPx / 2;
        } else {
            $dash = 0.1; $offset = $start + $lenPx / 2;              // irisan sangat kecil jadi titik
        }

        return $i + [
            'frac'   => $frac,
            'pct'    => (int) round($frac * 100),
            'dash'   => round($dash, 3),
            'offset' => round($offset, 3),
            'color'  => ($i['other'] ?? false) ? 'var(--dv-other)' : ($i['color'] ?? 'var(--dv-' . (($color++ % 8) + 1) . ')'),
        ];
    })->all();

    $caption = trim('Total ' . $unit);
@endphp

@once
<style>
    .dv {
        --dv-1: #257de0; --dv-2: #f47230; --dv-3: #00b894; --dv-4: #f2a600;
        --dv-5: #ee7fac; --dv-6: #008a17; --dv-7: #6a4ce2; --dv-8: #ec4647;
        --dv-other: #94a3b8; --dv-ink: #191919; --dv-ink2: #666666;
        --dv-track: #eef2f6; --dv-wash: rgba(15, 23, 42, .05);
        display: flex; flex-direction: column; align-items: center; gap: 1.15rem; width: 100%;
    }
    html.dark .dv {
        --dv-1: #338ced; --dv-2: #e76624; --dv-3: #00a888; --dv-4: #d28e05;
        --dv-5: #e24d8b; --dv-6: #0aac23; --dv-7: #9887ef; --dv-8: #eb6263;
        --dv-other: #64748b; --dv-ink: #efefef; --dv-ink2: #9c9c9c;
        --dv-track: #1e293b; --dv-wash: rgba(255, 255, 255, .06);
    }
    .dv-chart { position: relative; width: var(--dv-size); height: var(--dv-size); max-width: 100%; aspect-ratio: 1; }
    .dv-chart svg { position: absolute; inset: 0; width: 100%; height: 100%; animation: dv-in .7s cubic-bezier(.2, .8, .2, 1) both; }
    .dv-track { fill: none; stroke: var(--dv-track); stroke-width: 11; }
    .dv-seg { fill: none; stroke-width: 11; stroke-linecap: round; cursor: pointer; outline: none;
              transition: stroke-width .2s ease, opacity .2s ease; }
    .dv[data-active] .dv-seg { opacity: .25; }
    .dv[data-active] .dv-seg.is-active, .dv-seg:focus-visible { opacity: 1; stroke-width: 13.5; }
    .dv-center { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center;
                 justify-content: center; text-align: center; padding: 0 20%; pointer-events: none; }
    .dv-val { font-size: calc(var(--dv-size) * .17); font-weight: 700; line-height: 1; letter-spacing: -.02em; color: var(--dv-ink); }
    .dv-cap { margin-top: .4rem; font-size: .75rem; line-height: 1.25; color: var(--dv-ink2);
              display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
    .dv-sub { margin-top: .15rem; font-size: .6875rem; line-height: 1.2; color: var(--dv-ink2); min-height: .8rem; }
    .dv-legend { list-style: none; margin: 0; padding: 0; width: 100%; display: flex; flex-direction: column; gap: 1px; }
    .dv-row { display: flex; align-items: center; gap: .6rem; padding: .42rem .55rem; border-radius: .55rem; transition: background .15s ease; }
    .dv-row:hover, .dv-row.is-active { background: var(--dv-wash); }
    .dv-row.is-zero { opacity: .55; }
    .dv-dot { width: .6rem; height: .6rem; border-radius: 9999px; flex-shrink: 0; background: var(--c); }
    .dv-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;
               font-size: .8125rem; font-weight: 500; color: var(--dv-ink); }
    .dv-num { font-size: .8125rem; font-weight: 700; color: var(--dv-ink); font-variant-numeric: tabular-nums; }
    .dv-pct { width: 2.6rem; text-align: right; font-size: .75rem; color: var(--dv-ink2); font-variant-numeric: tabular-nums; }
    .dv-empty { font-size: .75rem; color: var(--dv-ink2); }
    @keyframes dv-in { from { opacity: 0; transform: rotate(-24deg) scale(.94); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) {
        .dv-chart svg { animation: none; }
        .dv-seg, .dv-row { transition: none; }
    }
</style>
@endonce

<div class="dv" data-dv data-total="{{ $total }}" data-caption="{{ $caption }}" data-unit="{{ $unit }}" style="--dv-size: {{ $size }}px;">

    <div class="dv-chart">
        <svg viewBox="0 0 100 100" role="img" aria-label="Diagram donat: {{ $total }} {{ $unit }}">
            <circle class="dv-track" cx="50" cy="50" r="{{ $R }}"/>
            <g transform="rotate(-90 50 50)">
                @foreach ($parts as $i => $p)
                    @continue($p['value'] <= 0)
                    <circle class="dv-seg" data-i="{{ $i }}" tabindex="0"
                            aria-label="{{ $p['label'] }}: {{ $p['value'] }} {{ $unit }} ({{ $p['pct'] }}%)"
                            cx="50" cy="50" r="{{ $R }}" pathLength="{{ round($circ, 3) }}"
                            stroke="{{ $p['color'] }}"
                            stroke-dasharray="{{ $p['dash'] }} {{ round($circ, 3) }}"
                            stroke-dashoffset="{{ -$p['offset'] }}"/>
                @endforeach
            </g>
        </svg>

        {{-- Isi lubang tengah: total, berganti jadi detail irisan saat disorot --}}
        <div class="dv-center" aria-live="polite">
            <span class="dv-val" data-dv-val>{{ $total }}</span>
            <span class="dv-cap" data-dv-cap>{{ $caption }}</span>
            <span class="dv-sub" data-dv-sub></span>
        </div>
    </div>

    {{-- Legenda: nama, jumlah, dan persen tiap irisan (sekaligus pengganti tabel data) --}}
    <ul class="dv-legend">
        @foreach ($parts as $i => $p)
            <li class="dv-row {{ $p['value'] <= 0 ? 'is-zero' : '' }}" data-i="{{ $i }}"
                data-label="{{ $p['label'] }}" data-value="{{ $p['value'] }}" data-pct="{{ $p['pct'] }}">
                <span class="dv-dot" style="--c: {{ $p['color'] }};"></span>
                <span class="dv-name" title="{{ $p['label'] }}">{{ $p['label'] }}</span>
                <span class="dv-num">{{ $p['value'] }}</span>
                <span class="dv-pct">{{ $p['pct'] }}%</span>
            </li>
        @endforeach
        @if ($total === 0)
            <li class="dv-empty" style="text-align:center;">Belum ada data.</li>
        @endif
    </ul>
</div>

@once
<script>
    (() => {
        const parts = (dv) => ({
            val: dv.querySelector('[data-dv-val]'),
            cap: dv.querySelector('[data-dv-cap]'),
            sub: dv.querySelector('[data-dv-sub]'),
        });

        function reset(dv) {
            delete dv.dataset.active;
            dv.querySelectorAll('.is-active').forEach((el) => el.classList.remove('is-active'));
            const t = parts(dv);
            t.val.textContent = dv.dataset.total;
            t.cap.textContent = dv.dataset.caption;
            t.sub.textContent = '';
        }

        function show(dv, i) {
            const row = dv.querySelector('.dv-row[data-i="' + i + '"]');
            if (!row) return;
            dv.dataset.active = i;
            dv.querySelectorAll('[data-i]').forEach((el) => el.classList.toggle('is-active', el.dataset.i === String(i)));
            const t = parts(dv);
            t.val.textContent = row.dataset.pct + '%';
            t.cap.textContent = row.dataset.label;
            t.sub.textContent = row.dataset.value + ' ' + dv.dataset.unit;
        }

        const target = (e) => e.target.closest && e.target.closest('[data-dv] [data-i]');
        const leaving = (e) => !(e.relatedTarget && e.relatedTarget.closest && e.relatedTarget.closest('[data-dv] [data-i]'));

        document.addEventListener('pointerover', (e) => { const t = target(e); if (t) show(t.closest('[data-dv]'), t.dataset.i); });
        document.addEventListener('pointerout',  (e) => { const t = target(e); if (t && leaving(e)) reset(t.closest('[data-dv]')); });
        document.addEventListener('focusin',     (e) => { const t = target(e); if (t) show(t.closest('[data-dv]'), t.dataset.i); });
        document.addEventListener('focusout',    (e) => { const t = target(e); if (t && leaving(e)) reset(t.closest('[data-dv]')); });
    })();
</script>
@endonce
