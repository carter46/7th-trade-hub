@props(['title' => null])

@php
    $authSiteName = $siteName ?? config('app.name');
    $lightLogoId = $siteBranding['logo_light_media_id'] ?? null;
    $authLogo = ($lightLogoId ? media_url_from_id($lightLogoId, null, 'original') : null)
        ?: asset('assets/images/white_originla_logoblack.png');
    $authHeading = ($siteHeading ?? null) ?: \App\Services\Branding\SiteBrandingRepository::DEFAULT_HEADING;
    $authTagline = ($siteTagline ?? null) ?: \App\Services\Branding\SiteBrandingRepository::DEFAULT_TAGLINE;
    $authServices = array_slice($headerServices ?? [], 0, 4);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title.' | '.$authSiteName : $authSiteName.' - Authentication' }}</title>
    @include('partials.branding.head-icons')
    @include('partials.branding.social-meta')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.tracking.head')
</head>
<body class="auth-shell min-h-screen bg-white font-sans text-slate-900 antialiased overflow-x-hidden">
    @include('partials.tracking.body-start')

    <div class="min-h-screen grid grid-cols-1 lg:grid-cols-2">
        <div class="flex min-h-screen flex-col px-5 py-6 sm:px-10 lg:px-14">
            <header class="flex items-center justify-between gap-4">
                <a href="{{ route('home') }}" class="inline-flex items-center rounded-lg focus-ring">
                    <img src="{{ $authLogo }}" alt="{{ $authSiteName }}" class="h-10 w-auto max-w-[170px] object-contain">
                </a>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 px-3.5 py-1.5 text-sm font-medium text-slate-600 transition-colors hover:border-primary/40 hover:text-primary focus-ring">
                    <x-ui.icon name="home" class="w-4 h-4" />
                    Home
                </a>
            </header>

            <main class="flex flex-1 items-center justify-center py-10">
                <div class="w-full max-w-auth">
                    {{ $slot }}
                </div>
            </main>

            <footer class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-400">
                <span>&copy; {{ now()->year }} {{ $authSiteName }}</span>
                <nav class="flex items-center gap-4" aria-label="Footer">
                    <a href="{{ route('help') }}" class="hover:text-primary">Help</a>
                    <a href="{{ route('legal', ['doc' => 'terms']) }}" class="hover:text-primary">Terms</a>
                    <a href="{{ route('legal', ['doc' => 'privacy']) }}" class="hover:text-primary">Privacy</a>
                </nav>
            </footer>
        </div>

        <aside class="hidden lg:block p-4">
            <div class="auth-showcase sticky top-4 flex h-[calc(100vh-2rem)] min-h-[34rem] flex-col justify-between overflow-hidden rounded-3xl p-10 xl:p-14 text-white">
                <div class="auth-showcase-grid pointer-events-none absolute inset-0" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-24 -top-24 size-80 rounded-full border border-white/10" aria-hidden="true"></div>
                <div class="pointer-events-none absolute -right-10 -top-10 size-52 rounded-full border border-white/10" aria-hidden="true"></div>

                <div class="relative">
                    <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-emerald-100 ring-1 ring-white/20">
                        <x-ui.icon name="rocket" class="w-3.5 h-3.5" />
                        {{ $authSiteName }}
                    </span>
                    <p class="mt-6 max-w-md font-display text-3xl xl:text-4xl font-bold leading-tight tracking-tight">{{ $authHeading }}</p>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-emerald-50/80">{{ $authTagline }}</p>
                </div>

                @if($authServices)
                    <ul class="relative mt-8 grid grid-cols-2 gap-3">
                        @foreach($authServices as $service)
                            <li class="rounded-2xl bg-white/10 p-4 ring-1 ring-white/15 backdrop-blur-sm">
                                <span class="inline-flex size-9 items-center justify-center rounded-xl bg-white text-primary">
                                    <x-ui.icon :name="$service['icon'] ?? 'grid'" class="w-4 h-4" />
                                </span>
                                <p class="mt-3 text-sm font-semibold">{{ $service['label'] }}</p>
                                @if(! empty($service['description']))
                                    <p class="mt-1 text-xs leading-relaxed text-emerald-50/75 line-clamp-2">{{ $service['description'] }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="relative mt-8 flex items-center gap-2 text-xs text-emerald-50/70">
                    <x-ui.icon name="verified" class="w-4 h-4" />
                    One account for all your services, orders, and wallet.
                </p>
            </div>
        </aside>
    </div>

    <x-ui.toast />
    @include('partials.tracking.body-end')
    @include('partials.dashboard.unregister-service-worker')
</body>
</html>
