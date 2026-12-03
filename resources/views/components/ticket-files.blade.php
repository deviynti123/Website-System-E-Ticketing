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

<section class="rounded-2xl border border-slate-200 bg-white" data-aos="fade-up" style="margin-top:2rem; padding:1.75rem;">
    <h2 class="font-semibold text-slate-900">Dokumen dan Riwayat</h2>
    <p class="mt-1 text-sm text-slate-500">Berkas yang pernah diunggah pada tiket {{ $ticket->code }} dan jejak aktivitasnya.</p>

    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 22rem), 1fr)); gap:2rem; margin-top:1.5rem; align-items:start;">

        {{-- Dokumen --}}
        <div style="min-width:0;">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dokumen</h3>

            @forelse ($groups as $group => $items)
                <p class="text-xs font-medium text-slate-500" style="margin-top:1rem;">{{ $group }}</p>
                <ul style="list-style:none; margin:.5rem 0 0; padding:0; display:flex; flex-direction:column; gap:.6rem;">
                    @foreach ($items as $f)
                        @php $exists = $disk->exists($f['path']); @endphp
                        <li class="rounded-xl border border-slate-200" style="display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; padding:.75rem;">
                            <span class="bg-blue-50 text-blue-600" style="display:grid; place-items:center; width:2.25rem; height:2.25rem; border-radius:.6rem; flex-shrink:0;">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></svg>
                            </span>

                            <div style="flex:1; min-width:11rem;">
                                <p class="text-sm font-medium text-slate-800" style="overflow-wrap:anywhere;" title="{{ $f['name'] }}">{{ $f['name'] }}</p>
                                <p class="text-xs text-slate-500">{{ $f['label'] }} · {{ \App\Support\TicketHistory::size($f['size']) }}</p>
                                <p class="text-xs text-slate-400">
                                    @if ($f['at']) {{ $f['at']->locale('id')->translatedFormat('j M Y, H:i') }} @endif
                                    @if ($f['by']) · oleh {{ $f['by'] }} @endif
                                </p>
                                @if ($f['sha'] !== '')
                                    <p class="font-mono text-[11px] text-slate-400" title="SHA-256 {{ $f['sha'] }}">SHA-256 {{ substr($f['sha'], 0, 12) }}…</p>
                                @endif
                            </div>

                            @if ($exists)
                                <div style="display:flex; gap:.4rem; flex-shrink:0;">
                                    @if (\App\Support\TicketHistory::isPdf($f['name']))
                                        <a href="{{ $f['url'] }}?inline=1" target="_blank" rel="noopener" class="btn-row btn-row--ghost" style="width:auto; justify-content:center; padding:.32rem .9rem;">Buka</a>
                                    @endif
                                    <a href="{{ $f['url'] }}" class="btn-row btn-row--soft" style="width:auto; justify-content:center; padding:.32rem .9rem;">Unduh</a>
                                </div>
                            @else
                                <span class="text-xs text-slate-400" style="flex-shrink:0;">Berkas tidak ditemukan</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @empty
                <p class="mt-3 rounded-lg bg-slate-50 py-6 text-center text-sm text-slate-400">Belum ada dokumen.</p>
            @endforelse
        </div>

        {{-- Riwayat --}}
        <div style="min-width:0;">
            <h3 class="text-xs font-semibold uppercase tracking-wide text-slate-400">Riwayat aktivitas</h3>

            @if ($activities->isEmpty())
                <p class="mt-3 rounded-lg bg-slate-50 py-6 text-center text-sm text-slate-400">Belum ada riwayat.</p>
            @else
                <ol style="list-style:none; margin:1rem 0 0; padding:0;">
                    @foreach ($activities as $a)
                        @php $h = \App\Support\TicketHistory::activity($a); @endphp
                        <li style="position:relative; padding:0 0 1.15rem 1.7rem;">
                            @unless ($loop->last)
                                <span aria-hidden="true" style="position:absolute; left:.42rem; top:1rem; bottom:-.1rem; width:2px; background:currentColor; opacity:.12;"></span>
                            @endunless
                            <span aria-hidden="true" style="position:absolute; left:0; top:.28rem; width:.9rem; height:.9rem; border-radius:9999px; background:{{ $dotColor[$h['tone']] ?? $dotColor['info'] }};"></span>

                            <p class="text-sm font-medium text-slate-800">
                                {{ $h['title'] }}
                                @if ($h['detail']) <span class="font-normal text-slate-500">· {{ $h['detail'] }}</span> @endif
                            </p>
                            <p class="text-xs text-slate-400" title="{{ $a->created_at?->locale('id')->translatedFormat('j F Y, H:i') }}">
                                @if ($a->user?->name) oleh {{ $a->user->name }} · @endif
                                {{ $a->created_at?->locale('id')->diffForHumans() }}
                            </p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </div>
    </div>
</section>
