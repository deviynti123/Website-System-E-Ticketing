@props([
    'number', 'title', 'desc', 'icon', 'slug', 'chip' => null,
    'badge' => 'Wajib diunggah',
    'doneLabel' => 'Terunggah',
])
<section data-section="{{ $slug }}" data-todo-label="{{ $badge }}" data-done-label="{{ $doneLabel }}"
         class="rounded-2xl border border-slate-200 bg-white shadow-sm">
    <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
        <div class="flex items-start gap-3">
            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-blue-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
            </span>
            <div>
                <h2 class="font-semibold text-slate-900">
                    @if (filled($number)){{ $number }}. @endif{{ $title }}
                    @if ($chip)
                        <span class="ml-2 rounded bg-blue-50 px-2 py-0.5 font-mono text-[11px] font-medium text-blue-600">#{{ $chip }}</span>
                    @endif
                </h2>
                <p class="text-sm text-slate-500">{{ $desc }}</p>
            </div>
        </div>
        <span data-badge class="shrink-0 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">{{ $badge }}</span>
    </header>
    <div class="p-6">{{ $slot }}</div>
</section>