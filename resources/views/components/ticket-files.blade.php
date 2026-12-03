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
    <div class="rounded-2xl border border-slate-200 bg-white" style="padding:1.75rem;">
        <div style="display:flex; align-items:baseline; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
            <h2 class="font-semibold text-slate-900">Dokumen</h2>
            <p class="text-xs text-slate-400">{{ $files->count() }} berkas pada tiket {{ $ticket->code }}</p>
        </div>

        @forelse ($groups as $group => $items)
            <p class="text-xs font-semibold uppercase tracking-wide text-slate-400" style="margin-top:1.5rem;">{{ $group }}</p>
            <div style="display:grid; grid-template-columns:repeat(auto-fill, minmax(min(100%, 20rem), 1fr)); gap:1rem; margin-top:.75rem;">
                @foreach ($items as $f)
                    @php $exists = $disk->exists($f['path']); @endphp
                    <div class="rounded-xl border border-slate-200" style="display:flex; flex-direction:column; gap:1rem; padding:1rem;">
                        <div style="display:flex; gap:.75rem; min-width:0;">
                            <span class="bg-blue-50 text-blue-600" style="display:grid; place-items:center; width:2.5rem; height:2.5rem; border-radius:.7rem; flex-shrink:0;">
                                <svg width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></svg>
                            </span>
                            <div style="min-width:0;">
                                <p class="text-sm font-medium text-slate-800" style="overflow-wrap:anywhere;" title="{{ $f['name'] }}">{{ $f['name'] }}</p>
                                <p class="text-xs text-slate-500" style="margin-top:.15rem;">{{ $f['label'] }} · {{ \App\Support\TicketHistory::size($f['size']) }}</p>
                            </div>
                        </div>

                        <div style="display:flex; align-items:flex-end; justify-content:space-between; gap:.75rem; flex-wrap:wrap; margin-top:auto;">
                            <div>
                                <p class="text-xs text-slate-400">
                                    @if ($f['at']) {{ $f['at']->locale('id')->translatedFormat('j M Y, H:i') }} @endif
                                    @if ($f['by']) · {{ $f['by'] }} @endif
                                </p>
                                @if ($f['sha'] !== '')
                                    <p class="font-mono text-[11px] text-slate-400" title="SHA-256 {{ $f['sha'] }}">SHA-256 {{ substr($f['sha'], 0, 12) }}…</p>
                                @endif
                            </div>

                            @if ($exists)
                                <div style="display:flex; gap:.4rem;">
                                    @if (\App\Support\TicketHistory::isPdf($f['name']))
                                        <a href="{{ $f['url'] }}?inline=1" target="_blank" rel="noopener" class="btn-row btn-row--ghost" style="width:auto; justify-content:center; padding:.32rem .9rem;">Buka</a>
                                    @endif
                                    <a href="{{ $f['url'] }}" class="btn-row btn-row--soft" style="width:auto; justify-content:center; padding:.32rem .9rem;">Unduh</a>
                                </div>
                            @else
                                <span class="text-xs text-slate-400">Berkas tidak ditemukan</span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @empty
            <p class="rounded-lg bg-slate-50 py-6 text-center text-sm text-slate-400" style="margin-top:1rem;">Belum ada dokumen.</p>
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
            <ul style="list-style:none; margin:0; padding:0;">
                @foreach ($activities as $a)
                    @php $h = \App\Support\TicketHistory::activity($a); @endphp
                    <li class="border-t border-slate-100" style="display:flex; align-items:center; gap:1rem; padding:.9rem 1.75rem;">
                        <span aria-hidden="true" style="width:.7rem; height:.7rem; border-radius:9999px; flex-shrink:0; background:{{ $dotColor[$h['tone']] ?? $dotColor['info'] }};"></span>

                        <div style="flex:1; min-width:0;">
                            <p class="text-sm font-medium text-slate-800">{{ $h['title'] }}</p>
                            @if ($h['detail'])
                                <p class="text-xs text-slate-500">{{ $h['detail'] }}</p>
                            @endif
                        </div>

                        @if ($a->user?->name)
                            <span class="text-xs text-slate-500" style="flex-shrink:0;">{{ $a->user->name }}</span>
                        @endif

                        <span class="text-xs text-slate-400" style="flex-shrink:0; min-width:7.5rem; text-align:right;" title="{{ $a->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}">
                            {{ $a->created_at?->locale('id')->translatedFormat('j M Y, H:i') }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</section>
