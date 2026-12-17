<x-layouts.app title="Pengaturan Sistem">
    <div data-aos="fade-down" data-aos-once="true">
        <h1 class="text-2xl font-bold text-slate-900">Pengaturan Sistem</h1>
    </div>

    {{-- Dua kolom di layar lebar, satu kolom di layar sempit --}}
    <div class="mt-6" style="display:grid; grid-template-columns:repeat(auto-fit, minmax(min(100%, 30rem), 1fr)); gap:1.5rem; align-items:start;">
        <div style="display:flex; flex-direction:column; gap:1.5rem; min-width:0;">

        {{-- Profil --}}
        @php $editingName = $errors->profile->any(); @endphp
        <section data-aos="fade-up" data-aos-once="true" class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold text-slate-900">Profil Akun</h2>
            <p class="mt-1 text-sm text-slate-500">Informasi akun yang sedang masuk.</p>

            @if (session('profile_status'))
                <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('profile_status') }}</div>
            @endif

            @if ($errors->profile->any())
                <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->profile->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            <div class="mt-5 flex items-center gap-4">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-blue-100 text-lg font-semibold text-blue-700">
                    {{ strtoupper(substr($user->name ?? 'U', 0, 1)) }}
                </span>
                <dl class="grid flex-1 gap-3 sm:grid-cols-2">
                    <div id="nameBox" style="min-width:0;">
                        <dt class="text-[11px] uppercase text-slate-400">Nama</dt>

                        {{-- Tampilan biasa: nama + tombol Edit --}}
                        <dd id="nameView" class="flex items-center gap-2 text-sm font-medium text-slate-800" @if ($editingName) style="display:none" @endif>
                            <span class="truncate">{{ $user->name ?? '-' }}</span>
                            <button type="button" id="nameEdit" title="Edit nama" aria-label="Edit nama"
                                    class="grid h-7 w-7 shrink-0 place-items-center rounded-md text-slate-400 hover:bg-slate-100 hover:text-blue-600">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                            </button>
                        </dd>

                        {{-- Mode edit: kolom nama menggantikan teks; Enter menyimpan, Esc membatalkan --}}
                        <form id="nameForm" method="POST" action="{{ route('settings.profile') }}" @unless ($editingName) style="display:none" @endunless>
                            @csrf
                            @method('PUT')
                            <input id="name" name="name" type="text" maxlength="100" value="{{ old('name', $user->name) }}" autocomplete="name"
                                   aria-label="Nama" class="w-full rounded-lg border border-blue-300 bg-white px-3 py-1.5 text-sm font-medium focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                            <p class="mt-1 text-[11px] text-slate-400">Enter untuk menyimpan, Esc untuk batal. Nama ini juga dipakai untuk login.</p>
                        </form>
                    </div>
                    <div>
                        <dt class="text-[11px] uppercase text-slate-400">Email</dt>
                        <dd class="text-sm font-medium text-slate-800">{{ $user->email ?? '-' }}</dd>
                    </div>
                </dl>
            </div>

            <script>
                (() => {
                    const view = document.getElementById('nameView');
                    const form = document.getElementById('nameForm');
                    const input = document.getElementById('name');
                    const original = @json($user->name);

                    const open = () => {
                        view.style.display = 'none';
                        form.style.display = '';
                        input.focus();
                        input.select();
                    };
                    const close = () => {
                        input.value = original;
                        form.style.display = 'none';
                        view.style.display = '';
                    };

                    document.getElementById('nameEdit').addEventListener('click', open);
                    input.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape') { e.preventDefault(); close(); }
                    });
                    @if ($editingName) input.focus(); @endif
                })();
            </script>
        </section>

        {{-- Tampilan --}}
        <section data-aos="fade-up" data-aos-once="true" class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold text-slate-900">Tampilan</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih tema yang nyaman untuk mata Anda. Pilihan ini diingat di browser ini.</p>

            <div class="mt-5 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    ['light',  'Terang',       'bg-white border-slate-200',  'bg-slate-200'],
                    ['dark',   'Gelap',        'bg-slate-800 border-slate-700', 'bg-slate-600'],
                    ['system', 'Ikuti sistem', 'bg-gradient-to-r from-white to-slate-800 border-slate-300', 'bg-slate-400'],
                ] as [$val, $text, $box, $line])
                    <button type="button" data-theme-option="{{ $val }}" aria-pressed="false"
                            class="rounded-xl border-2 border-slate-200 p-3 text-left transition aria-pressed:border-blue-500 aria-pressed:ring-4 aria-pressed:ring-blue-500/20">
                        <div class="h-16 rounded-lg border {{ $box }} p-2">
                            <div class="h-2 w-1/2 rounded {{ $line }}"></div>
                            <div class="mt-2 h-2 w-3/4 rounded {{ $line }}"></div>
                        </div>
                        <p class="mt-3 text-sm font-medium text-slate-800">{{ $text }}</p>
                    </button>
                @endforeach
            </div>
        </section>

        </div>

        <div style="display:flex; flex-direction:column; gap:1.5rem; min-width:0;">
        {{-- Notifikasi --}}
        <section data-aos="fade-up" data-aos-once="true" class="rounded-2xl border border-slate-200 bg-white p-6">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-slate-900">Notifikasi</h2>
                <span id="prefSaved" class="text-xs text-emerald-600 opacity-0 transition-opacity">Tersimpan</span>
            </div>
            <p class="mt-1 text-sm text-slate-500">Tentukan pemberitahuan yang ingin Anda terima.</p>

            <ul class="mt-4 divide-y divide-slate-100">
                @foreach ([
                    ['ticket',   'Tiket baru masuk',         'Beri tahu saat ada pengajuan tiket baru.',        true],
                    ['status',   'Perubahan status tiket',   'Beri tahu saat status tiket berubah.',            true],
                    ['incident', 'Insiden prioritas tinggi', 'Beri tahu untuk ransomware dan defacement.',      true],
                ] as [$key, $title, $desc, $default])
                    <li class="flex items-center justify-between gap-4 py-4">
                        <div>
                            <p class="text-sm font-medium text-slate-800">{{ $title }}</p>
                            <p class="text-xs text-slate-500">{{ $desc }}</p>
                        </div>
                        <label class="relative inline-flex cursor-pointer items-center">
                            <input type="checkbox" data-pref="{{ $key }}" data-default="{{ $default ? 1 : 0 }}" class="peer sr-only">
                            <span class="h-6 w-11 rounded-full bg-slate-200 transition peer-checked:bg-blue-600
                                         after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition
                                         peer-checked:after:translate-x-5"></span>
                        </label>
                    </li>
                @endforeach
            </ul>
        </section>

        {{-- Keamanan --}}
        <section data-aos="fade-up" data-aos-once="true" class="rounded-2xl border border-slate-200 bg-white p-6">
            <h2 class="font-semibold text-slate-900">Keamanan</h2>
            <p class="mt-1 text-sm text-slate-500">Ubah kata sandi akun Anda. Minimal 8 karakter, mengandung huruf dan angka.</p>

            @if (session('status'))
                <div class="mt-4 rounded-lg bg-emerald-50 p-3 text-sm text-emerald-700">{{ session('status') }}</div>
            @endif

            @if ($errors->password->any())
                <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">
                    @foreach ($errors->password->all() as $e) <div>{{ $e }}</div> @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('settings.password') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                @csrf
                @method('PUT')

                <div class="sm:col-span-2">
                    <label for="current_password" class="mb-1.5 block text-xs font-medium text-slate-600">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" autocomplete="current-password"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label for="password" class="mb-1.5 block text-xs font-medium text-slate-600">Kata sandi baru</label>
                    <input id="password" name="password" type="password" autocomplete="new-password"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
                <div>
                    <label for="password_confirmation" class="mb-1.5 block text-xs font-medium text-slate-600">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                           class="w-full rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5 text-sm focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>

                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-200 hover:bg-blue-700">
                        Simpan Kata Sandi
                    </button>
                </div>
            </form>
        </section>
        </div>
    </div>

    @push('scripts')
    <script>
        (() => {
            const KEY = 'prefs';
            const saved = document.getElementById('prefSaved');
            let prefs = {};
            try { prefs = JSON.parse(localStorage.getItem(KEY) || '{}'); } catch (e) {}

            document.querySelectorAll('[data-pref]').forEach((box) => {
                const k = box.dataset.pref;
                box.checked = k in prefs ? !!prefs[k] : box.dataset.default === '1';
                box.addEventListener('change', () => {
                    prefs[k] = box.checked;
                    try { localStorage.setItem(KEY, JSON.stringify(prefs)); } catch (e) {}
                    saved.classList.remove('opacity-0');
                    clearTimeout(saved._t);
                    saved._t = setTimeout(() => saved.classList.add('opacity-0'), 1500);
                });
            });
        })();
    </script>
    @endpush
</x-layouts.app>