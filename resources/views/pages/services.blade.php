@extends('layouts.marketing')

@section('title', 'Services')

@section('content')
@php
    $heroImage = asset('assets/images/services_1.jpg');
    $searching = $q !== '';
    $matchTotal = count($matchedIds);
@endphp

<div x-data="servicesSearch" data-services-search>
{{-- Hero (marketing layout; site header/footer unchanged) --}}
<section class="relative z-10 min-h-[28rem] sm:min-h-[32rem] flex items-center justify-center py-16 sm:py-20">
    <div class="absolute inset-0 z-0 overflow-hidden opacity-40" aria-hidden="true">
        <div class="w-full h-full bg-cover bg-center mix-blend-screen" style="background-image: url('{{ $heroImage }}')"></div>
        <div class="absolute inset-0 bg-gradient-to-b from-surface/80 via-transparent to-surface"></div>
    </div>
    <div class="pointer-events-none absolute inset-0 z-[1] bg-[radial-gradient(circle_at_center,rgba(11,106,57,0.12)_0%,transparent_70%)]" aria-hidden="true"></div>

    <div class="relative z-10 max-w-marketing mx-auto px-5 sm:px-6 text-center w-full">
        <h1 class="font-display text-2xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-white mb-4 leading-tight">
            Secure Digital Services
        </h1>
        <p class="max-w-2xl mx-auto text-base sm:text-lg text-text-secondary mb-8 leading-relaxed">
            Browse our digital services, website solutions, templates and other digital products. Each service lists its available products and prices.
        </p>

        <form method="GET" action="{{ route('services') }}" role="search" class="max-w-xl mx-auto relative group"
              @submit.prevent="submit()" @click.outside="closeSuggestions()">
            <div class="absolute -inset-0.5 bg-gradient-to-r from-primary/40 to-accent/20 rounded-xl blur opacity-30 group-focus-within:opacity-100 transition duration-500" aria-hidden="true"></div>
            <div class="relative flex items-center gap-2 bg-elevated rounded-xl p-2 border border-border-default">
                <span class="pl-2 text-text-muted shrink-0" aria-hidden="true">
                    <x-ui.icon name="search" class="w-5 h-5" />
                </span>
                <label for="services-q" class="sr-only">Search products</label>
                <input
                    id="services-q"
                    type="search"
                    name="q"
                    value="{{ $q }}"
                    placeholder="Search products..."
                    autocomplete="off"
                    role="combobox"
                    aria-autocomplete="list"
                    aria-controls="services-suggestions"
                    aria-expanded="false"
                    :aria-expanded="showSuggestions ? 'true' : 'false'"
                    :aria-activedescendant="activeIndex >= 0 && showSuggestions ? 'services-suggestion-' + activeIndex : null"
                    x-ref="input"
                    x-model="query"
                    @input="onInput()"
                    @focus="openSuggestions()"
                    @keydown.down.prevent="move(1)"
                    @keydown.up.prevent="move(-1)"
                    @keydown.enter="onEnter($event)"
                    @keydown.escape.prevent="onEscape()"
                    @keydown.tab="closeSuggestions()"
                    class="w-full min-w-0 bg-transparent border-0 focus:ring-0 text-text-primary placeholder:text-text-muted px-2 py-2 text-sm sm:text-base"
                />
                <x-ui.button type="submit" variant="primary" size="md" class="shrink-0 !bg-primary hover:!bg-accent">
                    Search
                </x-ui.button>
            </div>

            <div x-cloak x-show="showSuggestions"
                 class="absolute left-0 right-0 top-full z-30 mt-2 overflow-hidden rounded-xl border border-border-default bg-elevated text-left shadow-xl">
                <ul id="services-suggestions" role="listbox" aria-label="Product suggestions" class="max-h-80 overflow-y-auto py-1">
                    <template x-for="(item, index) in suggestions" :key="item.id">
                        <li :id="'services-suggestion-' + index" role="option" :aria-selected="activeIndex === index ? 'true' : 'false'">
                            <a :href="item.url" tabindex="-1"
                               @mouseenter="activeIndex = index"
                               @mousedown.prevent
                               :class="activeIndex === index ? 'bg-white/10' : ''"
                               class="flex items-center gap-3 px-3 py-2.5 transition-colors">
                                <template x-if="item.image">
                                    <img :src="item.image" alt="" class="h-10 w-14 shrink-0 rounded-md object-cover bg-slate-800">
                                </template>
                                <template x-if="!item.image">
                                    <span aria-hidden="true" class="flex h-10 w-14 shrink-0 items-center justify-center rounded-md bg-slate-800 text-xs font-bold text-white" x-text="initials(item.title)"></span>
                                </template>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-text-primary" x-text="item.title"></span>
                                    <span class="block truncate text-xs text-text-secondary" x-text="item.service"></span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold text-accent sm:text-sm" x-text="'From ' + item.price"></span>
                            </a>
                        </li>
                    </template>
                </ul>
                <p x-show="suggestions.length === 0" class="px-4 py-3 text-sm text-text-secondary">
                    No products match “<span x-text="query.trim()"></span>”.
                </p>
                <button type="button" x-show="matchCount > suggestions.length" @click="submit()"
                        class="block w-full border-t border-border-subtle px-4 py-2.5 text-left text-xs font-semibold text-accent hover:bg-primary/10">
                    View all <span x-text="matchCount"></span> results
                </button>
            </div>
        </form>
    </div>
