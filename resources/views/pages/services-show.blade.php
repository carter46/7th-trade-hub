@extends('layouts.marketing')

@section('title', $product->title)

@section('content')
@php
    $heroUrl = $product->heroMedia?->url('large')
        ?? $product->heroMedia?->url('medium')
        ?? ($product->hero_image ? asset($product->hero_image) : null);

    $gallery = collect();
    if ($heroUrl) {
        $gallery->push(['src' => $heroUrl, 'alt' => $product->title]);
    }
    foreach ($product->images ?? [] as $img) {
        $gallery->push([
            'src' => asset(ltrim($img->path, '/')),
            'alt' => $img->alt ?: $product->title,
        ]);
    }
    if ($gallery->isEmpty()) {
        $gallery->push([
            'src' => asset('assets/images/Image_ro410gro410gro41.png'),
            'alt' => $product->title,
        ]);
    }
    $gallery = $gallery->unique('src')->values();

    $subtitle = $product->short_description ?: ($product->description ?: null);
    $startPrice = $product->displayPrice();
    $checkoutUrl = route('dashboard.services.checkout', $product->slug);

    $isDomainProduct = $product->typeSlug() === \App\Enums\PlatformProductType::Domain->value;
    $variants = $isDomainProduct
        ? collect()
        : $product->activeVariants->sortBy([
            fn ($a, $b) => (int) $a->duration_months <=> (int) $b->duration_months,
            fn ($a, $b) => (float) $a->price <=> (float) $b->price,
        ])->values();
    $defaultVariant = $variants->firstWhere('is_default', true) ?? $variants->sortBy('price')->first();
    $hasPlanChoice = $variants->count() > 1;
    $planColumns = match (min($variants->count(), 4)) {
        4 => 'sm:grid-cols-4',
        3 => 'sm:grid-cols-3',
        default => 'sm:grid-cols-2',
    };
    $selectedPrice = $hasPlanChoice ? (float) $defaultVariant->price : $startPrice;
    $showPerMonthSuffix = $defaultVariant && (int) $defaultVariant->duration_months === 1;
    $longestMonths = (int) ($variants->max('duration_months') ?: 0);
    $popularVariantId = optional(
        $variants->first(fn ($v) => (int) $v->duration_months === 3)
            ?? $variants->firstWhere('is_default', true)
    )->id;
    $planPayload = $variants->map(fn ($v) => [
        'id' => (int) $v->id,
        'price' => '₦'.number_format((float) $v->price, 2),
        'monthly' => (int) $v->duration_months === 1,
    ])->values();
@endphp

