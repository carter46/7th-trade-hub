@php
    $menuItems = collect(\App\Support\DashboardNavigation::for('user', auth()->user()))->keyBy('id');
    $barItem = function (string $id, string $label, string $icon) use ($menuItems): ?array {
        $item = $menuItems->get($id);

        return $item ? [
            'label' => $label,
            'icon' => $icon,
            'url' => route($item['route']),
            'active' => \App\Support\DashboardNavigation::isActive($item),
        ] : null;
    };

    $leftItems = array_filter([
        $barItem('dashboard', 'Home', 'home'),
        $barItem('my-tools', 'My Tools', 'monitor'),
    ]);
    $centerItem = $barItem('services', 'Services', 'grid');
    $profileItem = $barItem('settings', 'Profile', 'user');
@endphp

<nav class="dashboard-bottom-bar" aria-label="Quick navigation" data-dashboard-bottom-bar>
    @foreach ($leftItems as $item)
        <a href="{{ $item['url'] }}" class="dashboard-bottom-bar__item {{ $item['active'] ? 'is-active' : '' }}" @if ($item['active']) aria-current="page" @endif>
            <x-ui.icon :name="$item['icon']" class="h-[22px] w-[22px]" />
            <span>{{ $item['label'] }}</span>
        </a>
    @endforeach

    @if ($centerItem)
        <a href="{{ $centerItem['url'] }}" class="dashboard-bottom-bar__center {{ $centerItem['active'] ? 'is-active' : '' }}" @if ($centerItem['active']) aria-current="page" @endif>
            <span class="dashboard-bottom-bar__fab">
                <x-ui.icon :name="$centerItem['icon']" class="h-6 w-6" />
            </span>
            <span class="dashboard-bottom-bar__fab-label">{{ $centerItem['label'] }}</span>
        </a>
    @endif

    @if ($profileItem)
        <a href="{{ $profileItem['url'] }}" class="dashboard-bottom-bar__item {{ $profileItem['active'] ? 'is-active' : '' }}" @if ($profileItem['active']) aria-current="page" @endif>
            <x-ui.icon :name="$profileItem['icon']" class="h-[22px] w-[22px]" />
            <span>{{ $profileItem['label'] }}</span>
        </a>
    @endif

    <button
        type="button"
        class="dashboard-bottom-bar__item"
        aria-label="Open menu"
        aria-controls="sidebar"
        :aria-expanded="open.toString()"
        @click="toggle()"
    >
        <x-ui.icon name="menu" class="h-[22px] w-[22px]" />
        <span>Menu</span>
    </button>
</nav>
