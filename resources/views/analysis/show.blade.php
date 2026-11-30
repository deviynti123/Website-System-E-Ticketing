<x-layouts.app title="Analisis Kerentanan">
    @php
        $id      = $ticketId ?? data_get($ticket, 'id');
        $agency  = data_get($ticket, 'institution', '-');
        $target  = data_get($ticket, 'target', '');
        $team    = data_get($ticket, 'team', data_get($ticket, 'analyst', '-'));
        $status  = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'][data_get($ticket, 'status')] ?? 'On Going';
        $statusClass = ['Open' => 'bg-emerald-100 text-emerald-700', 'On Going' => 'bg-amber-100 text-amber-700', 'Closed' => 'bg-red-100 text-red-600'][$status];
        $total   = count($categories);
        $editable = in_array($stage, ['assigned', 'analysis'], true);
        $hasOld  = old('findings') !== null;

        // Penjelasan untuk tahap yang bukan giliran analis
        $waiting = [
            'submitted'    => 'Tiket belum ditugaskan. Klik "Tugaskan ke saya" di bagian atas untuk mengambil tiket ini.',
            'remediation'  => 'Hasil analisis sudah dikirim. Menunggu instansi mengunggah perbaikan.',
            'verification' => 'Perbaikan sudah diunggah. Menunggu verifikasi analis.',
            'closed'       => 'Tiket ini sudah selesai.',
        ];
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8">

        {{-- Breadcrumb + title --}}
        <nav class="text-sm text-slate-400">
            {{ $serviceLabel }} <span class="mx-1">&rsaquo;</span>
            <span class="text-slate-700">Analisis Kerentanan</span>
        </nav>

        <div class="mt-2 flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Analisis Kerentanan</h1>
                <p class="text-sm text-slate-500">Nilai tiap kategori OWASP Top 10: belum diuji, aman, atau ada temuan.</p>
            </div>
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600">CSIRT-ID AUDIT-ENG</span>
        </div>

        @if (! $id)
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Pilih tiket terlebih dahulu dari daftar tiket di Dashboard.
            </div>
        @else

            {{-- Posisi tiket saat ini --}}
            <x-ticket-progress :stage="$stage" class="mt-5" />

            {{-- Langkah berikutnya --}}
            @if ($editable)
                <div class="mt-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                    <span class="font-semibold">Langkah Anda:</span>
                    nilai minimal {{ $minAssessed }} kategori, lalu kirim hasilnya. Instansi kemudian mengunggah perbaikan untuk setiap temuan.
                </div>
            @elseif ($stage === 'submitted')
                {{-- Tim menugaskan dirinya sendiri, tanpa admin --}}
                <div class="mt-3 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4">
                    <p class="text-sm text-blue-800">
                        Tiket ini belum ditugaskan. Ambil tiket ini untuk mulai menganalisis.
                    </p>
                    @if (auth()->user()?->hasRole(\App\Models\User::ROLE_ANALIS))
                        <form method="POST" action="{{ route('analysis.assign', $id) }}">
                            @csrf
                            <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-blue-700">
                                Tugaskan ke saya
                            </button>
                        </form>
                    @else
                        <span class="text-xs text-blue-700">Hanya pengguna dengan role analis yang bisa mengambil tiket.</span>
                    @endif
                </div>
            @else
                <div class="mt-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    {{ $waiting[$stage] ?? 'Analisis tidak dapat diubah pada tahap ini.' }}
                </div>
            @endif

            {{-- Ticket summary --}}
            @if ($ticket)
                <div class="mt-3 flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="grid flex-1 grid-cols-3 gap-4">
                        <div>
                            <div class="text-[11px] uppercase text-slate-400">ID Tiket</div>
                            <div class="font-semibold text-blue-600">{{ $id }}</div>
                        </div>
                        <div>
                            <div class="text-[11px] uppercase text-slate-400">Instansi &amp; Target</div>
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
                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClass }}">{{ $status }}</span>
                </div>
            @endif

            {{-- Ringkasan (diperbarui langsung oleh skrip di bawah) --}}
            <div class="mt-4 grid grid-cols-3 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-sm text-slate-500">Kategori dinilai</div>
                    <div class="mt-1">
                        <span id="stat-assessed" class="text-3xl font-bold">0</span>
                        <span class="text-sm text-slate-400">dari {{ $total }} (minimal {{ $minAssessed }})</span>
                    </div>
                </div>
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-sm text-slate-500">Kategori ada temuan</div>
                    <div class="mt-1">
                        <span id="stat-findings" class="text-3xl font-bold">0</span>
                        <span class="text-sm text-slate-400">kategori</span>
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
                  class="mt-4 rounded-2xl border border-slate-200 bg-white"
                  data-min="{{ $minAssessed }}" data-editable="{{ $editable ? '1' : '0' }}">
                @csrf
                @method('PUT')

                <div class="border-b border-slate-100 p-5">
                    <h2 class="font-semibold text-slate-900">Penilaian kerentanan (OWASP Top 10)</h2>
                    <p class="text-sm text-slate-500">
                        Klik sebuah kategori untuk membuka subkategorinya. Pilih "Ada temuan" lalu centang jenis temuan yang ditemukan.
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

                @unless ($editable)
                    <div class="mx-5 mt-5 flex items-start gap-2 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                        <svg class="mt-0.5 h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                        <span>
                            Form terkunci, belum bisa diisi.
                            {{ $waiting[$stage] ?? 'Analisis tidak dapat diubah pada tahap ini.' }}
                        </span>
                    </div>
                @endunless

                {{-- Kategori OWASP --}}
                <div class="space-y-3 p-5 {{ $editable ? '' : 'opacity-60' }}">
                    @foreach ($categories as $c)
                        @php
                            $code       = $c['code'];
                            $sv         = $saved[$code] ?? null;
                            $state      = $hasOld ? old("findings.$code.state", 'not_tested') : ($sv['state'] ?? 'not_tested');
                            $subItems   = $catalog[$code] ?? [];
                            $savedItems = $sv['items'] ?? [];
                            $manual     = $hasOld
                                ? (int) old("findings.$code.count", 1)
                                : (int) (empty($savedItems) ? ($sv['count'] ?? 1) : 1);
                            $manual     = max($manual, 1);
                        @endphp

                        <div data-cat data-state="{{ $state }}"
                             class="rounded-xl border border-slate-200 bg-white transition data-[state=finding]:border-red-200 data-[state=finding]:bg-red-50/40 data-[state=safe]:border-emerald-200 data-[state=safe]:bg-emerald-50/40">

                            <div class="flex flex-wrap items-center gap-3 px-4 py-3">
                                <button type="button" data-toggle aria-expanded="false"
                                        class="flex min-w-0 flex-1 items-center gap-3 text-left">
                                    <span class="shrink-0 rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $code }}</span>
                                    <span class="truncate text-sm font-medium text-slate-800">{{ $c['name'] }}</span>
                                    <span data-total-pill class="hidden shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">0 temuan</span>
                                    <svg data-chev class="ml-auto h-4 w-4 shrink-0 text-slate-400 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                                </button>

                                {{-- Tiga pilihan penilaian --}}
                                <div class="flex shrink-0 rounded-lg bg-slate-100 p-1 text-xs font-medium">
                                    @foreach (['not_tested' => ['Belum diuji', 'peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm'],
                                               'safe'       => ['Aman',        'peer-checked:bg-emerald-100 peer-checked:text-emerald-700'],
                                               'finding'    => ['Ada temuan',  'peer-checked:bg-red-100 peer-checked:text-red-700']] as $val => [$text, $cls])
                                        <label class="cursor-pointer">
                                            <input type="radio" class="peer sr-only" name="findings[{{ $code }}][state]" value="{{ $val }}"
                                                   @checked($state === $val) @disabled(! $editable)>
                                            <span class="block rounded-md px-3 py-1.5 text-slate-500 transition-colors duration-200 {{ $cls }}">{{ $text }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Subkategori --}}
                            <div data-panel inert
                                 style="display:grid;grid-template-rows:0fr;opacity:0;transition:grid-template-rows .35s ease,opacity .25s ease">
                                <div style="min-height:0;overflow:hidden">
                                <div class="border-t border-slate-100 px-4 py-4">
                                <p class="text-xs text-slate-500">
                                    Pilih jenis kerentanan yang ditemukan. Jumlah temuan kategori dihitung dari subkategori yang dipilih.
                                </p>

                                <ul class="mt-3 space-y-2">
                                    @foreach ($subItems as $key => $label)
                                        @php
                                            $sel = $hasOld ? (bool) old("findings.$code.items.$key.selected") : isset($savedItems[$key]);
                                            $cnt = $hasOld ? (int) old("findings.$code.items.$key.count", 1) : (int) ($savedItems[$key]['count'] ?? 1);
                                            $cnt = max($cnt, 1);
                                        @endphp
                                        <li class="flex items-center justify-between gap-3 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                            <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                                                <input type="checkbox" data-item
                                                       name="findings[{{ $code }}][items][{{ $key }}][selected]" value="1"
                                                       class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600"
                                                       @checked($sel) @disabled(! $editable)>
                                                <span class="truncate">{{ $label }}</span>
                                                @if (str_starts_with($key, 'CWE-'))
                                                    <span class="shrink-0 text-[11px] text-slate-400">{{ $key }}</span>
                                                @endif
                                            </label>
                                            <div data-stepper class="flex shrink-0 items-center rounded-lg border border-slate-200 bg-white {{ $sel ? '' : 'opacity-40' }}">
                                                <button type="button" data-dec class="px-2 py-1 text-slate-500" @disabled(! $editable)>&minus;</button>
                                                <input type="number" data-count min="1" max="999" value="{{ $cnt }}"
                                                       name="findings[{{ $code }}][items][{{ $key }}][count]"
                                                       class="w-12 border-0 p-1 text-center text-sm" @disabled(! $editable)>
                                                <button type="button" data-inc class="px-2 py-1 text-slate-500" @disabled(! $editable)>+</button>
                                            </div>
                                        </li>
                                    @endforeach

                                    {{-- Lainnya --}}
                                    @php
                                        $otherSaved = $savedItems['OTHER'] ?? null;
                                        $otherSel   = $hasOld ? (bool) old("findings.$code.items.OTHER.selected") : $otherSaved !== null;
                                        $otherCnt   = max($hasOld ? (int) old("findings.$code.items.OTHER.count", 1) : (int) ($otherSaved['count'] ?? 1), 1);
                                        $otherLabel = $hasOld ? old("findings.$code.items.OTHER.label", '') : ($otherSaved['label'] ?? '');
                                        if ($otherLabel === 'Lainnya') { $otherLabel = ''; }
                                    @endphp
                                    <li class="flex items-center justify-between gap-3 rounded-lg border border-dashed border-slate-300 bg-white px-3 py-2">
                                        <label class="flex min-w-0 flex-1 items-center gap-2.5 text-sm text-slate-700">
                                            <input type="checkbox" data-item
                                                   name="findings[{{ $code }}][items][OTHER][selected]" value="1"
                                                   class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600"
                                                   @checked($otherSel) @disabled(! $editable)>
                                            <input type="text" maxlength="150" placeholder="Lainnya (tulis jenis temuan)"
                                                   name="findings[{{ $code }}][items][OTHER][label]" value="{{ $otherLabel }}"
                                                   class="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-sm" @disabled(! $editable)>
                                        </label>
                                        <div data-stepper class="flex shrink-0 items-center rounded-lg border border-slate-200 bg-white {{ $otherSel ? '' : 'opacity-40' }}">
                                            <button type="button" data-dec class="px-2 py-1 text-slate-500" @disabled(! $editable)>&minus;</button>
                                            <input type="number" data-count min="1" max="999" value="{{ $otherCnt }}"
                                                   name="findings[{{ $code }}][items][OTHER][count]"
                                                   class="w-12 border-0 p-1 text-center text-sm" @disabled(! $editable)>
                                            <button type="button" data-inc class="px-2 py-1 text-slate-500" @disabled(! $editable)>+</button>
                                        </div>
                                    </li>
                                </ul>

                                {{-- Jumlah manual, dipakai kalau tidak ada subkategori yang dipilih --}}
                                <div data-manual class="mt-4 hidden items-center justify-between gap-3 rounded-lg bg-white px-3 py-2 ring-1 ring-slate-200">
                                    <span class="text-sm text-slate-600">Jumlah temuan (tanpa rincian subkategori)</span>
                                    <div data-stepper class="flex items-center rounded-lg border border-slate-200 bg-white">
                                        <button type="button" data-dec class="px-2 py-1 text-slate-500" @disabled(! $editable)>&minus;</button>
                                        <input type="number" data-count min="1" max="999" value="{{ $manual }}"
                                               name="findings[{{ $code }}][count]"
                                               class="w-12 border-0 p-1 text-center text-sm" @disabled(! $editable)>
                                        <button type="button" data-inc class="px-2 py-1 text-slate-500" @disabled(! $editable)>+</button>
                                    </div>
                                </div>
                            </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                {{-- Aksi --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-5">
                    <div class="flex gap-2">
                        <a href="{{ route('dashboard') }}"
                           class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Kembali</a>
                        @if ($editable)
                            <button name="action" value="draft"
                                    class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Simpan Draf</button>
                        @endif
                    </div>

                    @if ($editable)
                        <div class="flex items-center gap-3">
                            <span id="continue-hint" class="text-xs text-slate-500"></span>
                            <button id="btn-continue" name="action" value="continue"
                                    class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:shadow-none">
                                <span id="continue-label">Kirim hasil analisis ke instansi</span>
                            </button>
                        </div>
                    @endif
                </div>
            </form>

        @endif
    </div>

    @push('scripts')
    <script>
        (() => {
            const form = document.getElementById('analysis-form');
            if (!form) return;

            const MIN = parseInt(form.dataset.min, 10) || 5;
            const editable = form.dataset.editable === '1';
            const cats = [...form.querySelectorAll('[data-cat]')];
            const statAssessed = document.getElementById('stat-assessed');
            const statFindings = document.getElementById('stat-findings');
            const statTotal = document.getElementById('stat-total');
            const btnContinue = document.getElementById('btn-continue');
            const continueLabel = document.getElementById('continue-label');
            const hint = document.getElementById('continue-hint');

            const num = (el) => Math.max(parseInt(el && el.value, 10) || 0, 0);
            const stateOf = (cat) => {
                const r = cat.querySelector('input[type=radio]:checked');
                return r ? r.value : 'not_tested';
            };
            const setState = (cat, state) => {
                const r = cat.querySelector('input[type=radio][value="' + state + '"]');
                if (r) r.checked = true;
            };
            const isOpen = (cat) => cat.querySelector('[data-toggle]').getAttribute('aria-expanded') === 'true';
            const setPanel = (cat, open) => {
                const panel = cat.querySelector('[data-panel]');
                panel.style.gridTemplateRows = open ? '1fr' : '0fr';
                panel.style.opacity = open ? '1' : '0';
                panel.inert = !open;
                cat.querySelector('[data-toggle]').setAttribute('aria-expanded', open ? 'true' : 'false');
                cat.querySelector('[data-chev]').classList.toggle('rotate-180', open);
            };
            const openPanel = (cat) => setPanel(cat, true);
            const categoryTotal = (cat) => {
                const picked = [...cat.querySelectorAll('[data-item]:checked')];
                if (picked.length) {
                    return picked.reduce((sum, cb) => sum + num(cb.closest('li').querySelector('[data-count]')), 0);
                }
                return num(cat.querySelector('[data-manual] [data-count]'));
            };

            function refresh() {
                let assessed = 0, withFindings = 0, total = 0;

                cats.forEach((cat) => {
                    const state = stateOf(cat);
                    cat.dataset.state = state;

                    cat.querySelectorAll('[data-item]').forEach((cb) => {
                        cb.closest('li').querySelector('[data-stepper]').classList.toggle('opacity-40', !cb.checked);
                    });

                    const anyPicked = cat.querySelector('[data-item]:checked') !== null;
                    const manual = cat.querySelector('[data-manual]');
                    const showManual = state === 'finding' && !anyPicked;
                    manual.classList.toggle('hidden', !showManual);
                    manual.classList.toggle('flex', showManual);

                    const catTotal = state === 'finding' ? categoryTotal(cat) : 0;
                    const pill = cat.querySelector('[data-total-pill]');
                    pill.textContent = catTotal + ' temuan';
                    pill.classList.toggle('hidden', state !== 'finding');

                    if (state !== 'not_tested') assessed++;
                    if (state === 'finding') { withFindings++; total += catTotal; }
                });

                statAssessed.textContent = assessed;
                statFindings.textContent = withFindings;
                statTotal.textContent = total;

                if (!editable || !btnContinue) return;

                const ready = assessed >= MIN;
                btnContinue.disabled = !ready;
                continueLabel.textContent = ready && withFindings === 0
                    ? 'Tutup tiket (tidak ada temuan)'
                    : 'Kirim hasil analisis ke instansi';
                hint.textContent = !ready
                    ? 'Nilai minimal ' + MIN + ' kategori (baru ' + assessed + ').'
                    : (withFindings === 0 ? 'Semua kategori aman, tiket akan ditutup.' : 'Siap dikirim ke instansi.');
            }

            form.addEventListener('click', (e) => {
                const toggle = e.target.closest('[data-toggle]');
                if (toggle) {
                    const cat = toggle.closest('[data-cat]');
                    setPanel(cat, !isOpen(cat));
                    return;
                }

                const step = e.target.closest('[data-dec], [data-inc]');
                if (step && editable) {
                    const input = step.parentElement.querySelector('[data-count]');
                    const next = Math.min(Math.max(num(input) + (step.hasAttribute('data-inc') ? 1 : -1), 1), 999);
                    input.value = next;

                    const cat = step.closest('[data-cat]');
                    const li = step.closest('li');
                    const cb = li && li.querySelector('[data-item]');
                    if (cb && !cb.checked) cb.checked = true;
                    if (stateOf(cat) !== 'finding') setState(cat, 'finding');
                    refresh();
                }
            });

            form.addEventListener('change', (e) => {
                const cat = e.target.closest('[data-cat]');
                if (!cat) return;

                if (e.target.matches('input[type=radio]') && e.target.value === 'finding') openPanel(cat);

                if (e.target.matches('[data-item]') && e.target.checked && stateOf(cat) !== 'finding') {
                    setState(cat, 'finding');
                    openPanel(cat);
                }
                refresh();
            });

            form.addEventListener('input', (e) => {
                if (e.target.matches('[data-count]')) refresh();
            });

            // Buka otomatis kategori yang ada temuannya
            cats.forEach((cat) => { if (stateOf(cat) === 'finding') openPanel(cat); });
            refresh();
        })();
    </script>
    @endpush
</x-layouts.app>