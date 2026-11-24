<x-layouts.app title="Analisis Kerentanan">
    @php
        $id      = $ticketId ?? data_get($ticket, 'id');
        $agency  = data_get($ticket, 'institution', '-');
        $target  = data_get($ticket, 'target', '');
        $team    = data_get($ticket, 'team', data_get($ticket, 'analyst', '-'));
        $stage   = data_get($ticket, 'stage');
        $status  = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'][data_get($ticket, 'status')] ?? 'On Going';
        $total   = count($categories);
        $subConfig = config('owasp_sub', []);

        // Hanya tahap Penugasan / Analisis yang boleh diisi
        $canEdit = in_array($stage, ['assigned', 'analysis'], true);

        $steps   = ['Analisis', 'Perbaikan', 'Verifikasi', 'Selesai'];
        $stepNow = match ($stage) { 'remediation' => 1, 'verification' => 2, 'closed' => 3, default => 0 };
        $next    = match ($stage) {
            'submitted'    => 'Tiket belum ditugaskan. Tugaskan ke analis untuk memulai analisis.',
            'assigned',
            'analysis'     => 'Analis menentukan kategori OWASP yang ditemukan, lalu menekan "Lanjutkan ke Form Perbaikan".',
            'remediation'  => 'Menunggu dokumen perbaikan dari instansi. Analis mengunggahnya di halaman Perbaikan Kerentanan.',
            'verification' => 'Dokumen perbaikan sudah diunggah. Analis menilai tiap temuan di halaman Hasil Verifikasi.',
            'closed'       => 'Semua temuan sudah selesai. Tiket ditutup.',
            default        => '',
        };
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8">

        {{-- Breadcrumb + title --}}
        <nav class="text-sm text-slate-400">
            Uji Penetrasi <span class="mx-1">›</span>
            <span class="text-slate-700">Analisis Kerentanan</span>
        </nav>

        <div class="mt-2 flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Analisis Kerentanan</h1>
                <p class="text-sm text-slate-500">Tentukan kategori OWASP Top 10 yang teridentifikasi pada sistem ini.</p>
            </div>
        </div>

        @if (! $id)
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Pilih tiket terlebih dahulu dari daftar tiket di Dashboard.
            </div>
        @else

            {{-- Penunjuk langkah --}}
            <ol class="mt-5 flex items-center gap-2 text-xs">
                @foreach ($steps as $i => $label)
                    <li class="flex items-center gap-2">
                        <span class="grid h-6 w-6 place-items-center rounded-full font-semibold
                            {{ $i < $stepNow ? 'bg-emerald-500 text-white' : ($i === $stepNow ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-400') }}">
                            {{ $i < $stepNow ? '✓' : $i + 1 }}
                        </span>
                        <span class="{{ $i === $stepNow ? 'font-semibold text-slate-900' : 'text-slate-400' }}">{{ $label }}</span>
                        @if (! $loop->last)
                            <span class="mx-1 h-px w-8 bg-slate-200"></span>
                        @endif
                    </li>
                @endforeach
            </ol>

            {{-- Ticket summary --}}
            @if ($ticket)
                <div class="mt-5 flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="grid flex-1 grid-cols-3 gap-4">
                        <div>
                            <div class="text-[11px] uppercase text-slate-400">ID Tiket</div>
                            <div class="font-semibold text-blue-600">{{ $id }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-slate-400">Instansi & Target</div>
                            <div class="font-semibold text-slate-800">{{ $agency }}</div>
                            @if ($target)
                                <div class="text-xs text-slate-500">{{ $target }}</div>
                            @endif
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-slate-400">Tim Bertugas</div>
                            <div class="font-semibold text-slate-800">{{ $team }}</div>
                        </div>
                    </div>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-medium text-amber-700">{{ $status }}</span>
                </div>
            @endif

            {{-- Langkah berikutnya --}}
            @if ($next)
                <div class="mt-4 rounded-2xl border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-800">
                    <b>Langkah berikutnya:</b> {{ $next }}
                </div>
            @endif

            {{-- Tiket baru: harus ditugaskan dulu sebelum bisa dianalisis --}}
            @if ($stage === 'submitted' && Route::has('analysis.assign'))
                <div class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                    <p class="text-sm text-amber-800">Tiket ini belum ditugaskan. Tugaskan ke Anda untuk memulai analisis kerentanan.</p>
                    <form method="POST" action="{{ route('analysis.assign', $id) }}">
                        @csrf
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Tugaskan ke saya</button>
                    </form>
                </div>
            @endif

            {{-- Stats (updated live by the script below) --}}
            <div class="mt-4 grid grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-sm text-slate-500">Kategori OWASP terpilih</div>
                    <div class="mt-1">
                        <span id="stat-selected" class="text-3xl font-bold">0</span>
                        <span class="text-sm text-slate-400">dari {{ $total }}</span>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-sm text-slate-500">Total temuan</div>
                    <div class="mt-1">
                        <span id="stat-total" class="text-3xl font-bold text-red-600">0</span>
                        <span class="text-sm text-slate-400">kerentanan aktif</span>
                    </div>
                </div>
            </div>

            {{-- Form --}}
            <form id="analysis-form" method="POST" action="{{ route('analysis.update', $id) }}"
                  class="mt-4 rounded-2xl border border-slate-200 bg-white">
                @csrf
                @method('PUT')

                <div class="border-b border-slate-100 p-5">
                    <h2 class="font-semibold text-slate-900">Penentuan kerentanan (OWASP Top 10)</h2>
                    <p class="text-sm text-slate-500">
                        Centang kategori yang ditemukan. Klik panah di kanan untuk memilih jenis temuannya (subkategori),
                        jumlah kategori akan terisi otomatis.
                    </p>
                </div>

                @if (session('status'))
                    <div class="mx-5 mt-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mx-5 mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                        @foreach ($errors->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                @endif

                @if (! $canEdit && $stage !== 'submitted')
                    <div class="mx-5 mt-5 rounded-lg bg-slate-50 p-3 text-sm text-slate-600">
                        Analisis sudah dikirim. Halaman ini hanya untuk dilihat.
                    </div>
                @endif

                <fieldset @disabled(! $canEdit) class="contents">

                    {{-- OWASP rows --}}
                    <div class="space-y-3 p-5">
                        @foreach ($categories as $c)
                            @php
                                $code     = $c['code'];
                                $old      = old("findings.$code");
                                $isOn     = $old ? ! empty($old['selected']) : isset($saved[$code]);
                                $count    = $old ? (int) ($old['count'] ?? 0) : (int) ($saved[$code] ?? 0);
                                $defs     = $subConfig[$code] ?? [];
                                $subSaved = $old ? ($old['subs'] ?? []) : ($savedDetails[$code] ?? []);
                                $hasSubs  = ! empty($subSaved);
                            @endphp

                            <div data-row class="rounded-xl border transition">
                                <div class="flex items-center justify-between gap-3 px-4 py-3">
                                    <label class="flex min-w-0 cursor-pointer items-center gap-3">
                                        <input type="checkbox" data-check
                                               name="findings[{{ $code }}][selected]" value="1"
                                               class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600"
                                               @checked($isOn)>
                                        <span data-badge class="shrink-0 rounded px-2 py-0.5 text-xs font-semibold">{{ $code }}</span>
                                        <span data-name class="truncate text-sm">{{ $c['name'] }}</span>
                                    </label>

                                    <div class="flex shrink-0 items-center gap-3">
                                        <span data-sub-summary class="hidden text-xs text-blue-600"></span>
                                        <span class="text-xs text-slate-400">Jumlah temuan</span>
                                        <div data-stepper class="flex items-center rounded-lg border border-slate-200 bg-white">
                                            <button type="button" data-dec class="px-2 py-1 text-slate-500">−</button>
                                            <input type="number" data-count
                                                   name="findings[{{ $code }}][count]" min="0" max="999"
                                                   value="{{ $isOn ? max($count, 1) : 0 }}"
                                                   class="w-12 border-0 p-1 text-center text-sm">
                                            <button type="button" data-inc class="px-2 py-1 text-slate-500">+</button>
                                        </div>

                                        @if ($defs)
                                            <button type="button" data-toggle aria-label="Tampilkan subkategori"
                                                    class="grid h-8 w-8 place-items-center rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50">
                                                <svg data-chev class="h-4 w-4 transition {{ $hasSubs ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                                            </button>
                                        @endif
                                    </div>
                                </div>

                                {{-- Subkategori (dropdown) --}}
                                @if ($defs)
                                    <div data-panel class="{{ $hasSubs ? '' : 'hidden' }} border-t border-slate-100 bg-white px-4 py-3">
                                        <p class="mb-2 text-xs text-slate-400">Jenis temuan {{ $code }} (centang yang ditemukan, isi jumlahnya)</p>
                                        <div class="grid gap-1 sm:grid-cols-2">
                                            @foreach ($defs as $key => $d)
                                                @php $sv = $subSaved[$key] ?? null; @endphp
                                                <div data-sub class="flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 hover:bg-slate-50">
                                                    <label class="flex min-w-0 cursor-pointer items-center gap-2">
                                                        <input type="checkbox" data-sub-check
                                                               class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600"
                                                               @checked($sv !== null)>
                                                        <span class="truncate text-sm text-slate-700" title="{{ $d['name'] }}">{{ $d['name'] }}</span>
                                                        @if (! empty($d['cwe']))
                                                            <span class="shrink-0 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] text-slate-500">{{ $d['cwe'] }}</span>
                                                        @endif
                                                    </label>
                                                    <input type="number" data-sub-count
                                                           name="findings[{{ $code }}][subs][{{ $key }}]" min="1" max="999"
                                                           value="{{ $sv ?? 1 }}"
                                                           @disabled($sv === null)
                                                           class="w-14 shrink-0 rounded-md border border-slate-200 p-1 text-center text-sm disabled:bg-slate-50 disabled:text-slate-300">
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- Actions --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-5">
                        <div class="flex gap-2">
                            <a href="{{ url('/dashboard') }}"
                               class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Kembali</a>
                            <button name="action" value="draft"
                                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600 disabled:opacity-50">Simpan Draf</button>
                        </div>

                        <div class="text-right">
                            <button id="btn-continue" name="action" value="continue"
                                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
                                Lanjutkan ke Form Perbaikan
                            </button>
                            <p id="hint-continue" class="mt-1 hidden text-xs text-slate-400">Pilih minimal 1 kategori OWASP untuk melanjutkan.</p>
                        </div>
                    </div>
                </fieldset>
            </form>

        @endif
    </div>

    @push('scripts')
    <script>
        (() => {
            const rows  = document.querySelectorAll('[data-row]');
            const elSel = document.getElementById('stat-selected');
            const elTot = document.getElementById('stat-total');
            const btnGo = document.getElementById('btn-continue');
            const hint  = document.getElementById('hint-continue');
            if (!elSel || !elTot) return;

            const CAN_EDIT = @json($canEdit ?? false);
            const clamp = (v) => Math.min(999, Math.max(0, parseInt(v) || 0));

            function paint(row, on) {
                row.classList.toggle('border-blue-100', on);
                row.classList.toggle('bg-blue-50', on);
                row.classList.toggle('border-slate-200', !on);

                const badge = row.querySelector('[data-badge]');
                badge.classList.toggle('bg-blue-600', on);
                badge.classList.toggle('text-white', on);
                badge.classList.toggle('bg-slate-100', !on);
                badge.classList.toggle('text-slate-500', !on);

                const name = row.querySelector('[data-name]');
                name.classList.toggle('font-semibold', on);
                name.classList.toggle('text-slate-900', on);
                name.classList.toggle('text-slate-500', !on);

                row.querySelector('[data-stepper]').classList.toggle('opacity-40', !on);
            }

            function renderRow(row) {
                const check   = row.querySelector('[data-check]');
                const count   = row.querySelector('[data-count]');
                const subs    = [...row.querySelectorAll('[data-sub]')];
                const chosen  = subs.filter((s) => s.querySelector('[data-sub-check]').checked);
                const hasSubs = chosen.length > 0;

                // Input jumlah subkategori hanya aktif kalau subkategorinya dicentang
                subs.forEach((s) => {
                    s.querySelector('[data-sub-count]').disabled = !s.querySelector('[data-sub-check]').checked;
                });

                // Ada subkategori terpilih -> kategori otomatis terpilih, jumlah = total subkategori
                if (hasSubs) {
                    check.checked = true;
                    count.value = chosen.reduce((a, s) => a + clamp(s.querySelector('[data-sub-count]').value), 0);
                }

                const on = check.checked;
                count.readOnly = hasSubs;
                count.disabled = !on;
                row.querySelectorAll('[data-dec], [data-inc]').forEach((b) => b.disabled = !on || hasSubs);

                const summary = row.querySelector('[data-sub-summary]');
                if (summary) {
                    summary.textContent = hasSubs ? chosen.length + ' jenis dipilih' : '';
                    summary.classList.toggle('hidden', !hasSubs);
                }

                paint(row, on);
                return on ? clamp(count.value) : null;
            }

            function render() {
                let selected = 0, total = 0;
                rows.forEach((row) => {
                    const n = renderRow(row);
                    if (n !== null) { selected++; total += n; }
                });
                elSel.textContent = selected;
                elTot.textContent = total;

                const locked = !CAN_EDIT || selected === 0;
                if (btnGo) btnGo.disabled = locked;
                if (hint) hint.classList.toggle('hidden', !(CAN_EDIT && selected === 0));
            }

            rows.forEach((row) => {
                const check = row.querySelector('[data-check]');
                const count = row.querySelector('[data-count]');

                check.addEventListener('change', () => {
                    if (!check.checked) {
                        row.querySelectorAll('[data-sub-check]').forEach((c) => c.checked = false);
                    }
                    count.value = check.checked ? Math.max(clamp(count.value), 1) : 0;
                    render();
                });

                row.querySelector('[data-inc]').addEventListener('click', () => {
                    count.value = clamp(count.value) + 1;
                    render();
                });
                row.querySelector('[data-dec]').addEventListener('click', () => {
                    count.value = Math.max(1, clamp(count.value) - 1);
                    render();
                });
                count.addEventListener('input', () => {
                    count.value = clamp(count.value);
                    render();
                });

                row.querySelectorAll('[data-sub]').forEach((s) => {
                    s.querySelector('[data-sub-check]').addEventListener('change', render);
                    s.querySelector('[data-sub-count]').addEventListener('input', (e) => {
                        e.target.value = Math.max(1, clamp(e.target.value));
                        render();
                    });
                });

                const toggle = row.querySelector('[data-toggle]');
                if (toggle) {
                    toggle.addEventListener('click', () => {
                        row.querySelector('[data-panel]').classList.toggle('hidden');
                        row.querySelector('[data-chev]').classList.toggle('rotate-180');
                    });
                }
            });

            render();
        })();
    </script>
    @endpush
</x-layouts.app>