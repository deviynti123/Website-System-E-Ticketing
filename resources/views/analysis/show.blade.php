<x-layouts.app title="Analisis Kerentanan">
    @php
        $id     = $ticketId ?? data_get($ticket, 'id');
        $agency = data_get($ticket, 'institution', '-');
        $target = data_get($ticket, 'target', '');
        $team   = data_get($ticket, 'team', data_get($ticket, 'analyst', '-'));
        $status = ['open' => 'Open', 'ongoing' => 'On Going', 'closed' => 'Closed'][data_get($ticket, 'status')] ?? 'On Going';
        $total  = count($categories);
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
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600">CSIRT-ID AUDIT-ENG</span>
        </div>

        @if (! $id)
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">
                Pilih tiket terlebih dahulu dari daftar tiket di Dashboard.
            </div>
        @else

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

             {{-- New Tickets   --}}
            @if (data_get($ticket, 'stage') === 'submitted')
                <div class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-blue-200 bg-blue-50 p-4">
                    <p class="text-sm text-blue-800">Tiket ini belum ditugaskan. Tugaskan ke Anda untuk memulai analisis kerentanan.</p>
                    <form method="POST" action="{{ route('analysis.assign', $id) }}">
                        @csrf
                        <button class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700">Tugaskan ke saya</button>
                    </form>
                </div>
            @endif

            {{-- Stats (updated live by the script below) --}}
            <div class="mt-4 grid grid-cols-2 gap-4">
                <div class="rounded-2xl border border-slate-200 bg-white p-5">
                    <div class="text-sm text-slate-500">Kategori OWASP dinilai</div>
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
                        Nilai tiap kategori: belum diuji, aman, atau ada temuan, lalu pilih jenis temuan dan jumlahnya.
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

                {{-- OWASP rows --}}
                @php
                    $editable = in_array($stage, ['assigned', 'analysis'], true);
                @endphp

                @unless ($editable)
                    <div class="mx-5 mt-5 rounded-lg bg-slate-100 p-3 text-sm text-slate-600">
                        Analisis tidak bisa diubah pada tahap ini.
                    </div>
                @endunless

                <fieldset @disabled(! $editable) class="space-y-3 p-5">
                    @foreach ($categories as $c)
                        @php
                            $code     = $c['code'];
                            $state    = old("findings.$code.state", $saved[$code]['state'] ?? 'not_tested');
                            $subs     = $catalog[$code] ?? [];
                            $oldItems = old("findings.$code.items");
                            $items    = $saved[$code]['items'] ?? [];
                        @endphp

                        <div data-row data-code="{{ $code }}" class="rounded-xl border border-slate-200 px-4 py-3 transition">
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <span data-badge class="rounded px-2 py-0.5 text-xs font-semibold">{{ $code }}</span>
                                    <span data-name class="text-sm">{{ $c['name'] }}</span>
                                </div>

                                <div class="inline-flex overflow-hidden rounded-lg border border-slate-200 text-xs">
                                    @foreach (['not_tested' => 'Belum diuji', 'safe' => 'Aman', 'finding' => 'Ada temuan'] as $value => $label)
                                        <label class="cursor-pointer">
                                            <input type="radio" class="peer sr-only" data-state
                                                   name="findings[{{ $code }}][state]" value="{{ $value }}"
                                                   @checked($state === $value)>
                                            <span class="block px-3 py-1.5 text-slate-500 peer-checked:font-semibold
                                                {{ $value === 'finding' ? 'peer-checked:bg-red-50 peer-checked:text-red-700' : ($value === 'safe' ? 'peer-checked:bg-emerald-50 peer-checked:text-emerald-700' : 'peer-checked:bg-slate-100 peer-checked:text-slate-700') }}">
                                                {{ $label }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Daftar temuan: hanya tampil kalau "Ada temuan" --}}
                            <div data-panel class="mt-3 hidden space-y-2 border-t border-slate-100 pt-3">
                                <p class="text-xs text-slate-400">Centang jenis temuan dan isi jumlahnya.</p>

                                @foreach ($subs as $key => $label)
                                    @php
                                        $on  = $oldItems !== null ? ! empty($oldItems[$key]['selected']) : isset($items[$key]);
                                        $num = $oldItems !== null ? (int) ($oldItems[$key]['count'] ?? 1) : (int) ($items[$key]['count'] ?? 1);
                                    @endphp
                                    <div data-item class="flex items-center justify-between gap-3 rounded-lg px-2 py-1.5">
                                        <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-700">
                                            <input type="checkbox" data-item-check value="1"
                                                   name="findings[{{ $code }}][items][{{ $key }}][selected]"
                                                   class="h-4 w-4 rounded border-slate-300 text-blue-600" @checked($on)>
                                            <span>{{ $label }}</span>
                                            <span class="text-[11px] text-slate-400">{{ $key }}</span>
                                        </label>
                                        <input type="number" data-item-count min="1" max="999"
                                               name="findings[{{ $code }}][items][{{ $key }}][count]"
                                               value="{{ max($num, 1) }}"
                                               class="w-16 rounded-lg border border-slate-200 p-1 text-center text-sm">
                                    </div>
                                @endforeach

                                {{-- Lainnya (isi bebas) --}}
                                @php
                                    $otherOn  = $oldItems !== null ? ! empty($oldItems['OTHER']['selected']) : isset($items['OTHER']);
                                    $otherNum = $oldItems !== null ? (int) ($oldItems['OTHER']['count'] ?? 1) : (int) ($items['OTHER']['count'] ?? 1);
                                    $otherLbl = $oldItems !== null ? ($oldItems['OTHER']['label'] ?? '') : ($items['OTHER']['label'] ?? '');
                                @endphp
                                <div data-item class="flex flex-wrap items-center justify-between gap-3 rounded-lg px-2 py-1.5">
                                    <div class="flex flex-1 items-center gap-2">
                                        <input type="checkbox" data-item-check value="1"
                                               name="findings[{{ $code }}][items][OTHER][selected]"
                                               class="h-4 w-4 rounded border-slate-300 text-blue-600" @checked($otherOn)>
                                        <input type="text" maxlength="150" placeholder="Lainnya (tulis jenis temuan)"
                                               name="findings[{{ $code }}][items][OTHER][label]"
                                               value="{{ $otherLbl === 'Lainnya' ? '' : $otherLbl }}"
                                               class="min-w-0 flex-1 rounded-lg border border-slate-200 px-2 py-1 text-sm">
                                    </div>
                                    <input type="number" data-item-count min="1" max="999"
                                           name="findings[{{ $code }}][items][OTHER][count]"
                                           value="{{ max($otherNum, 1) }}"
                                           class="w-16 rounded-lg border border-slate-200 p-1 text-center text-sm">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </fieldset>

                {{-- Actions --}}
                <div class="flex items-center justify-between border-t border-slate-100 p-5">
                    <div class="flex gap-2">
                        <a href="{{ url('/dashboard') }}"
                           class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Kembali</a>
                        <button name="action" value="draft"
                                class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Simpan Draf</button>
                    </div>
                    <button name="action" value="continue"
                            class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-blue-700">
                        Lanjutkan ke Verifikasi
                    </button>
                </div>
            </form>

        @endif
    </div>

    @push('scripts')
    <script>
        (() => {
            const rows  = document.querySelectorAll('[data-row]');
            const elSel = document.getElementById('stat-selected');
            const elTot = document.getElementById('stat-total');
            if (!elSel || !elTot) return;

            const clamp = (v) => Math.min(999, Math.max(1, parseInt(v) || 1));
            const stateOf = (row) => row.querySelector('[data-state]:checked')?.value ?? 'not_tested';

            function paint(row) {
                const state = stateOf(row);
                const on = state !== 'not_tested';

                row.classList.toggle('border-blue-100', on);
                row.classList.toggle('bg-blue-50/40', on);
                row.classList.toggle('border-slate-200', !on);

                const badge = row.querySelector('[data-badge]');
                badge.classList.toggle('bg-blue-600', on);
                badge.classList.toggle('text-white', on);
                badge.classList.toggle('bg-slate-100', !on);
                badge.classList.toggle('text-slate-500', !on);

                row.querySelector('[data-panel]').classList.toggle('hidden', state !== 'finding');

                row.querySelectorAll('[data-item]').forEach((item) => {
                    const checked = item.querySelector('[data-item-check]').checked;
                    item.querySelector('[data-item-count]').disabled = !checked;
                    item.classList.toggle('bg-white', checked);
                });
            }

            function render() {
                let assessed = 0, total = 0;
                rows.forEach((row) => {
                    paint(row);
                    const state = stateOf(row);
                    if (state !== 'not_tested') assessed++;
                    if (state === 'finding') {
                        row.querySelectorAll('[data-item]').forEach((item) => {
                            if (item.querySelector('[data-item-check]').checked) {
                                total += clamp(item.querySelector('[data-item-count]').value);
                            }
                        });
                    }
                });
                elSel.textContent = assessed;
                elTot.textContent = total;
            }

            rows.forEach((row) => {
                row.querySelectorAll('[data-state]').forEach((r) => r.addEventListener('change', render));
                row.querySelectorAll('[data-item-check]').forEach((c) => c.addEventListener('change', render));
                row.querySelectorAll('[data-item-count]').forEach((n) => n.addEventListener('input', render));
            });

            render();
        })();
    </script>
    @endpush
</x-layouts.app>