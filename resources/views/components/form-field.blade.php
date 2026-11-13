@props(['label', 'name', 'type' => 'text', 'icon' => null, 'required' => false, 'value' => null, 'placeholder' => ''])
<div {{ $attributes->only('class') }}>
    <label for="{{ $name }}" class="mb-1.5 block text-xs font-medium text-slate-600">
        {{ $label }} @if ($required) <span class="text-red-500">*</span> @endif
    </label>
    <div class="relative">
        @if ($icon)
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
        @endif
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}"
               class="w-full rounded-lg border bg-slate-50 py-2.5 pr-3 text-sm text-slate-800 placeholder:text-slate-400 focus:border-blue-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 {{ $icon ? 'pl-10' : 'pl-3' }} {{ $errors->has($name) ? 'border-red-400' : 'border-slate-200' }}">
    </div>
    @error($name) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
</div>