<div data-member-row class="flex items-center gap-2">
    <select name="members[]" data-member-select
            class="w-full rounded-lg border border-slate-200 bg-slate-50 py-2.5 pl-3 pr-8 text-sm text-slate-800 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20">
        <option value="">Pilih anggota pelaksana</option>
        @foreach ($pelaksana as $user)
            <option value="{{ $user->id }}" @selected((int) $selected === $user->id)>{{ $user->name }} ({{ $user->email }})</option>
        @endforeach
    </select>
    <button type="button" data-member-remove class="grid h-10 w-10 shrink-0 place-items-center rounded-lg border border-slate-200 text-slate-400 hover:bg-red-50 hover:text-red-600" title="Hapus anggota" aria-label="Hapus anggota">
        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" viewBox="0 0 24 24"><path d="M6 6l12 12M18 6 6 18"/></svg>
    </button>
</div>
