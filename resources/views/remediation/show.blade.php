<x-layouts.app title="Form Perbaikan">
    @php
        $rows        = $progress['rows'];
        $withFinding = $rows->where('has_finding', true);
        $selected    = $withFinding->count();
        $findings    = $withFinding->sum('count');
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8">

        <div class="flex items-start justify-between" data-aos="fade-down" style="margin-top:.5rem;">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Perbaikan Kerentanan</h1>
                <p class="text-sm text-slate-500" style="margin-top:.4rem;">Unggah dokumen perbaikan atas temuan kerentanan yang teridentifikasi.</p>
            </div>
        </div>

        @include('remediation._summary')

        {{-- Ringkasan kemajuan (Tanggap Insiden tidak menampilkan ini) --}}
        @unless ($isIncident)
            @if ($progress['passed'])
                <div style="margin-top:1.5rem;" data-aos="fade-up" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    Semua temuan sudah selesai.
                </div>
            @else
                <div style="margin-top:1.5rem;" data-aos="fade-up" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <b>{{ $progress['unresolved'] }}</b> kategori masih punya temuan yang belum selesai. Unggah dokumen perbaikan untuk diverifikasi.
                </div>
            @endif
        @endunless

        {{-- Stats --}}
        <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="200" class="grid grid-cols-2 gap-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-sm text-slate-500">Kategori {{ $isIncident ? 'insiden' : 'OWASP' }} terpilih</div>
                <div class="mt-1">
                    <span class="text-3xl font-bold">{{ $selected }}</span>
                    <span class="text-sm text-slate-400">dari {{ $rows->count() }}</span>
                </div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5">
                <div class="text-sm text-slate-500">Total temuan</div>
                <div class="mt-1">
                    <span class="text-3xl font-bold text-red-600">{{ $findings }}</span>
                    <span class="text-sm text-slate-400">kerentanan aktif</span>
                </div>
            </div>
        </div>

        @php $stage = data_get($ticket, 'stage'); $canUpload = $stage === 'remediation'; @endphp
        @unless ($canUpload)
            <div data-aos="fade-up" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800" style="margin-top:1.5rem;">
                <span>
                    @if (in_array($stage, ['verification', 'closed'], true))
                        <b>Dokumen perbaikan sudah diunggah</b> (cukup satu kali). Status temuan ditentukan di halaman Hasil Verifikasi.
                    @else
                        Dokumen perbaikan bisa diunggah setelah hasil analisis dikirim.
                    @endif
                </span>
                @if (in_array($stage, ['verification', 'closed'], true))
                    <a href="{{ route('remediation.result', $ticketId) }}" class="btn-cta" style="padding:.5rem 1.1rem;">Buka Hasil Verifikasi</a>
                @endif
            </div>
        @endunless

        <form method="POST" action="{{ route('remediation.store', $ticketId) }}" enctype="multipart/form-data"
              class="rounded-2xl border border-slate-200 bg-white" data-aos="fade-up"
              style="margin-top:1.5rem; @unless ($canUpload) opacity:.55; pointer-events:none; @endunless" @unless ($canUpload) aria-disabled="true" @endunless>
            @csrf

            <div class="border-b border-slate-100 p-5">
                <h2 class="font-semibold text-slate-900">Dokumen perbaikan</h2>
                <p class="text-sm text-slate-500">Lampirkan laporan perbaikan untuk kategori yang memiliki temuan.</p>

                @if ($withFinding->isNotEmpty())
                    <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="300" class="flex flex-wrap gap-2">
                        @foreach ($withFinding as $r)
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-medium text-blue-700">
                                {{ $r['code'] }} · {{ $r['count'] }} temuan
                            </span>
                        @endforeach
                    </div>
                @endif
            </div>

            @if ($errors->any())
                <div class="mx-5 mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            <div class="p-5">
                <label for="report" id="dropzone"
                       class="flex cursor-pointer flex-col items-center rounded-2xl border-2 border-dashed border-slate-200 bg-slate-50 px-6 py-12 text-center transition">
                    <span class="grid h-10 w-10 place-items-center rounded-xl bg-white shadow-sm">
                        <svg class="h-5 w-5 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 16a4 4 0 0 1-.9-7.9A5 5 0 0 1 16 7a4.5 4.5 0 0 1 1 8.9M12 12v8m0-8-3 3m3-3 3 3"/>
                        </svg>
                    </span>
                    <span class="mt-4 text-sm font-semibold text-slate-800">
                        Tarik &amp; lepas berkas di sini, atau <span class="text-blue-600">pilih file</span>
                    </span>
                    <span class="mt-1 text-xs text-slate-400">Format PDF, DOCX resmi bertandatangan digital BSrE (Maks. 10 MB)</span>
                    <input id="report" type="file" name="report" accept=".pdf,.docx" class="sr-only">
                </label>

                <p id="file-error" class="mt-3 hidden rounded-lg bg-red-50 p-3 text-sm text-red-700"></p>

                <div id="file-info" class="mt-3 hidden items-center justify-between rounded-xl border border-slate-200 bg-slate-50 p-3">
                    <div>
                        <p data-name class="text-sm font-medium text-slate-800"></p>
                        <p data-size class="font-mono text-[11px] text-slate-400"></p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">Siap diunggah</span>
                </div>

                @if ($report)
                    <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="400" class="rounded-xl border border-slate-200 bg-white p-3">
                        <p class="text-[11px] uppercase text-slate-400">Dokumen terakhir terkirim</p>
                        <p class="text-sm font-medium text-slate-800">{{ $report['name'] }}</p>
                        <p class="font-mono text-[11px] text-slate-400">
                            {{ number_format($report['size'] / 1048576, 1) }} MB · SHA-256 {{ substr($report['sha256'], 0, 16) }}…
                        </p>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100" style="padding:1.25rem 1.5rem;">
                <a href="{{ route('analysis.show', $ticketId) }}" class="btn-ghost">Batal</a>
                <button id="submit-btn" type="submit" disabled class="btn-cta" style="padding:.6rem 1.1rem .6rem 1.3rem;">
                    Kirim Dokumen Perbaikan
                    <span class="ic"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg></span>
                </button>
            </div>
        </form>

        <x-ticket-files :ticket="$ticketModel" />
    </div>

    @push('scripts')
    <script>
        (() => {
            const input  = document.getElementById('report');
            const zone   = document.getElementById('dropzone');
            const info   = document.getElementById('file-info');
            const err    = document.getElementById('file-error');
            const submit = document.getElementById('submit-btn');
            if (!input) return;

            const MAX = 10 * 1024 * 1024;
            const fmt = (b) => b > 1048576 ? (b / 1048576).toFixed(1) + ' MB' : Math.ceil(b / 1024) + ' KB';

            function showError(msg) {
                err.textContent = msg;
                err.classList.remove('hidden');
                input.value = '';
            }

            function check() {
                const f = input.files[0];
                err.classList.add('hidden');
                info.classList.add('hidden');
                info.classList.remove('flex');
                submit.disabled = true;
                if (!f) return;
                if (!/\.(pdf|docx)$/i.test(f.name)) return showError('Format file harus PDF atau DOCX.');
                if (f.size > MAX) return showError('Ukuran file maksimal 10 MB.');
                info.querySelector('[data-name]').textContent = f.name;
                info.querySelector('[data-size]').textContent = fmt(f.size);
                info.classList.remove('hidden');
                info.classList.add('flex');
                submit.disabled = false;
            }

            input.addEventListener('change', check);

            ['dragenter', 'dragover'].forEach((ev) => zone.addEventListener(ev, (e) => {
                e.preventDefault();
                zone.classList.add('border-blue-400', 'bg-blue-50');
            }));
            ['dragleave', 'drop'].forEach((ev) => zone.addEventListener(ev, (e) => {
                e.preventDefault();
                zone.classList.remove('border-blue-400', 'bg-blue-50');
            }));
            zone.addEventListener('drop', (e) => {
                if (e.dataTransfer.files.length) {
                    input.files = e.dataTransfer.files;
                    check();
                }
            });
        })();
    </script>
    @endpush
</x-layouts.app>