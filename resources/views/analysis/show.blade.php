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

        <div class="flex items-start justify-between" data-aos="fade-down" style="margin-top:.5rem;">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Analisis Kerentanan</h1>
                <p class="text-sm text-slate-500" style="margin-top:.4rem;">{{ $isIncident ? 'Centang kategori insiden yang terjadi. Kategori tanpa centang dianggap tidak terjadi.' : 'Tulis temuan pada tiap kategori OWASP Top 10. Kategori tanpa temuan dianggap aman.' }}</p>
            </div>
        </div>

        @if (! $id)
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Pilih tiket terlebih dahulu dari daftar tiket di Dashboard.
            </div>
        @else

            {{-- Posisi tiket saat ini --}}
            <x-ticket-progress :stage="$stage" data-aos="fade-up" data-aos-delay="100" style="margin-top:2rem;" />

            {{-- Langkah berikutnya --}}
            @if ($stage === 'submitted')
                {{-- Tim menugaskan dirinya sendiri, tanpa admin --}}
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="100" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4">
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
            @elseif (! $editable)
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="200" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    {{ $waiting[$stage] ?? 'Analisis tidak dapat diubah pada tahap ini.' }}
                </div>
            @endif

            {{-- Ticket summary --}}
            @if ($ticket)
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="300" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4">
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
            <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="400" class="grid grid-cols-2 gap-4">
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
                  class="rounded-2xl border border-slate-200 bg-white" data-aos="fade-up" style="margin-top:1.5rem;"
                  data-min="{{ $minAssessed }}" data-editable="{{ $editable ? '1' : '0' }}">
                @csrf
                @method('PUT')

                <div class="border-b border-slate-100 p-5">
                    <h2 class="font-semibold text-slate-900">{{ $isIncident ? 'Penilaian insiden (Ransomware & Defacement)' : 'Penilaian kerentanan (OWASP Top 10)' }}</h2>
                    <p class="text-sm text-slate-500">
                        @if ($isIncident)
                            Centang kategori insiden yang terjadi dan isi jumlahnya. Kategori tanpa centang dianggap tidak terjadi.
                        @else
                            Klik sebuah kategori, lalu tulis jenis temuan yang ditemukan dan tambahkan baris sesuai kebutuhan. Kategori tanpa temuan dianggap aman.
                        @endif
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
                @unless ($isIncident)
                    <template id="line-template">
                        <li data-line class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                            <input type="text" data-label maxlength="150" placeholder="Tulis jenis temuan" name="findings[__CODE__][items][__IDX__][label]"
                                   class="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-sm">
                            <div data-stepper class="flex shrink-0 items-center rounded-lg border border-slate-200 bg-white opacity-40">
                                <button type="button" data-dec class="cursor-pointer px-2 py-1 text-slate-500 transition-colors hover:text-slate-900">&minus;</button>
                                <input type="number" data-count min="1" max="999" value="1" name="findings[__CODE__][items][__IDX__][count]" class="w-12 border-0 p-1 text-center text-sm">
                                <button type="button" data-inc class="cursor-pointer px-2 py-1 text-slate-500 transition-colors hover:text-slate-900">+</button>
                            </div>
                            <button type="button" data-remove title="Hapus baris" aria-label="Hapus baris" class="shrink-0 cursor-pointer rounded p-1 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>
                            </button>
                        </li>
                    </template>
                @endunless

                <div class="space-y-3 p-5 {{ $editable ? '' : 'opacity-60' }}">
                    @foreach ($categories as $c)
                        @php
                            $code       = $c['code'];
                            $sv         = $saved[$code] ?? null;
                            $lines = $hasOld
                                ? collect(old("findings.$code.items", []))->map(fn ($i) => ['label' => trim((string) ($i['label'] ?? '')), 'count' => max(1, (int) ($i['count'] ?? 1))])->values()->all()
                                : ($sv['items'] ?? []);
                            $hasPicked = collect($lines)->contains(fn ($l) => ($l['label'] ?? '') !== '');
                            if (empty($lines)) { $lines = [['label' => '', 'count' => 1]]; }
                            $state      = $hasPicked ? 'finding' : 'none';
                        @endphp

                        @if ($isIncident)
                            @php
                                $incOn    = $hasOld ? ! empty(old("findings.$code.selected")) : (($sv['state'] ?? '') === 'finding');
                                $incCount = max($hasOld ? (int) old("findings.$code.count", 1) : (int) ($sv['count'] ?? 1), 1);
                            @endphp
                            <div data-cat data-state="{{ $incOn ? 'finding' : 'none' }}"
                                 class="rounded-xl border border-slate-200 bg-white transition data-[state=finding]:border-red-200 data-[state=finding]:bg-red-50/40">
                                <div data-row style="display:flex; align-items:center; gap:.75rem; flex-wrap:wrap; padding:.9rem 1rem;">
                                    <span class="shrink-0 rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $code }}</span>
                                    <span class="text-sm font-medium text-slate-800">{{ $c['name'] }}</span>
                                    @if ($code === $reportedCode)
                                        <span class="shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-700">Dilaporkan</span>
                                    @endif
                                    <span data-total-pill class="hidden shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">0 temuan</span>

                                    <label class="flex cursor-pointer items-center" style="margin-left:auto;" title="Centang jika {{ $c['name'] }} terjadi">
                                        <input type="checkbox" data-item value="1" name="findings[{{ $code }}][selected]" aria-label="{{ $c['name'] }} terjadi"
                                               class="h-4 w-4 shrink-0 rounded border-slate-300 text-blue-600" @checked($incOn) @disabled(! $editable)>
                                    </label>
                                    <div data-stepper class="flex shrink-0 items-center rounded-lg border border-slate-200 bg-white {{ $incOn ? '' : 'opacity-40' }}">
                                        <button type="button" data-dec class="cursor-pointer px-2 py-1 text-slate-500 transition-colors hover:text-slate-900" @disabled(! $editable)>&minus;</button>
                                        <input type="number" data-count min="1" max="999" value="{{ $incCount }}" name="findings[{{ $code }}][count]"
                                               class="w-12 border-0 p-1 text-center text-sm" @disabled(! $editable)>
                                        <button type="button" data-inc class="cursor-pointer px-2 py-1 text-slate-500 transition-colors hover:text-slate-900" @disabled(! $editable)>+</button>
                                    </div>
                                </div>
                            </div>
                        @else
                        <div data-cat data-state="{{ $state }}" @if ($code === $reportedCode) data-reported @endif
                             class="rounded-xl border border-slate-200 bg-white transition data-[state=finding]:border-red-200 data-[state=finding]:bg-red-50/40 data-[state=safe]:border-emerald-200 data-[state=safe]:bg-emerald-50/40">

                            <button type="button" data-toggle aria-expanded="false"
                                    class="flex w-full cursor-pointer select-none items-center gap-3 rounded-xl px-4 py-3 text-left transition-colors duration-200 hover:bg-slate-50/80 focus-visible:outline-2 focus-visible:outline-blue-500">
                                <span class="shrink-0 rounded bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $code }}</span>
                                <span class="truncate text-sm font-medium text-slate-800">{{ $c['name'] }}</span>
                                @if ($code === $reportedCode)
                                    <span class="shrink-0 rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-700">Dilaporkan</span>
                                @endif
                                <span data-total-pill class="hidden shrink-0 rounded-full bg-red-100 px-2 py-0.5 text-[11px] font-semibold text-red-700">0 temuan</span>
                                <svg data-chev class="ml-auto h-4 w-4 shrink-0 text-slate-400 transition-transform duration-300" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                            </button>

                            {{-- Subkategori --}}
                            <div data-panel inert
                                 style="display:grid;grid-template-rows:0fr;opacity:0;transition:grid-template-rows .3s cubic-bezier(.4,0,.2,1),opacity .2s ease;will-change:grid-template-rows">
                                <div style="min-height:0;overflow:hidden">
                                <div class="border-t border-slate-100 px-4 py-4">
                                <p class="text-xs text-slate-500">
                                    Tulis jenis temuan yang ditemukan, lalu isi jumlahnya. Tambahkan baris lain kalau ada lebih dari satu.
                                </p>

                                <ul data-lines class="mt-3 space-y-2" style="list-style:none; padding:0;">
                                    @foreach ($lines as $i => $line)
                                        <li data-line class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                            <input type="text" data-label maxlength="150" placeholder="Tulis jenis temuan"
                                                   name="findings[{{ $code }}][items][{{ $i }}][label]" value="{{ $line['label'] }}"
                                                   class="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-sm" @disabled(! $editable)>
                                            <div data-stepper class="flex shrink-0 items-center rounded-lg border border-slate-200 bg-white {{ ($line['label'] ?? '') !== '' ? '' : 'opacity-40' }}">
                                                <button type="button" data-dec class="cursor-pointer px-2 py-1 text-slate-500 transition-colors hover:text-slate-900" @disabled(! $editable)>&minus;</button>
                                                <input type="number" data-count min="1" max="999" value="{{ $line['count'] }}"
                                                       name="findings[{{ $code }}][items][{{ $i }}][count]"
                                                       class="w-12 border-0 p-1 text-center text-sm" @disabled(! $editable)>
                                                <button type="button" data-inc class="cursor-pointer px-2 py-1 text-slate-500 transition-colors hover:text-slate-900" @disabled(! $editable)>+</button>
                                            </div>
                                            @if ($editable)
                                                <button type="button" data-remove title="Hapus baris" aria-label="Hapus baris"
                                                        class="shrink-0 cursor-pointer rounded p-1 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600">
                                                    <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>
                                                </button>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>

                                @if ($editable)
                                    <button type="button" data-add data-code="{{ $code }}" class="btn-ghost" style="margin-top:.75rem; padding:.4rem .9rem; font-size:.8125rem;">
                                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                                        Tambah temuan
                                    </button>
                                @endif

                            </div>
                                </div>
                            </div>
                        </div>
                        @endif
                    @endforeach
                </div>

                {{-- Aksi --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100" style="padding:1.25rem 1.5rem;">
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('dashboard') }}" class="btn-ghost">Kembali</a>
                        @if ($editable)
                            <button name="action" value="draft" class="btn-ghost">Simpan Draf</button>
                        @endif
                    </div>

                    @if ($editable)
                        <div class="flex flex-wrap items-center gap-4">
                            <span id="continue-hint" class="text-xs text-slate-500"></span>
                            <button id="btn-continue" name="action" value="continue" class="btn-cta" style="padding:.6rem 1.1rem .6rem 1.3rem;">
                                <span id="continue-label">Kirim hasil analisis ke instansi</span>
                                <span class="ic"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                            </button>
                        </div>
                    @endif
                </div>
            </form>

            @if ($ticketModel)
                <x-ticket-files :ticket="$ticketModel" />
            @endif

        @endif
    </div>

    @push('scripts')
    <script>
        (() => {
            const form = document.getElementById('analysis-form');
            if (!form) return;

            const editable = form.dataset.editable === '1';
            const cats = [...form.querySelectorAll('[data-cat]')];
            const statFindings = document.getElementById('stat-findings');
            const statTotal = document.getElementById('stat-total');
            const btnContinue = document.getElementById('btn-continue');
            const continueLabel = document.getElementById('continue-label');
            const hint = document.getElementById('continue-hint');

            const num = (el) => Math.max(parseInt(el && el.value, 10) || 0, 0);
            // Baris yang dihitung: Insiden = kotak dicentang; Pengujian = baris dengan label terisi
            const rowActive = (row) => row.matches('[data-line]')
                ? row.querySelector('[data-label]').value.trim() !== ''
                : row.querySelector('[data-item]').checked;
            const rowsOf = (cat) => [...cat.querySelectorAll('[data-line], [data-row]')];
            const picked = (cat) => rowsOf(cat).filter(rowActive);
            const categoryTotal = (cat) => picked(cat).reduce(
                (sum, row) => sum + num(row.querySelector('[data-count]')), 0
            );
            let seq = 1000;

            const isOpen = (cat) => !!cat.querySelector('[data-toggle]') && cat.querySelector('[data-toggle]').getAttribute('aria-expanded') === 'true';
            const setPanel = (cat, open) => {
                const panel = cat.querySelector('[data-panel]');
                if (!panel) return;
                panel.style.gridTemplateRows = open ? '1fr' : '0fr';
                panel.style.opacity = open ? '1' : '0';
                panel.inert = !open;
                cat.querySelector('[data-toggle]').setAttribute('aria-expanded', open ? 'true' : 'false');
                cat.querySelector('[data-chev]').classList.toggle('rotate-180', open);
            };

            function refresh() {
                let withFindings = 0, total = 0;

                cats.forEach((cat) => {
                    const hasFinding = picked(cat).length > 0;
                    cat.dataset.state = hasFinding ? 'finding' : 'none';

                    rowsOf(cat).forEach((row) => {
                        row.querySelector('[data-stepper]').classList.toggle('opacity-40', !rowActive(row));
                    });

                    const catTotal = hasFinding ? categoryTotal(cat) : 0;
                    const pill = cat.querySelector('[data-total-pill]');
                    pill.textContent = catTotal + ' temuan';
                    pill.classList.toggle('hidden', !hasFinding);

                    if (hasFinding) { withFindings++; total += catTotal; }
                });

                statFindings.textContent = withFindings;
                statTotal.textContent = total;

                if (!editable || !btnContinue) return;

                continueLabel.textContent = withFindings === 0
                    ? 'Tutup tiket (tidak ada temuan)'
                    : 'Kirim hasil analisis ke instansi';
                hint.textContent = withFindings === 0
                    ? 'Tidak ada temuan, tiket akan ditutup.'
                    : withFindings + ' kategori ada temuan.';
            }

            form.addEventListener('click', (e) => {
                const toggle = e.target.closest('[data-toggle]');
                if (toggle) {
                    const cat = toggle.closest('[data-cat]');
                    setPanel(cat, !isOpen(cat));
                    return;
                }

                const add = e.target.closest('[data-add]');
                if (add && editable) { addLine(add.closest('[data-cat]'), add.dataset.code); return; }

                const remove = e.target.closest('[data-remove]');
                if (remove && editable) {
                    const cat = remove.closest('[data-cat]');
                    const list = cat.querySelector('[data-lines]');
                    const row = remove.closest('[data-line]');
                    if (list.children.length > 1) {
                        row.remove();
                    } else {                      // baris terakhir hanya dikosongkan
                        row.querySelector('[data-label]').value = '';
                        row.querySelector('[data-count]').value = 1;
                    }
                    refresh();
                    return;
                }

                const step = e.target.closest('[data-dec], [data-inc]');
                if (step && editable) {
                    const input = step.parentElement.querySelector('[data-count]');
                    input.value = Math.min(Math.max(num(input) + (step.hasAttribute('data-inc') ? 1 : -1), 1), 999);

                    const cb = step.closest('li, [data-row]').querySelector('[data-item]');
                    if (cb && !cb.checked) cb.checked = true;
                    refresh();
                }
            });

            form.addEventListener('change', (e) => {
                if (e.target.matches('[data-item]')) refresh();
            });

            function addLine(cat, code) {
                const tpl = document.getElementById('line-template');
                if (!tpl) return;
                const wrap = document.createElement('ul');
                wrap.innerHTML = tpl.innerHTML.replaceAll('__CODE__', code).replaceAll('__IDX__', String(seq++));
                const row = wrap.firstElementChild;
                cat.querySelector('[data-lines]').appendChild(row);
                row.querySelector('[data-label]').focus();
                refresh();
            }

            form.addEventListener('input', (e) => {
                if (e.target.matches('[data-count], [data-label]')) refresh();
            });

            // Enter di kolom temuan menambah baris baru (bukan mengirim formulir)
            form.addEventListener('keydown', (e) => {
                if (e.key !== 'Enter' || !e.target.matches('[data-label]') || !editable) return;
                e.preventDefault();
                const cat = e.target.closest('[data-cat]');
                if (e.target.value.trim() !== '') addLine(cat, cat.querySelector('[data-add]').dataset.code);
            });

            // Buka otomatis kategori yang ada temuannya
            cats.forEach((cat) => { if (picked(cat).length > 0 || cat.hasAttribute('data-reported')) setPanel(cat, true); });
            refresh();
        })();
    </script>
    @endpush
</x-layouts.app>