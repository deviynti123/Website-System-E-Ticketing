@php
    $serviceLabel = fn ($t) => $t->service_type === 'incident' ? 'Tanggap Insiden' : 'Uji Penetrasi';
    $sections = [
        ['Menunggu penugasan', 'Tiket baru dari tim piket yang belum punya tim pelaksana.', $waiting, 'Tugaskan'],
        ['Sudah ditugaskan', 'Tiket yang sedang dikerjakan. Tim dan jadwalnya masih bisa diubah.', $assigned, 'Ubah'],
    ];
@endphp

<x-layouts.app title="Penugasan Tim">
    <div class="mx-auto max-w-5xl">
        <div style="margin-top:.5rem;">
            <h1 class="text-2xl font-bold text-slate-900">Penugasan Tim</h1>
            <p class="text-sm text-slate-500" style="margin-top:.4rem;">Pilih pelaksana yang bertugas pada tiap tiket. Anggota tim akan mendapat notifikasi.</p>
        </div>

        @if (session('status'))
            <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</div>
        @endif

        @foreach ($sections as [$title, $hint, $rows, $action])
            <section class="mt-6 rounded-2xl border border-slate-200 bg-white shadow-sm" data-filter-section>
                <div class="px-6 pt-5">
                    <h2 class="font-semibold text-slate-900">{{ $title }} <span class="ml-1 text-sm font-normal text-slate-400">(<span data-filter-count>{{ $rows->count() }}</span>)</span></h2>
                    <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
                </div>

                @if ($rows->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-slate-400">Tidak ada tiket.</p>
                @else
                    <div class="overflow-x-auto" style="margin-top:1rem;">
                        <table class="min-w-full text-sm">
                            <thead class="text-left text-xs uppercase tracking-wide text-slate-400">
                                <tr>
                                    <th class="px-6 py-2 font-medium">Tiket</th>
                                    <th class="px-3 py-2 font-medium">Instansi</th>
                                    <th class="px-3 py-2 font-medium">
                                        {{-- Filter layanan ala Excel: centang layanan yang ingin ditampilkan --}}
                                        <button type="button" data-filter-toggle aria-haspopup="true" aria-expanded="false"
                                                class="inline-flex items-center gap-1 uppercase tracking-wide hover:text-slate-600">
                                            Layanan
                                            <svg data-filter-icon class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 4h18l-7 8v6l-4 2v-8L3 4Z"/></svg>
                                        </button>
                                        <div data-filter-menu class="hidden rounded-lg border border-slate-200 bg-white p-2 text-sm normal-case tracking-normal text-slate-700 shadow-lg" style="position:fixed; z-index:50; min-width:12rem;">
                                            @foreach (['pentest' => 'Uji Penetrasi', 'incident' => 'Tanggap Insiden'] as $value => $label)
                                                <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 hover:bg-slate-50">
                                                    <input type="checkbox" data-filter-value="{{ $value }}" checked class="h-4 w-4 rounded border-slate-300">
                                                    <span>{{ $label }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </th>
                                    <th class="px-3 py-2 font-medium">Tim</th>
                                    <th class="px-6 py-2"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $t)
                                    <tr data-service="{{ $t->service_type }}">
                                        <td class="whitespace-nowrap px-6 py-3 font-mono font-semibold text-slate-800">{{ $t->code }}</td>
                                        <td class="px-3 py-3 text-slate-700">{{ $t->institution_name }}</td>
                                        <td class="whitespace-nowrap px-3 py-3 text-slate-500">{{ $serviceLabel($t) }}</td>
                                        <td class="px-3 py-3 text-slate-500">{{ $t->members->pluck('name')->implode(', ') ?: '—' }}</td>
                                        <td class="whitespace-nowrap px-6 py-3 text-right">
                                            <a href="{{ route('team-assignment.show', $t->code) }}" class="btn-ghost" style="padding:.35rem .9rem; font-size:.8125rem;">{{ $action }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p data-filter-empty class="hidden px-6 py-8 text-center text-sm text-slate-400">Tidak ada tiket untuk layanan yang dipilih.</p>
                    </div>
                    <div style="height:.75rem;"></div>
                @endif
            </section>
        @endforeach
    </div>

    <script>
        (() => {
            const menus = [...document.querySelectorAll('[data-filter-menu]')];
            const closeAll = () => menus.forEach((m) => {
                m.classList.add('hidden');
                m.parentElement.querySelector('[data-filter-toggle]')?.setAttribute('aria-expanded', 'false');
            });

            document.querySelectorAll('[data-filter-section]').forEach((section) => {
                const toggle = section.querySelector('[data-filter-toggle]');
                if (!toggle) return;

                const menu = section.querySelector('[data-filter-menu]');
                const boxes = [...menu.querySelectorAll('[data-filter-value]')];
                const rows = [...section.querySelectorAll('tbody tr[data-service]')];
                const count = section.querySelector('[data-filter-count]');
                const empty = section.querySelector('[data-filter-empty]');
                const icon = section.querySelector('[data-filter-icon]');

                const apply = () => {
                    const allowed = boxes.filter((b) => b.checked).map((b) => b.dataset.filterValue);
                    let shown = 0;
                    rows.forEach((row) => {
                        const visible = allowed.includes(row.dataset.service);
                        row.style.display = visible ? '' : 'none';
                        if (visible) shown++;
                    });
                    count.textContent = shown;
                    empty.classList.toggle('hidden', shown > 0);
                    icon.style.color = allowed.length < boxes.length ? '#2563eb' : '';
                };

                toggle.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const wasHidden = menu.classList.contains('hidden');
                    closeAll();
                    if (!wasHidden) return;

                    const r = toggle.getBoundingClientRect();
                    menu.style.top = (r.bottom + 6) + 'px';
                    menu.style.left = r.left + 'px';
                    menu.classList.remove('hidden');
                    toggle.setAttribute('aria-expanded', 'true');
                });
                menu.addEventListener('click', (e) => e.stopPropagation());
                boxes.forEach((b) => b.addEventListener('change', apply));
            });

            document.addEventListener('click', closeAll);
            document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeAll(); });
            window.addEventListener('scroll', closeAll, true);
            window.addEventListener('resize', closeAll);
        })();
    </script>
</x-layouts.app>
