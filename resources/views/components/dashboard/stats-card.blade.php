@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'icon' => null,
    'href' => null,
    'stacked' => false,
])

@php
    $tag = $href ? 'a' : 'div';
    $baseClass = 'dashboard-card rounded-2xl border border-border-default bg-elevated p-5 shadow-panel block';
@endphp

<{{ $tag }} @if($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => $baseClass . ($href ? ' hover:border-primary/40 transition-colors' : '')]) }}>
    @if ($stacked)
    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-center gap-x-3">
        <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">{{ $label }}</p>
        @if ($icon)
            <div class="col-start-2 row-span-3 row-start-1 size-10 self-start rounded-xl flex items-center justify-center lg:row-span-1" style="background: var(--th-icon-bg); color: var(--th-icon-fg);">
                <x-ui.icon :name="$icon" class="w-5 h-5" />
            </div>
        @endif
        <p class="col-start-1 mt-2 break-words text-2xl font-bold text-text-primary lg:col-span-2 lg:text-xl xl:text-2xl">{{ $value }}</p>
        @if ($hint)
            <p class="col-start-1 mt-1 text-xs text-text-secondary lg:col-span-2">{{ $hint }}</p>
        @endif
    </div>
    @else
    <div class="flex items-start justify-between gap-3">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-text-muted">{{ $label }}</p>
            <p class="mt-2 text-2xl font-bold text-text-primary">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs text-text-secondary">{{ $hint }}</p>
            @endif
        </div>
        @if ($icon)
            <div class="size-10 rounded-xl flex items-center justify-center" style="background: var(--th-icon-bg); color: var(--th-icon-fg);">
                <x-ui.icon :name="$icon" class="w-5 h-5" />
            </div>
        @endif
    </div>
    @endif
    {{ $slot }}
</{{ $tag }}>