</section>

{{-- Products grouped by service --}}
<div id="services-results" x-ref="results" class="scroll-mt-20 py-12 sm:py-16 bg-surface">
    <div class="max-w-marketing mx-auto px-5 sm:px-6 flex flex-col gap-12 sm:gap-16">
        <div x-show="isSearching" @if(! $searching) style="display: none;" @endif>
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-text-secondary" aria-live="polite">
                    Search results for “<span class="font-semibold text-white" x-text="query.trim()">{{ $q }}</span>”:
                    <span x-text="countLabel(matchCount)">{{ $matchTotal }} {{ \Illuminate\Support\Str::plural('product', $matchTotal) }}</span>
                </p>
                <a href="{{ route('services') }}" @click.prevent="clear()" class="text-sm font-semibold text-accent hover:underline">Clear search</a>
            </div>
        </div>

        <div x-show="isSearching && matchCount === 0" @if(! ($searching && $matchTotal === 0)) style="display: none;" @endif>
            <x-ui.empty
                icon="search"
                title="No matching products"
                description="Try another search term or clear the search to browse all products."
            />
        </div>

        @foreach($groups as $group)
            @php
                $slug = $group['slug'];
                $label = $group['label'] ?? $slug;
                $count = $group['match_count'];
            @endphp
            <section id="service-{{ $slug }}" data-service-section="{{ $slug }}" aria-labelledby="service-heading-{{ $slug }}"
                     x-show="sectionVisible(@js($slug))"
                     @if($searching && $count === 0) style="display: none;" @endif>
                <div class="flex flex-wrap items-end justify-between gap-3 mb-6 sm:mb-8 border-b border-border-subtle pb-4">
                    <div class="min-w-0">
                        <h2 id="service-heading-{{ $slug }}" class="font-display text-xl sm:text-3xl font-semibold text-white tracking-tight">{{ $label }}</h2>
                        @if(filled($group['short_description'] ?? null))
                            <p class="mt-2 max-w-2xl text-sm text-text-secondary">{{ $group['short_description'] }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs font-medium text-text-secondary bg-elevated px-3 py-1 rounded-full border border-border-subtle"
                              x-text="countLabel(sectionCount(@js($slug)))">{{ $count }} {{ \Illuminate\Support\Str::plural('product', $count) }}</span>
                        <a href="{{ $group['href'] }}" class="text-sm font-semibold text-accent hover:underline">View all</a>
                    </div>
                </div>

                @if($group['products']->isEmpty())
                    <p class="text-sm text-text-secondary">No products available right now.</p>
                @else
                    <x-ui.card-grid :count="$group['products']->count()">
                        @foreach($group['products'] as $product)
                            <div class="h-full" data-service-product="{{ $product->slug }}"
                                 x-show="matches({{ $product->id }})"
                                 @unless(isset($matchedIds[$product->id])) style="display: none;" @endunless>
                                @include('partials.catalog.product-card', ['product' => $product])
                            </div>
                        @endforeach
                    </x-ui.card-grid>
                @endif
            </section>
        @endforeach
    </div>
</div>

<script type="application/json" data-services-index>@json(['query' => $q, 'items' => $searchIndex])</script>
</div>
@endsection