{{-- Ecommerce buy box (white) --}}
<section class="bg-white text-slate-900">
    <div class="max-w-marketing mx-auto px-5 sm:px-6 pt-12 pb-12 sm:pt-16 sm:pb-16">
        <div
            class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12 items-start"
            x-data="{
                active: 0,
                images: {{ Js::from($gallery) }},
                plans: {{ Js::from($planPayload) }},
                planId: {{ (int) ($defaultVariant?->id ?? 0) }},
                get plan() {
                    return this.plans.find(p => p.id === Number(this.planId)) || this.plans[0] || null;
                }
            }"
        >
            {{-- Left: gallery --}}
            <div class="space-y-3">
                <div class="aspect-video rounded-xl overflow-hidden bg-slate-100 border border-slate-200">
                    <img
                        src="{{ $gallery[0]['src'] }}"
                        alt="{{ $gallery[0]['alt'] }}"
                        :src="images[active].src"
                        :alt="images[active].alt"
                        class="block w-full h-full object-contain"
                    >
                </div>
                @if($gallery->count() > 1)
                    <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                        @foreach($gallery as $i => $shot)
                            <button
                                type="button"
                                @click="active = {{ $i }}"
                                :class="active === {{ $i }} ? 'ring-2 ring-primary border-primary' : 'border-slate-200 hover:border-slate-300'"
                                class="aspect-square rounded-lg overflow-hidden border bg-slate-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent"
                            >
                                <img src="{{ $shot['src'] }}" alt="" class="w-full h-full object-contain">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Right: title, description, price, CTA --}}
            <div class="flex flex-col gap-4 sm:gap-5 lg:pt-1">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-primary mb-2">
                        {{ $groupContent['label'] ?? ($product->productType?->serviceCategory?->name ?? $product->product_type->label()) }}
                    </p>
                    <h1 class="font-display text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight leading-tight">
                        {{ $product->title }}
                    </h1>
                </div>

                @if($subtitle)
                    <p class="text-sm sm:text-base text-slate-600 leading-relaxed whitespace-pre-line">{{ $subtitle }}</p>
                @endif

                <div class="border-t border-b border-slate-200 py-4">
                    <span class="text-[11px] font-medium uppercase tracking-widest text-slate-500 block">
                        {{ $hasPlanChoice ? 'Selected plan' : 'Price' }}
                    </span>
                    <div class="mt-1 flex items-baseline gap-2">
                        <span class="text-3xl font-display font-bold text-primary"
                              @if($hasPlanChoice) x-text="plan ? plan.price : ''" @endif>₦{{ number_format($selectedPrice, 2) }}</span>
                        @if($hasPlanChoice)
                            <span class="text-sm text-slate-500" x-show="plan && plan.monthly" @unless($showPerMonthSuffix) style="display: none;" @endunless>/ mo</span>
                        @elseif($showPerMonthSuffix)
                            <span class="text-sm text-slate-500">/ mo</span>
                        @endif
                    </div>
                </div>

                <form id="product-buy-form" method="GET" action="{{ $checkoutUrl }}" @unless($hasPlanChoice) hidden @endunless>
                    @if($hasPlanChoice)
                        <fieldset>
                            <legend class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Choose a plan</legend>
                            <div class="grid grid-cols-2 {{ $planColumns }} gap-2">
                                @foreach($variants as $variant)
                                    @php
                                        $months = (int) ($variant->duration_months ?? 0);
                                        $isPopular = $variant->id === $popularVariantId;
                                        $isBestValue = $months > 0 && $months === $longestMonths;
                                        $isSelected = (int) $variant->id === (int) $defaultVariant->id;
                                    @endphp
                                    <label class="block min-w-0 cursor-pointer rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-left transition-colors hover:border-primary/40 has-[:checked]:border-primary has-[:checked]:bg-primary/5 has-[:checked]:ring-1 has-[:checked]:ring-primary has-[:focus-visible]:outline has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-accent">
                                        <input
                                            type="radio"
                                            name="variant"
                                            value="{{ $variant->id }}"
                                            class="sr-only"
                                            x-model.number="planId"
                                            @checked($isSelected)
                                        >
                                        <span class="block text-xs font-semibold text-slate-900 leading-snug">{{ $variant->displayLabel() }}</span>
                                        <span class="block text-xs font-bold text-primary mt-0.5">₦{{ number_format($variant->price, 2) }}</span>
                                        @if($isBestValue)
                                            <span class="block text-[9px] font-bold uppercase text-primary mt-0.5">Best</span>
                                        @elseif($isPopular)
                                            <span class="block text-[9px] font-bold uppercase text-primary mt-0.5">Popular</span>
                                        @endif
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @elseif($defaultVariant)
                        <input type="hidden" name="variant" value="{{ $defaultVariant->id }}">
                    @endif
                </form>

                <div class="flex flex-col sm:flex-row gap-3 pt-1">
                    <x-ui.button type="submit" form="product-buy-form" variant="primary" size="lg" class="!px-8 hover:!bg-accent">
                        Buy Now
                    </x-ui.button>
                    @include('partials.catalog.view-demo-modal', ['product' => $product])
                    @auth
                        <form method="POST" action="{{ route('favorites.toggle') }}">
                            @csrf
                            <input type="hidden" name="type" value="platform_product">
                            <input type="hidden" name="id" value="{{ $product->id }}">
                            <x-ui.button type="submit" variant="secondary" size="lg" class="!bg-slate-100 !text-slate-800 !border-slate-200 hover:!bg-slate-200">
                                {{ ($isFavorited ?? false) ? 'Favorited' : 'Favorite' }}
                            </x-ui.button>
                        </form>
                    @endauth
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
