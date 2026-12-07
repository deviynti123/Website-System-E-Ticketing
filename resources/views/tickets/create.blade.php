@php
    $draft = session('ticket_draft');
    $d = $draft['data'] ?? [];
    $docs = $draft['documents'] ?? [];

    // Langkah yang dibuka: langkah yang berisi error server, atau ?step=, atau langkah terakhir saat draf disimpan
    $stepOfField = ['institution_name' => 1, 'pic_name' => 1, 'pic_email' => 1, 'pic_phone' => 1,
                    'nda_file' => 2, 'letter_file' => 2,
                    'coordination_method' => 2, 'coordination_date' => 2, 'coordination_place' => 2, 'coordination_notes' => 2,
                    'team' => 3, 'team_email' => 3, 'start_date' => 3, 'end_date' => 3];
    $errorStep = collect($errors->keys())->map(fn ($k) => $stepOfField[$k] ?? null)->filter()->min();
    $startStep = $errorStep ?: max(1, min(3, (int) (request('step') ?: session('step', 1))));
    $ic = [
        'building' => 'M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9h.01M9 12h.01M9 15h.01M9 18h.01',
        'id'       => 'M3 5h18v14H3zM7.5 10h3M7.5 14h2M14 10h3M14 14h3',
        'user'     => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21a8 8 0 0 1 16 0',
        'mail'     => 'M3 6h18v12H3zM3 7l9 6 9-6',
        'phone'    => 'M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z',
        'doc'      => 'M7 3h7l5 5v13H7zM14 3v5h5M10 13h6M10 17h6',
        'team'     => 'M9 11a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM3 20a6 6 0 0 1 12 0M16 11a3 3 0 1 0 0-6M17 14a6 6 0 0 1 4 6',
    ];
@endphp

