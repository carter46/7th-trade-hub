<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $dashboardThemeResolved ?? 'light' }}" data-theme-preference="{{ $dashboardThemePreference ?? 'light' }}">
@include('partials.dashboard.shell-head', ['defaultTitle' => 'Dashboard'])
<body class="dashboard-shell bg-surface font-sans text-text-primary h-dvh overflow-hidden" data-dashboard-shell="user" x-data="mobileNav" @keydown.escape.window="open && close()">
    <script>
        try {
            if (sessionStorage.getItem('dashboard-page-loader') === '1') {
                document.body.classList.add('dashboard-page-loading');
            }
        } catch (e) {}
    </script>
    @include('partials.dashboard.shell-skip-link')

    <div class="relative flex h-full min-h-0 w-full flex-col">
        @if (session('impersonating'))
            @include('partials.impersonation-banner', [
                'impersonatorName' => $impersonatorName ?? null,
            ])
        @endif

        <x-dashboard.topbar context="Dashboard" :home-route="route('dashboard')" :mobile-menu-button="false" :mobile-title="html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES)" />

        <div class="relative flex min-h-0 flex-1">
            @include('partials.dashboard.shell-mobile-overlay')
            @include('partials.sidebar-user')

            <x-dashboard.scroll-main>
                @php
                    $dashboardBackUrl = trim($__env->yieldContent('back')) ?: \App\Support\DashboardNavigation::backUrl(auth()->user());
                @endphp
                @if ($dashboardBackUrl)
                    <a href="{{ $dashboardBackUrl }}" class="dashboard-back focus-ring" data-dashboard-back>
                        <x-ui.icon name="arrow-left" class="h-4 w-4" />
                        Back
                    </a>
                @endif
                @yield('content')
            </x-dashboard.scroll-main>
        </div>
    </div>

    @include('partials.dashboard.bottom-bar')

    <x-dashboard.command-palette role="user" />
    <x-ui.toast />
    @stack('scripts')
    @include('partials.dashboard.unregister-service-worker')
</body>
</html>
