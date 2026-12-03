@php
    $d = $draft['data'];
    $docs = $draft['documents'];
    $fmt = fn ($date) => \Carbon\Carbon::parse($date)->format('d/m/Y');
    $govEmail = str_ends_with(strtolower($d['pic_email']), '.go.id');
    $edit = 'flex items-center gap-1.5 rounded-lg bg-blue-50 px-3 py-1.5 text-xs font-medium text-blue-600 hover:bg-blue-100';
    $penIcon = '<svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 20h4L19 9l-4-4L4 16v4Z"/></svg>';
    $label = 'text-xs text-slate-400';
    $value = 'mt-0.5 font-semibold text-slate-800';
@endphp

<x-layouts.app title="Review Pengajuan Tiket">
    <p class="text-xs text-slate-400">Uji Penetrasi <span class="mx-1">/</span> <span class="text-slate-600">Formulir Pengajuan Baru</span></p>
    <h1 class="mt-1 text-2xl font-bold text-slate-900">Pengajuan Tiket Uji Penetrasi</h1>
    <p class="text-sm text-slate-500">Periksa kembali semua data sebelum tiket dikirim.</p>

    <x-stepper :current="4" class="mt-6" />

    <div class="mt-6 space-y-6">
        {{-- 1. Pemohon --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900">1. Data Pemohon &amp; Instansi</h2>
                        <p class="text-sm text-slate-500">Informasi identitas instansi pelaksana dan penanggung jawab permohonan</p>
                    </div>
                </div>
                <a href="{{ route('tickets.create', ['step' => 1]) }}" class="{{ $edit }}">{!! $penIcon !!} Ubah Data</a>
            </div>

            <dl class="mt-6 grid gap-x-10 gap-y-5 border-t border-slate-100 pt-5 text-sm md:grid-cols-2">
                <div><dt class="{{ $label }}">Nama Instansi</dt><dd class="{{ $value }}">{{ $d['institution_name'] }}</dd></div>
                <div><dt class="{{ $label }}">Nomor Tiket</dt><dd class="{{ $value }} font-mono">{{ $ticketCode }}</dd></div>
                <div><dt class="{{ $label }}">Penanggung Jawab</dt><dd class="{{ $value }}">{{ $d['pic_name'] }}</dd></div>
                <div>
                    <dt class="{{ $label }}">Email</dt>
                    <dd class="{{ $value }}">{{ $d['pic_email'] }}</dd>
                    @if ($govEmail) <p class="text-xs font-medium text-emerald-600">Domain Gov Terverifikasi</p> @endif
                </div>
                <div><dt class="{{ $label }}">Nomor Surat</dt><dd class="{{ $value }} font-mono">{{ data_get($d, 'institution_number') ?: '-' }}</dd></div>
                <div><dt class="{{ $label }}">WhatsApp / Telepon</dt><dd class="{{ $value }} font-mono">{{ $d['pic_phone'] }}</dd></div>
                <div class="md:col-span-2"><dt class="{{ $label }}">Target Aset / Sistem yang Diuji</dt><dd class="{{ $value }}" style="overflow-wrap:anywhere;">{{ data_get($d, 'target') ?: '-' }}</dd></div>
            </dl>
        </section>

        {{-- 2. Dokumen --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></svg>
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900">2. Dokumen Pendukung</h2>
                        <p class="text-sm text-slate-500">NDA dan surat permohonan yang akan dilampirkan pada tiket.</p>
                    </div>
                </div>
                <span class="rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">Lengkap</span>
            </div>

            <div class="mt-5 space-y-3 border-t border-slate-100 pt-5">
                @foreach (['nda' => 'Dokumen NDA', 'letter' => 'Surat Permohonan'] as $key => $title)
                    @php $isPdf = str_ends_with(strtolower($docs[$key]['name']), '.pdf'); @endphp
                    <div class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-3">
                        <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-[10px] font-bold {{ $isPdf ? 'bg-red-50 text-red-500' : 'bg-blue-50 text-blue-600' }}">{{ $isPdf ? 'PDF' : 'DOCX' }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-slate-800">{{ $title }}: {{ $docs[$key]['name'] }}</p>
                            <p class="font-mono text-[11px] text-slate-500">{{ number_format($docs[$key]['size'] / 1048576, 1) }} MB • SHA-256 {{ substr($docs[$key]['sha256'], 0, 12) }}…</p>
                        </div>
                        <a href="{{ route('tickets.create', ['step' => 2]) }}" class="text-blue-600 hover:text-blue-700" aria-label="Ganti {{ $title }}">{!! $penIcon !!}</a>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 3. Tim --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M17 14a6 6 0 0 1 4 6"/></svg>
                    </span>
                    <div>
                        <h2 class="font-semibold text-slate-900">3. Detail Penugasan Tim</h2>
                        <p class="text-sm text-slate-500">Tim penguji dan jadwal pelaksanaan.</p>
                    </div>
                </div>
                <a href="{{ route('tickets.create', ['step' => 3]) }}" class="{{ $edit }}">{!! $penIcon !!} Ubah Data</a>
            </div>

            <dl class="mt-6 grid gap-x-10 gap-y-5 border-t border-slate-100 pt-5 text-sm md:grid-cols-2">
                <div><dt class="{{ $label }}">Tim Bertugas</dt><dd class="{{ $value }}">{{ $d['team'] }}</dd></div>
                <div><dt class="{{ $label }}">Email PIC</dt><dd class="{{ $value }}">{{ $d['team_email'] }}</dd></div>
                <div><dt class="{{ $label }}">Tanggal Mulai Pengujian</dt><dd class="{{ $value }} font-mono">{{ $fmt($d['start_date']) }}</dd></div>
                <div><dt class="{{ $label }}">Estimasi Selesai</dt><dd class="{{ $value }} font-mono">{{ $fmt($d['end_date']) }}</dd></div>
            </dl>
        </section>

        {{-- Komitmen + kirim --}}
        <form method="POST" action="{{ route('tickets.finalize') }}" class="space-y-6">
            @csrf
            <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-blue-100 bg-blue-50/60 p-5">
                <input type="checkbox" name="commitment" value="1" class="mt-1 h-4 w-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>
                    <span class="block text-sm font-semibold text-slate-900">Pernyataan Komitmen</span>
                    <span class="mt-1 block text-sm leading-relaxed text-slate-600">
                        Saya menyatakan bahwa data dan dokumen yang disampaikan adalah benar, bersedia mematuhi ketentuan NDA,
                        dan memberikan izin pengujian hanya pada aset yang tercantum dalam permohonan ini.
                    </span>
                </span>
            </label>
            @error('commitment') <p class="-mt-4 text-sm text-red-600">{{ $message }}</p> @enderror

            <div class="flex items-center justify-between">
                <a href="{{ route('tickets.create', ['step' => 3]) }}" class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
                    Kembali
                </a>
                <button type="submit" class="flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200 hover:bg-blue-700">
                    Konfirmasi &amp; Kirim Tiket
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 12 20 4l-4 16-4-7-8-1Z"/></svg>
                </button>
            </div>
        </form>
    </div>
</x-layouts.app>