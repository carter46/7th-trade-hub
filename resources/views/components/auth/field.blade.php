@props([
    'label',
    'name',
    'type' => 'text',
    'icon' => null,
    'hint' => null,
])

@php
    $id = $attributes->get('id', $name);
    $attributes = $attributes->except('id');
    $errorMessage = $errors->first($name);
    $isPassword = $type === 'password';
    $describedBy = $errorMessage ? $id.'-error' : ($hint ? $id.'-hint' : null);
@endphp

<div class="min-w-0 space-y-1.5" @if($isPassword) x-data="{ visible: false }" @endif>
    <label for="{{ $id }}" class="block text-sm font-medium text-slate-700">{{ $label }}</label>
    <div class="relative group">
        @if($icon)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-11 items-center justify-center text-slate-400 transition-colors group-focus-within:text-primary">
                <x-ui.icon :name="$icon" class="w-[18px] h-[18px]" />
            </span>
        @endif
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @if($isPassword) x-ref="input" @endif
            @if($errorMessage) aria-invalid="true" @endif
            @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge([
                'class' => 'block h-12 w-full rounded-xl border bg-slate-50 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:bg-white focus:outline-none focus:ring-4 '
                    .($icon ? 'pl-11 ' : 'pl-4 ')
                    .($isPassword ? 'pr-12 ' : 'pr-4 ')
                    .($errorMessage
                        ? 'border-danger focus:border-danger focus:ring-danger/10'
                        : 'border-slate-200 hover:border-slate-300 focus:border-primary focus:ring-primary/10'),
            ]) }}
        />
        @if($isPassword)
            <button
                type="button"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-slate-400 transition-colors hover:text-slate-700 focus-ring"
                :class="visible ? 'text-primary' : ''"
                @click="visible = ! visible; $refs.input.type = visible ? 'text' : 'password'"
                :aria-label="visible ? 'Hide password' : 'Show password'"
                :aria-pressed="visible.toString()"
                aria-label="Show password"
            >
                <x-ui.icon name="eye" class="w-[18px] h-[18px]" />
            </button>
        @endif
    </div>
    @if($errorMessage)
        <p id="{{ $id }}-error" class="text-xs font-medium text-red-600">{{ $errorMessage }}</p>
    @elseif($hint)
        <p id="{{ $id }}-hint" class="text-xs text-slate-500">{{ $hint }}</p>
    @endif
</div>
