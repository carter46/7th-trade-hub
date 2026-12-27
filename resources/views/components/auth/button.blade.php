@props([
    'type' => 'submit',
    'variant' => 'primary',
    'icon' => null,
    'loading' => null,
])

@php
    $styles = $variant === 'secondary'
        ? 'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
        : 'bg-primary text-white shadow-lg shadow-primary/20 hover:bg-[#095a30]';
@endphp

<button
    type="{{ $type }}"
    @if($loading) :disabled="{{ $loading }}" :aria-busy="({{ $loading }}).toString()" @endif
    {{ $attributes->merge(['class' => 'inline-flex h-12 items-center justify-center gap-2 rounded-xl px-5 text-sm font-semibold transition-colors focus-ring disabled:cursor-wait disabled:opacity-70 '.$styles]) }}
>
    @if($loading)
        <span x-show="{{ $loading }}" x-cloak class="inline-flex">
            <x-ui.icon name="spinner" class="w-4 h-4 animate-spin" />
        </span>
    @endif
    <span>{{ $slot }}</span>
    @if($icon)
        <x-ui.icon :name="$icon" class="w-4 h-4" />
    @endif
</button>
