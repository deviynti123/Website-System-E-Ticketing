@props(['ticket'])

{{-- Panel "Dokumen dan Riwayat": semua berkas yang pernah diunggah (dengan tombol buka/unduh) dan garis waktu aktivitas tiket. --}}
@php
    $disk  = \Illuminate\Support\Facades\Storage::disk('local');
    $files = collect();

    foreach ($ticket->documents->sortBy('id') as $d) {
        $files->push([
            'group' => 'Pengajuan',
            'label' => \App\Support\TicketHistory::documentLabel($d->type),
            'name'  => $d->name,
            'size'  => (int) $d->size,
            'sha'   => (string) $d->sha256,
            'at'    => $d->created_at,
            'by'    => null,
            'path'  => $d->path,
            'url'   => route('files.document', [$ticket->code, $d->id]),
        ]);
    }

    foreach ($ticket->remediationReports->sortByDesc('round') as $r) {
        $files->push([
            'group' => 'Perbaikan',
            'label' => 'Dokumen perbaikan · putaran ' . $r->round,
            'name'  => $r->name,
            'size'  => (int) $r->size,
            'sha'   => (string) $r->sha256,
            'at'    => $r->created_at,
            'by'    => $r->submitter?->name,
            'path'  => $r->path,
            'url'   => route('files.report', [$ticket->code, $r->id]),
        ]);
    }

    $groups     = $files->groupBy('group');
    $activities = $ticket->activities->sortByDesc('id')->values();
    $dotColor   = ['info' => '#3b82f6', 'success' => '#10b981', 'warning' => '#eab308'];
@endphp

<section data-aos="fade-up" style="margin-top:2rem;">

    {{-- Dokumen --}}
    <div class="rounded-2xl border border-slate-200 bg-white" style="overflow:hidden;">
        <div style="display:flex; align-items:baseline; justify-content:space-between; gap:1rem; flex-wrap:wrap; padding:1.25rem 1.5rem .75rem;">
            <h2 class="font-semibold text-slate-900">Dokumen</h2>
            <p class="text-xs text-slate-400">{{ $files->count() }} berkas</p>
        </div>

        @forelse ($groups as $group => $items)
            <p class="bg-slate-50 font-semibold uppercase tracking-wide text-slate-400" style="font-size:.6875rem; padding:.4rem 1.5rem;">{{ $group }}</p>
            <ul style="list-style:none; margin:0; padding:0;">
                @foreach ($items as $f)
                    @php $exists = $disk->exists($f['path']); @endphp
                    <li class="border-t border-slate-100" style="display:flex; align-items:center; gap:.75rem; padding:.6rem 1.5rem;">
                        <span class="bg-blue-50 text-blue-600" style="display:grid; place-items:center; width:1.75rem; height:1.75rem; border-radius:.5rem; flex-shrink:0;">
                            <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></svg>
                        </span>

                        <div style="flex:1; min-width:0;">
                            <p class="font-medium text-slate-800" style="font-size:.8125rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;" title="{{ $f['name'] }}">{{ $f['name'] }}</p>
                            <p class="text-slate-400" style="font-size:.6875rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                {{ $f['label'] }} · {{ \App\Support\TicketHistory::size($f['size']) }}
                                @if ($f['at']) · {{ $f['at']->locale('id')->translatedFormat('j M Y, H:i') }} @endif
                                @if ($f['by']) · {{ $f['by'] }} @endif
                            </p>
                        </div>

                        @if ($exists)
                            <div style="display:flex; gap:.35rem; flex-shrink:0;">
                                @if (\App\Support\TicketHistory::isPdf($f['name']))
                                    <a href="{{ $f['url'] }}?inline=1" target="_blank" rel="noopener" class="btn-row btn-row--ghost" style="width:auto; justify-content:center; padding:.2rem .7rem; font-size:.7rem;">Buka</a>
                                @endif
                                <a href="{{ $f['url'] }}" class="btn-row btn-row--soft" style="width:auto; justify-content:center; padding:.2rem .7rem; font-size:.7rem;">Unduh</a>
                            </div>
                        @else
                            <span class="text-slate-400" style="font-size:.6875rem; flex-shrink:0;">Berkas tidak ditemukan</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @empty
            <p class="border-t border-slate-100 bg-slate-50 py-5 text-center text-sm text-slate-400">Belum ada dokumen.</p>
        @endforelse
    </div>

    {{-- Riwayat --}}
    <div class="rounded-2xl border border-slate-200 bg-white" style="margin-top:1.5rem; overflow:hidden;">
        <div style="display:flex; align-items:baseline; justify-content:space-between; gap:1rem; flex-wrap:wrap; padding:1.5rem 1.75rem 1rem;">
            <h2 class="font-semibold text-slate-900">Riwayat Aktivitas</h2>
            <p class="text-xs text-slate-400">{{ $activities->count() }} aktivitas</p>
        </div>

        @if ($activities->isEmpty())
            <p class="bg-slate-50 py-6 text-center text-sm text-slate-400">Belum ada riwayat.</p>
        @else
            <ol style="list-style:none; margin:0; padding:.5rem 1.75rem 1.5rem;">
                @foreach ($activities as $a)
                    @php $h = \App\Support\TicketHistory::activity($a); $color = $dotColor[$h['tone']] ?? $dotColor['info']; @endphp
                    <li style="position:relative; display:flex; gap:1rem; padding:0 0 1.5rem 2.25rem;">
                        {{-- garis penyambung ke aktivitas berikutnya --}}
                        @unless ($loop->last)
                            <span aria-hidden="true" class="bg-slate-200" style="position:absolute; left:.6875rem; top:1.6rem; bottom:-.2rem; width:2px;"></span>
                        @endunless

                        {{-- titik status dengan cincin --}}
                        <span aria-hidden="true" style="position:absolute; left:0; top:.1rem; display:grid; place-items:center; width:1.4rem; height:1.4rem; border-radius:9999px; background:{{ $color }}22;">
                            <span style="width:.65rem; height:.65rem; border-radius:9999px; background:{{ $color }};"></span>
                        </span>

                        <div style="flex:1; min-width:0;">
                            <p class="text-sm font-semibold text-slate-800">{{ $h['title'] }}</p>
                            @if ($h['detail'])
                                <p class="text-xs text-slate-500" style="margin-top:.1rem;">{{ $h['detail'] }}</p>
                            @endif
                            @if ($a->user?->name)
                                <p class="text-xs text-slate-400" style="margin-top:.2rem;">oleh {{ $a->user->name }}</p>
                            @endif
                        </div>

                        <time class="text-xs text-slate-400" style="flex-shrink:0; text-align:right; white-space:nowrap;" title="{{ $a->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}">
                            <span class="block text-slate-500">{{ $a->created_at?->locale('id')->translatedFormat('j M Y') }}</span>
                            {{ $a->created_at?->format('H:i') }}
                        </time>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</section>
