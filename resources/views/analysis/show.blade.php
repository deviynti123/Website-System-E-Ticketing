<x-layouts.app title="Analisis Kerentanan">
    @php
        $id      = $ticketId ?? data_get($ticket, 'id');
        $agency  = data_get($ticket, 'institution', '-');
        $target  = data_get($ticket, 'target', '');
        $team    = data_get($ticket, 'team', data_get($ticket, 'analyst', '-'));
        $status  = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'][data_get($ticket, 'status')] ?? 'On Going';
        $statusClass = ['Open' => 'bg-emerald-100 text-emerald-700', 'On Going' => 'bg-amber-100 text-amber-700', 'Closed' => 'bg-red-100 text-red-600'][$status];
        $total   = count($categories);
        $editable  = in_array($stage, ['assigned', 'analysis', 'remediation', 'verification'], true);
        // Setelah hasil dikirim, analisis masih bisa diperbaiki selama tiket belum ditutup
        $afterSend = in_array($stage, ['remediation', 'verification'], true);
        $hasOld  = old('findings') !== null;

        // Penjelasan untuk tahap yang bukan giliran analis
        $waiting = [
            'submitted'    => 'Tiket belum ditugaskan. Menunggu ketua piket menentukan tim yang bertugas.',
            'remediation'  => 'Hasil analisis sudah dikirim. Menunggu instansi mengunggah perbaikan.',
            'verification' => 'Perbaikan sudah diunggah. Menunggu verifikasi analis.',
            'closed'       => 'Tiket ini sudah selesai.',
        ];
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8">

        <div class="flex items-start justify-between" data-aos="fade-down" style="margin-top:.5rem;">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Analisis Kerentanan</h1>
                <p class="text-sm text-slate-500" style="margin-top:.4rem;">{{ $isIncident ? 'Tulis temuan pada tiap kategori insiden. Kategori tanpa temuan dianggap tidak terjadi.' : 'Tulis temuan pada tiap kategori OWASP Top 10. Kategori tanpa temuan dianggap aman.' }}</p>
            </div>
        </div>

        @if (! $id)
            <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                @forelse ($queue as $item)
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-6 py-4 last:border-b-0">
                        <div class="min-w-0">
                            <a href="{{ route('analysis.show', $item->code) }}" class="font-mono text-sm font-semibold text-blue-600 hover:underline">{{ $item->code }}</a>
                            <p class="mt-0.5 truncate text-sm text-slate-800">{{ $item->institution_name }}</p>
                            <p class="text-xs text-slate-500">
                                {{ $item->service_type === \App\Models\Ticket::SERVICE_INCIDENT ? 'Tanggap Insiden' : 'Uji Penetrasi' }}
                                @if ($item->team) · {{ $item->team }} @endif
                            </p>
                        </div>
                        <a href="{{ route('analysis.show', $item->code) }}" class="btn-cta" style="padding:.6rem 1.3rem;">
                            {{ $item->stage === \App\Models\Ticket::STAGE_ANALYSIS ? 'Lanjutkan analisis' : 'Mulai analisis' }}
                        </a>
                    </div>
                @empty
                    <p class="px-6 py-10 text-center text-sm text-slate-500">Belum ada tiket yang ditugaskan untuk dianalisis.</p>
                @endforelse
            </div>
        @else

            {{-- Posisi tiket saat ini --}}
            <x-ticket-progress :stage="$stage" data-aos="fade-up" data-aos-delay="100" style="margin-top:2rem;" />

            {{-- Langkah berikutnya --}}
            @if ($stage === 'submitted')
                {{-- Penugasan tim dilakukan ketua piket --}}
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="100" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4">
                    <p class="text-sm text-blue-800">Menunggu penugasan tim oleh ketua piket.</p>
                    @if (auth()->user()?->canAssignTeam())
                        <a href="{{ route('team-assignment.show', $id) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow transition hover:bg-blue-700">
                            Tugaskan tim
                        </a>
                    @endif
                </div>
            @elseif ($afterSend)
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="200" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800">
                    <span>Hasil analisis sudah dikirim, tetapi masih bisa diperbaiki sampai tiket ditutup. Status temuan yang sudah ada tetap dipertahankan.</span>
                    <a href="{{ $stage === 'remediation' ? route('remediation.show', $id) : route('remediation.result', $id) }}" class="btn-cta" style="padding:.5rem 1.1rem;">
                        {{ $stage === 'remediation' ? 'Lanjut: Unggah Dokumen Perbaikan' : 'Lanjut: Hasil Verifikasi' }}
                    </a>
                </div>
            @elseif (! $editable)
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="200" class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                    {{ $waiting[$stage] ?? 'Analisis tidak dapat diubah pada tahap ini.' }}
                </div>
            @endif

            {{-- Ticket summary --}}
            @if ($ticket)
                <div style="margin-top:1.5rem;" data-aos="fade-up" data-aos-delay="300" class="flex items-center justify-between rounded-2xl border border-slate-200 bg-white p-4">
                    <div class="flex-1" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(11rem, 1fr)); gap:1rem; min-width:0;">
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
                        <x-ticket-schedule :ticket="$ticket" />
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-medium {{ $statusClass }}" style="flex-shrink:0; margin-left:1.25rem; align-self:flex-start;">{{ $status }}</span>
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
                  data-min="{{ $minAssessed }}" data-editable="{{ $editable ? '1' : '0' }}" data-after-send="{{ $afterSend ? '1' : '0' }}">
                @csrf
                @method('PUT')

                <div class="border-b border-slate-100 p-5">
                    <h2 class="font-semibold text-slate-900">{{ $isIncident ? 'Penilaian insiden (Ransomware & Defacement)' : 'Penilaian kerentanan (OWASP Top 10)' }}</h2>
                    <p class="text-sm text-slate-500">
                        Klik sebuah kategori, lalu tulis jenis temuan yang ditemukan dan tambahkan baris sesuai kebutuhan. Kategori tanpa temuan dianggap {{ $isIncident ? 'tidak terjadi' : 'aman' }}.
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
                {{-- Template baris temuan baru --}}
                @if (true)
                    <template id="line-template">
                        <li data-line class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                            <input type="text" data-label maxlength="150" placeholder="Tulis jenis temuan" name="findings[__CODE__][items][__IDX__][label]"
                                   class="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-sm">
                            <input type="hidden" data-count name="findings[__CODE__][items][__IDX__][count]" value="1">
                            <button type="button" data-remove title="Hapus baris" aria-label="Hapus baris" class="shrink-0 cursor-pointer rounded p-1 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-600">
                                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>
                            </button>
                        </li>
                    </template>
                @endif

                <div class="space-y-3 p-5 {{ $editable ? '' : 'opacity-60' }}">
                    @foreach ($categories as $c)
                        @php
                            $code       = $c['code'];
                            $sv         = $saved[$code] ?? null;
                            $lines = $hasOld
                                ? collect(old("findings.$code.items", []))->map(fn ($i) => ['label' => trim((string) ($i['label'] ?? '')), 'count' => max(1, (int) ($i['count'] ?? 1))])->values()->all()
                                : ($sv['items'] ?? []);
                            // Analisis lama (jumlah tanpa baris temuan): tampilkan sebagai satu baris bernama kategori
                            if (! $hasOld && empty($lines) && ($sv['state'] ?? '') === 'finding' && ($sv['count'] ?? 0) > 0) {
                                $lines = [['label' => $c['name'], 'count' => (int) $sv['count']]];
                            }
                            $hasPicked = collect($lines)->contains(fn ($l) => ($l['label'] ?? '') !== '');
                            if (empty($lines)) { $lines = [['label' => '', 'count' => 1]]; }
                            $state      = $hasPicked ? 'finding' : 'none';
                        @endphp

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
                                    Tulis jenis temuan yang ditemukan. Satu baris berarti satu temuan, tambahkan baris lain kalau ada lebih dari satu.
                                </p>

                                <ul data-lines class="mt-3 space-y-2" style="list-style:none; padding:0;">
                                    @foreach ($lines as $i => $line)
                                        <li data-line class="flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2">
                                            <input type="text" data-label maxlength="150" placeholder="Tulis jenis temuan"
                                                   name="findings[{{ $code }}][items][{{ $i }}][label]" value="{{ $line['label'] }}"
                                                   class="min-w-0 flex-1 rounded border border-slate-200 px-2 py-1 text-sm" @disabled(! $editable)>
                                            <input type="hidden" data-count name="findings[{{ $code }}][items][{{ $i }}][count]" value="{{ $line['count'] }}">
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
                    @endforeach
                </div>

                {{-- Aksi --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100" style="padding:1.25rem 1.5rem;">
                    <div class="flex flex-wrap gap-3">
                        <a href="{{ route('dashboard') }}" class="btn-ghost">Kembali</a>
                        @if ($editable)
                            <button type="submit" id="btn-empty" name="action" value="continue" style="display:none"
                                    class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-medium text-slate-600 transition-colors hover:bg-slate-50"
                                    data-label="Close tiket">Close tiket</button>
                        @endif
                    </div>

                    @if ($editable)
                        <div class="flex flex-wrap items-center justify-end gap-4" style="margin-left:auto;">
                            <span id="continue-hint" class="text-xs text-slate-500"></span>
                            @unless ($afterSend)
                                <button name="action" value="draft" class="btn-cta" style="padding:.6rem 1.3rem;">Simpan</button>
                            @endunless
                            <button id="btn-continue" name="action" value="continue" class="btn-cta" style="padding:.6rem 1.1rem .6rem 1.3rem;">
                                <span id="continue-label">{{ $afterSend ? 'Simpan perubahan' : 'Kirim hasil analisis ke instansi' }}</span>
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
            const btnEmpty = document.getElementById('btn-empty');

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


                    const catTotal = hasFinding ? categoryTotal(cat) : 0;
                    const pill = cat.querySelector('[data-total-pill]');
                    pill.textContent = catTotal + ' temuan';
                    pill.classList.toggle('hidden', !hasFinding);

                    if (hasFinding) { withFindings++; total += catTotal; }
                });

                statFindings.textContent = withFindings;
                statTotal.textContent = total;

                if (!editable || !btnContinue || !btnEmpty) return;

                const afterSend = form.dataset.afterSend === '1';
                const empty = withFindings === 0;

                // Belum ada temuan: tombol utama disembunyikan supaya tiket tidak tertutup tanpa sengaja.
                // Menutup tiket tanpa temuan memakai tombol kecil terpisah yang butuh dua kali klik.
                btnContinue.style.display = empty ? 'none' : '';
                btnEmpty.style.display = empty ? '' : 'none';
                if (!empty) disarm();

                continueLabel.textContent = afterSend ? 'Simpan perubahan' : 'Kirim hasil analisis ke instansi';
                hint.textContent = empty
                    ? 'Belum ada temuan.'
                    : withFindings + ' kategori ada temuan.';
            }

            // Pengaman dua langkah untuk menutup tiket tanpa temuan
            let armTimer = null;
            function disarm() {
                clearTimeout(armTimer);
                btnEmpty.dataset.armed = '0';
                btnEmpty.textContent = btnEmpty.dataset.label;
                btnEmpty.style.borderColor = btnEmpty.style.background = btnEmpty.style.color = '';
            }
            if (btnEmpty) btnEmpty.addEventListener('click', (e) => {
                if (btnEmpty.dataset.armed === '1') return;      // klik kedua: kirim
                e.preventDefault();                              // klik pertama: minta konfirmasi
                btnEmpty.dataset.armed = '1';
                btnEmpty.textContent = 'Klik lagi untuk close';
                btnEmpty.style.borderColor = '#fca5a5';
                btnEmpty.style.background = '#fef2f2';
                btnEmpty.style.color = '#b91c1c';
                armTimer = setTimeout(disarm, 4000);
            });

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
                        collapseRow(row, () => { row.remove(); refresh(); });
                    } else {                      // baris terakhir hanya dikosongkan
                        row.querySelector('[data-label]').value = '';
                        row.querySelector('[data-count]').value = 1;
                    }
                    refresh();
                    return;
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
                row.querySelector('[data-label]').focus({ preventScroll: true });
                expandRow(row);
                refresh();
            }

            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const ease = 'cubic-bezier(.22,.8,.3,1)';

            // Baris baru melebar pelan dan memudar masuk, bukan muncul tiba-tiba
            function expandRow(row) {
                if (reduceMotion || !row.animate) return;
                const h = row.offsetHeight;
                const mt = parseFloat(getComputedStyle(row).marginTop) || 0;
                row.style.overflow = 'hidden';
                row.animate([
                    { height: '0px', marginTop: '0px', opacity: 0, transform: 'translateY(-6px)' },
                    { height: h + 'px', marginTop: mt + 'px', opacity: 1, transform: 'none' },
                ], { duration: 320, easing: ease }).onfinish = () => { row.style.overflow = ''; };
            }

            // Baris yang dihapus menutup pelan sebelum benar-benar hilang
            function collapseRow(row, done) {
                if (reduceMotion || !row.animate) { done(); return; }
                const h = row.offsetHeight;
                const mt = parseFloat(getComputedStyle(row).marginTop) || 0;
                row.style.overflow = 'hidden';
                row.style.pointerEvents = 'none';
                row.animate([
                    { height: h + 'px', marginTop: mt + 'px', opacity: 1 },
                    { height: '0px', marginTop: '0px', opacity: 0, paddingTop: '0px', paddingBottom: '0px', borderWidth: '0px' },
                ], { duration: 240, easing: ease, fill: 'forwards' }).onfinish = done;
            }

            form.addEventListener('input', (e) => {
                if (e.target.matches('[data-label]')) refresh();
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