<x-layouts.app title="Pengajuan Tiket Uji Penetrasi">
    <div data-aos="fade-down" data-aos-once="true" style="margin-top:.5rem;">
        <h1 class="text-2xl font-bold text-slate-900">Pengajuan Tiket Uji Penetrasi</h1>
        <p class="text-sm text-slate-500" style="margin-top:.4rem;">Lengkapi data instansi, unggah dokumen resmi, dan tentukan tim penguji.</p>
    </div>

    {{-- The stepper and every section badge are updated live by the script at the bottom --}}
    <div data-aos="fade-up" data-aos-delay="200" data-aos-once="true" style="margin-top:2rem;">
        <x-stepper :current="$startStep" />
    </div>

    <form id="ticketForm" method="POST" action="{{ route('tickets.review') }}" enctype="multipart/form-data" novalidate class="space-y-6" style="margin-top:2rem;">
        @csrf
        <input type="hidden" name="current_step" id="currentStep" value="{{ $startStep }}">

        {{-- Langkah 1 --}}
        <div data-panel="1" class="space-y-6 {{ $startStep === 1 ? '' : 'hidden' }}">
        <div data-alert role="alert" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>

        {{-- 1. Data instansi --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="info" number="" title="Data Instansi" desc="Informasi identitas instansi pemohon dan penanggung jawab." :icon="$ic['building']"
                     badge="Wajib diisi" done-label="Terisi Lengkap">
                <div class="grid gap-5 md:grid-cols-2">
                    <x-form-field label="Nama Instansi" name="institution_name" :icon="$ic['building']" required :value="$d['institution_name'] ?? null" placeholder="Masukkan Nama Instansi" />
                    <div>
        <label class="mb-1.5 block text-xs font-medium text-slate-600">Nomor Tiket</label>
                <div class="relative">
        <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="{{ $ic['id'] }}"/></svg>
        <input type="text" value="{{ $ticketCode }}" readonly tabindex="-1"
               class="w-full cursor-not-allowed rounded-lg border border-slate-200 bg-slate-100 py-2.5 pl-10 pr-3 font-mono text-sm text-slate-700 focus:outline-none">
                </div>
            </div>
                    <x-form-field label="Nama Penanggung Jawab" name="pic_name" :icon="$ic['user']" required :value="$d['pic_name'] ?? null" placeholder="Masukkan Nama" />
                    <x-form-field label="Email Resmi" name="pic_email" type="email" :icon="$ic['mail']" required :value="$d['pic_email'] ?? null" placeholder="Masukkan Email" />
                    <x-form-field label="Nomor WhatsApp / Telepon" name="pic_phone" :icon="$ic['phone']" required :value="$d['pic_phone'] ?? null" placeholder="Masukkan Nomor Telepon" class="md:col-span-2" />
                </div>
            </x-form-section>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <a href="{{ route('dashboard') }}" class="btn-ghost">Kembali</a>
            <button type="submit" name="action" value="draft" class="btn-ghost">Simpan Draf</button>
            <button type="button" data-next class="btn-cta" style="margin-left:auto; padding:.6rem 1.1rem .6rem 1.3rem;">Lanjut <span class="ic"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></button>
        </div>
        </div>

        {{-- Langkah 2 --}}
        <div data-panel="2" class="space-y-6 {{ $startStep === 2 ? '' : 'hidden' }}">
        <div data-alert role="alert" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>

        {{-- 2. NDA --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="nda" number="" title="Dokumen NDA" desc="Unggah Non-Disclosure Agreement yang sudah ditandatangani." :icon="$ic['doc']"
                            badge="Wajib diunggah" done-label="Terunggah">
                <x-upload-box name="nda_file" label="Dokumen NDA bertandatangan" :doc="$docs['nda'] ?? null" :template="route('tickets.template-nda')" />
            </x-form-section>
        </div>

        {{-- 3. Surat permohonan --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="letter" number="" title="Surat Permohonan Pengujian" desc="Unggah surat permohonan resmi dari instansi pemohon." :icon="$ic['doc']"
                            badge="Wajib diunggah" done-label="Terunggah">
                <x-upload-box name="letter_file" label="Surat permohonan bertandatangan" :doc="$docs['letter'] ?? null" />
            </x-form-section>
        </div>

        {{-- 4. Koordinasi (opsional) --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="coordination" number="" title="Koordinasi" desc="Rencana koordinasi awal dengan instansi sebelum pengujian dimulai." :icon="$ic['team']"
                            badge="Opsional" done-label="Terisi">
                <div class="grid gap-5 md:grid-cols-2">
                    <div>
                        <label for="coordination_method" class="mb-1.5 block text-xs font-medium text-slate-600">Metode Koordinasi</label>
                        <select id="coordination_method" name="coordination_method"
                                class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <option value="">Pilih metode</option>
                            <option value="daring" @selected(old('coordination_method', $d['coordination_method'] ?? '') === 'daring')>Daring (online)</option>
                            <option value="luring" @selected(old('coordination_method', $d['coordination_method'] ?? '') === 'luring')>Luring (tatap muka)</option>
                        </select>
                        @error('coordination_method') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <x-form-field label="Tanggal Koordinasi" name="coordination_date" type="date" :value="$d['coordination_date'] ?? null" />
                    <x-form-field label="Tempat atau Tautan Rapat" name="coordination_place" :value="$d['coordination_place'] ?? null" placeholder="Contoh: Ruang rapat Diskominfo / tautan Zoom" class="md:col-span-2" />
                    <div class="md:col-span-2">
                        <label for="coordination_notes" class="mb-1.5 block text-xs font-medium text-slate-600">Catatan</label>
                        <textarea id="coordination_notes" name="coordination_notes" rows="3" maxlength="1000" placeholder="Hal yang perlu disepakati, misalnya ruang lingkup, jam pengujian, atau kontak darurat"
                                  class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">{{ old('coordination_notes', $d['coordination_notes'] ?? '') }}</textarea>
                        @error('coordination_notes') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </x-form-section>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" data-prev class="btn-ghost"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg> Sebelumnya</button>
            <button type="submit" name="action" value="draft" class="btn-ghost">Simpan Draf</button>
            <button type="button" data-next class="btn-cta" style="margin-left:auto; padding:.6rem 1.1rem .6rem 1.3rem;">Lanjut <span class="ic"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></button>
        </div>
        </div>

        {{-- Langkah 3 --}}
        <div data-panel="3" class="space-y-6 {{ $startStep === 3 ? '' : 'hidden' }}">
        <div data-alert role="alert" class="hidden rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"></div>

        {{-- 4. Penugasan tim --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="team" number="" title="Pemilihan Tim" desc="Tentukan tim penguji dan jadwal pengujian." :icon="$ic['team']"
                            badge="Wajib diisi" done-label="Terisi Lengkap">
                <div class="grid gap-5 rounded-xl border-2 border-dashed border-slate-200 p-5 md:grid-cols-2">
                    <x-form-field label="Tim Bertugas" name="team" :icon="$ic['team']" required :value="$d['team'] ?? null" placeholder="Masukkan nama tim penguji" />
                    <x-form-field label="Email PIC" name="team_email" type="email" :icon="$ic['mail']" required :value="$d['team_email'] ?? null" placeholder="Masukkan Email PIC" />
                    <x-form-field label="Tanggal Mulai Pengujian" name="start_date" type="date" required :value="$d['start_date'] ?? null" />
                    <x-form-field label="Estimasi Selesai Pengujian" name="end_date" type="date" required :value="$d['end_date'] ?? null" />
                </div>
            </x-form-section>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="button" data-prev class="btn-ghost"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M19 12H5M11 6l-6 6 6 6"/></svg> Sebelumnya</button>
            <button type="submit" name="action" value="draft" class="btn-ghost">Simpan Draf</button>
            <button type="submit" name="action" value="review" class="btn-cta" style="margin-left:auto; padding:.6rem 1.1rem .6rem 1.3rem;">Lanjutkan ke Verifikasi <span class="ic"><svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span></button>
        </div>
        </div>

    </form>

    @push('scripts')
    <script>
        (() => {
            const form = document.getElementById('ticketForm');
            let current = {{ $startStep }};
            const field = (n) => form.elements[n];
            const filled = (n) => (field(n)?.value ?? '').trim() !== '';
            const validEmail = (n) => filled(n) && field(n).checkValidity();
            const zoneOf = (n) => field(n).closest('[data-dropzone]');
            const hasDoc = (n) => field(n).files.length > 0 || !!zoneOf(n).dataset.storedName;
            const notify = () => form.dispatchEvent(new Event('formstate'));

            // ---------- Which sections are complete? ----------
            const state = () => {
                const info = ['institution_name', 'pic_name', 'pic_phone'].every(filled) && validEmail('pic_email');
                const nda = hasDoc('nda_file');
                const letter = hasDoc('letter_file');
                const team = ['team', 'start_date', 'end_date'].every(filled) && validEmail('team_email')
                    && field('end_date').value >= field('start_date').value;
                const coordination = filled('coordination_method') && filled('coordination_date');
                return { info, nda, letter, team, coordination, docs: nda && letter };
            };

            // ---------- Section badges ----------
            const GREEN = ['border-emerald-200', 'bg-emerald-50', 'text-emerald-700'];
            const AMBER = ['border-amber-200', 'bg-amber-50', 'text-amber-700'];
            const setBadge = (slug, done) => {
                const sec = document.querySelector(`[data-section="${slug}"]`);
                const badge = sec.querySelector('[data-badge]');
                badge.textContent = done ? sec.dataset.doneLabel : sec.dataset.todoLabel;
                badge.classList.remove(...(done ? AMBER : GREEN));
                badge.classList.add(...(done ? GREEN : AMBER));
            };

            // ---------- Stepper ----------
            const ROW = { done: 'border-transparent bg-slate-50', active: 'border-blue-200 bg-blue-50', idle: 'border-transparent bg-slate-50' };
            const CIRCLE = { done: 'bg-emerald-500 text-white', active: 'bg-blue-600 text-white', idle: 'bg-slate-200 text-slate-500' };
            const TITLE = { done: 'text-emerald-700', active: 'text-blue-700', idle: 'text-slate-500' };
            const CHECK = '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="m5 13 4 4L19 7"/></svg>';
            const setStep = (n, st, sub) => {
                const row = document.querySelector(`[data-step="${n}"]`);
                row.className = 'flex items-center gap-3 rounded-xl border px-4 py-3 ' + ROW[st];
                const circle = row.querySelector('[data-step-circle]');
                circle.className = 'grid h-8 w-8 shrink-0 place-items-center rounded-full text-sm font-semibold ' + CIRCLE[st];
                circle.innerHTML = st === 'done' ? CHECK : String(n);
                row.querySelector('[data-step-title]').className = 'text-sm font-semibold ' + TITLE[st];
                row.querySelector('[data-step-sub]').textContent = sub;
            };

            // ---------- Langkah yang kosong / tidak valid ----------
            const FIELDS_OF = { 1: ['institution_name', 'pic_name', 'pic_email', 'pic_phone'], 2: ['nda_file', 'letter_file'], 3: ['team', 'team_email', 'start_date', 'end_date'] };
            const LABEL = { institution_name: 'Nama Instansi', pic_name: 'Nama Penanggung Jawab', pic_email: 'Email Resmi (format email valid)', pic_phone: 'Nomor WhatsApp / Telepon',
                            nda_file: 'Dokumen NDA', letter_file: 'Surat Permohonan', team: 'Tim Bertugas', team_email: 'Email PIC (format email valid)',
                            start_date: 'Tanggal Mulai', end_date: 'Estimasi Selesai (tidak boleh sebelum tanggal mulai)' };
            const isOk = (n) => {
                if (n === 'pic_email' || n === 'team_email') return validEmail(n);
                if (n === 'nda_file' || n === 'letter_file') return hasDoc(n);
                if (n === 'end_date') return filled('end_date') && (!filled('start_date') || field('end_date').value >= field('start_date').value);
                return filled(n);
            };
            const missingIn = (step) => (FIELDS_OF[step] || []).filter((n) => !isOk(n));
            const panels = [...form.querySelectorAll('[data-panel]')];
            const LAST = panels.length;
            const mark = (n, bad) => {
                if (n.endsWith('_file')) { zoneOf(n).showError(bad ? 'Dokumen ini wajib diunggah sebelum melanjutkan.' : ''); return; }
                const el = field(n);
                el.classList.toggle('border-red-400', bad);
                el.classList.toggle('border-slate-200', !bad);
            };
            const showAlert = (step, names) => {
                const box = panels[step - 1].querySelector('[data-alert]');
                box.textContent = names.length ? 'Lengkapi dahulu: ' + names.map((n) => LABEL[n]).join(', ') + '.' : '';
                box.classList.toggle('hidden', !names.length);
            };

            const render = () => {
                const s = state();
                setBadge('info', s.info);
                setBadge('nda', s.nda);
                setBadge('letter', s.letter);
                setBadge('coordination', s.coordination);
                setBadge('team', s.team);

                const st = (n) => (n < current ? 'done' : (n === current ? 'active' : 'idle'));
                setStep(1, st(1), st(1) === 'done' ? 'Terisi Lengkap' : 'Wajib diisi');
                setStep(2, st(2), st(2) === 'done' ? 'Sudah Lengkap' : 'Wajib diunggah');
                setStep(3, st(3), st(3) === 'done' ? 'Tim Ditentukan' : 'Pilih tim & jadwal');
                setStep(4, 'idle', 'Verifikasi Akhir');

                // tanda merah dan pesan hilang begitu isian langkah ini sudah benar
                const fixedNow = (FIELDS_OF[current] || []).filter(isOk);
                fixedNow.forEach((n) => mark(n, false));
                if (!missingIn(current).length && panels[current - 1]) showAlert(current, []);
            };

            ['input', 'change', 'formstate'].forEach((ev) => form.addEventListener(ev, render));
            window.addEventListener('pageshow', render);   // back/forward restores field values

            // ---------- Upload boxes ----------
            document.querySelectorAll('[data-dropzone]').forEach((zone) => {
                const input = zone.querySelector('[data-input]');
                const drop = zone.querySelector('[data-drop]');
                const row = zone.querySelector('[data-file-row]');
                const err = zone.querySelector('[data-error]');
                const remove = zone.querySelector('[data-remove]');
                const nameEl = zone.querySelector('[data-file-name]');
                const metaEl = zone.querySelector('[data-file-meta]');
                const MAX = 10 * 1024 * 1024;

                const showError = (msg) => {
                    err.textContent = msg;
                    err.classList.toggle('hidden', !msg);
                    drop.classList.toggle('border-red-400', !!msg);
                };
                zone.showError = showError;

                async function handle(file) {
                    showError('');
                    if (!file) return;
                    if (!/\.(pdf|docx)$/i.test(file.name)) { input.value = ''; return showError('Format berkas harus PDF atau DOCX.'); }
                    if (file.size > MAX) { input.value = ''; return showError('Ukuran berkas maksimal 10 MB.'); }

                    row.classList.remove('hidden');
                    remove.classList.remove('hidden');
                    nameEl.textContent = file.name;
                    const mb = (file.size / 1048576).toFixed(1);
                    metaEl.textContent = `${mb} MB • menghitung SHA-256…`;
                    try {
                        const digest = await crypto.subtle.digest('SHA-256', await file.arrayBuffer());
                        const hex = [...new Uint8Array(digest)].map((b) => b.toString(16).padStart(2, '0')).join('');
                        metaEl.textContent = `${mb} MB • SHA-256 ${hex.slice(0, 12)}… • Siap dikirim`;
                    } catch (e) {
                        metaEl.textContent = `${mb} MB • Siap dikirim`;
                    }
                }

                drop.addEventListener('click', () => input.click());
                ['dragenter', 'dragover'].forEach((ev) => drop.addEventListener(ev, (e) => {
                    e.preventDefault(); drop.classList.add('border-blue-400', 'bg-blue-50');
                }));
                ['dragleave', 'drop'].forEach((ev) => drop.addEventListener(ev, (e) => {
                    e.preventDefault(); drop.classList.remove('border-blue-400', 'bg-blue-50');
                }));
                drop.addEventListener('drop', (e) => {
                    if (e.dataTransfer.files.length) {
                        input.files = e.dataTransfer.files;
                        handle(input.files[0]);
                        notify();                       // a dropped file does not fire "change" by itself
                    }
                });
                input.addEventListener('change', () => handle(input.files[0]));

                remove.addEventListener('click', () => {
                    input.value = '';
                    showError('');
                    remove.classList.add('hidden');
                    if (zone.dataset.storedName) {      // go back to the file saved earlier
                        nameEl.textContent = zone.dataset.storedName;
                        metaEl.textContent = zone.dataset.storedMeta;
                    } else {
                        row.classList.add('hidden');
                    }
                    notify();
                });
            });

            // ---------- Formulir bertahap ----------
            const stepperEl = document.querySelector('[data-step]')?.parentElement;
            const stepInput = document.getElementById('currentStep');

            const showStep = (n, scroll = true) => {
                current = Math.min(Math.max(n, 1), LAST);
                panels.forEach((p, i) => p.classList.toggle('hidden', i + 1 !== current));
                stepInput.value = current;
                render();
                if (scroll && stepperEl) {
                    window.scrollTo({ top: stepperEl.getBoundingClientRect().top + window.scrollY - 96, behavior: 'smooth' });
                }
            };

            // Periksa langkah; kalau ada yang kurang, tandai dan kembalikan false
            const checkStep = (step) => {
                const missing = missingIn(step);
                (FIELDS_OF[step] || []).forEach((n) => mark(n, missing.includes(n)));
                showAlert(step, missing);
                if (missing.length) {
                    if (step !== current) showStep(step, false);
                    const first = missing[0];
                    if (first.endsWith('_file')) zoneOf(first).scrollIntoView({ behavior: 'smooth', block: 'center' });
                    else field(first).focus();
                    return false;
                }
                return true;
            };

            const submitReview = () => form.requestSubmit(form.querySelector('button[name="action"][value="review"]'));

            form.addEventListener('click', (e) => {
                if (e.target.closest('[data-next]')) { if (checkStep(current)) showStep(current + 1); }
                else if (e.target.closest('[data-prev]')) showStep(current - 1);
            });

            // Klik langkah di atas: boleh mundur; maju hanya kalau langkah sebelumnya sudah lengkap
            document.querySelectorAll('[data-step]').forEach((row) => {
                row.style.cursor = 'pointer';
                row.addEventListener('click', () => {
                    const target = Number(row.dataset.step);
                    for (let step = 1; step < Math.min(target, LAST + 1); step++) { if (!checkStep(step)) return; }
                    if (target > LAST) submitReview(); else showStep(target);
                });
            });

            // Enter di kolom isian = lanjut ke langkah berikutnya (bukan mengirim formulir)
            form.addEventListener('keydown', (e) => {
                if (e.key !== 'Enter') return;
                const t = e.target;
                if (['TEXTAREA', 'BUTTON', 'A'].includes(t.tagName) || t.type === 'file') return;
                e.preventDefault();
                if (current < LAST) { if (checkStep(current)) showStep(current + 1); } else submitReview();
            });

            // Kirim untuk verifikasi: semua langkah harus lengkap; draf boleh belum lengkap
            form.addEventListener('submit', (e) => {
                if (e.submitter && e.submitter.value === 'draft') return;
                for (let step = 1; step <= LAST; step++) {
                    if (!checkStep(step)) { e.preventDefault(); return; }
                }
            });

            showStep(current, false);
            render();
        })();
    </script>
    @endpush
</x-layouts.app>