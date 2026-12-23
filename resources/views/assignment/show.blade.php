@php
    $isIncident = $ticket->service_type === 'incident';
    $serviceLabel = $isIncident ? 'Tanggap Insiden' : 'Uji Penetrasi';
    $label = 'text-xs text-slate-400';
    $value = 'mt-0.5 font-semibold text-slate-800';
    $assigned = $ticket->stage !== 'submitted';
@endphp

<x-layouts.app title="Penugasan Tim {{ $ticket->code }}">
    <div class="mx-auto max-w-4xl">
        <x-stepper :current="$assigned ? 5 : 4" />

        <div style="margin-top:1.5rem;">
            <h1 class="text-2xl font-bold text-slate-900">Penugasan Tim</h1>
            <p class="text-sm text-slate-500" style="margin-top:.4rem;">Tentukan tim yang bertugas dan jadwalnya untuk tiket {{ $ticket->code }}.</p>
        </div>

        @if ($errors->any())
            <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                @foreach ($errors->all() as $e) <div>{{ $e }}</div> @endforeach
            </div>
        @endif

        {{-- Ringkasan pengajuan dari tim piket --}}
        <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="font-semibold text-slate-900">Ringkasan pengajuan</h2>
            <dl class="mt-4 grid gap-x-10 gap-y-5 border-t border-slate-100 pt-5 text-sm md:grid-cols-2">
                <div><dt class="{{ $label }}">Nomor Tiket</dt><dd class="{{ $value }} font-mono">{{ $ticket->code }}</dd></div>
                <div><dt class="{{ $label }}">Jenis Layanan</dt><dd class="{{ $value }}">{{ $serviceLabel }}</dd></div>
                <div>
                    <dt class="{{ $label }}">Instansi</dt>
                    <dd class="{{ $value }}">{{ $ticket->institution_name }}@if ($ticket->institution) <span class="ml-1 font-mono text-[11px] font-normal text-slate-400">{{ $ticket->institution->code() }}</span>@endif</dd>
                </div>
                <div><dt class="{{ $label }}">Penanggung Jawab</dt><dd class="{{ $value }}">{{ $ticket->pic_name }}</dd></div>
                <div><dt class="{{ $label }}">Email</dt><dd class="{{ $value }}">{{ $ticket->pic_email }}</dd></div>
                <div><dt class="{{ $label }}">WhatsApp / Telepon</dt><dd class="{{ $value }} font-mono">{{ $ticket->pic_phone }}</dd></div>
            </dl>

            @if ($ticket->documents->isNotEmpty())
                <div class="mt-5 space-y-2 border-t border-slate-100 pt-5">
                    @foreach ($ticket->documents as $doc)
                        <a href="{{ route('files.document', [$ticket->code, $doc->id]) }}" class="flex items-center gap-3 rounded-xl border border-slate-200 px-4 py-2.5 text-sm hover:bg-slate-50">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-blue-50 text-[10px] font-bold text-blue-600">{{ strtoupper(pathinfo($doc->name, PATHINFO_EXTENSION)) }}</span>
                            <span class="min-w-0 flex-1 truncate"><b>{{ \App\Support\TicketHistory::documentLabel($doc->type) }}</b>: {{ $doc->name }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Form penugasan --}}
        <form method="POST" action="{{ route('team-assignment.update', $ticket->code) }}" class="mt-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            @csrf @method('PUT')
            <h2 class="font-semibold text-slate-900">{{ $assigned ? 'Ubah penugasan' : 'Tim yang bertugas' }}</h2>
            <p class="mt-1 text-sm text-slate-500">{{ $assigned ? 'Tiket ini sudah ditugaskan. Anda masih bisa mengubah tim dan jadwalnya.' : 'Setelah disimpan, tiket siap dianalisis oleh tim ini.' }}</p>

            @php
                $selected = collect(old('members', $ticket->members->pluck('id')->all()))->map(fn ($id) => (int) $id)->filter()->values()->all();
            @endphp

            <div class="mt-5">
                @if ($pelaksana->isEmpty())
                    <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Belum ada akun pelaksana. Tambahkan akun dengan role pelaksana terlebih dahulu.</p>
                @else
                    {{-- Satu dropdown dengan centang: pilih beberapa pelaksana sekaligus --}}
                    <div id="memberPicker" style="position:relative;">
                        <button type="button" id="memberToggle" aria-label="Anggota tim (pelaksana)" aria-haspopup="true" aria-expanded="false"
                                class="flex w-full items-center justify-between gap-2 rounded-lg border border-slate-200 bg-slate-50 py-2.5 pl-3 pr-3 text-left text-sm text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <span id="memberLabel" class="min-w-0 flex-1 truncate">Pilih anggota pelaksana</span>
                            <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                        </button>

                        {{-- Posisi dipasang inline supaya tidak bergantung pada build Tailwind --}}
                        <div id="memberMenu" class="hidden rounded-lg border border-slate-200 bg-white shadow-lg"
                             style="position:absolute; top:100%; left:0; right:0; z-index:30; margin-top:.25rem; max-height:16rem; overflow-y:auto; padding:.25rem;">
                            @foreach ($pelaksana as $user)
                                {{-- Tanpa kotak centang: baris yang dipilih disorot; kotaknya disembunyikan tapi tetap ikut terkirim --}}
                                <label title="{{ $user->email }}" data-member-row
                                       class="flex cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-2 text-sm text-slate-800 hover:bg-slate-50">
                                    <input type="checkbox" name="members[]" value="{{ $user->id }}" data-member-name="{{ $user->name }}"
                                           style="position:absolute; opacity:0; pointer-events:none;" @checked(in_array($user->id, $selected, true))>
                                    <span>{{ $user->name }}</span>
                                    <svg data-member-tick class="h-4 w-4 shrink-0 text-blue-600" style="visibility:hidden;" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m5 13 4 4L19 7"/></svg>
                                </label>
                            @endforeach

                            {{-- Seperti "Lainnya" di Google Form: klik baris ini, kolom nama muncul (pisahkan dengan koma) --}}
                            @php($extraValue = old('extra_names', implode(', ', $ticket->extra_members ?? [])))
                            <div id="extraRow" role="button" tabindex="0" aria-expanded="{{ $extraValue !== '' ? 'true' : 'false' }}"
                                 class="flex cursor-pointer items-center justify-between gap-3 rounded-md px-3 py-2 text-sm text-slate-800 hover:bg-slate-50">
                                <span>Lainnya</span>
                                <svg id="extraTick" class="h-4 w-4 shrink-0 text-blue-600" style="visibility:hidden;" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m5 13 4 4L19 7"/></svg>
                            </div>
                            <div id="extraBox" style="padding:0 .75rem .5rem; {{ $extraValue !== '' ? '' : 'display:none;' }}">
                                <input type="text" id="extraNames" name="extra_names" maxlength="150" autocomplete="off" aria-label="Nama lainnya"
                                       value="{{ $extraValue }}"
                                       class="w-full rounded-md border border-slate-200 bg-white px-3 py-2 text-sm text-slate-800 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            </div>
                        </div>
                    </div>
                @endif

                @error('members') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                @foreach ($errors->get('members.*') as $messages) @foreach ($messages as $m) <p class="mt-1 text-xs text-red-600">{{ $m }}</p> @endforeach @endforeach
            </div>

            <div class="mt-5 grid gap-5 md:grid-cols-2">
                <x-form-field label="Tanggal Mulai Pengujian" name="start_date" type="date" required :value="$ticket->start_date?->toDateString()" />
                <x-form-field label="Estimasi Selesai Pengujian" name="end_date" type="date" required :value="$ticket->end_date?->toDateString()" />
            </div>

            <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-5">
                <a href="{{ route('dashboard') }}" class="btn-ghost">Kembali</a>
                <button type="submit" class="btn-cta" style="padding:.6rem 1.3rem;">{{ $assigned ? 'Simpan penugasan' : 'Tugaskan tim' }}</button>
            </div>
        </form>
    </div>

    <script>
        (() => {
            const picker = document.getElementById('memberPicker');
            if (!picker) return;

            const toggle = document.getElementById('memberToggle');
            const menu = document.getElementById('memberMenu');
            const label = document.getElementById('memberLabel');
            const boxes = [...menu.querySelectorAll('input[type=checkbox]')];
            const extra = document.getElementById('extraNames');
            const extraRow = document.getElementById('extraRow');
            const extraBox = document.getElementById('extraBox');
            const extraTick = document.getElementById('extraTick');

            const refresh = () => {
                const names = boxes.filter((b) => b.checked).map((b) => b.dataset.memberName)
                    .concat(extra.value.split(',').map((n) => n.trim()).filter(Boolean));
                label.textContent = names.length ? names.join(', ') : 'Pilih anggota pelaksana';
                label.style.color = names.length ? '' : '#94a3b8';

                const extraOpen = extraBox.style.display !== 'none';
                extraRow.classList.toggle('bg-blue-50', extraOpen);
                extraRow.classList.toggle('text-blue-700', extraOpen);
                extraRow.classList.toggle('font-medium', extraOpen);
                extraRow.setAttribute('aria-expanded', extraOpen ? 'true' : 'false');
                extraTick.style.visibility = extraOpen ? 'visible' : 'hidden';

                // Baris yang dipilih disorot dan diberi tanda centang kecil di kanan
                boxes.forEach((b) => {
                    const row = b.closest('[data-member-row]');
                    row.classList.toggle('bg-blue-50', b.checked);
                    row.classList.toggle('text-blue-700', b.checked);
                    row.classList.toggle('font-medium', b.checked);
                    row.querySelector('[data-member-tick]').style.visibility = b.checked ? 'visible' : 'hidden';
                });
            };
            const setOpen = (open) => {
                menu.classList.toggle('hidden', !open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            };

            toggle.addEventListener('click', () => setOpen(menu.classList.contains('hidden')));
            boxes.forEach((b) => b.addEventListener('change', refresh));
            extra.addEventListener('input', refresh);
            const toggleExtra = () => {
                const open = extraBox.style.display === 'none';
                extraBox.style.display = open ? '' : 'none';
                if (open) { extra.focus(); } else { extra.value = ''; }
                refresh();
            };
            extraRow.addEventListener('click', toggleExtra);
            extraRow.addEventListener('keydown', (e) => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggleExtra(); } });
            document.addEventListener('click', (e) => { if (!picker.contains(e.target)) setOpen(false); });
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') setOpen(false); });

            refresh();
        })();
    </script>
</x-layouts.app>
