<x-layouts.app title="Hasil Verifikasi">
    @php
        $rows   = $progress['rows'];
        $base   = 'inline-block rounded-full px-3 py-1 text-xs font-medium ring-1';
        $tone   = [
            'open'           => 'bg-orange-50 text-orange-700 ring-orange-200',
            'partially_open' => 'bg-amber-50 text-amber-700 ring-amber-200',
            'close'          => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        ];
        $labels = ['open' => 'open', 'partially_open' => 'partially open', 'close' => 'close'];
    @endphp

    <div class="mx-auto max-w-4xl px-4 py-8">
        <nav class="text-sm text-slate-400">
            Uji Penetrasi <span class="mx-1">›</span>
            <span class="text-slate-700">Hasil Verifikasi</span>
        </nav>

        <div class="mt-2 flex items-start justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-900">Hasil Verifikasi</h1>
                <p class="text-sm text-slate-500">Status perbaikan setiap kategori {{ $isIncident ? 'insiden' : 'OWASP Top 10' }} pada sistem ini.</p>
            </div>
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1 text-xs text-slate-600">CSIRT-ID AUDIT-ENG</span>
        </div>

        @include('remediation._summary')

        {{-- Requirement banner --}}
        @if ($progress['passed'])
            <div class="mt-4 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">
                Persyaratan tercapai: <b>{{ $progress['fulfilled'] }}</b> dari {{ $rows->count() }} kategori terpenuhi
                (minimal {{ $progress['min'] }}).
            </div>
        @else
            <div class="mt-4 flex items-center justify-between gap-4 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                <span>
                    Persyaratan belum tercapai: <b>{{ $progress['fulfilled'] }}</b> dari {{ $rows->count() }} kategori terpenuhi
                    (minimal {{ $progress['min'] }}).
                </span>
                <a href="{{ route('remediation.show', $ticketId) }}"
                   class="shrink-0 rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                    Ajukan Perbaikan Lagi
                </a>
            </div>
        @endif

        <form method="POST" action="{{ route('remediation.verify', $ticketId) }}"
              class="mt-4 rounded-2xl border border-slate-200 bg-white">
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

            <div class="p-5">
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
                                <th class="px-5 py-3 text-center">Hasil Verifikasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($rows as $r)
                                @php
                                    $on       = $r['has_finding'];
                                    $hasItems = $on && count($r['items']) > 0;
                                @endphp
                                <tr data-category class="{{ $on ? 'bg-blue-50/70' : '' }}">
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <span class="rounded px-2 py-0.5 text-xs font-semibold {{ $on ? 'bg-blue-600 text-white' : 'bg-slate-100 text-slate-500' }}">{{ $r['code'] }}</span>
                                            <div>
                                                <p class="text-sm {{ $on ? 'font-semibold text-slate-900' : 'text-slate-500' }}">{{ $r['name'] }}</p>
                                                <p class="text-xs text-slate-400">{{ $on ? $r['count'] . ' temuan' : 'Tidak ada temuan' }}</p>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-center">
                                        @if ($hasItems)
                                            {{-- Status kategori dihitung dari status temuan di bawahnya --}}
                                            <span data-category-badge class="{{ $base }} {{ $tone[$r['status']] }}">{{ $labels[$r['status']] }}</span>
                                        @elseif ($on)
                                            <select name="status[{{ $r['code'] }}]" data-status-select
                                                    class="{{ $base }} {{ $tone[$r['status']] }} cursor-pointer appearance-none text-center">
                                                @foreach ($labels as $val => $text)
                                                    <option value="{{ $val }}" @selected($r['status'] === $val)>{{ $text }}</option>
                                                @endforeach
                                            </select>
                                        @else
                                            <span class="{{ $base }} {{ $tone['close'] }}">close</span>
                                        @endif
                                    </td>
                                </tr>

                                @if ($hasItems)
                                    @foreach ($r['items'] as $item)
                                        <tr data-item-row class="bg-white">
                                            <td class="py-2 pl-16 pr-5 text-sm text-slate-600">
                                                {{ $item['label'] }}
                                                <span class="text-xs text-slate-400">({{ $item['count'] }})</span>
                                            </td>
                                            <td class="px-5 py-2 text-center">
                                                <select name="item_status[{{ $item['id'] }}]" data-status-select data-item-select
                                                        class="{{ $base }} {{ $tone[$item['status']] }} cursor-pointer appearance-none text-center">
                                                    @foreach (['open' => 'open', 'close' => 'close'] as $val => $text)
                                                        <option value="{{ $val }}" @selected($item['status'] === $val)>{{ $text }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            @endforeach
                        </tbody>
                    </table>

                    <div class="flex items-center justify-between bg-slate-50 px-5 py-3 text-[11px] text-slate-400">
                        <span>Kategori tanpa temuan otomatis berstatus close.</span>
                        <span class="font-mono">ISO/IEC 27001 &amp; BSSN Compliance</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 border-t border-slate-100 p-5">
                <a href="{{ route('analysis.show', $ticketId) }}"
                   class="rounded-lg border border-slate-200 px-4 py-2 text-sm text-slate-600">Batal</a>
                <button type="submit"
                        class="rounded-lg bg-blue-600 px-5 py-2 text-sm font-medium text-white shadow hover:bg-blue-700">
                    Simpan penentuan kerentanan
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
    <script>
        (() => {
            const base   = @js($base . ' cursor-pointer appearance-none text-center');
            const badge  = @js($base);
            const tone   = @js($tone);
            const labels = @js($labels);

            // Status kategori dihitung dari temuan di bawahnya: semua close, sebagian close, atau belum ada
            function updateCategory(category) {
                const target = category.querySelector('[data-category-badge]');
                if (!target) return;

                const selects = [];
                for (let row = category.nextElementSibling; row && row.hasAttribute('data-item-row'); row = row.nextElementSibling) {
                    selects.push(row.querySelector('[data-item-select]'));
                }
                const closed = selects.filter((s) => s.value === 'close').length;
                const status = closed === 0 ? 'open' : (closed === selects.length ? 'close' : 'partially_open');

                target.className = badge + ' ' + tone[status];
                target.textContent = labels[status];
            }

            document.querySelectorAll('[data-status-select]').forEach((s) => {
                s.addEventListener('change', () => {
                    s.className = base + ' ' + tone[s.value];
                    if (s.hasAttribute('data-item-select')) {
                        let row = s.closest('tr');
                        while (row && !row.hasAttribute('data-category')) row = row.previousElementSibling;
                        if (row) updateCategory(row);
                    }
                });
            });
        })();
    </script>
    @endpush
</x-layouts.app>