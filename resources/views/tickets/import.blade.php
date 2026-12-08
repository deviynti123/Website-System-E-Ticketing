@php
    $summary = $preview['summary'] ?? [];
    $okTickets = $summary['ok'] ?? 0;
@endphp

<x-layouts.app title="Impor Tiket dari Excel">
    <div>
        <p class="text-xs text-slate-400">Beranda <span class="mx-1">/</span> <span class="text-slate-600">Impor Tiket</span></p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Impor Tiket dari Excel</h1>
        <p class="text-sm text-slate-500">Buat banyak tiket sekaligus beserta temuannya dari satu berkas Excel.</p>
    </div>

    @if ($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    {{-- Unggah --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white" style="padding:1.5rem;">
        <h2 class="font-semibold text-slate-900">Unggah berkas</h2>
        <p class="mt-1 text-sm text-slate-500">
            Format .xlsx atau .csv, maksimal 2 MB. <b>Satu baris = satu temuan.</b> Baris dengan kolom <b>Kode</b> yang sama digabung menjadi satu tiket
            (kalau Kode kosong, digabung berdasarkan instansi dan jenis layanan yang sama).
        </p>
        <ul class="mt-2 text-xs text-slate-500" style="list-style:disc;padding-left:1.1rem;">
            <li>Kolom wajib: <b>Nama Instansi</b> dan <b>Jenis Layanan</b> (Uji Penetrasi atau Tanggap Insiden).</li>
            <li>Kolom temuan: <b>Kategori</b> (kode seperti A01 atau RW, atau namanya) dan <b>Temuan</b>. Boleh dikosongkan kalau tiket belum punya temuan.</li>
            <li>Kolom lain (opsional): PIC, Email, No Telp, Tim, Tanggal Mulai, Tanggal Selesai (format 31/12/2026).</li>
            <li>Tiket hasil impor masuk sebagai <b>draf analisis</b> yang masih bisa diubah di halaman Analisis Kerentanan.</li>
        </ul>

        <form method="POST" action="{{ route('ticket-import.preview') }}" enctype="multipart/form-data"
              style="margin-top:1rem;display:flex;flex-wrap:wrap;align-items:center;gap:.75rem;">
            @csrf
            <input type="file" name="file" accept=".xlsx,.csv,.txt" required
                   class="rounded-lg border border-slate-200 bg-white text-sm text-slate-700" style="padding:.45rem .6rem;max-width:100%;">
            <button type="submit" class="btn-cta" style="padding:.55rem 1.2rem;">Lihat pratinjau</button>
            <a href="{{ route('ticket-import.template') }}" class="btn-ghost" style="margin-left:auto;">Unduh template</a>
        </form>
    </section>

    {{-- Pratinjau --}}
    @if ($preview)
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white" style="padding:1.5rem;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;">
                <h2 class="font-semibold text-slate-900" style="margin-right:auto;">Pratinjau: {{ $preview['file_name'] }}</h2>
                <span style="background:#ecfdf5;color:#047857;border-radius:9999px;padding:.15rem .65rem;font-size:.75rem;font-weight:600;">{{ $summary['ok'] }} tiket siap</span>
                <span style="background:#eff6ff;color:#1d4ed8;border-radius:9999px;padding:.15rem .65rem;font-size:.75rem;font-weight:600;">{{ $summary['findings'] }} temuan</span>
                @if ($summary['error'] > 0)
                    <span style="background:#fef2f2;color:#b91c1c;border-radius:9999px;padding:.15rem .65rem;font-size:.75rem;font-weight:600;">{{ $summary['error'] }} tiket error</span>
                @endif
            </div>

            <div style="margin-top:1rem;overflow-x:auto;max-height:28rem;overflow-y:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.8125rem;">
                    <thead>
                        <tr style="text-align:left;color:#64748b;font-size:.75rem;">
                            <th style="padding:.5rem;">Baris</th>
                            <th style="padding:.5rem;">Instansi</th>
                            <th style="padding:.5rem;">Jenis Layanan</th>
                            <th style="padding:.5rem;">Tim</th>
                            <th style="padding:.5rem;">Temuan</th>
                            <th style="padding:.5rem;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['tickets'] as $t)
                            @php
                                $byCategory = collect($t['findings'])->groupBy('category')->map->count();
                            @endphp
                            <tr style="border-top:1px solid #f1f5f9;vertical-align:top;">
                                <td style="padding:.5rem;color:#94a3b8;white-space:nowrap;">{{ implode(', ', $t['lines']) }}</td>
                                <td style="padding:.5rem;font-weight:500;">{{ $t['institution'] ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $t['service_label'] ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $t['team'] ?: '-' }}</td>
                                <td style="padding:.5rem;">
                                    @forelse ($byCategory as $code => $n)
                                        <span style="display:inline-block;margin:0 .25rem .25rem 0;background:#eff6ff;color:#1d4ed8;border-radius:.4rem;padding:.05rem .45rem;font-size:.7rem;font-weight:600;">{{ $code }} {{ $n }}</span>
                                    @empty
                                        <span class="text-slate-400">Belum ada temuan</span>
                                    @endforelse
                                </td>
                                <td style="padding:.5rem;">
                                    @if ($t['status'] === 'ok')
                                        <span style="background:#ecfdf5;color:#047857;border-radius:9999px;padding:.1rem .6rem;font-size:.7rem;font-weight:600;">Siap</span>
                                    @else
                                        <span style="background:#fef2f2;color:#b91c1c;border-radius:9999px;padding:.1rem .6rem;font-size:.7rem;font-weight:600;">Error</span>
                                        @foreach ($t['errors'] as $err)
                                            <div style="margin-top:.2rem;font-size:.7rem;color:#b91c1c;">{{ $err }}</div>
                                        @endforeach
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:1.25rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                <form method="POST" action="{{ route('ticket-import.cancel') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-ghost">Batal</button>
                </form>

                <form method="POST" action="{{ route('ticket-import.store') }}" style="display:flex;align-items:center;gap:1rem;">
                    @csrf
                    <span class="text-xs text-slate-500">Tiket yang error dilewati, yang siap tetap dibuat.</span>
                    <button type="submit" class="btn-cta" style="padding:.6rem 1.3rem;" @disabled($okTickets === 0)>Buat {{ $okTickets }} tiket</button>
                </form>
            </div>
        </section>
    @endif
</x-layouts.app>
