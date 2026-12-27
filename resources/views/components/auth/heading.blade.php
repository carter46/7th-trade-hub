@props([
    'title',
    'icon' => null,
])

<div class="mb-8 lg:mb-6">
    @if($icon)
        <span class="mb-5 lg:mb-4 inline-flex size-12 items-center justify-center rounded-2xl bg-primary/10 text-primary ring-8 ring-primary/5">
            <x-ui.icon :name="$icon" class="w-6 h-6" />
        </span>
    @endif
    <h1 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">{{ $title }}</h1>
    @if(trim($slot))
        <p class="mt-2 lg:mt-1 text-sm sm:text-base leading-relaxed text-slate-500">{{ $slot }}</p>
    @endif
</div>
