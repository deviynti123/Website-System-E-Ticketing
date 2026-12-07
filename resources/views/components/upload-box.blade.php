@props(['name', 'label', 'doc' => null, 'template' => null, 'optional' => false])
@php
    $storedMeta = $doc
        ? number_format($doc['size'] / 1048576, 1) . ' MB • SHA-256 ' . substr($doc['sha256'], 0, 12) . '… • Tersimpan'
        : '';
@endphp
<div data-dropzone data-stored-name="{{ $doc['name'] ?? '' }}" data-stored-meta="{{ $storedMeta }}">
    <div class="mb-2 flex items-center justify-between">
        <span class="text-xs font-medium text-slate-600">{{ $label }} @unless ($optional)<span class="text-red-500">*</span>@endunless</span>
        @if ($template)
            <a href="{{ $template }}" class="flex items-center gap-1 text-xs font-medium text-blue-600 hover:underline">
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 4v12m0 0-4-4m4 4 4-4M4 20h16"/></svg>
                Unduh Template Form NDA
            </a>
        @endif
    </div>

    <input type="file" name="{{ $name }}" accept=".pdf,.docx" class="sr-only" data-input>

    <div data-drop class="cursor-pointer rounded-xl border-2 border-dashed border-slate-200 bg-slate-50/60 px-6 py-8 text-center transition hover:border-blue-300">
        <span class="mx-auto grid h-11 w-11 place-items-center rounded-full border border-slate-200 bg-white text-blue-600">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 18a5 5 0 0 1-.9-9.9A6 6 0 0 1 17.7 9 4.5 4.5 0 0 1 17 18M12 12v8M9 15l3-3 3 3"/></svg>
        </span>
        <p class="mt-3 text-sm font-medium text-slate-800">Tarik &amp; lepas berkas di sini, atau <span class="text-blue-600">pilih file</span></p>
        <p class="mt-1 text-xs text-slate-400">Format PDF, DOCX resmi bertandatangan digital BSrE (Maks. 10 MB)</p>
    </div>

    <p data-error class="mt-2 hidden text-xs text-red-600"></p>
    @error($name) <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror

    <div data-file-row class="mt-3 {{ $doc ? '' : 'hidden' }}">
        <div class="flex items-center gap-3 rounded-xl border border-slate-200 bg-blue-50/40 px-4 py-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-red-50 text-red-500">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M7 3h7l5 5v13H7zM14 3v5h5"/></svg>
            </span>
            <div class="min-w-0 flex-1">
                <p data-file-name class="truncate text-sm font-medium text-slate-800">{{ $doc['name'] ?? '' }}</p>
                <p data-file-meta class="font-mono text-[11px] text-slate-500">{{ $storedMeta }}</p>
            </div>
            <button type="button" data-remove class="hidden text-slate-400 hover:text-red-500" aria-label="Hapus berkas">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/></svg>
            </button>
        </div>
    </div>
</div>