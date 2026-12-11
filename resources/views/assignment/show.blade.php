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
                $rows = $selected === [] ? [null] : $selected;
            @endphp

            <div class="mt-5">
                <label class="mb-1.5 block text-xs font-medium text-slate-600">Anggota Tim (Pelaksana) <span class="text-red-500">*</span></label>

                @if ($pelaksana->isEmpty())
                    <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-800">Belum ada akun pelaksana. Tambahkan akun dengan role pelaksana terlebih dahulu.</p>
                @else
                    <div id="memberList" class="space-y-2" data-total="{{ $pelaksana->count() }}">
                        @foreach ($rows as $id)
                            @include('assignment._member-row', ['pelaksana' => $pelaksana, 'selected' => $id])
                        @endforeach
                    </div>
                    <template id="memberRowTpl">
                        @include('assignment._member-row', ['pelaksana' => $pelaksana, 'selected' => null])
                    </template>
                    <button type="button" id="addMember" class="btn-ghost mt-3" style="padding:.4rem .9rem; font-size:.8125rem;">
                        <svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah anggota
                    </button>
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
            const list = document.getElementById('memberList');
            if (!list) return;
            const tpl = document.getElementById('memberRowTpl');
            const add = document.getElementById('addMember');
            const total = Number(list.dataset.total);

            // Satu akun hanya boleh dipilih sekali: pilihan di baris lain dimatikan, dan tombol tambah berhenti kalau akun habis
            const sync = () => {
                const selects = [...list.querySelectorAll('[data-member-select]')];
                const taken = selects.map((s) => s.value).filter(Boolean);
                selects.forEach((s) => s.querySelectorAll('option').forEach((o) => {
                    o.disabled = o.value !== '' && taken.includes(o.value) && o.value !== s.value;
                }));
                add.disabled = selects.length >= total;
                add.style.opacity = add.disabled ? '.5' : '';
            };

            add.addEventListener('click', () => {
                list.appendChild(tpl.content.cloneNode(true));
                sync();
                list.lastElementChild.querySelector('select').focus();
            });

            list.addEventListener('change', sync);
            list.addEventListener('click', (e) => {
                const btn = e.target.closest('[data-member-remove]');
                if (!btn) return;
                const rows = list.querySelectorAll('[data-member-row]');
                if (rows.length > 1) btn.closest('[data-member-row]').remove();
                else rows[0].querySelector('select').value = '';
                sync();
            });

            sync();
        })();
    </script>
</x-layouts.app>
