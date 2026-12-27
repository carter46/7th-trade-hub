@extends('layouts.dashboard-user')

@section('title', 'Dashboard')

@section('content')
<x-layout.page
    title="Welcome back, {{ auth()->user()->name ?? 'User' }}"
    width="full"
    :breadcrumb="[
        ['Dashboard', route('dashboard')],
        ['Overview', null],
    ]"
>
    <div class="space-y-4">
        <x-dashboard.stats-card
            label="Total Balance"
            :value="'₦' . number_format($balanceNgn ?? 0, 2)"
            :hint="'Locked: ₦' . number_format($lockedNgn ?? 0, 2)"
            icon="wallet"
        >
            <x-dashboard.button :href="route('dashboard.wallet')" variant="secondary" size="sm" class="mt-4">View wallet</x-dashboard.button>
        </x-dashboard.stats-card>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-dashboard.stats-card
                label="My Tools"
                :value="(string) ($myToolsCount ?? 0)"
                hint="Websites & domains"
                icon="listings"
            >
                <x-dashboard.button :href="route('dashboard.my-tools')" variant="secondary" size="sm" class="mt-4">View tools</x-dashboard.button>
            </x-dashboard.stats-card>
            <x-dashboard.stats-card
                label="Active Orders"
                :value="(string) ($activeOrdersCount ?? 0)"
                :hint="$ordersAwaitingLabel ?? 'All caught up'"
                icon="shopping-bag"
            >
                <x-dashboard.button :href="route('dashboard.service-orders')" variant="secondary" size="sm" class="mt-4">View orders</x-dashboard.button>
            </x-dashboard.stats-card>
        </div>
    </div>

    <section class="mt-8 space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-semibold text-text-primary">Services</h2>
                <p class="mt-1 text-sm text-text-secondary">Browse platform services and buy from your wallet.</p>
            </div>
            <x-dashboard.button :href="route('dashboard.services')" variant="secondary" size="sm">View all services</x-dashboard.button>
        </div>

        @if(($featuredServices ?? collect())->isEmpty())
            <x-dashboard.empty
                icon="listings"
                title="No services available"
                description="Check back soon for new platform services."
                :action="['href' => route('dashboard.services'), 'label' => 'Browse services']"
            />
        @else
            <div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                @foreach($featuredServices as $product)
                    @include('dashboard.user.partials.service-product-card', ['product' => $product, 'compact' => true])
                @endforeach
            </div>
        @endif
    </section>
</x-layout.page>
@endsection
