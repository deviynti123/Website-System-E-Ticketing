<x-layouts.app :title="$title">
    <div data-aos="fade-down" data-aos-once="true">
        <a href="{{ route('dashboard') }}" class="text-xs font-medium text-blue-600 hover:underline">&larr; Kembali ke Dashboard</a>
        <h1 class="mt-2 text-2xl font-bold text-slate-900">{{ $title }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
    </div>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" data-aos="fade-up" data-aos-once="true">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead>
                    <tr class="border-b border-slate-100 text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                        <th class="px-5 py-3">Instansi</th>
                        <th class="px-5 py-3 text-center">Tiket</th>
                        @if ($isIncident)
                            <th class="px-5 py-3">Jenis insiden</th>
                        @endif
                        <th class="px-5 py-3">{{ $isIncident ? 'Temuan insiden' : 'Kerentanan' }}</th>
                        <th class="px-5 py-3 text-center">Open</th>
                        <th class="px-5 py-3 text-center">Partially open</th>
                        <th class="px-5 py-3 text-center">Close</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr>
                            <td class="px-5 py-3 font-medium text-slate-900">{{ $row['name'] }}</td>
                            <td class="px-5 py-3 text-center tabular-nums text-slate-700">{{ $row['tickets'] }}</td>
                            @if ($isIncident)
                                <td class="px-5 py-3 text-slate-700">
                                    @forelse ($row['incidents'] as $type => $count)
                                        <span style="display:inline-block; margin:0 .6rem .15rem 0;">{{ $type }} <b>{{ $count }}</b></span>
                                    @empty
                                        <span class="text-slate-400">-</span>
                                    @endforelse
                                </td>
                            @endif
                            <td class="px-5 py-3">
                                @forelse ($row['vulns'] as $code => $vuln)
                                    <span class="rounded-md bg-slate-100 text-xs text-slate-700" style="display:inline-block; margin:0 .35rem .3rem 0; padding:.15rem .5rem;" title="{{ $vuln['name'] }}">
                                        <b>{{ $code }}</b> {{ $vuln['name'] }} ({{ $vuln['count'] }})
                                    </span>
                                @empty
                                    <span class="text-xs text-slate-400">Belum ada temuan</span>
                                @endforelse
                            </td>
                            <td class="px-5 py-3 text-center font-semibold tabular-nums" style="color:#ea580c;">{{ $row['open'] }}</td>
                            <td class="px-5 py-3 text-center font-semibold tabular-nums" style="color:#d97706;">{{ $row['partial'] }}</td>
                            <td class="px-5 py-3 text-center font-semibold tabular-nums" style="color:#059669;">{{ $row['close'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isIncident ? 7 : 6 }}" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada tiket untuk layanan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rows)
                    <tfoot>
                        <tr class="border-t border-slate-200 bg-slate-50 text-sm font-semibold text-slate-900">
                            <td class="px-5 py-3">{{ $totals['institutions'] }} instansi</td>
                            <td class="px-5 py-3 text-center tabular-nums">{{ $totals['tickets'] }}</td>
                            <td class="px-5 py-3" colspan="{{ $isIncident ? 2 : 1 }}"></td>
                            <td class="px-5 py-3 text-center tabular-nums" style="color:#ea580c;">{{ $totals['open'] }}</td>
                            <td class="px-5 py-3 text-center tabular-nums" style="color:#d97706;">{{ $totals['partial'] }}</td>
                            <td class="px-5 py-3 text-center tabular-nums" style="color:#059669;">{{ $totals['close'] }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </section>
</x-layouts.app>
