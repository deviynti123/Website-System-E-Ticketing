@php
    $draft = session('ticket_draft');
    $d = $draft['data'] ?? [];
    $docs = $draft['documents'] ?? [];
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
    <div data-aos="fade-down" data-aos-once="true" style="display:flex; align-items:flex-start; justify-content:space-between; gap:1rem; flex-wrap:wrap;">
        <div>
            <p class="text-xs text-slate-400">Uji Penetrasi <span class="mx-1">/</span> <span class="text-slate-600">Formulir Pengajuan Baru</span></p>
            <h1 class="mt-1 text-2xl font-bold text-slate-900">Pengajuan Tiket Uji Penetrasi</h1>
            <p class="text-sm text-slate-500">Lengkapi data instansi, unggah dokumen resmi, dan tentukan tim penguji.</p>
        </div>

        {{-- Hanya untuk pengembangan: mengisi formulir dengan data contoh --}}
        @if (app()->environment('local'))
            <button type="button" id="fillDummy" class="btn-ghost" title="Hanya muncul di lingkungan local">
                <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m12 3 1.9 5.1L19 10l-5.1 1.9L12 17l-1.9-5.1L5 10l5.1-1.9L12 3ZM19 16l.7 1.8L21.5 18.5l-1.8.7L19 21l-.7-1.8-1.8-.7 1.8-.7L19 16Z"/></svg>
                Isi data contoh
            </button>
        @endif
    </div>

    {{-- The stepper and every section badge are updated live by the script at the bottom --}}
    <div data-aos="fade-up" data-aos-delay="200" data-aos-once="true">
        <x-stepper :current="1" class="mt-6" />
    </div>

    <form id="ticketForm" method="POST" action="{{ route('tickets.review') }}" enctype="multipart/form-data" novalidate class="mt-6 space-y-6">
        @csrf
        {{-- Makes the Enter key submit "Lanjutkan" instead of "Simpan Draf" --}}
        <button type="submit" name="action" value="review" class="hidden" tabindex="-1" aria-hidden="true"></button>

        {{-- 1. Data instansi --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="info" number="1" title="Data Instansi" desc="Informasi identitas instansi pemohon dan penanggung jawab." :icon="$ic['building']"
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

        {{-- 2. NDA --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="nda" number="2" title="Dokumen NDA" desc="Unggah Non-Disclosure Agreement yang sudah ditandatangani." :icon="$ic['doc']"
                            badge="Wajib diunggah" done-label="Terunggah">
                <x-upload-box name="nda_file" label="Dokumen NDA bertandatangan" :doc="$docs['nda'] ?? null" :template="route('tickets.template-nda')" />
            </x-form-section>
        </div>

        {{-- 3. Surat permohonan --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="letter" number="3" title="Surat Permohonan Pengujian" desc="Unggah surat permohonan resmi dari instansi pemohon." :icon="$ic['doc']"
                            badge="Wajib diunggah" done-label="Terunggah">
                <x-upload-box name="letter_file" label="Surat permohonan bertandatangan" :doc="$docs['letter'] ?? null" />
            </x-form-section>
        </div>

        {{-- 4. Penugasan tim --}}
        <div data-aos="fade-up" data-aos-once="true">
            <x-form-section slug="team" number="4" title="Penugasan Tim" desc="Tentukan tim penguji dan jadwal pengujian." :icon="$ic['team']"
                            badge="Wajib diisi" done-label="Terisi Lengkap">
                <div class="grid gap-5 rounded-xl border-2 border-dashed border-slate-200 p-5 md:grid-cols-2">
                    <div>
                        <label for="team" class="mb-1.5 block text-xs font-medium text-slate-600">Tim Bertugas <span class="text-red-500">*</span></label>
                        <select id="team" name="team" class="w-full rounded-lg border bg-slate-50 px-3 py-2.5 text-sm text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 {{ $errors->has('team') ? 'border-red-400' : 'border-slate-200' }}">
                            <option value="">Pilih tim penguji</option>
                            @foreach ($teams as $team)
                                <option value="{{ $team }}" @selected(old('team', $d['team'] ?? '') === $team)>{{ $team }}</option>
                            @endforeach
                        </select>
                        @error('team') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <x-form-field label="Email PIC" name="team_email" type="email" :icon="$ic['mail']" required :value="$d['team_email'] ?? null" placeholder="Masukkan Email PIC" />
                    <x-form-field label="Tanggal Mulai Pengujian" name="start_date" type="date" required :value="$d['start_date'] ?? null" />
                    <x-form-field label="Estimasi Selesai Pengujian" name="end_date" type="date" required :value="$d['end_date'] ?? null" />
                </div>
            </x-form-section>
        </div>

        <div data-aos="fade-up" data-aos-once="true" class="flex flex-wrap items-center gap-3">
            <a href="{{ route('dashboard') }}" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Kembali</a>
            <button type="submit" name="action" value="draft" class="rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Simpan Draf</button>
            <button type="submit" name="action" value="review" class="ml-auto flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200 hover:bg-blue-700">
                Lanjutkan ke Verifikasi
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>
    </form>

    @if (app()->environment('local'))
        @push('scripts')
        <script>
            // Mengisi formulir dengan data contoh dan melampirkan dua PDF contoh (hanya lingkungan local).
            document.getElementById('fillDummy')?.addEventListener('click', () => {
                const form = document.getElementById('ticketForm');
                const pick = (list) => list[Math.floor(Math.random() * list.length)];
                const digits = (n) => Array.from({ length: n }, () => Math.floor(Math.random() * 10)).join('');
                const ymd = (offsetDays) => {
                    const d = new Date(); d.setDate(d.getDate() + offsetDays);
                    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
                };
                const set = (name, value) => {
                    const el = form.elements[name];
                    if (!el) return;
                    el.value = value;
                    el.dispatchEvent(new Event('input', { bubbles: true }));
                    el.dispatchEvent(new Event('change', { bubbles: true }));
                };

                const org = pick([
                    ['Dinas Komunikasi dan Informatika', 'diskominfo'],
                    ['Badan Pendapatan Daerah', 'bapenda'],
                    ['Dinas Kesehatan', 'dinkes'],
                    ['Dinas Pendidikan', 'disdik'],
                    ['RSUD Contoh Daerah', 'rsud'],
                ]);
                const person = pick(['Budi Santoso', 'Siti Rahmawati', 'Andi Pratama', 'Dewi Lestari', 'Rizky Maulana']);

                set('institution_name', org[0]);
                set('pic_name', person);
                set('pic_email', person.split(' ')[0].toLowerCase() + '@' + org[1] + '.go.id');
                set('pic_phone', '08' + pick(['12', '13', '21', '52', '57']) + digits(8));

                const teams = [...form.elements['team'].options].map((o) => o.value).filter(Boolean);
                set('team', pick(teams));
                set('team_email', 'tim.penguji@csirt.test');
                set('start_date', ymd(1));
                set('end_date', ymd(7));

                const pdf = (title, name) => new File([
                    '%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n'
                    + '3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 144]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n'
                    + '4 0 obj<</Length 60>>stream\nBT /F1 14 Tf 20 70 Td (' + title + ') Tj ET\nendstream endobj\n'
                    + '5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF',
                ], name, { type: 'application/pdf' });

                [['nda_file', pdf('Dokumen NDA Contoh', 'NDA-Contoh.pdf')], ['letter_file', pdf('Surat Permohonan Contoh', 'Surat-Permohonan-Contoh.pdf')]]
                    .forEach(([name, file]) => {
                        const input = form.elements[name];
                        if (!input) return;
                        const dt = new DataTransfer();
                        dt.items.add(file);
                        input.files = dt.files;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    });

                form.dispatchEvent(new Event('formstate'));
            });
        </script>
        @endpush
    @endif

    @push('scripts')
    <script>
        (() => {
            const form = document.getElementById('ticketForm');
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
                return { info, nda, letter, team, docs: nda && letter };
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

            const render = () => {
                const s = state();
                setBadge('info', s.info);
                setBadge('nda', s.nda);
                setBadge('letter', s.letter);
                setBadge('team', s.team);

                const firstTodo = !s.info ? 1 : (!s.docs ? 2 : 0);
                setStep(1, s.info ? 'done' : (firstTodo === 1 ? 'active' : 'idle'), s.info ? 'Terisi Lengkap' : 'Wajib diisi');
                setStep(2, s.docs ? 'done' : (firstTodo === 2 ? 'active' : 'idle'), s.docs ? 'Sudah Lengkap' : 'Wajib diunggah');
                setStep(3, s.info && s.docs ? 'active' : 'idle',
                    s.info && s.docs ? (s.team ? 'Siap diverifikasi' : 'Lengkapi penugasan tim') : 'Verifikasi Akhir');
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

            // ---------- Block "Lanjutkan" while a required document is missing ----------
            form.addEventListener('submit', (e) => {
                if (e.submitter && e.submitter.value === 'draft') return;   // drafts may be incomplete
                const missing = ['nda_file', 'letter_file'].filter((n) => !hasDoc(n));
                if (!missing.length) return;
                e.preventDefault();
                missing.forEach((n) => zoneOf(n).showError('Dokumen ini wajib diunggah sebelum melanjutkan.'));
                zoneOf(missing[0]).scrollIntoView({ behavior: 'smooth', block: 'center' });
            });

            render();
        })();
    </script>
    @endpush
</x-layouts.app>