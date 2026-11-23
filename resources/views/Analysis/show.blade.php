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
                        Pilih kategori temuan dan tentukan jumlah kerentanan yang teridentifikasi pada sistem pengujian.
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
                <div class="space-y-3 p-5">
                    @foreach ($categories as $c)
                        @php
                            $code  = $c['code'];
                            $old   = old("findings.$code");
                            $isOn  = $old ? ! empty($old['selected']) : isset($saved[$code]);
                            $count = $old ? (int) ($old['count'] ?? 0) : (int) ($saved[$code] ?? 0);
                        @endphp

                        <div data-row class="flex items-center justify-between rounded-xl border px-4 py-3 transition">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="checkbox" data-check
                                       name="findings[{{ $code }}][selected]" value="1"
                                       class="h-4 w-4 rounded border-slate-300 text-blue-600"
                                       @checked($isOn)>
                                <span data-badge class="rounded px-2 py-0.5 text-xs font-semibold">{{ $code }}</span>
                                <span data-name class="text-sm">{{ $c['name'] }}</span>
                            </label>

                            <div class="flex items-center gap-3">
                                <span class="text-xs text-slate-400">Jumlah temuan</span>
                                <div data-stepper class="flex items-center rounded-lg border border-slate-200 bg-white">
                                    <button type="button" data-dec class="px-2 py-1 text-slate-500">−</button>
                                    <input type="number" data-count
                                           name="findings[{{ $code }}][count]" min="0" max="999"
                                           value="{{ $isOn ? max($count, 1) : 0 }}"
                                           class="w-12 border-0 p-1 text-center text-sm">
                                    <button type="button" data-inc class="px-2 py-1 text-slate-500">+</button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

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

            const clamp = (v) => Math.min(999, Math.max(0, parseInt(v) || 0));

            function paint(row) {
                const on = row.querySelector('[data-check]').checked;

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

                const stepper = row.querySelector('[data-stepper]');
                stepper.classList.toggle('opacity-40', !on);
                stepper.querySelectorAll('button, input').forEach((el) => el.disabled = !on);
            }

            function render() {
                let selected = 0, total = 0;
                rows.forEach((row) => {
                    paint(row);
                    if (row.querySelector('[data-check]').checked) {
                        selected++;
                        total += clamp(row.querySelector('[data-count]').value);
                    }
                });
                elSel.textContent = selected;
                elTot.textContent = total;
            }

            rows.forEach((row) => {
                const check = row.querySelector('[data-check]');
                const count = row.querySelector('[data-count]');

                check.addEventListener('change', () => {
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
            });

            render();
        })();
    </script>
    @endpush
</x-layouts.app>