@php
    $serviceLabel = fn ($t) => $t->service_type === 'incident' ? 'Tanggap Insiden' : 'Uji Penetrasi';
    $sections = [
        ['Menunggu penugasan', 'Tiket baru dari tim piket yang belum punya tim pelaksana.', $waiting, 'Tugaskan'],
        ['Sudah ditugaskan', 'Tiket yang sedang dikerjakan. Tim dan jadwalnya masih bisa diubah.', $assigned, 'Ubah'],
    ];
@endphp

<x-layouts.app title="Penugasan Tim">
    <div class="mx-auto max-w-5xl">
        <div style="margin-top:.5rem;">
            <h1 class="text-2xl font-bold text-slate-900">Penugasan Tim</h1>
            <p class="text-sm text-slate-500" style="margin-top:.4rem;">Pilih pelaksana yang bertugas pada tiap tiket. Anggota tim akan mendapat notifikasi.</p>
        </div>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</div>
        @endif

        @foreach ($sections as [$title, $hint, $rows, $action])
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="px-6 pt-5">
                    <h2 class="font-semibold text-slate-900">{{ $title }} <span class="ml-1 text-sm font-normal text-slate-400">({{ $rows->count() }})</span></h2>
                    <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
                </div>

                @if ($rows->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-slate-400">Tidak ada tiket.</p>
                @else
                    <div class="overflow-x-auto" style="margin-top:1rem;">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-xs uppercase tracking-wide text-slate-400">
                                <tr>
                                    <th class="px-6 py-2 font-medium">Tiket</th>
                                    <th class="px-3 py-2 font-medium">Instansi</th>
                                    <th class="px-3 py-2 font-medium">Layanan</th>
                                    <th class="px-3 py-2 font-medium">Tim</th>
                                    <th class="px-6 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $t)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-3 font-mono font-semibold text-slate-800">{{ $t->code }}</td>
                                        <td class="px-3 py-3 text-slate-700">{{ $t->institution_name }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ $serviceLabel($t) }}</td>
                                        <td class="px-3 py-3 text-slate-500">{{ $t->members->pluck('name')->implode(', ') ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-right">
                                            <a href="{{ route('team-assignment.show', $t->code) }}" class="btn-ghost" style="padding:.35rem .9rem; font-size:.8125rem;">{{ $action }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div style="height:.75rem;"></div>
                @endif
            </section>
        @endforeach
    </div>
</x-layouts.app>
