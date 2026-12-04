@props(['name', 'value', 'options' => ['open' => 'open', 'partially_open' => 'partially close', 'close' => 'close']])

{{-- Dropdown status kustom: field tersembunyi ikut terkirim bersama form. Gaya dan skripnya ada di layout. --}}
<div {{ $attributes->merge(['class' => 'ss']) }} data-ss data-value="{{ $value }}">
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" data-ss-input>

    <button type="button" class="ss-trigger" data-ss-trigger aria-haspopup="listbox" aria-expanded="false">
        <span class="ss-dot"></span>
        <span data-ss-label>{{ $options[$value] ?? $value }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
    </button>

    <ul class="ss-menu" role="listbox" hidden>
        @foreach ($options as $optValue => $optLabel)
            <li class="ss-opt" role="option" tabindex="-1" data-value="{{ $optValue }}" data-label="{{ $optLabel }}" aria-selected="{{ $optValue === $value ? 'true' : 'false' }}">
                <span class="ss-dot"></span>
                <span>{{ $optLabel }}</span>
                <svg class="ck" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 13 4 4L19 7"/></svg>
            </li>
        @endforeach
    </ul>
</div>
