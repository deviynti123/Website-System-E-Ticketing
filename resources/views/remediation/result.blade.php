<x-layouts.app title="Hasil Verifikasi">
    @php
        $rows   = $progress['rows'];
        $stage  = data_get($ticket, 'stage');
        $canVerify = $stage === 'verification';
        // Penutupan manual (override) hanya untuk ketua piket dan admin; selain itu tiket ditutup otomatis
        $canOverrideClose = auth()->user()?->can('closeManually', $ticketModel) ?? false;
        $base   = 'inline-block rounded-full px-3 py-1 text-xs font-medium ring-1';
        $tone   = [
            'open'           => 'bg-orange-50 text-orange-700 ring-orange-200',
            'partially_open' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'close'          => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        ];
        $labels = ['open' => 'open', 'partially_open' => 'partially close', 'close' => 'close'];
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8">

        <div class="flex items-start justify-between" data-aos="fade-down" style="margin-top:.5rem;">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Hasil Verifikasi</h1>
                <p class="text-sm text-slate-500" style="margin-top:.4rem;">Status perbaikan setiap kategori {{ $isIncident ? 'insiden' : 'OWASP Top 10' }} pada sistem ini.</p>
            </div>
        </div>

        @include('remediation._summary')

        {{-- Ringkasan kemajuan: tiket selesai kalau semua temuan sudah close (Tanggap Insiden tidak menampilkan ini) --}}
        @unless ($isIncident)
            @if ($progress['passed'])
                <div style="margin-top:1.5rem;" data-aos="fade-up" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                    Semua temuan sudah selesai. Tiket akan ditutup otomatis.
                </div>
            @else
                <div style="margin-top:1.5rem;" data-aos="fade-up" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                    <b>{{ $progress['unresolved'] }}</b> kategori masih punya temuan yang belum selesai. Tiket ditutup otomatis setelah semua temuan berstatus close.
                    @if ($autoCloseAt = $ticketModel->autoCloseAt())
                        <div style="margin-top:.5rem;">
                            Tiket ditutup otomatis dalam:
                            <b id="deadlineTimer" data-deadline="{{ $autoCloseAt->toIso8601String() }}" data-expire-url="{{ route('remediation.expire', $ticketModel->code) }}">--</b>
                        </div>
                    @endif
                </div>
            @endif
        @endunless

        @unless ($canVerify)
            <div data-aos="fade-up" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-800" style="margin-top:1.5rem;">
                <span>
                    @if ($stage === 'closed')
                        Tiket ini sudah selesai. Kalau ada yang perlu dikoreksi, buka kembali tiketnya.
                    @elseif ($stage === 'remediation')
                        <b>Verifikasi belum bisa dilakukan.</b> Unggah dokumen perbaikan terlebih dahulu, setelah itu status temuan bisa ditentukan di sini.
                    @else
                        Verifikasi belum bisa dilakukan pada tahap ini.
                    @endif
                </span>
                @if ($stage === 'remediation')
                    <a href="{{ route('remediation.show', $ticketId) }}" class="btn-cta" style="padding:.5rem 1.1rem;">Unggah Dokumen Perbaikan</a>
                @elseif ($stage === 'closed')
                    <form method="POST" action="{{ route('remediation.reopen', $ticketId) }}">
                        @csrf
                        <button type="submit" class="btn-cta" style="padding:.5rem 1.1rem;">Buka Kembali Tiket</button>
                    </form>
                @endif
            </div>
        @endunless

        <form method="POST" action="{{ route('remediation.verify', $ticketId) }}"
              class="rounded-2xl border border-slate-200 bg-white" data-aos="fade-up" style="margin-top:1.5rem;">
            @csrf
            @method('PUT')

            <div class="border-b border-slate-100 p-5">
                <h2 class="font-semibold text-slate-900">{{ $isIncident ? 'Penentuan insiden (Ransomware & Defacement)' : 'Penentuan kerentanan (OWASP Top 10)' }}</h2>
                <p class="text-sm text-slate-500">Pilih kategori temuan dan tentukan hasil verifikasi perbaikannya.</p>
            </div>

            @if (session('status'))
                <div class="mx-5 mt-5 rounded-lg bg-green-50 p-3 text-sm text-green-700">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="mx-5 mt-5 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            <div class="p-5" @unless ($canVerify) style="opacity:.55; pointer-events:none;" aria-disabled="true" @endunless>
                <div class="overflow-hidden rounded-2xl border border-slate-200">
                    <div class="flex items-center justify-between p-5">
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">{{ $isIncident ? 'Daftar Kategori Insiden' : 'Daftar Kategori OWASP Top 10 (2021)' }}</h3>
                            @if ($report)
                                <p class="text-xs text-slate-400">Dokumen: {{ $report['name'] }}</p>
                            @endif
                        </div>
                        <div class="flex items-center gap-3 text-xs font-medium">
                            <span class="text-emerald-700">● {{ $progress['fulfilled'] }} Terpenuhi</span>
                            <span class="text-slate-300">|</span>
                            <span class="text-orange-600">● {{ $progress['pending'] }} Belum Terpenuhi</span>
                        </div>
                    </div>

                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50">
                            <tr class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">
                                <th class="px-5 py-3">{{ $isIncident ? 'Kategori Insiden' : 'Kategori OWASP' }}</th>
                                <th class="px-5 py-3 text-center" style="width:15rem;">Hasil Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            {{-- Hanya kategori yang punya temuan; kategori tanpa temuan tidak ditampilkan --}}
                            @foreach ($rows->where('has_finding', true) as $r)
                                @php
                                    $on       = $r['has_finding'];
                                    $hasItems = $on && count($r['items']) > 0;
                                @endphp
                                <tr data-category class="{{ $on ? 'bg-blue-50/70' : '' }}">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <span class="rounded py-0.5 text-xs font-semibold {{ $on ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-500' }}" style="display:inline-block; min-width:2.9rem; text-align:center; font-variant-numeric:tabular-nums;">{{ $r['code'] }}</span>
                                            <div>
                                                <p class="text-sm {{ $on ? 'font-semibold text-slate-900' : 'text-slate-500' }}">{{ $r['name'] }}</p>
                                                <p class="text-xs text-slate-400">{{ $on ? $r['count'] . ' temuan' : 'Tidak ada temuan' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-center" style="width:15rem;">
                                        @if ($hasItems)
                                            {{-- Status kategori dihitung dari status temuan di bawahnya --}}
                                            <span class="ss-badge" data-value="{{ $r['status'] }}" data-category-badge>
                                                <span class="ss-dot"></span><span data-label>{{ $labels[$r['status']] }}</span>
                                            </span>
                                        @elseif ($on)
                                            <x-status-select name="status[{{ $r['code'] }}]" :value="$r['status']" :options="$labels" />
                                        @else
                                            <span class="ss-badge" data-value="close"><span class="ss-dot"></span>close</span>
                                        @endif
                                    </td>
                                </tr>

                                @if ($hasItems)
                                    @foreach ($r['items'] as $item)
                                        <tr data-item-row class="bg-white">
                                            {{-- Sejajar dengan nama kategori (padding kiri + lebar lencana + jarak), dengan penghubung cabang --}}
                                            <td class="py-2 pr-5 text-sm text-slate-600" style="padding-left:4.9rem;">
                                                <span class="inline-flex items-center">
                                                    <span aria-hidden="true" style="display:inline-block; width:.8rem; height:.7rem; margin-right:.6rem; border-left:2px solid currentColor; border-bottom:2px solid currentColor; border-bottom-left-radius:.45rem; opacity:.3; transform:translateY(-.2rem);"></span>
                                                    <span>{{ $item['label'] }} <span class="text-xs text-slate-400">({{ $item['count'] }})</span></span>
                                                </span>
                                            </td>
                                            <td class="px-5 py-2 text-center" style="width:15rem;">
                                                <x-status-select name="item_status[{{ $item['id'] }}]" :value="$item['status']"
                                                                 :options="$labels" data-item-select />
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        </tbody>
                    </table>

                    <div class="flex items-center justify-between bg-slate-50 px-5 py-3 text-[11px] text-slate-400">
                        <span>Hanya kategori yang punya temuan yang ditampilkan.</span>
                        <span class="font-mono">ISO/IEC 27001 &amp; BSSN Compliance</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 p-5">
                <a href="{{ route('analysis.show', $ticketId) }}" class="btn-ghost">Batal</a>

                <div class="flex flex-wrap items-center gap-3" style="margin-left:auto;">
                    <span id="verify-save" class="text-xs text-slate-400" aria-live="polite"></span>
                    <span id="verify-hint" class="text-xs text-slate-500"></span>
                    @if ($canOverrideClose)
                        <button type="submit" id="btn-close-ticket" name="action" value="close" class="btn-cta" disabled data-label="Tutup manual" title="Menutup tiket sekarang, walau masih ada temuan yang belum close" style="padding:.6rem 1.2rem;">
                            <span id="btn-close-label">Tutup manual</span>
                        </button>
                    @endif
                </div>
            </div>
        </form>

        <x-ticket-files :ticket="$ticketModel" />
    </div>

    @push('scripts')
    <script>
        (() => {
            const labels = @js($labels);

            // Status kategori dihitung dari temuan di bawahnya: semua close, sebagian close, atau belum ada
            function updateCategory(category) {
                const target = category.querySelector('[data-category-badge]');
                if (!target) return;

                const items = [];
                for (let row = category.nextElementSibling; row && row.hasAttribute('data-item-row'); row = row.nextElementSibling) {
                    items.push(row.querySelector('[data-item-select]'));
                }
                const count = (value) => items.filter((el) => el.dataset.value === value).length;
                const status = count('close') === items.length ? 'close'
                    : (count('open') === items.length ? 'open' : 'partially_open');

                target.dataset.value = status;
                target.querySelector('[data-label]').textContent = labels[status];
            }

            // Tiket ditutup otomatis saat semua temuan close. Tombol "Tutup manual" (ketua/admin) bisa dipakai kapan saja selama verifikasi
            const canVerify = @js($canVerify);
            const closeBtn = document.getElementById('btn-close-ticket');
            const closeLabel = document.getElementById('btn-close-label');
            const hint = document.getElementById('verify-hint');
            let armTimer = null;
            const statusInputs = () => [...document.querySelectorAll('input[name^="item_status["], input[name^="status["]')];
            const disarm = () => { clearTimeout(armTimer); if (!closeBtn) return; closeBtn.dataset.armed = '0'; closeLabel.textContent = closeBtn.dataset.label; };
            function refreshClose() {
                const inputs = statusInputs();
                const notClose = inputs.filter((i) => i.value !== 'close').length;
                hint.textContent = !canVerify ? '' : (notClose === 0 ? 'Semua temuan sudah close.' : notClose + ' temuan belum close.');
                if (!closeBtn) return;
                closeBtn.disabled = !canVerify;
                if (!canVerify) disarm();
            }
            closeBtn?.addEventListener('click', (e) => {
                if (closeBtn.dataset.armed === '1') return;
                e.preventDefault();
                closeBtn.dataset.armed = '1';
                closeLabel.textContent = 'Klik lagi untuk menutup';
                armTimer = setTimeout(disarm, 4000);
            });
            refreshClose();

            // Simpan otomatis: setiap status berubah, form dikirim di latar belakang (tanpa tombol Simpan)
            const form = document.querySelector('form[action="{{ route('remediation.verify', $ticketId) }}"]');
            const saveNote = document.getElementById('verify-save');
            let saveTimer = null;
            let saving = false;
            let again = false;

            async function autoSave() {
                if (saving) { again = true; return; }
                saving = true;
                saveNote.textContent = 'Menyimpan...';
                saveNote.style.color = '';
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(data.message || 'Gagal menyimpan. Coba lagi.');

                    if (data.closed) {
                        saveNote.textContent = data.message;
                        setTimeout(() => window.location.reload(), 900);
                        return;
                    }
                    saveNote.textContent = 'Tersimpan otomatis';
                } catch (err) {
                    saveNote.textContent = err.message;
                    saveNote.style.color = '#dc2626';
                } finally {
                    saving = false;
                    if (again) { again = false; autoSave(); }
                }
            }

            document.addEventListener('change', (e) => {
                refreshClose();
                if (canVerify && form && e.target.matches && e.target.matches('input[name^="item_status["], input[name^="status["]')) {
                    clearTimeout(saveTimer);
                    saveNote.textContent = 'Menyimpan...';
                    saveTimer = setTimeout(autoSave, 400);
                }
                const select = e.target.closest && e.target.closest('[data-item-select]');
                if (!select) return;

                let row = select.closest('tr');
                while (row && !row.hasAttribute('data-category')) row = row.previousElementSibling;
                if (row) updateCategory(row);
            });
        })();
    </script>
    @endpush

<script>
    (function () {
        const el = document.getElementById('deadlineTimer');
        if (!el) { return; }
        const target = new Date(el.dataset.deadline).getTime();
        const pad = (n) => String(n).padStart(2, '0');
        const tick = () => {
            const left = target - Date.now();
            if (left <= 0) {
                el.textContent = 'Menutup tiket...';
                fetch(el.dataset.expireUrl, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                }).then((r) => r.json()).then(() => window.location.reload()).catch(() => { el.textContent = 'Waktu habis'; });
                return;
            }
            const d = Math.floor(left / 86400000);
            const h = Math.floor(left % 86400000 / 3600000);
            const m = Math.floor(left % 3600000 / 60000);
            const sec = Math.floor(left % 60000 / 1000);
            el.textContent = (d ? d + ' hari ' : '') + pad(h) + ':' + pad(m) + ':' + pad(sec);
            setTimeout(tick, 1000);
        };
        tick();
    })();
</script>
</x-layouts.app>