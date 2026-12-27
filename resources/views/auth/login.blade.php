<x-layouts.auth title="Log in" wide>
    <section data-purpose="login-form-container" id="login-section">
        <x-auth.heading title="Welcome back">
            Log in to manage your services, orders, and wallet.
        </x-auth.heading>

        <form action="{{ route('login') }}" class="space-y-5" method="POST" x-data="authForm" @submit="submit()">
            @csrf
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-auth.field
                    label="Email"
                    name="email"
                    type="email"
                    id="login-email"
                    icon="mail"
                    placeholder="you@example.com"
                    :value="old('email')"
                    autocomplete="username"
                    required
                    autofocus
                />
                <x-auth.field
                    label="Password"
                    name="password"
                    type="password"
                    id="login-password"
                    icon="lock"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                />
            </div>
            <div class="flex items-center justify-between gap-3 text-sm">
                <label class="flex items-center gap-2 cursor-pointer text-slate-600">
                    <input class="size-4 rounded border-slate-300 text-primary focus:ring-primary/30" name="remember" type="checkbox" @checked(old('remember'))/>
                    Remember me
                </label>
                <a class="font-semibold text-primary hover:underline" href="{{ route('password.request') }}">Forgot password?</a>
            </div>
            <x-auth.button class="w-full" icon="arrow-right" loading="submitting">Log in</x-auth.button>
        </form>

        @include('partials.auth.google-gis', ['mode' => 'button', 'surface' => 'login', 'buttonText' => 'continue_with'])

        <p class="mt-8 lg:mt-6 text-center text-sm text-slate-500">
            New here?
            <a href="{{ route('register') }}" class="font-semibold text-primary hover:underline">Create an account</a>
        </p>

        @include('partials.auth.google-gis', ['mode' => 'one_tap', 'surface' => 'login'])
    </section>
</x-layouts.auth>
