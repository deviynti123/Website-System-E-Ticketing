@php
    $badge = [
        'new'       => ['Baru', 'background:#ecfdf5;color:#047857;'],
        'update'    => ['Diperbarui', 'background:#eff6ff;color:#1d4ed8;'],
        'same'      => ['Tidak berubah', 'background:#f1f5f9;color:#475569;'],
        'duplicate' => ['Duplikat', 'background:#fffbeb;color:#b45309;'],
        'error'     => ['Error', 'background:#fef2f2;color:#b91c1c;'],
    ];
    $summary  = $preview['summary'] ?? [];
    $savable  = ($summary['new'] ?? 0) + ($summary['update'] ?? 0);
@endphp

<x-layouts.app title="Data Instansi">
    <div>
        <p class="text-xs text-slate-400">Beranda <span class="mx-1">/</span> <span class="text-slate-600">Data Instansi</span></p>
        <h1 class="mt-1 text-2xl font-bold text-slate-900">Data Instansi</h1>
        <p class="text-sm text-slate-500">Impor daftar instansi dari Excel. Nama yang sama dikenali sebagai satu instansi dan memakai satu ID.</p>
    </div>

    @if (session('status'))
        <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
            @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
        </div>
    @endif

    {{-- Unggah --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white" style="padding:1.5rem;">
        <h2 class="font-semibold text-slate-900">Impor dari Excel</h2>
        <p class="mt-1 text-sm text-slate-500">
            Format .xlsx atau .csv, maksimal 2 MB. Baris pertama berisi judul kolom:
            <b>Nama Instansi</b>, PIC, Email, No Telp. Hanya Nama Instansi yang wajib.
            Format kolom No Telp sebagai teks di Excel supaya angka 0 di depan tidak hilang.
        </p>

        <form method="POST" action="{{ route('institutions.preview') }}" enctype="multipart/form-data"
              style="margin-top:1rem;display:flex;flex-wrap:wrap;align-items:center;gap:.75rem;">
            @csrf
            <input type="file" name="file" accept=".xlsx,.csv,.txt" required
                   class="rounded-lg border border-slate-200 bg-white text-sm text-slate-700" style="padding:.45rem .6rem;max-width:100%;">
            <button type="submit" class="btn-cta" style="padding:.55rem 1.2rem;">Lihat pratinjau</button>
            <a href="{{ route('institutions.template') }}" class="btn-ghost" style="margin-left:auto;">Unduh template</a>
        </form>
    </section>

    {{-- Pratinjau --}}
    @if ($preview)
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white" style="padding:1.5rem;">
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;">
                <h2 class="font-semibold text-slate-900" style="margin-right:auto;">Pratinjau: {{ $preview['file_name'] }}</h2>
                @foreach ($badge as $key => [$text, $style])
                    @if (($summary[$key] ?? 0) > 0)
                        <span style="{{ $style }}border-radius:9999px;padding:.15rem .65rem;font-size:.75rem;font-weight:600;">{{ $summary[$key] }} {{ strtolower($text) }}</span>
                    @endif
                @endforeach
            </div>

            <div style="margin-top:1rem;overflow-x:auto;max-height:26rem;overflow-y:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.8125rem;">
                    <thead>
                        <tr style="text-align:left;color:#64748b;font-size:.75rem;">
                            <th style="padding:.5rem;">Baris</th>
                            <th style="padding:.5rem;">Nama Instansi</th>
                            <th style="padding:.5rem;">PIC</th>
                            <th style="padding:.5rem;">Email</th>
                            <th style="padding:.5rem;">No Telp</th>
                            <th style="padding:.5rem;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['rows'] as $r)
                            <tr style="border-top:1px solid #f1f5f9;">
                                <td style="padding:.5rem;color:#94a3b8;">{{ $r['line'] }}</td>
                                <td style="padding:.5rem;font-weight:500;">{{ $r['name'] ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $r['pic_name'] ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $r['pic_email'] ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $r['pic_phone'] ?: '-' }}</td>
                                <td style="padding:.5rem;">
                                    <span style="{{ $badge[$r['status']][1] }}border-radius:9999px;padding:.1rem .6rem;font-size:.7rem;font-weight:600;white-space:nowrap;">{{ $badge[$r['status']][0] }}</span>
                                    <div style="margin-top:.2rem;font-size:.7rem;color:#64748b;">{{ $r['message'] }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:1.25rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.75rem;">
                <form method="POST" action="{{ route('institutions.cancel') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn-ghost">Batal</button>
                </form>

                <form method="POST" action="{{ route('institutions.store') }}" style="display:flex;align-items:center;gap:1rem;">
                    @csrf
                    <span class="text-xs text-slate-500">
                        {{ $savable }} baris akan disimpan. Baris error dan duplikat dilewati.
                    </span>
                    <button type="submit" class="btn-cta" style="padding:.6rem 1.3rem;" @disabled($savable === 0)>Simpan {{ $savable }} instansi</button>
                </form>
            </div>
        </section>
    @endif

    {{-- Daftar instansi --}}
    <section class="mt-6 rounded-2xl border border-slate-200 bg-white" style="padding:1.5rem;">
        <h2 class="font-semibold text-slate-900">Daftar instansi <span class="text-sm font-normal text-slate-400">({{ $institutions->count() }})</span></h2>

        @if ($institutions->isEmpty())
            <p class="mt-3 text-sm text-slate-500">Belum ada instansi. Impor dari Excel di atas.</p>
        @else
            <div style="margin-top:1rem;overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.8125rem;">
                    <thead>
                        <tr style="text-align:left;color:#64748b;font-size:.75rem;">
                            <th style="padding:.5rem;">ID</th>
                            <th style="padding:.5rem;">Nama Instansi</th>
                            <th style="padding:.5rem;">PIC</th>
                            <th style="padding:.5rem;">Email</th>
                            <th style="padding:.5rem;">No Telp</th>
                            <th style="padding:.5rem;text-align:center;">Tiket</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($institutions as $i)
                            <tr style="border-top:1px solid #f1f5f9;">
                                <td style="padding:.5rem;color:#94a3b8;font-family:ui-monospace,monospace;white-space:nowrap;">{{ $i->code() }}</td>
                                <td style="padding:.5rem;font-weight:500;">{{ $i->name }}</td>
                                <td style="padding:.5rem;">{{ $i->pic_name ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $i->pic_email ?: '-' }}</td>
                                <td style="padding:.5rem;">{{ $i->pic_phone ?: '-' }}</td>
                                <td style="padding:.5rem;text-align:center;font-weight:600;">{{ $i->tickets_count }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>
